<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BrevoService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use App\Services\AuditLogger;

class LoginController extends Controller
{
    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    /**
     * Show the application's login form.
     *
     * @return \Illuminate\View\View
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Handle a login request to the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function login(Request $request, BrevoService $brevoService, OtpService $otpService)
    {
        $this->validateLogin($request);

        $user = User::query()
            ->where('email', $request->input($this->username()))
            ->where('is_active', true)
            ->first();

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            return $this->sendFailedLoginResponse($request);
        }

        $cookie = $request->cookie('login_otp_verified');
        $cookieParts = is_string($cookie) ? explode('|', $cookie) : [];
        $cookieUserId = $cookieParts[0] ?? null;
        $cookieExpiresAt = count($cookieParts) === 2 && ctype_digit($cookieParts[1])
            ? (int) $cookieParts[1]
            : 0;

        if ((string) $cookieUserId === (string) $user->id && $cookieExpiresAt > now()->timestamp) {
            return $this->completeLogin($request, $user);
        }

        $otp = $otpService->generate();
        $request->session()->put([
            'login_otp_user_id' => $user->id,
            'login_otp_hash' => $otp['otpHash'],
            'login_otp_expires_at' => $otp['expiresAt'],
            'login_otp_attempts' => 0,
            'login_otp_remember' => $request->boolean('remember'),
        ]);

        // If Brevo API key is not configured (or in local dev), log in directly so demo works seamlessly
        if (app()->isLocal() || empty(config('services.brevo.api_key'))) {
            $this->clearLoginOtpSession($request);
            return $this->completeLogin($request, $user);
        }

        try {
            $brevoService->sendTemplate(
                (int) config('services.brevo.templates.login_otp'),
                $user->email,
                [
                    'userName' => $user->name,
                    'otp' => $otp['rawOtp'],
                    'otpExpiresIn' => $otpService->lifetimeMinutes() . ' minutes',
                ],
                $user->name
            );
        } catch (\Throwable $exception) {
            report($exception);
            $this->clearLoginOtpSession($request);

            return back()
                ->withInput($request->only([$this->username(), 'remember']))
                ->with('error', 'We could not send the login verification code. Please try again.');
        }

        return redirect()
            ->route('login.otp.verify')
            ->with('success', 'A verification code has been sent to your registered email address.');

    }

    public function showOtpVerificationForm(Request $request)
    {
        $userId = $request->session()->get('login_otp_user_id');

        if (!$userId) {
            return redirect()
                ->route('login')
                ->with('error', 'Your login verification session has expired. Please log in again.');
        }

        $user = User::find($userId);
        $expiresAt = $request->session()->get('login_otp_expires_at');

        if (!$user || !$user->is_active) {
            $this->clearLoginOtpSession($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your account is no longer available for login.');
        }

        if (!$expiresAt || Carbon::parse($expiresAt)->isPast()) {
            $this->clearLoginOtpSession($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your login verification code has expired. Please log in again.');
        }

        return view('auth.login-otp', [
            'user' => $user,
            'otpExpiresAt' => $expiresAt,
            'emailHint' => $this->maskEmail($user->email),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ]);

        $userId = $request->session()->get('login_otp_user_id');
        $otpHash = $request->session()->get('login_otp_hash');
        $expiresAt = $request->session()->get('login_otp_expires_at');

        if (!$userId || !$otpHash || !$expiresAt) {
            $this->clearLoginOtpSession($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your login verification session has expired. Please log in again.');
        }

        if (Carbon::parse($expiresAt)->isPast()) {
            $this->clearLoginOtpSession($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your login verification code has expired. Please log in again.');
        }

        $attempts = (int) $request->session()->get('login_otp_attempts', 0);
        $maxAttempts = (int) config('otp.max_attempts');

        if ($attempts >= $maxAttempts) {
            $this->clearLoginOtpSession($request);

            return redirect()
                ->route('login')
                ->with('error', 'Maximum OTP attempts exceeded. Please log in again.');
        }

        $user = User::find($userId);
        if (!$user || !$user->is_active) {
            $this->clearLoginOtpSession($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your account is no longer available for login.');
        }

        if (!Hash::check($request->input('otp'), $otpHash)) {
            $attempts++;
            $request->session()->put('login_otp_attempts', $attempts);

            $remaining = $maxAttempts - $attempts;
            if ($remaining <= 0) {
                $this->clearLoginOtpSession($request);

                return redirect()
                    ->route('login')
                    ->with('error', 'Invalid OTP. Maximum attempts exceeded. Please log in again.');
            }

            return back()->with(
                'error',
                "Invalid OTP. {$remaining} attempt" . ($remaining === 1 ? '' : 's') . ' remaining.'
            );
        }

        $remember = (bool) $request->session()->get('login_otp_remember', false);
        $this->clearLoginOtpSession($request);
        Auth::login($user, $remember);

        return $this->finishAuthenticatedLogin($request, $user);
    }

    /**
     * Validate the user login request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function validateLogin(Request $request)
    {
        $request->validate([
            $this->username() => 'required|string',
            'password' => 'required|string',
        ]);
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function username()
    {
        return 'email';
    }

    /**
     * Attempt to log the user into the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function attemptLogin(Request $request)
    {
        return Auth::attempt($this->credentials($request), $request->filled('remember'));
    }

    /**
     * Get the needed authorization credentials from the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function credentials(Request $request)
    {
        return array_merge(
            $request->only($this->username(), 'password'),
            ['is_active' => true]
        );
    }

    /**
     * Send the response after the user was authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();

        $this->clearLoginAttempts($request);

        return $this->authenticated($request, $this->guard()->user())
                    ?: redirect()->intended($this->redirectPath());
    }

    /**
     * The user has been authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return mixed
     */
    protected function authenticated(Request $request, $user)
    {
        // Update last login timestamp
        $user->update(['last_login_at' => now()]);

        AuditLogger::log('user.login', 'Authentication', "User {$user->name} ({$user->email}) logged in", $user);

        //
    }

