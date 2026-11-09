<?php

namespace App\Http\Controllers;

use App\Models\HearingRegistration;
use App\Models\Hearing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;
use App\Services\BrevoService;
use App\Services\OtpService;

class HearingRegistrationController extends Controller
{
    /**
     * Display a listing of the registrations.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $registrations = HearingRegistration::with(['hearing', 'stakeholder'])->get();

        return view('hearing-registrations.index', compact('registrations'));
    }

    /**
     * Display the specified registration.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $registration = HearingRegistration::with(['hearing', 'stakeholder'])->findOrFail($id);

        return view('hearing-registrations.show', compact('registration'));
    }

    /**
     * Show the public registration form for a specific hearing.
     *
     * @param  \App\Models\Hearing  $hearing
     * @return \Illuminate\View\View
     */
    public function create(Hearing $hearing)
    {
        // Check if hearing is open for registration using actual datetime
        if ($hearing->isPast() || $hearing->status === 'cancelled') {
            // Instead of redirecting back (which can cause hearing ID confusion),
            // show the error on the same page so the user stays on the correct hearing's registration URL
            return view('hearings.registrations.create', compact('hearing'))
                ->with('error', 'Registration is closed for this hearing.');
        }

        return view('hearings.registrations.create', compact('hearing'));
    }

    /**
     * Store a new public registration for a specific hearing - Step 1: Validate and generate OTP.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Hearing  $hearing
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(
        Request $request,
        Hearing $hearing,
        BrevoService $brevoService,
        OtpService $otpService
    )
    {
        // Check if hearing is open for registration using actual datetime
        if ($hearing->isPast() || $hearing->status === 'cancelled') {
            // Instead of redirecting back (which can cause hearing ID confusion),
            // show the error on the same page so the user stays on the correct hearing's registration URL
            return view('hearings.registrations.create', compact('hearing'))
                ->with('error', 'Registration is closed for this hearing.');
        }

        // Validate the request (participant_type and stakeholder_id are enforced server-side)
        $validator = Validator::make($request->all(), [
            'participant_name' => ['required', 'string', 'max:255'],
            'participant_email' => ['required', 'email', 'max:255'],
            'participant_phone' => ['nullable', 'string', 'max:50'],
            'organization' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            // Instead of redirecting back, show the form with validation errors
            return view('hearings.registrations.create', compact('hearing'))
                ->with('error', 'Please correct the errors below.');
        }

        // Enforce public registration: participant_type = public, stakeholder_id = null
        $participantType = 'public';
        $stakeholderId = null;

        $otp = $otpService->generate();

        // Store registration data and OTP hash in session
        Session::put('public_registration_data', [
            'hearing_id' => $hearing->id,
            'participant_name' => $request->participant_name,
            'participant_email' => $request->participant_email,
            'participant_phone' => $request->participant_phone,
            'organization' => $request->organization,
            'notes' => $request->notes,
            'participant_type' => $participantType,
            'stakeholder_id' => $stakeholderId,
        ]);

        Session::put('otp_hash', $otp['otpHash']);
        Session::put('otp_expires_at', $otp['expiresAt']);
        Session::put('otp_attempts', 0);

        try {
            $brevoService->sendTemplate(
                (int) config('services.brevo.templates.public_registration_otp'),
                $request->participant_email,
                [
                    'participantName' => $request->participant_name,
                    'otp' => $otp['rawOtp'],
                    'otpExpiresIn' => $otpService->lifetimeMinutes() . ' minutes',
                ],
                $request->participant_name
            );
        } catch (\Throwable $e) {
            report($e);
            Session::forget([
                'public_registration_data',
                'otp_hash',
                'otp_expires_at',
                'otp_attempts',
            ]);

            return Redirect::route('public.hearing.registration.create', $hearing)
                ->with('error', 'The verification email could not be sent. Please try again.');
        }

        return Redirect::route('public.hearing.registration.verify', $hearing);
    }

    /**
     * Send a replacement OTP when the configured cooldown has elapsed.
     */
    public function resendOtp(
        Hearing $hearing,
        BrevoService $brevoService,
        OtpService $otpService
    ) {
        $registrationData = Session::get('public_registration_data');
        if (
            !is_array($registrationData) ||
            (int) ($registrationData['hearing_id'] ?? 0) !== (int) $hearing->id
        ) {
            Session::forget([
                'public_registration_data',
                'otp_hash',
                'otp_expires_at',
                'otp_attempts',
            ]);

            return Redirect::route('public.hearing.registration.create', $hearing)
                ->with('error', 'Registration session expired. Please start over.');
        }

        if ($hearing->isPast() || $hearing->status === 'cancelled') {
            Session::forget([
                'public_registration_data',
                'otp_hash',
                'otp_expires_at',
                'otp_attempts',
            ]);

            return Redirect::route('public.hearing.registration.create', $hearing)
                ->with('error', 'Registration is closed for this hearing.');
        }

        $otpExpiresAt = Session::get('otp_expires_at');
        $resendAvailableAt = $otpExpiresAt
            ? Carbon::parse($otpExpiresAt)
                ->subMinutes($otpService->lifetimeMinutes())
                ->addMinutes($otpService->resendCooldownMinutes())
            : now();

        if (now()->lt($resendAvailableAt)) {
            $remainingSeconds = (int) now()->diffInSeconds($resendAvailableAt);
            $remainingMinutes = intdiv($remainingSeconds, 60);
            $remainingSeconds %= 60;

            return Redirect::route('public.hearing.registration.verify', $hearing)
                ->with(
                    'error',
                    "Please wait {$remainingMinutes} minute(s) and {$remainingSeconds} second(s) before requesting another OTP."
                );
        }

        $otp = $otpService->generate();
        Session::put('otp_hash', $otp['otpHash']);
        Session::put('otp_expires_at', $otp['expiresAt']);
        Session::put('otp_attempts', 0);

        try {
            $brevoService->sendTemplate(
                (int) config('services.brevo.templates.public_registration_otp'),
                $registrationData['participant_email'],
                [
                    'participantName' => $registrationData['participant_name'],
                    'otp' => $otp['rawOtp'],
                    'otpExpiresIn' => $otpService->lifetimeMinutes() . ' minutes',
                ],
                $registrationData['participant_name']
            );
        } catch (\Throwable $e) {
            report($e);
            Session::forget(['otp_hash', 'otp_expires_at', 'otp_attempts']);

            return Redirect::route('public.hearing.registration.verify', $hearing)
                ->with('error', 'The verification email could not be sent. Please try again.');
        }

        return Redirect::route('public.hearing.registration.verify', $hearing)
            ->with('success', 'A new verification code has been sent to your email address.');
    }

