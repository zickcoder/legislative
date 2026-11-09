@extends('layouts.app')

@section('title', 'Stakeholder Invitation Details - Legislative Management System')

@section('content')
@include('hearing-invitations.partials.invitation-styles')

<div class="container-fluid px-4 py-4 si-shell">
    @if (session('error'))
        <div class="si-alert si-alert-danger">
            <i class="fas fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (session('success'))
        <div class="si-alert si-alert-success">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="si-heading-row">
        <div>
            <div class="si-eyebrow"><span class="si-eyebrow-dot"></span> MODULE 02 / INVITATION DETAILS</div>
            <h1 class="si-page-title">Stakeholder Invitation</h1>
            <p class="si-page-subtitle">Review the invitation sent to this stakeholder for the selected hearing.</p>
        </div>
        <div class="si-status-badge si-status-{{ $invitation->invitation_status }}">
            <span class="si-status-dot"></span>{{ ucfirst($invitation->invitation_status) }}
        </div>
    </div>

    <div class="si-action-row">
        <a href="{{ route('stakeholders.show', $invitation->stakeholder_id) }}" class="si-btn si-btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Stakeholder
        </a>
        <a href="{{ route('hearings.show', $invitation->hearing_id) }}" class="si-btn si-btn-secondary">
            <i class="fas fa-calendar-days"></i> View Hearing
        </a>
        @auth
            @if (in_array(auth()->user()->role?->name, ['super_admin', 'legislative_officer']) && $invitation->isPending())
                <form action="{{ route('hearing-invitations.destroy', $invitation) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this invitation? This action cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="si-btn si-btn-danger">
                        <i class="fas fa-ban"></i> Cancel Invitation
                    </button>
                </form>
            @endif
        @endauth
    </div>

    <div class="si-grid si-grid-top">
        <section class="si-card">
            <div class="si-card-header">
                <div>
                    <div class="si-card-kicker">INVITATION</div>
                    <h2 class="si-card-title">Invitation Summary</h2>
                </div>
            </div>
            <div class="si-card-body si-info-grid">
                <div class="si-info-item">
                    <span>Invitation ID</span>
                    <strong>#{{ str_pad((string) $invitation->id, 4, '0', STR_PAD_LEFT) }}</strong>
                </div>
                <div class="si-info-item">
                    <span>Status</span>
                    <strong>{{ ucfirst($invitation->invitation_status) }}</strong>
                </div>
                <div class="si-info-item">
                    <span>Created Date</span>
                    <strong>{{ $invitation->created_at?->format('M d, Y H:i') ?? 'Not recorded' }}</strong>
                </div>
                <div class="si-info-item">
                    <span>Token Expires At</span>
                    <strong>{{ $invitation->token_expires_at?->format('M d, Y H:i') ?? 'Not set' }}</strong>
                </div>
                <div class="si-info-item">
                    <span>Accepted At</span>
                    <strong>{{ $invitation->accepted_at?->format('M d, Y H:i') ?? 'Not accepted' }}</strong>
                </div>
                <div class="si-info-item">
                    <span>Used At</span>
                    <strong>{{ $invitation->used_at?->format('M d, Y H:i') ?? 'Not used' }}</strong>
                </div>
            </div>
        </section>

        <section class="si-card">
            <div class="si-card-header">
                <div>
                    <div class="si-card-kicker">STAKEHOLDER</div>
                    <h2 class="si-card-title">Recipient</h2>
                </div>
            </div>
            <div class="si-card-body">
                <div class="si-recipient-name">{{ $invitation->stakeholder->name }}</div>
                <div class="si-recipient-type">{{ $invitation->stakeholder->stakeholder_type }}</div>
                <div class="si-recipient-list">
                    <div><i class="fas fa-building"></i><span>{{ $invitation->stakeholder->organization ?: 'No organization provided' }}</span></div>
                    <div><i class="fas fa-envelope"></i><span>{{ $invitation->stakeholder->email ?: 'No email provided' }}</span></div>
                    <div><i class="fas fa-phone"></i><span>{{ $invitation->stakeholder->phone ?: 'No phone provided' }}</span></div>
                </div>
            </div>
        </section>
    </div>

    <section class="si-card si-card-wide">
        <div class="si-card-header">
            <div>
                <div class="si-card-kicker">HEARING</div>
                <h2 class="si-card-title">Hearing Details</h2>
            </div>
        </div>
        <div class="si-card-body si-hearing-grid">
            <div class="si-hearing-main">
                <h3>{{ $invitation->hearing->title }}</h3>
                <p>{{ $invitation->hearing->legislative_matter }}</p>
            </div>
            <div class="si-info-item">
                <span>Date</span>
                <strong>{{ optional($invitation->hearing->hearing_date)->format('M d, Y') ?? $invitation->hearing->hearing_date }}</strong>
            </div>
            <div class="si-info-item">
                <span>Time</span>
                <strong>{{ $invitation->hearing->start_time }} – {{ $invitation->hearing->end_time }}</strong>
            </div>
            <div class="si-info-item">
                <span>Venue</span>
                <strong>{{ $invitation->hearing->venue }}</strong>
            </div>
        </div>
    </section>

    <section class="si-card si-card-wide">
        <div class="si-card-header">
            <div>
                <div class="si-card-kicker">INVITATION STATUS</div>
                <h2 class="si-card-title">What happens next</h2>
            </div>
        </div>
        <div class="si-card-body">
            @if ($invitation->isPending())
                <div class="si-state-box si-state-pending">
                    <i class="fas fa-paper-plane"></i>
                    <div>
                        <strong>Invitation is pending.</strong>
                        <p>The stakeholder must open the invitation link, verify their identity using the OTP sent to their registered email, and accept the invitation.</p>
                    </div>
                </div>
            @elseif ($invitation->isAccepted())
                <div class="si-state-box si-state-accepted">
                    <i class="fas fa-circle-check"></i>
                    <div>
                        <strong>Invitation accepted.</strong>
                        <p>The stakeholder has accepted the invitation and a hearing registration has been created.</p>
                    </div>
                </div>
            @elseif ($invitation->isExpired())
                <div class="si-state-box si-state-expired">
                    <i class="fas fa-clock"></i>
                    <div>
                        <strong>Invitation expired.</strong>
                        <p>The invitation link is no longer valid.</p>
                    </div>
                </div>
            @elseif ($invitation->isCancelled())
                <div class="si-state-box si-state-cancelled">
                    <i class="fas fa-ban"></i>
                    <div>
                        <strong>Invitation cancelled.</strong>
                        <p>This invitation was cancelled by an administrator and can no longer be used.</p>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if (app()->environment('local') && session('invitation_token'))
        <section class="si-card si-card-wide si-dev-card">
            <div class="si-card-header">
                <div>
                    <div class="si-card-kicker">LOCAL DEVELOPMENT</div>
                    <h2 class="si-card-title">Invitation Link</h2>
                </div>
            </div>
            <div class="si-card-body">
                <p class="si-dev-note">Shown only during local development for testing. The OTP is generated later when the stakeholder requests verification.</p>
                @if (session('invitation_url'))
                    <label class="si-field-label">Invitation URL</label>
                    <div class="si-copy-row">
                        <input type="text" class="si-copy-input" value="{{ session('invitation_url') }}" readonly id="invitationUrl">
                        <button type="button" class="si-btn si-btn-secondary" onclick="copyInvitationValue('invitationUrl', this)"><i class="fas fa-copy"></i> Copy</button>
                    </div>
                @endif
                <label class="si-field-label">Raw Token</label>
                <div class="si-copy-row">
                    <input type="text" class="si-copy-input" value="{{ session('invitation_token') }}" readonly id="invitationToken">
                    <button type="button" class="si-btn si-btn-secondary" onclick="copyInvitationValue('invitationToken', this)"><i class="fas fa-copy"></i> Copy</button>
                </div>
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
function copyInvitationValue(id, button) {
    const input = document.getElementById(id);
    if (!input) return;

    navigator.clipboard.writeText(input.value).then(() => {
        const original = button.innerHTML;
        button.innerHTML = '<i class="fas fa-check"></i> Copied';
        setTimeout(() => button.innerHTML = original, 1400);
    }).catch(() => {
        input.select();
        document.execCommand('copy');
    });
}
</script>
@endpush
