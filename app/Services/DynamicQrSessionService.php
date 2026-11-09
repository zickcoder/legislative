<?php

namespace App\Services;

use App\Models\DynamicQrSession;
use App\Models\Hearing;
use Illuminate\Support\Facades\DB;

class DynamicQrSessionService
{
    public const TOKEN_LIFETIME_MINUTES = 2;

    public function activeCheckInFor(Hearing $hearing): ?DynamicQrSession
    {
        return $hearing->dynamicQrSessions()
            ->where('session_type', 'check_in')
            ->where('is_active', true)
            ->first();
    }

    public function activeCheckOutFor(Hearing $hearing): ?DynamicQrSession
    {
        return $this->activeSessionFor($hearing, 'check_out');
    }

    private function activeSessionFor(Hearing $hearing, string $sessionType): ?DynamicQrSession
    {
        return $hearing->dynamicQrSessions()
            ->where('session_type', $sessionType)
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();
    }

    public function checkInPhaseIsOpen(Hearing $hearing): bool
    {
        return $this->checkInPhaseStatus($hearing) === 'open';
    }

    /**
     * @return 'waiting'|'open'|'closed'
     */
    public function checkInPhaseStatus(Hearing $hearing): string
    {
        if (in_array($hearing->status, ['postponed', 'cancelled', 'completed'], true)) {
            return 'closed';
        }

        $start = \Illuminate\Support\Carbon::parse(
            $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->start_time,
            config('app.timezone', 'Asia/Manila')
        )->subMinutes(30);
        $end = \Illuminate\Support\Carbon::parse(
            $hearing->hearing_date->format('Y-m-d') . ' ' . $hearing->end_time,
            config('app.timezone', 'Asia/Manila')
        );

        if (now()->greaterThanOrEqualTo($end)) {
            return 'closed';
        }

        return now()->lessThan($start) ? 'waiting' : 'open';
    }

    public function resolveCheckInToken(string $token): ?DynamicQrSession
    {
        return DynamicQrSession::query()
            ->with('hearing')
            ->where('token', $token)
            ->where('session_type', 'check_in')
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();
    }

    public function resolveCheckOutToken(string $token): ?DynamicQrSession
    {
        return DynamicQrSession::query()
            ->with('hearing')
            ->where('token', $token)
            ->where('session_type', 'check_out')
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * @return array{status: 'valid'|'expired'|'inactive'|'invalid', session: ?DynamicQrSession}
     */
    public function inspectCheckOutToken(string $token): array
    {
        $session = DynamicQrSession::query()
            ->with('hearing')
            ->where('token', $token)
            ->first();

        if (!$session || $session->session_type !== 'check_out') {
            return ['status' => 'invalid', 'session' => null];
        }

        if (!$session->is_active) {
            return ['status' => 'inactive', 'session' => null];
        }

        if (!$session->expires_at->isFuture()) {
            return ['status' => 'expired', 'session' => null];
        }

        return ['status' => 'valid', 'session' => $session];
    }

    public function startCheckIn(Hearing $hearing): DynamicQrSession
    {
        return $this->startSession($hearing, 'check_in');
    }

    public function startCheckOut(Hearing $hearing): DynamicQrSession
    {
        return $this->startSession($hearing, 'check_out');
    }

    private function startSession(Hearing $hearing, string $sessionType): DynamicQrSession
    {
        return DB::transaction(function () use ($hearing, $sessionType) {
            $lockedHearing = Hearing::query()->lockForUpdate()->findOrFail($hearing->id);
            $session = $lockedHearing->dynamicQrSessions()
                ->where('session_type', $sessionType)
                ->lockForUpdate()
                ->first();

            $values = [
                'token' => bin2hex(random_bytes(32)),
                'is_active' => true,
                'expires_at' => now()->addMinutes(self::TOKEN_LIFETIME_MINUTES),
            ];

            if ($session) {
                $session->update($values);
            } else {
                $session = $lockedHearing->dynamicQrSessions()->create(array_merge(
                    ['session_type' => $sessionType],
                    $values
                ));
            }

            return $session->refresh();
        });
    }

    public function refreshCheckIn(Hearing $hearing): ?DynamicQrSession
    {
        return $this->refreshSession($hearing, 'check_in');
    }

    public function refreshCheckOut(Hearing $hearing): ?DynamicQrSession
    {
        return $this->refreshSession($hearing, 'check_out');
    }

    private function refreshSession(Hearing $hearing, string $sessionType): ?DynamicQrSession
    {
        return DB::transaction(function () use ($hearing, $sessionType) {
            $lockedHearing = Hearing::query()->lockForUpdate()->findOrFail($hearing->id);
            $session = $lockedHearing->dynamicQrSessions()
                ->where('session_type', $sessionType)
                ->lockForUpdate()
                ->first();

            if (!$session || !$session->is_active) {
                return null;
            }

            if ($sessionType === 'check_in' && !$this->checkInPhaseIsOpen($lockedHearing)) {
                return null;
            }

            if ($sessionType === 'check_out' && !$session->expires_at->isFuture()) {
                return null;
            }

            $session->update([
                'token' => bin2hex(random_bytes(32)),
                'expires_at' => now()->addMinutes(self::TOKEN_LIFETIME_MINUTES),
            ]);

            return $session->refresh();
        });
    }

    public function endCheckIn(Hearing $hearing): bool
    {
        return $this->endSession($hearing, 'check_in');
    }

    public function endCheckOut(Hearing $hearing): bool
    {
        return $this->endSession($hearing, 'check_out');
    }

    private function endSession(Hearing $hearing, string $sessionType): bool
    {
        return DB::transaction(function () use ($hearing, $sessionType) {
            $lockedHearing = Hearing::query()->lockForUpdate()->findOrFail($hearing->id);
            $session = $lockedHearing->dynamicQrSessions()
                ->where('session_type', $sessionType)
                ->lockForUpdate()
                ->first();

            if (!$session || !$session->is_active) {
                return false;
            }

            $session->update(['is_active' => false]);

            return true;
        });
    }
}
