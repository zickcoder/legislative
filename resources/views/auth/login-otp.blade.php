@extends('layouts.auth')

@section('title', 'Verify your sign-in')

@section('auth-content')
    <h2>Check your email</h2>
    <p class="auth-intro">
        Enter the six-digit code sent to <strong>{{ $emailHint }}</strong> to finish signing in.
    </p>

    @if (session('error'))
        <div class="auth-alert auth-alert-error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="auth-alert auth-alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.otp.submit') }}" id="loginOtpForm">
        @csrf
        <div class="auth-field">
            <label for="otp">Verification code</label>
            <input
                id="otp"
                type="text"
                name="otp"
                class="auth-control auth-code"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                pattern="[0-9]{6}"
                placeholder="000000"
                required
                autofocus
                aria-describedby="otpExpiry"
            >
        </div>

        <p class="auth-countdown" id="otpExpiry" data-expires-at="{{ \Illuminate\Support\Carbon::parse($otpExpiresAt)->toIso8601String() }}" aria-live="polite">
            Code expires in <strong id="otpCountdown">--:--</strong>
        </p>

        <button class="auth-submit" id="verifyLoginOtp" type="submit">
            <span>Verify and sign in</span>
            <span class="auth-arrow" aria-hidden="true">›</span>
        </button>
    </form>

    <div class="auth-form-rule"><span>SECURE SIGN-IN</span></div>
    <div class="auth-assurance">
        <span class="auth-assurance-mark" aria-hidden="true">i</span>
        <span>The code expires after {{ config('otp.lifetime_minutes') }} minutes. It can be used once.</span>
    </div>

    <p class="auth-intro" style="margin: 22px 0 0; text-align: center;">
        Not your account?
        <a class="auth-link" href="{{ route('login') }}">Return to sign in</a>
    </p>

    <script>
        (() => {
            const expiresAt = new Date(
                document.getElementById('otpExpiry').dataset.expiresAt
            ).getTime();
            const countdown = document.getElementById('otpCountdown');
            const button = document.getElementById('verifyLoginOtp');
            const form = document.getElementById('loginOtpForm');

            const updateCountdown = () => {
                const remaining = expiresAt - Date.now();
                if (remaining <= 0) {
                    countdown.textContent = 'Expired';
                    button.disabled = true;
                    return false;
                }

                const seconds = Math.floor(remaining / 1000);
                countdown.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
                return true;
            };

            updateCountdown();
            const timer = window.setInterval(() => {
                if (!updateCountdown()) window.clearInterval(timer);
            }, 1000);

            form.addEventListener('submit', () => {
                button.disabled = true;
                button.querySelector('span').textContent = 'Verifying…';
            });
        })();
        
    </script>
@endsection
