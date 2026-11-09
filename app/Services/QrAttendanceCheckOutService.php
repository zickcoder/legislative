<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DynamicQrSession;
use App\Models\Hearing;
use App\Models\HearingRegistration;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QrAttendanceCheckOutService
{
    /**
     * @return 'not_checked_in'|'already_checked_out'|'checkout_not_open'|'checkout_missing'|'ready'
     */
    public function availability(
        Hearing $hearing,
        Attendance $attendance,
        ?CarbonInterface $serverTime = null
    ): string {
        if ($attendance->check_in_at === null) {
            return 'not_checked_in';
        }

        if ($attendance->check_out_at !== null) {
            return 'already_checked_out';
        }

        $now = $serverTime ? Carbon::instance($serverTime) : now();
        $endTime = Carbon::parse(
            $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->end_time,
            config('app.timezone', 'Asia/Manila')
        );
        $effectiveOpeningTime = $endTime->copy();

        if ($attendance->checkout_authorized_at) {
            $authorizedTime = Carbon::parse(
                $attendance->checkout_authorized_at,
                config('app.timezone', 'Asia/Manila')
            );
            if ($authorizedTime->lessThan($effectiveOpeningTime)) {
                $effectiveOpeningTime = $authorizedTime;
            }
        }

        if ($now->lt($effectiveOpeningTime)) {
            return 'checkout_not_open';
        }

        if ($now->greaterThanOrEqualTo($endTime->copy()->addHour())) {
            return 'checkout_missing';
        }

        return 'ready';
    }

    /**
     * @return array{status: string, message: string, http_status: int, attendance?: Attendance}
     */
    public function checkOut(
        DynamicQrSession $session,
        HearingRegistration $registration
    ): array {
        return DB::transaction(function () use ($session, $registration) {
            $hearing = Hearing::query()
                ->whereKey($session->hearing_id)
                ->lockForUpdate()
                ->first();

            if (!$hearing) {
                return $this->failure('invalid_qr', 'This check-out QR is no longer valid.', 404);
            }

            $lockedSession = DynamicQrSession::query()
                ->whereKey($session->id)
                ->where('hearing_id', $hearing->id)
                ->where('token', $session->token)
                ->where('session_type', 'check_out')
                ->where('is_active', true)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$lockedSession) {
                return $this->failure(
                    'invalid_qr',
                    'This check-out QR has expired or is inactive. Ask hearing staff to display the current code.',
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

            $attendance = Attendance::query()
                ->where('hearing_registration_id', $lockedRegistration->id)
                ->where('hearing_id', $lockedSession->hearing_id)
                ->lockForUpdate()
                ->first();

            if (!$attendance) {
                return $this->failure(
                    'attendance_unavailable',
                    'No attendance record was found for your registration for this hearing.',
                    409
                );
            }

            $now = now();
            $availability = $this->availability($hearing, $attendance, $now);
            if ($availability === 'not_checked_in') {
                return $this->failure(
                    'not_checked_in',
                    'You must have a recorded check-in before you can check out.',
                    409
                );
            }

            if ($availability === 'already_checked_out') {
                return $this->failure(
                    'already_checked_out',
                    'A check-out has already been recorded for this hearing.',
                    409
                );
            }

            if ($availability === 'checkout_not_open') {
                return $this->failure(
                    'checkout_not_open',
                    'Checkout Not Yet Open. Wait until the scheduled or authorized check-out time.',
                    409
                );
            }

            if ($availability === 'checkout_missing') {
                $updated = Attendance::query()
                    ->whereKey($attendance->id)
                    ->whereNull('check_out_at')
                    ->update([
                        'checkout_state' => 'missing',
                        'updated_at' => $now,
                    ]);

                if ($updated !== 1) {
                    return $this->failure(
                        'already_checked_out',
                        'A check-out has already been recorded for this hearing.',
                        409
                    );
                }

                return $this->failure(
                    'checkout_missing',
                    'Checkout Period Ended / Missing. Your check-out is marked as missing.',
                    409
                );
            }

            $updated = Attendance::query()
                ->whereKey($attendance->id)
                ->whereNull('check_out_at')
                ->update([
                    'check_out_at' => $now,
                    'check_out_type' => 'qr',
                    'checkout_state' => 'checked_out',
                    'updated_at' => $now,
                ]);

            if ($updated !== 1) {
                return $this->failure(
                    'already_checked_out',
                    'A check-out has already been recorded for this hearing.',
                    409
                );
            }

            $attendance->refresh();

            return [
                'status' => 'success',
                'message' => 'Check-Out Successful',
                'http_status' => 200,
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
