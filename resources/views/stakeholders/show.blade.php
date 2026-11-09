@extends('layouts.public-feedback')

@section('title', 'Stakeholder Details')

@section('content')
    @include('stakeholders.partials.registration-styles')

    @php
        $canManage = auth()->check() && in_array(auth()->user()->role?->name, ['super_admin', 'legislative_officer'], true);
    @endphp

    <div class="sr-page">
        <section class="pf-page-heading">
            <div>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 02 / STAKEHOLDER DETAILS</span>
                <h1>{{ $stakeholder->name }}</h1>
                <p>View the registered stakeholder profile and invitation history.</p>
            </div>
            <div class="sr-heading-actions">
                <a href="{{ route('stakeholders.index') }}" class="pf-action">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Stakeholders
                </a>
            </div>
        </section>

        @if(session('success'))
            <div class="pf-alert pf-alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="pf-alert pf-alert-error" role="alert">{{ session('error') }}</div>
        @endif

        <div class="sr-detail-grid">
            <section class="sr-detail-card">
                <div class="sr-card-header">
                    <div>
                        <span class="sr-kicker">STAKEHOLDER INFORMATION</span>
                        <div class="sr-card-title">Registered Profile</div>
                    </div>
                    <span class="sr-status {{ $stakeholder->status === 'active' ? 'sr-active' : 'sr-inactive' }}">
                        {{ ucfirst($stakeholder->status) }}
                    </span>
                </div>

                <div class="sr-info-grid">
                    <div class="sr-info-item">
                        <div class="sr-info-label">Stakeholder Type</div>
                        <div class="sr-info-value">{{ $stakeholder->stakeholder_type ?: 'Not provided' }}</div>
                    </div>
                    <div class="sr-info-item">
                        <div class="sr-info-label">Organization</div>
                        <div class="sr-info-value">{{ $stakeholder->organization ?: 'Not provided' }}</div>
                    </div>
                    <div class="sr-info-item">
                        <div class="sr-info-label">Email</div>
                        <div class="sr-info-value">{{ $stakeholder->email ?: 'Not provided' }}</div>
                    </div>
                    <div class="sr-info-item">
                        <div class="sr-info-label">Phone</div>
                        <div class="sr-info-value">{{ $stakeholder->phone ?: 'Not provided' }}</div>
                    </div>
                    <div class="sr-info-item sr-info-wide">
                        <div class="sr-info-label">Address</div>
                        <div class="sr-info-value">{{ $stakeholder->address ?: 'Not provided' }}</div>
                    </div>
                    <div class="sr-info-item sr-info-wide">
                        <div class="sr-info-label">Notes</div>
                        <div class="sr-info-value">{{ $stakeholder->notes ?: 'No notes recorded.' }}</div>
                    </div>
                    <div class="sr-info-item">
                        <div class="sr-info-label">Created</div>
                        <div class="sr-info-value">{{ $stakeholder->created_at?->format('M d, Y H:i') ?? 'Not recorded' }}</div>
                    </div>
                    <div class="sr-info-item">
                        <div class="sr-info-label">Last Updated</div>
                        <div class="sr-info-value">{{ $stakeholder->updated_at?->format('M d, Y H:i') ?? 'Not recorded' }}</div>
                    </div>
                </div>
            </section>

            <aside class="sr-detail-card">
                <div class="sr-side-card">
                    <span class="sr-kicker">INVITATION STATUS</span>
                    <div class="sr-side-title">Stakeholder readiness</div>
                    <div class="sr-side-copy">
                        @if($stakeholder->status === 'active' && $stakeholder->email)
                            This stakeholder is active and has a registered email address. They can receive hearing invitations.
                        @elseif($stakeholder->status !== 'active')
                            This stakeholder is inactive and cannot currently be invited to hearings.
                        @else
                            Add an email address before sending a hearing invitation.
                        @endif
                    </div>
                    @if($canManage)
                        <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="pf-action pf-action-primary mt-3">
                            <i class="fa-solid fa-pen"></i>
                            Edit Stakeholder
                        </a>
                    @endif
                </div>
            </aside>
        </div>

        <section class="sr-card mt-3">
            <div class="sr-card-header">
                <div>
                    <span class="sr-kicker">INVITATION HISTORY</span>
                    <div class="sr-card-title">Hearing Invitations</div>
                </div>
                <span class="sr-record-count">{{ $stakeholder->invitations->count() }} {{ $stakeholder->invitations->count() === 1 ? 'record' : 'records' }}</span>
            </div>

            @if($stakeholder->invitations->isEmpty())
                <div class="sr-empty">
                    <div class="sr-empty-icon"><i class="fa-regular fa-paper-plane"></i></div>
                    <div class="fw-semibold">No invitations have been recorded for this stakeholder.</div>
                </div>
            @else
                <div class="sr-table-wrap">
                    <table class="sr-history-table">
                        <thead>
                            <tr>
                                <th>Hearing</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stakeholder->invitations as $invitation)
                                @php
                                    $invitationStatusClass = match ($invitation->invitation_status) {
                                        'pending' => 'sr-status sr-inactive',
                                        'accepted' => 'sr-status sr-active',
                                        'expired' => 'sr-status sr-inactive',
                                        'cancelled' => 'sr-status sr-inactive',
                                        default => 'sr-status sr-inactive',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="sr-primary">{{ $invitation->hearing->title }}</div>
                                        <div class="sr-secondary">{{ $invitation->hearing->legislative_matter }}</div>
                                    </td>
                                    <td>{{ $invitation->hearing->hearing_date?->format('M d, Y') ?? $invitation->hearing->hearing_date }}</td>
                                    <td><span class="{{ $invitationStatusClass }}">{{ ucfirst($invitation->invitation_status) }}</span></td>
                                    <td>{{ $invitation->created_at?->format('M d, Y H:i') ?? '—' }}</td>
                                    <td>
                                        @if($canManage)
                                            <a href="{{ route('hearing-invitations.show', $invitation) }}" class="pf-action pf-action-small">View</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
