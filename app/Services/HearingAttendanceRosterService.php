<?php

namespace App\Services;

use App\Models\DynamicQrSession;
use App\Models\Hearing;
use Illuminate\Support\Carbon;

class HearingAttendanceRosterService
{
    /**
     * @return array{
     *     registrations: \Illuminate\Database\Eloquent\Collection,
     *     checkInSessionActive: bool,
     *     checkInSessionExpiresAt: mixed,
     *     checkInWindowClosed: bool,
     *     approvedCount: int,
     *     checkedInCount: int,
     *     notCheckedInCount: int,
     *     lateCount: int,
     *     noShowCount: int
     * }
     */
    public function forHearing(Hearing $hearing): array
    {
        $registrations = $hearing->registrations()
            ->where('registration_status', 'approved')
            ->with([
                'attendance' => fn ($query) => $query->where('hearing_id', $hearing->id),
            ])
            ->orderBy('participant_name')
            ->get();

        $checkInSession = DynamicQrSession::query()
            ->where('hearing_id', $hearing->id)
            ->where('session_type', 'check_in')
            ->first();
        $checkInSessionActive = $checkInSession !== null
            && $checkInSession->is_active
            && $checkInSession->expires_at->isFuture();
        $hearingEnd = Carbon::parse(
            $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->end_time,
            config('app.timezone', 'Asia/Manila')
        );

        $checkedInCount = $registrations->filter(
            fn ($registration) => $registration->attendance?->check_in_at !== null
        )->count();
        $lateCount = $registrations->filter(
            fn ($registration) => $registration->attendance?->check_in_at !== null
                && $registration->attendance->attendance_timing === 'late'
        )->count();
        $noShowCount = $registrations->filter(
            fn ($registration) => $registration->attendance?->check_in_at === null
                && $registration->attendance !== null
                && (
                    $registration->attendance->attendance_timing === 'no_show'
                    || $registration->attendance->status === 'absent'
                )
        )->count();

        return [
            'registrations' => $registrations,
            'checkInSessionActive' => $checkInSessionActive,
            'checkInSessionExpiresAt' => $checkInSessionActive
                ? $checkInSession->expires_at
                : null,
            'checkInWindowClosed' => now()->greaterThanOrEqualTo($hearingEnd),
            'approvedCount' => $registrations->count(),
            'checkedInCount' => $checkedInCount,
            'notCheckedInCount' => $registrations->count() - $checkedInCount,
            'lateCount' => $lateCount,
            'noShowCount' => $noShowCount,
        ];
    }
}
