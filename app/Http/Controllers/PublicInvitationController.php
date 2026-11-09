<?php

namespace App\Http\Controllers;

use App\Models\HearingInvitation;
use App\Models\HearingRegistration;
use App\Services\BrevoService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;

class PublicInvitationController extends Controller
{
    /**
     * Show the OTP verification form for a valid invitation token.
     *
     * @param  string  $token
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show($token, OtpService $otpService)
    {
        // Find invitation by matching the hashed token
        $invitation = HearingInvitation::where('token_hash', '!=', null)
            ->get()
            ->first(function ($item) use ($token) {
                return Hash::check($token, $item->token_hash);
            });

        // If no invitation found or invalid state
        if (!$invitation) {
            return view('public-invitations.error', [
                'message' => 'Invalid or expired invitation link.'
            ]);
        }

        // Check invitation status and expiration
        if ($invitation->invitation_status === 'accepted' && $invitation->used_at !== null) {
            return view('public-invitations.accepted');
        }

        if (
            $invitation->invitation_status !== 'pending' ||
            !$invitation->token_expires_at ||
            $invitation->token_expires_at->isPast() ||
            $invitation->used_at !== null
        ) {
            return view('public-invitations.error', [
                'message' => 'This invitation is no longer valid.'
            ]);
        }

        $otpRequested = $invitation->otp_hash !== null;
        $otpExpiresAt = $invitation->otp_expires_at;
        $resendAvailableAt = $otpExpiresAt
            ? $otpExpiresAt->copy()
                ->subMinutes($otpService->lifetimeMinutes())
                ->addMinutes($otpService->resendCooldownMinutes())
            : null;

        return view('public-invitations.verify', [
            'token' => $token,
            'hearingTitle' => $invitation->hearing->title,
            'hearingLegislativeMatter' => $invitation->hearing->legislative_matter,
            'hearingDate' => $invitation->hearing->hearing_date,
            'hearingStartTime' => $invitation->hearing->start_time,
            'hearingEndTime' => $invitation->hearing->end_time,
            'hearingVenue' => $invitation->hearing->venue,
            'stakeholderName' => $invitation->stakeholder->name ?? 'Stakeholder',
            'tokenExpiresAt' => $invitation->token_expires_at,
            'otpRequested' => $otpRequested,
            'otpExpiresAt' => $otpExpiresAt,
            'resendAvailableAt' => $resendAvailableAt,
        ]);
    }

    /**
     * Send a verification code to the invited stakeholder.
     */
    public function requestOtp($token, BrevoService $brevoService, OtpService $otpService)
    {
        $invitation = $this->findInvitation($token);

        if (!$invitation) {
            return view('public-invitations.error', [
                'message' => 'Invalid or expired invitation link.',
            ]);
        }

        if (
            $invitation->invitation_status !== 'pending' ||
            !$invitation->token_expires_at ||
            $invitation->token_expires_at->isPast() ||
            $invitation->used_at !== null
        ) {
            return view('public-invitations.error', [
                'message' => 'This invitation is no longer valid.',
            ]);
        }

        $resendAvailableAt = $invitation->otp_expires_at
            ? $invitation->otp_expires_at->copy()
                ->subMinutes($otpService->lifetimeMinutes())
                ->addMinutes($otpService->resendCooldownMinutes())
            : null;

        if ($resendAvailableAt && now()->lt($resendAvailableAt)) {
            $remainingSeconds = (int) now()->diffInSeconds($resendAvailableAt);
            $remainingMinutes = intdiv($remainingSeconds, 60);
            $remainingSeconds %= 60;

            return Redirect::route('public.invitation.show', $token)
                ->with(
                    'error',
                    "Please wait {$remainingMinutes} minute(s) and {$remainingSeconds} second(s) before requesting another OTP."
                );
        }

        $stakeholder = $invitation->stakeholder;

        if (!$stakeholder || !$stakeholder->email) {
            return Redirect::route('public.invitation.show', $token)
                ->with('error', 'A valid email address could not be found for this stakeholder.');
        }

        $otp = $otpService->generate();
        $invitation->otp_hash = $otp['otpHash'];
        $invitation->otp_expires_at = $otp['expiresAt'];
        $invitation->otp_attempts = 0;
        $invitation->save();

        try {
            $brevoService->sendTemplate(
                (int) config('services.brevo.templates.invitation_otp'),
                $stakeholder->email,
                [
                    'stakeholderName' => $stakeholder->name,
                    'otp' => $otp['rawOtp'],
                    'otpExpiresIn' => $otpService->lifetimeMinutes() . ' minutes',
                ],
                $stakeholder->name
            );
        } catch (\Throwable $e) {
            report($e);
            $invitation->otp_hash = null;
            $invitation->otp_expires_at = null;
            $invitation->otp_attempts = 0;
            $invitation->save();

            return Redirect::route('public.invitation.show', $token)
                ->with('error', 'The verification email could not be sent. Please try again.');
        }

        return Redirect::route('public.invitation.show', $token)
            ->with('success', 'A verification code has been sent to your registered email address.');
    }

