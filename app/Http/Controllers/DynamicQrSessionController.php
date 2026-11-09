<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Hearing;
use App\Services\AttendanceParticipantResolver;
use App\Services\DynamicQrSessionService;
use App\Services\HearingGeofenceValidator;
use App\Services\QrAttendanceCheckOutService;
use App\Services\QrAttendanceCheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class DynamicQrSessionController extends Controller
{
    public function scanCheckOut(
        string $token,
        DynamicQrSessionService $sessions,
        AttendanceParticipantResolver $participants,
        QrAttendanceCheckOutService $checkOuts
    ): Response {
        $session = $sessions->resolveCheckOutToken($token);
        $registration = $session
            ? $participants->resolveForHearing($session->hearing_id)
            : null;
        $attendance = null;
        $checkoutStatus = 'invalid_qr';

        if ($session && $registration) {
            $attendance = Attendance::query()
                ->where('hearing_registration_id', $registration->id)
                ->where('hearing_id', $session->hearing_id)
                ->first();

            if (!$attendance) {
                $checkoutStatus = 'attendance_unavailable';
            } else {
                $checkoutStatus = $checkOuts->availability($session->hearing, $attendance);
            }
        } elseif ($session) {
            $checkoutStatus = 'registration_unavailable';
        }

        $responseStatus = match ($checkoutStatus) {
            'ready' => 200,
            'invalid_qr' => 404,
            'registration_unavailable' => 403,
            default => 409,
        };

        return response()->view('attendance.check-out-scan', [
            'session' => $session,
            'hearing' => $session?->hearing,
            'registration' => $registration,
            'attendance' => $attendance,
            'checkoutStatus' => $checkoutStatus,
        ], $responseStatus);
    }

    public function checkOut(
        string $token,
        DynamicQrSessionService $sessions,
        AttendanceParticipantResolver $participants,
        QrAttendanceCheckOutService $checkOuts
    ): JsonResponse {
        $tokenResult = $sessions->inspectCheckOutToken($token);
        $session = $tokenResult['session'];
        if (!$session || !$session->hearing) {
            $message = match ($tokenResult['status']) {
                'inactive' => 'QR Inactive. Ask hearing staff to display the current check-out code.',
                default => 'QR Expired or Invalid. Ask hearing staff to display the current check-out code.',
            };

            return response()->json([
                'status' => 'invalid_qr',
                'message' => $message,
            ], 404);
        }

        $registration = $participants->resolveForHearing($session->hearing_id);
        if (!$registration || $registration->registration_status !== 'approved') {
            return response()->json([
                'status' => 'registration_unavailable',
                'message' => 'No approved registration was found for this hearing in your session.',
            ], 403);
        }

        $result = $checkOuts->checkOut($session, $registration);
        $attendance = $result['attendance'] ?? null;

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'check_out_at' => $attendance?->check_out_at?->toIso8601String(),
        ], $result['http_status']);
    }

    public function scan(
        string $token,
        DynamicQrSessionService $sessions,
        AttendanceParticipantResolver $participants
    ): Response
    {
        $session = $sessions->resolveCheckInToken($token);
        $registration = $session
            ? $participants->resolveForHearing($session->hearing_id)
            : null;

        return response()->view('attendance.check-in-scan', [
            'session' => $session,
            'hearing' => $session?->hearing,
            'registration' => $registration,
            'qrIsValid' => $session !== null,
        ], $session ? ($registration ? 200 : 403) : 404);
    }

    public function checkIn(
        Request $request,
        string $token,
        DynamicQrSessionService $sessions,
        AttendanceParticipantResolver $participants,
        HearingGeofenceValidator $geofence,
        QrAttendanceCheckInService $checkIns
    ): JsonResponse {
        $session = $sessions->resolveCheckInToken($token);
        if (!$session || !$session->hearing) {
            return response()->json([
                'status' => 'invalid_qr',
                'message' => 'This check-in QR is no longer valid. Ask hearing staff to display the current code.',
            ], 404);
        }

        $registration = $participants->resolveForHearing($session->hearing_id);
        if (!$registration || $registration->registration_status !== 'approved') {
            return response()->json([
                'status' => 'registration_unavailable',
                'message' => 'No approved registration was found for this hearing in your session.',
            ], 403);
        }

        if (in_array($session->hearing->status, ['postponed', 'cancelled', 'completed'], true)) {
            return response()->json([
                'status' => 'hearing_closed',
                'message' => 'This hearing is closed and cannot accept check-ins.',
            ], 409);
        }

        $now = now();
        $start = \Illuminate\Support\Carbon::parse(
            $session->hearing->hearing_date->format('Y-m-d') . ' ' . $session->hearing->start_time,
            config('app.timezone', 'Asia/Manila')
        );
        $end = \Illuminate\Support\Carbon::parse(
            $session->hearing->hearing_date->format('Y-m-d') . ' ' . $session->hearing->end_time,
            config('app.timezone', 'Asia/Manila')
        );

        if ($now->lt($start->copy()->subMinutes(30))) {
            return response()->json([
                'status' => 'too_early',
                'message' => 'Check-in opens 30 minutes before the hearing starts.',
            ], 409);
        }

        if ($now->greaterThanOrEqualTo($end)) {
            return response()->json([
                'status' => 'hearing_closed',
                'message' => 'The hearing has ended and check-in is closed.',
            ], 409);
        }

        $validator = Validator::make($request->all(), [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => [
                'required',
                'numeric',
                'min:0',
                'max:' . max(1, (int) config('attendance.geofence_max_accuracy_meters', 100)),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'location_unavailable',
                'message' => 'A valid, sufficiently precise browser-reported location is required to check in.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $location = $geofence->verify(
            $session->hearing,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        if ($location['status'] === 'location_unavailable') {
            return response()->json([
                'status' => 'location_unavailable',
                'message' => 'The hearing location is not configured for location verification.',
            ], 422);
        }

        if ($location['status'] === 'outside') {
            return response()->json([
                'status' => 'outside_geofence',
                'message' => 'You are outside the allowed area for this hearing.',
            ], 403);
        }

        $result = $checkIns->checkIn(
            $session,
            $registration,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $geofence
        );

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'attendance_timing' => $result['attendance']->attendance_timing ?? null,
        ], $result['http_status'] ?? 200);
    }

    public function show(Hearing $hearing, DynamicQrSessionService $sessions): JsonResponse
    {
        $session = $sessions->activeCheckInFor($hearing);
        $phaseStatus = $sessions->checkInPhaseStatus($hearing);

        return response()->json([
            'is_active' => $session !== null,
            'refresh_allowed' => $phaseStatus === 'open',
            'check_in_phase' => $phaseStatus,
            'server_time' => now()->toIso8601String(),
            'session' => $session ? [
                'session_type' => $session->session_type,
                'token' => $session->token,
                'expires_at' => $session->expires_at->toIso8601String(),
                'scan_url' => route('attendance.check-in-qr.scan', ['token' => $session->token]),
            ] : null,
        ]);
    }

    public function start(Hearing $hearing, DynamicQrSessionService $sessions): RedirectResponse
    {
        $sessions->startCheckIn($hearing);

        return redirect()->route('hearings.show', $hearing)
            ->with('success', 'Check-in QR session started.');
    }

    public function refresh(Request $request, Hearing $hearing, DynamicQrSessionService $sessions): JsonResponse|RedirectResponse
    {
        $session = $sessions->refreshCheckIn($hearing);
        if (!$session) {
            if ($request->expectsJson()) {
                return response()->json([
                    'is_active' => false,
                    'session' => null,
                    'message' => 'The check-in QR cannot be refreshed because the session has ended or check-in is unavailable.',
                ], 409);
            }

            return redirect()->route('hearings.show', $hearing)
                ->with('error', 'The check-in QR cannot be refreshed because the session has ended or check-in is unavailable.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'is_active' => true,
                'session' => [
                    'session_type' => $session->session_type,
                    'token' => $session->token,
                    'expires_at' => $session->expires_at->toIso8601String(),
                    'scan_url' => route('attendance.check-in-qr.scan', ['token' => $session->token]),
                ],
            ]);
        }

        return redirect()->route('hearings.show', $hearing)
            ->with('success', 'Check-in QR token refreshed.');
    }

    public function end(Hearing $hearing, DynamicQrSessionService $sessions): RedirectResponse
    {
        if (!$sessions->endCheckIn($hearing)) {
            return redirect()->route('hearings.show', $hearing)
                ->with('error', 'There is no active check-in QR session to end.');
        }

        return redirect()->route('hearings.show', $hearing)
            ->with('success', 'Check-in QR session ended.');
    }

    public function showCheckOut(Hearing $hearing, DynamicQrSessionService $sessions): JsonResponse
    {
        $session = $sessions->activeCheckOutFor($hearing);

        return response()->json([
            'is_active' => $session !== null,
            'session' => $session ? [
                'session_type' => $session->session_type,
                'token' => $session->token,
                'expires_at' => $session->expires_at->toIso8601String(),
            ] : null,
        ]);
    }

    public function startCheckOut(Hearing $hearing, DynamicQrSessionService $sessions): RedirectResponse
    {
        $sessions->startCheckOut($hearing);

        return redirect()->route('hearings.show', $hearing)
            ->with('success', 'Check-out QR session started.');
    }

    public function refreshCheckOut(Hearing $hearing, DynamicQrSessionService $sessions): RedirectResponse
    {
        if (!$sessions->refreshCheckOut($hearing)) {
            return redirect()->route('hearings.show', $hearing)
                ->with('error', 'There is no active check-out QR session to refresh.');
        }

        return redirect()->route('hearings.show', $hearing)
            ->with('success', 'Check-out QR token refreshed.');
    }

    public function endCheckOut(Hearing $hearing, DynamicQrSessionService $sessions): RedirectResponse
    {
        if (!$sessions->endCheckOut($hearing)) {
            return redirect()->route('hearings.show', $hearing)
                ->with('error', 'There is no active check-out QR session to end.');
        }

        return redirect()->route('hearings.show', $hearing)
            ->with('success', 'Check-out QR session ended.');
    }
}