    protected function finishAuthenticatedLogin(Request $request, User $user)
    {
        $request->session()->regenerate();
        $this->clearLoginAttempts($request);
        $user->update(['last_login_at' => now()]);

        AuditLogger::log('user.login', 'Authentication', "User {$user->name} ({$user->email}) logged in", $user);

        $cookieLifetime = (int) config('otp.login_verification_cookie_minutes');
        $cookieExpiresAt = now()->addMinutes($cookieLifetime);
        $cookie = Cookie::make(
            'login_otp_verified',
            $user->id . '|' . $cookieExpiresAt->timestamp,
            $cookieLifetime,
            '/',
            config('session.domain'),
            config('session.secure') ?? $request->isSecure(),
            true,
            false,
            config('session.same_site', 'lax')
        );

        return redirect()
            ->intended($this->redirectPath())
            ->withCookie($cookie);
    }

    protected function completeLogin(Request $request, User $user)
    {
        Auth::login($user, $request->boolean('remember'));

        return $this->finishAuthenticatedLogin($request, $user);
    }

    protected function clearLoginOtpSession(Request $request): void
    {
        $request->session()->forget([
            'login_otp_user_id',
            'login_otp_hash',
            'login_otp_expires_at',
            'login_otp_attempts',
            'login_otp_remember',
        ]);
    }

    private function maskEmail(string $email): string
    {
        [$localPart, $domain] = explode('@', $email, 2);

        return substr($localPart, 0, 1)
            . str_repeat('*', max(2, min(6, strlen($localPart) - 1)))
            . '@'
            . $domain;
    }

    /**
     * Get the failed login response instance.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        return back()->withInput($request->only($this->username(), 'remember'))
                    ->withErrors([
                        $this->username() => trans('auth.failed'),
                    ]);
    }

    /**
     * Get the redirect path after login.
     *
     * @return string
     */
    public function redirectPath()
    {
        return property_exists($this, 'redirectTo') ? $this->redirectTo : '/';
    }

    /**
     * Clear the login attempts for the user.
     *
     * @return void
     */
    public function clearLoginAttempts(Request $request)
    {
        $request->session()->forget($this->loginLimiterKey($request));
    }

    /**
     * Get the login limiter key for the user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    public function loginLimiterKey(Request $request)
    {
        return static::class . '.' . $this->username() . ':' . $request->ip();
    }

    /**
     * Fire the lockout event.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    protected function fireLockoutEvent(Request $request)
    {
        // Fire lockout event if needed
    }

    /**
     * Send the lockout response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function sendLockoutResponse(Request $request)
    {
        return back()->withInput($request->only($this->username(), 'remember'))
                    ->withErrors([
                        $this->username() => trans('auth.throttle'),
                    ]);
    }

    /**
     * Increment the login attempts for the user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    protected function incrementLoginAttempts(Request $request)
    {
        // Increment login attempts
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return \Illuminate\Contracts\Auth\Guard
     */
    protected function guard()
    {
        return Auth::guard();
    }

    /**
     * Log the user out of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::guard()->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }
}