    /**
     * Show the OTP verification form for public registration.
     *
     * @param  \App\Models\Hearing  $hearing
     * @return \Illuminate\View\View
     */
    public function showVerificationForm(Hearing $hearing, OtpService $otpService)
    {
        // Check if we have pending registration data
        if (!Session::has('public_registration_data')) {
            return redirect()->route('public.hearing.registration.create', $hearing)
                ->with('error', 'Registration session expired. Please start over.');
        }

        // Check if hearing is still open for registration using actual datetime
        if ($hearing->isPast() || $hearing->status === 'cancelled') {
            Session::forget(['public_registration_data', 'otp_hash', 'otp_expires_at', 'otp_attempts']);
            return redirect()->route('public.hearing.registration.create', $hearing)
                ->with('error', 'Registration is closed for this hearing.');
        }

        $otpExpiresAt = Session::get('otp_expires_at');
        $otpExpiresAt = $otpExpiresAt ? Carbon::parse($otpExpiresAt) : null;
        $otpResendAvailableAt = $otpExpiresAt
            ? $otpExpiresAt->copy()
                ->subMinutes($otpService->lifetimeMinutes())
                ->addMinutes($otpService->resendCooldownMinutes())
            : now();

        return view('hearings.registrations.verify', [
            'hearing' => $hearing,
            'otpLifetimeMinutes' => $otpService->lifetimeMinutes(),
            'otpExpiresAt' => $otpExpiresAt,
            'otpExpired' => !$otpExpiresAt || $otpExpiresAt->isPast(),
            'otpCanResend' => now()->greaterThanOrEqualTo($otpResendAvailableAt),
            'otpResendAvailableAt' => $otpResendAvailableAt,
        ]);
    }

