<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use App\Models\Stakeholder;
use App\Models\HearingInvitation;
use App\Services\BrevoService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class HearingInvitationController extends Controller
{
    /**
     * Store a newly created invitation.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Hearing  $hearing
     * @param  \App\Models\Stakeholder  $stakeholder
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(
        Request $request,
        Hearing $hearing,
        Stakeholder $stakeholder,
        BrevoService $brevoService
    )
    {
        // Verify stakeholder is active (business rule)
        if ($stakeholder->status !== 'active') {
            return Redirect::back()
                ->with('error', 'Selected stakeholder is not active.');
        }

        // Check hearing eligibility
        if ($hearing->status === 'cancelled' || $hearing->status === 'completed') {
            return Redirect::back()
                ->with('error', 'Hearing is not eligible for invitations.');
        }

        // Prevent duplicate pending invitation
        $existingInvitation = HearingInvitation::where('hearing_id', $hearing->id)
            ->where('stakeholder_id', $stakeholder->id)
            ->where('invitation_status', 'pending')
            ->first();

        if ($existingInvitation) {
            return Redirect::back()
                ->with('error', 'A pending invitation already exists for this hearing and stakeholder.');
        }

        // Generate cryptographically secure token (60 chars)
        $rawToken = Str::random(60);
        $tokenHash = Hash::make($rawToken);

        // Set expiration times
        $tokenExpiresAt = now()->addHours(
            (int) config('otp.invitation_lifetime_hours', 48)
        );

        // Create invitation
        $invitation = HearingInvitation::create([
            'hearing_id'          => $hearing->id,
            'stakeholder_id'      => $stakeholder->id,
            'token_hash'          => $tokenHash,
            'token_expires_at'    => $tokenExpiresAt,
            'otp_hash'            => null,
            'otp_expires_at'      => null,
            'otp_attempts'        => 0,
            'invitation_status'   => 'pending',
            'accepted_at'         => null,
            'used_at'             => null,
            'created_by'          => auth()->id(),
        ]);

        $invitationUrl = route('public.invitation.show', ['token' => $rawToken]);

        try {
            $brevoService->sendTemplate(
                (int) config('services.brevo.templates.hearing_invitation'),
                $stakeholder->email,
                [
                    'stakeholderName' => $stakeholder->name,
                    'hearingTitle' => $hearing->title,
                    'hearingMatter' => $hearing->legislative_matter,
                    'hearingDate' => $hearing->hearing_date,
                    'hearingStartTime' => $hearing->start_time,
                    'hearingEndTime' => $hearing->end_time,
                    'hearingVenue' => $hearing->venue,
                    'invitationUrl' => $invitationUrl,
                ],
                $stakeholder->name
            );
        } catch (\Throwable $e) {
            report($e);
            $invitation->delete();

            return Redirect::back()
                ->with(
                    'error',
                    'The invitation could not be sent because the invitation email failed.'
                );
        }

        // For local development: flash the raw token for troubleshooting.
        if (app()->environment('local')) {
            $userRole = auth()->user()->role?->name;
            if (in_array($userRole, ['super_admin', 'legislative_officer'])) {
                return Redirect::route('hearing-invitations.show', $invitation)
                    ->with('invitation_token', $rawToken)
                    ->with('invitation_url', $invitationUrl);
            }
        }

        return Redirect::route('hearing-invitations.show', $invitation)
            ->with('success', 'Invitation created successfully.');
    }

    /**
     * Display the specified invitation.
     *
     * @param  \App\Models\HearingInvitation  $invitation
     * @return \Illuminate\View\View
     */
    public function show(HearingInvitation $invitation)
    {
        return view('hearing-invitations.show', compact('invitation'));
    }

    /**
     * Cancel the specified invitation.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\HearingInvitation  $invitation
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, HearingInvitation $invitation)
    {
        // Only allow cancellation of pending invitations
        if ($invitation->invitation_status !== 'pending') {
            return Redirect::back()
                ->with('error', 'Only pending invitations can be cancelled.');
        }

        $invitation->update([
            'invitation_status' => 'cancelled',
        ]);

        return Redirect::route('hearings.show', $invitation->hearing->id)
            ->with('success', 'Invitation cancelled successfully.');
    }
}