    /**
     * Verify the submitted OTP for an invitation.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $token
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verifyOtp(Request $request, $token, OtpService $otpService)
    {
        // Validate OTP input
        $request->validate([
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ]);

        $invitation = $this->findInvitation($token);

        // If no invitation found or invalid state
        if (!$invitation) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'Invalid invitation link.');
        }

        // Check invitation status and token expiration
        if (
            $invitation->invitation_status !== 'pending' ||
            !$invitation->token_expires_at ||
            $invitation->token_expires_at->isPast() ||
            $invitation->used_at !== null
        ) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'This invitation is no longer valid.');
        }

        // Check OTP existence and expiration
        if (
            !$invitation->otp_hash ||
            !$invitation->otp_expires_at ||
            $invitation->otp_expires_at->isPast()
        ) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'OTP has expired or not been generated.');
        }

        // Check OTP attempts
        if ($invitation->otp_attempts >= $otpService->maxAttempts()) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'Maximum OTP attempts exceeded. Please request a new invitation.');
        }

        // Verify OTP using hash check
        if (!Hash::check($request->input('otp'), $invitation->otp_hash)) {
            // Increment attempts and save
            $invitation->increment('otp_attempts');

            // Determine error message based on remaining attempts
            $remaining = $otpService->maxAttempts() - $invitation->otp_attempts;
            if ($remaining <= 0) {
                $error = 'Invalid OTP. Maximum attempts exceeded.';
            } else {
                $error = "Invalid OTP. {$remaining} attempt" . ($remaining > 1 ? 's' : '') . " remaining.";
            }

            return Redirect::back()
                ->withInput()
                ->with('error', $error);
        }

        // OTP is valid: store verification state in session
        Session::put('verified_invitation_id', $invitation->id);

        // Redirect to acceptance page (to be implemented)
        return Redirect::route('public.invitation.accept', $token)
            ->with('success', 'OTP verified successfully.');
    }

    /**
     * Show the acceptance form for a verified invitation.
     *
     * @param  string  $token
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function acceptForm($token)
    {
        // Find invitation by matching the hashed token
        $invitation = HearingInvitation::where('token_hash', '!=', null)
            ->get()
            ->first(function ($item) use ($token) {
                return Hash::check($token, $item->token_hash);
            });

        // If no invitation found or invalid state
        if (!$invitation) {
            return view('public-invitations.error', [
                'message' => 'Invalid or expired invitation link.'
            ]);
        }

        if ($invitation->invitation_status === 'accepted' && $invitation->used_at !== null) {
            return view('public-invitations.accepted');
        }

        // Check invitation status and expiration
        if (
            $invitation->invitation_status !== 'pending' ||
            !$invitation->token_expires_at ||
            $invitation->token_expires_at->isPast() ||
            $invitation->used_at !== null
        ) {
            return view('public-invitations.error', [
                'message' => 'This invitation is no longer valid.'
            ]);
        }

        // Check if OTP verification session exists and matches
        $verifiedInvitationId = Session::get('verified_invitation_id');
        if (!$verifiedInvitationId || (int) $verifiedInvitationId !== (int) $invitation->id) {
            return view('public-invitations.error', [
                'message' => 'Please verify the OTP before accepting the invitation.'
            ]);
        }

        // Show acceptance form
        return view('public-invitations.accept', [
            'invitation' => $invitation,
            'token' => $token,
            'hearingTitle' => $invitation->hearing->title,
            'hearingLegislativeMatter' => $invitation->hearing->legislative_matter,
            'hearingDate' => $invitation->hearing->hearing_date,
            'hearingStartTime' => $invitation->hearing->start_time,
            'hearingEndTime' => $invitation->hearing->end_time,
            'hearingVenue' => $invitation->hearing->venue,
            'stakeholderName' => $invitation->stakeholder->name,
            'stakeholderOrganization' => $invitation->stakeholder->organization,
            'tokenExpiresAt' => $invitation->token_expires_at,
        ]);
    }

    /**
     * Handle the acceptance of an invitation.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $token
     * @return \Illuminate\Http\RedirectResponse
     */
    public function accept(Request $request, $token)
    {
        $invitation = HearingInvitation::where('token_hash', '!=', null)
            ->get()
            ->first(function ($item) use ($token) {
                return Hash::check($token, $item->token_hash);
            });

        if (!$invitation) {
            return Redirect::back()->withInput()->with('error', 'Invalid or expired invitation link.');
        }

        if (
            $invitation->invitation_status !== 'pending' ||
            !$invitation->token_expires_at ||
            $invitation->token_expires_at->isPast() ||
            $invitation->used_at !== null
        ) {
            return Redirect::back()->withInput()->with('error', 'This invitation is no longer valid.');
        }

        $verifiedInvitationId = Session::get('verified_invitation_id');
        if (!$verifiedInvitationId || (int) $verifiedInvitationId !== (int) $invitation->id) {
            return Redirect::back()->withInput()->with('error', 'Please verify the OTP before accepting the invitation.');
        }

        $validated = $request->validate([
            'confirmed_name'         => ['required', 'string', 'max:150'],
            'confirmed_organization' => ['nullable', 'string', 'max:150'],
            'confirmed_contact'      => ['nullable', 'string', 'max:50'],
        ]);

        $existingRegistration = HearingRegistration::where('hearing_id', $invitation->hearing_id)
            ->where('stakeholder_id', $invitation->stakeholder_id)
            ->where('registration_status', 'approved')
            ->first();

        if ($existingRegistration) {
            $invitation->update([
                'invitation_status'      => 'accepted',
                'accepted_at'            => now(),
                'confirmed_name'         => $validated['confirmed_name'],
                'confirmed_organization' => $validated['confirmed_organization'] ?? null,
                'confirmed_contact'      => $validated['confirmed_contact'] ?? null,
                'confirmed_at'           => now(),
                'used_at'                => now(),
            ]);
            $this->rememberAttendanceRegistration($existingRegistration->id);
            Session::forget('verified_invitation_id');
            return Redirect::route('public.invitation.accept', $token)
                ->with('success', 'Invitation already accepted. Thank you for confirming your details!');
        }

        $registration = HearingRegistration::create([
            'hearing_id'          => $invitation->hearing_id,
            'stakeholder_id'      => $invitation->stakeholder_id,
            'participant_name'    => $validated['confirmed_name'],
            'participant_email'   => $invitation->stakeholder->email,
            'participant_phone'   => $validated['confirmed_contact'] ?? $invitation->stakeholder->phone,
            'organization'        => $validated['confirmed_organization'] ?? $invitation->stakeholder->organization,
            'participant_type'    => 'stakeholder',
            'registration_status' => 'approved',
            'registered_at'       => now(),
            'approved_at'         => now(),
            'notes'               => 'Invited and confirmed via stakeholder invitation system.',
        ]);

        $this->rememberAttendanceRegistration($registration->id);

        $invitation->update([
            'invitation_status'      => 'accepted',
            'accepted_at'            => now(),
            'confirmed_name'         => $validated['confirmed_name'],
            'confirmed_organization' => $validated['confirmed_organization'] ?? null,
            'confirmed_contact'      => $validated['confirmed_contact'] ?? null,
            'confirmed_at'           => now(),
            'used_at'                => now(),
        ]);

        Session::forget('verified_invitation_id');

        return Redirect::route('public.invitation.accept', $token)
            ->with('success', 'Invitation accepted and details confirmed. You are now registered for this hearing.');
    });

        // If no invitation found or invalid state
        if (!$invitation) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'Invalid or expired invitation link.');
        }

        // Check invitation status and expiration
        if (
            $invitation->invitation_status !== 'pending' ||
            !$invitation->token_expires_at ||
            $invitation->token_expires_at->isPast() ||
            $invitation->used_at !== null
        ) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'This invitation is no longer valid.');
        }

        // Check if OTP verification session exists and matches
        $verifiedInvitationId = Session::get('verified_invitation_id');
        if (!$verifiedInvitationId || (int) $verifiedInvitationId !== (int) $invitation->id) {
            return Redirect::back()
                ->withInput()
                ->with('error', 'Please verify the OTP before accepting the invitation.');
        }

        // Prevent duplicate registration for this stakeholder and hearing
        $existingRegistration = HearingRegistration::where('hearing_id', $invitation->hearing_id)
            ->where('stakeholder_id', $invitation->stakeholder_id)
            ->where('registration_status', 'approved')
            ->first();

        if ($existingRegistration) {
            // If already approved, we can still accept (but it's already accepted)
            // We'll update the invitation to accepted and used, and clear session
            $invitation->update([
                'invitation_status' => 'accepted',
                'accepted_at'       => now(),
                'used_at'           => now(),
            ]);

            $this->rememberAttendanceRegistration($existingRegistration->id);
            Session::forget('verified_invitation_id');

            return Redirect::route('public.invitation.accept', $token)
                ->with('success', 'Invitation already accepted. Thank you!');
        }

        // Create the hearing registration
        $registration = HearingRegistration::create([
            'hearing_id'          => $invitation->hearing_id,
            'stakeholder_id'      => $invitation->stakeholder_id,
            'participant_name'    => $invitation->stakeholder->name,
            'participant_email'   => $invitation->stakeholder->email,
            'participant_phone'   => $invitation->stakeholder->phone,
            'organization'        => $invitation->stakeholder->organization,
            'participant_type'    => 'stakeholder', // or we can use the stakeholder's type? The field is participant_type, and we set to 'stakeholder' as per the schema? Let's check the schema: participant_type is a string. We'll set to 'stakeholder' to indicate it's a stakeholder (not public).
            'registration_status' => 'approved',
            'registered_at'       => now(),
            'approved_at'         => now(),
            'notes'               => 'Invited via stakeholder invitation system.',
        ]);

        $this->rememberAttendanceRegistration($registration->id);

        // Update invitation to accepted and used
        $invitation->update([
            'invitation_status' => 'accepted',
            'accepted_at'       => now(),
            'used_at'           => now(),
        ]);

        // Clear verification session
        Session::forget('verified_invitation_id');

        // Redirect to a success page (we can use the same accept route with a success message, or to a dedicated page)
// For now, we redirect to the accept form with a success message (but we are using POST, so we redirect to GET)
        return Redirect::route('public.invitation.accept', $token)
            ->with('success', 'Invitation accepted successfully.');
    }

    private function rememberAttendanceRegistration(int $registrationId): void
    {
        $registrationIds = Session::get('attendance_hearing_registration_ids', []);
        if (!is_array($registrationIds)) {
            $registrationIds = [];
        }

        $registrationIds = array_filter(
            $registrationIds,
            static fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id))
        );
        $registrationIds[] = $registrationId;

        Session::put(
            'attendance_hearing_registration_ids',
            array_values(array_unique($registrationIds))
        );
    }

    private function findInvitation(string $token): ?HearingInvitation
    {
        return HearingInvitation::whereNotNull('token_hash')
            ->get()
            ->first(fn (HearingInvitation $invitation) => Hash::check($token, $invitation->token_hash));
    }
}