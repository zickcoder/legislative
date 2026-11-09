<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class OtpService
{
    /**
     * @return array{
     *     rawOtp: string,
     *     otpHash: string,
     *     expiresAt: \Illuminate\Support\Carbon
     * }
     */
    public function generate(): array
    {
        $rawOtp = (string) random_int(100000, 999999);

        return [
            'rawOtp' => $rawOtp,
            'otpHash' => Hash::make($rawOtp),
            'expiresAt' => now()->addMinutes($this->lifetimeMinutes()),
        ];
    }

    public function lifetimeMinutes(): int
    {
        return (int) config('otp.lifetime_minutes');
    }

    public function maxAttempts(): int
    {
        return (int) config('otp.max_attempts');
    }

    public function resendCooldownMinutes(): int
    {
        return (int) config('otp.resend_cooldown_minutes');
    }
}
