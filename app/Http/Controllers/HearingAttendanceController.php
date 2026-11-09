<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Hearing;
use App\Models\HearingRegistration;
use App\Services\HearingAttendanceRosterService;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class HearingAttendanceController extends Controller
{
    public function roster(
        Hearing $hearing,
        HearingAttendanceRosterService $attendanceRosterService
    ) {
        $attendanceRoster = $attendanceRosterService->forHearing($hearing);

        return response()
            ->view('hearings.partials.attendance-roster', compact('hearing', 'attendanceRoster'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function markNoShow(Hearing $hearing, HearingRegistration $registration): RedirectResponse
    {
        $result = DB::transaction(function () use ($hearing, $registration) {
            $lockedHearing = Hearing::query()
                ->whereKey($hearing->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedHearing) {
                return 'hearing_unavailable';
            }

            if (in_array($lockedHearing->status, ['postponed', 'cancelled'], true)) {
                return 'hearing_unavailable';
            }

            $hearingEnd = Carbon::parse(
                $lockedHearing->hearing_date->format('Y-m-d') . ' ' . $lockedHearing->end_time,
                config('app.timezone', 'Asia/Manila')
            );

            if (now()->lt($hearingEnd)) {
                return 'check_in_open';
            }

            $lockedRegistration = HearingRegistration::query()
                ->whereKey($registration->id)
                ->where('hearing_id', $lockedHearing->id)
                ->where('registration_status', 'approved')
                ->lockForUpdate()
                ->first();

            if (!$lockedRegistration) {
                return 'registration_unavailable';
            }

            $attendance = Attendance::query()
                ->where('hearing_registration_id', $lockedRegistration->id)
                ->lockForUpdate()
                ->first();

            if ($attendance?->check_in_at !== null || $attendance?->check_out_at !== null) {
                return 'already_checked_in';
            }

            if (
                $attendance
                && ($attendance->attendance_timing === 'no_show' || $attendance->status === 'absent')
            ) {
                return 'already_no_show';
            }

            if ($attendance && (int) $attendance->hearing_id !== (int) $lockedHearing->id) {
                return 'attendance_mismatch';
            }

            if (
                $attendance
                && (
                    $attendance->status === 'present'
                    || $attendance->check_in_type !== null
                    || $attendance->attendance_timing !== null
                    || in_array($attendance->checkout_state, ['checked_out', 'missing', 'manually_resolved'], true)
                )
            ) {
                return 'already_checked_in';
            }

            $attendance ??= new Attendance([
                'hearing_registration_id' => $lockedRegistration->id,
            ]);
            $attendance->hearing_id = $lockedHearing->id;
            $attendance->hearing_registration_id = $lockedRegistration->id;
            $attendance->status = 'absent';
            $attendance->attendance_timing = 'no_show';
            $attendance->save();

            return 'marked';
        });

        $message = match ($result) {
            'marked' => ['success', 'Participant marked as no-show.'],
            'already_no_show' => ['error', 'This participant is already marked as no-show.'],
            'already_checked_in' => ['error', 'A participant with attendance activity cannot be marked as no-show.'],
            'check_in_open' => ['error', 'No-shows can only be confirmed after the scheduled hearing end time.'],
            'registration_unavailable' => ['error', 'This approved registration could not be found for the hearing.'],
            'attendance_mismatch' => ['error', 'The attendance record is not associated with this hearing.'],
            default => ['error', 'This hearing is no longer available.'],
        };

        return redirect()
            ->route('hearings.show', $hearing)
            ->with($message[0], $message[1]);
    }
}
