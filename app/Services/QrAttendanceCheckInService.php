<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DynamicQrSession;
use App\Models\Hearing;
use App\Models\HearingRegistration;
use Illuminate\Support\Facades\DB;

class QrAttendanceCheckInService
{
    public function checkIn(
        DynamicQrSession $session,
        HearingRegistration $registration,
        float $latitude,
        float $longitude,
        HearingGeofenceValidator $geofence
    ): array {
        return DB::transaction(function () use ($session, $registration, $latitude, $longitude, $geofence) {
            $hearing = Hearing::query()
                ->whereKey($session->hearing_id)
                ->lockForUpdate()
                ->first();

            if (!$hearing) {
                return $this->failure('invalid_qr', 'This hearing is no longer available.', 404);
            }

            $lockedSession = DynamicQrSession::query()
                ->whereKey($session->id)
                ->where('hearing_id', $hearing->id)
                ->where('token', $session->token)
                ->where('session_type', 'check_in')
                ->where('is_active', true)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$lockedSession) {
                return $this->failure(
                    'invalid_qr',
                    'This check-in QR is no longer valid. Ask hearing staff to display the current code.',
                    404
                );
            }

            $lockedRegistration = HearingRegistration::query()
                ->whereKey($registration->id)
                ->where('hearing_id', $lockedSession->hearing_id)
                ->where('registration_status', 'approved')
                ->lockForUpdate()
                ->first();

            if (!$lockedRegistration) {
                return $this->failure(
                    'registration_unavailable',
                    'No approved registration was found for this hearing in your session.',
                    403
                );
            }

            $now = now();
            if (!$lockedSession->is_active || !$lockedSession->expires_at->isFuture()) {
                return $this->failure(
                    'invalid_qr',
                    'This check-in QR is no longer valid. Ask hearing staff to display the current code.',
                    404
                );
            }

            if (in_array($hearing->status, ['postponed', 'cancelled', 'completed'], true)) {
                return $this->failure(
                    'hearing_closed',
                    'This hearing is closed and cannot accept check-ins.',
                    409
                );
            }

            $start = \Illuminate\Support\Carbon::parse(
                $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->start_time,
                config('app.timezone', 'Asia/Manila')
            );
            $end = \Illuminate\Support\Carbon::parse(
                $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->end_time,
                config('app.timezone', 'Asia/Manila')
            );

            if ($now->lt($start->copy()->subMinutes(30))) {
                return $this->failure(
                    'too_early',
                    'Check-in opens 30 minutes before the hearing starts.',
                    409
                );
            }

            if ($now->greaterThanOrEqualTo($end)) {
                return $this->failure(
                    'hearing_closed',
                    'The hearing has ended and check-in is closed.',
                    409
                );
            }

            $location = $geofence->verify($hearing, $latitude, $longitude);
            if ($location['status'] === 'location_unavailable') {
                return $this->failure(
                    'location_unavailable',
                    'The hearing location is not configured for location verification.',
                    422
                );
            }

            if ($location['status'] === 'outside') {
                return $this->failure(
                    'outside_geofence',
                    'You are outside the allowed area for this hearing.',
                    403
                );
            }

            $attendance = Attendance::query()
                ->where('hearing_registration_id', $lockedRegistration->id)
                ->lockForUpdate()
                ->first();

            if ($attendance?->check_in_at !== null) {
                return $this->failure(
                    'already_checked_in',
                    'You are already checked in for this hearing.',
                    409
                );
            }

            if (
                $attendance
                && ($attendance->attendance_timing === 'no_show' || $attendance->status === 'absent')
            ) {
                return $this->failure(
                    'no_show',
                    'This attendance record is marked as no-show and cannot be changed by QR check-in.',
                    409
                );
            }

            $attendance ??= new Attendance([
                'hearing_registration_id' => $lockedRegistration->id,
            ]);

            $attendance->hearing_id = $hearing->id;
            $attendance->hearing_registration_id = $lockedRegistration->id;
            $attendance->status = 'present';
            $attendance->attendance_timing = $now->lt($start) ? 'on_time' : 'late';
            $attendance->check_in_at = $now;
            $attendance->check_in_type = 'qr';
            $attendance->save();

            return [
                'status' => 'success',
                'message' => 'Check-in successful.',
                'attendance' => $attendance,
            ];
        });
    }

    private function failure(string $status, string $message, int $httpStatus): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'http_status' => $httpStatus,
        ];
    }
}