    /**
     * Verify OTP and create registration if valid.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Hearing  $hearing
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verifyOtpAndRegister(
        Request $request,
        Hearing $hearing,
        OtpService $otpService
    )
    {
        // Validate OTP input
        $request->validate([
            'otp' => 'required|string|size:6|regex:/[0-9]+/'
        ]);

        // Check if we have pending registration data
        if (!Session::has('public_registration_data')) {
            return redirect()->route('public.hearing.registration.create', $hearing)
                ->with('error', 'Registration session expired. Please start over.');
        }

        // Check if hearing is still open for registration using actual datetime
        if ($hearing->isPast() || $hearing->status === 'cancelled') {
            Session::forget(['public_registration_data', 'otp_hash', 'otp_expires_at', 'otp_attempts']);
            return redirect()->route('public.hearing.registration.create', $hearing)
                ->with('error', 'Registration is closed for this hearing.');
        }

        // Check if OTP has expired
        if (
            !Session::has('otp_hash') ||
            !Session::has('otp_expires_at') ||
            Carbon::parse(Session::get('otp_expires_at'))->isPast()
        ) {
            return Redirect::route('public.hearing.registration.verify', $hearing)
                ->with('error', 'OTP has expired. Request a new code to continue.');
        }

        // Check for duplicate registration (same hearing and email)
        $registrationData = Session::get('public_registration_data');
        $existingRegistration = HearingRegistration::where('hearing_id', $registrationData['hearing_id'])
            ->where('participant_email', $registrationData['participant_email'])
            ->where('participant_type', 'public')
            ->where('stakeholder_id', null)
            ->whereIn('registration_status', ['pending', 'approved'])
            ->first();

        if ($existingRegistration) {
            Session::forget(['public_registration_data', 'otp_hash', 'otp_expires_at', 'otp_attempts']);
            return redirect()->route('public.hearing.registration.create', $hearing)
                ->with('error', 'You have already registered for this hearing.');
        }

        // Check OTP attempts
        if (Session::get('otp_attempts', 0) >= $otpService->maxAttempts()) {
            Session::forget(['otp_hash', 'otp_expires_at', 'otp_attempts']);
            return Redirect::route('public.hearing.registration.verify', $hearing)
                ->with('error', 'Maximum OTP attempts exceeded. Request a new code to continue.');
        }

        // Verify OTP using hash check
        if (!Hash::check($request->input('otp'), Session::get('otp_hash'))) {
            // Increment attempts and save
            $attempts = Session::get('otp_attempts', 0) + 1;
            Session::put('otp_attempts', $attempts);

            // Determine error message based on remaining attempts
            $remaining = $otpService->maxAttempts() - $attempts;
            if ($remaining <= 0) {
                $error = 'Invalid OTP. Maximum attempts exceeded.';
            } else {
                $error = "Invalid OTP. {$remaining} attempt" . ($remaining > 1 ? 's' : '') . " remaining.";
            }

            // Instead of redirecting back, show the verification form again with the error
            return Redirect::route('public.hearing.registration.verify', $hearing)
                ->with('error', $error);
        }

        // OTP is valid: create the registration
        $registrationData = Session::get('public_registration_data');

        $registration = HearingRegistration::create([
            'hearing_id' => $registrationData['hearing_id'],
            'stakeholder_id' => $registrationData['stakeholder_id'],
            'participant_name' => $registrationData['participant_name'],
            'participant_email' => $registrationData['participant_email'],
            'participant_phone' => $registrationData['participant_phone'],
            'organization' => $registrationData['organization'],
            'participant_type' => $registrationData['participant_type'],
            'registration_status' => 'pending',
            'registered_at' => now(),
            'approved_at' => null,
            'notes' => $registrationData['notes'],
        ]);

        // Store the registration ID for public participant to use in attendance
        Session::put('public_registration_hearing_registration_id', $registration->id);

        $registrationIds = Session::get('attendance_hearing_registration_ids', []);
        if (!is_array($registrationIds)) {
            $registrationIds = [];
        }

        $registrationIds = array_values(array_unique(array_filter(
            $registrationIds,
            static fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id))
        )));
        $registrationIds[] = $registration->id;
        Session::put(
            'attendance_hearing_registration_ids',
            array_values(array_unique($registrationIds))
        );

        // Clear session data
        Session::forget(['public_registration_data', 'otp_hash', 'otp_expires_at', 'otp_attempts']);

        return Redirect::route('public.hearing.registration.create', $hearing)
            ->with('success', 'Your registration has been submitted and is pending approval.');
    }

    /**
     * Approve the specified registration.
     *
     * @param\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function approve(Request $request, $id)
    {
        $registration = HearingRegistration::findOrFail($id);

        if ($registration->registration_status !== 'pending') {
            return Redirect::route('hearing-registrations.show', $registration)
                ->with('error', 'Only pending registrations can be approved.');
        }

        $registration->update([
            'registration_status' => 'approved',
            'approved_at' => now(),
        ]);

        if ($request->integer('return_to_hearing') === (int) $registration->hearing_id) {
            return Redirect::route('hearings.show', $registration->hearing_id)
                ->with('success', 'Registration approved successfully.');
        }

        return Redirect::route('hearing-registrations.show', $registration)
            ->with('success', 'Registration approved successfully.');
    }

    /**
     * Reject the specified registration.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reject(Request $request, $id)
    {
        $registration = HearingRegistration::findOrFail($id);

        if ($registration->registration_status !== 'pending') {
            return Redirect::route('hearing-registrations.show', $registration)
                ->with('error', 'Only pending registrations can be rejected.');
        }

        $registration->update([
            'registration_status' => 'rejected',
        ]);

        if ($request->integer('return_to_hearing') === (int) $registration->hearing_id) {
            return Redirect::route('hearings.show', $registration->hearing_id)
                ->with('success', 'Registration rejected successfully.');
        }

        return Redirect::route('hearing-registrations.show', $registration)
            ->with('success', 'Registration rejected successfully.');
    }

    /**
     * Cancel the specified registration.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cancel(Request $request, $id)
    {
        $registration = HearingRegistration::findOrFail($id);

        if (!in_array($registration->registration_status, ['pending', 'approved'], true)) {
            return Redirect::route('hearing-registrations.show', $registration)
                ->with('error', 'Only pending or approved registrations can be cancelled.');
        }

        $registration->update([
            'registration_status' => 'cancelled',
        ]);

        if ($request->integer('return_to_hearing') === (int) $registration->hearing_id) {
            return Redirect::route('hearings.show', $registration->hearing_id)
                ->with('success', 'Registration cancelled successfully.');
        }

        return Redirect::route('hearing-registrations.show', $registration)
            ->with('success', 'Registration cancelled successfully.');
    }
}