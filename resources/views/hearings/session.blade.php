@extends('layouts.public-feedback')

@section('title', 'Hearing Session Folder — ' . $hearing->title)

@section('content')
@include('hearings.partials.scheduling-styles')

<style>
    .sf-page { }
    .sf-tabs { display: flex; gap: 0; border-bottom: 2px solid #e3e8ef; margin-bottom: 24px; }
    .sf-tab { padding: 10px 22px; font-size: 13px; font-weight: 700; color: #738196; cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px; transition: color .15s, border-color .15s; text-decoration: none; }
    .sf-tab.active, .sf-tab:hover { color: #0a1f3d; border-bottom-color: #0a1f3d; }
    .sf-section { display: none; }
    .sf-section.active { display: block; }
    .sf-stat-row { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 20px; }
    .sf-stat { background: #fff; border: 1px solid #e3e8ef; border-radius: 12px; padding: 14px 20px; min-width: 140px; box-shadow: 0 4px 12px rgba(10,31,61,.04); }
    .sf-stat-label { font-size: 10px; font-weight: 800; letter-spacing: .08em; color: #738196; text-transform: uppercase; }
    .sf-stat-value { font-size: 26px; font-weight: 800; color: #0a1f3d; font-family: 'IBM Plex Mono', monospace; margin-top: 4px; }
    .sf-confirmed-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; background: #eef7f1; color: #2e6b4e; }
    .sf-pending-badge { background: #fbf6e6; color: #8a6d1e; }
</style>

<div class="sf-page hs-page">
    <section class="pf-page-heading">
        <div>
            <a href="{{ route('hearings.show', $hearing) }}" class="pf-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Hearing</span>
            </a>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 01 / SESSION FOLDER</span>
            <h1>{{ $hearing->title }}</h1>
            <p>{{ $hearing->legislative_matter }}</p>
        </div>
        <div class="pf-heading-meta">
            <span class="pf-heading-meta-label">DATE</span>
            <strong>{{ $hearing->hearing_date?->format('M d, Y') }}</strong>
        </div>
    </section>

    {{-- Summary Stats --}}
    <div class="sf-stat-row">
        <div class="sf-stat">
            <div class="sf-stat-label">Confirmed Invitees</div>
            <div class="sf-stat-value">{{ $confirmedInvitations->count() }}</div>
        </div>
        <div class="sf-stat">
            <div class="sf-stat-label">Pending Invitees</div>
            <div class="sf-stat-value">{{ $pendingInvitations->count() }}</div>
        </div>
        <div class="sf-stat">
            <div class="sf-stat-label">Public Registrations</div>
            <div class="sf-stat-value">{{ $publicRegistrations->count() }}</div>
        </div>
        <div class="sf-stat">
            <div class="sf-stat-label">Total in Session</div>
            <div class="sf-stat-value">{{ $confirmedInvitations->count() + $publicRegistrations->count() }}</div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="sf-tabs">
        <a href="#" class="sf-tab active" data-tab="confirmed">
            <i class="fa-solid fa-user-check me-1"></i> Confirmed Invitees ({{ $confirmedInvitations->count() }})
        </a>
        <a href="#" class="sf-tab" data-tab="pending">
            <i class="fa-solid fa-clock me-1"></i> Pending Invitees ({{ $pendingInvitations->count() }})
        </a>
        <a href="#" class="sf-tab" data-tab="public">
            <i class="fa-solid fa-users me-1"></i> Public Registrations ({{ $publicRegistrations->count() }})
        </a>
    </div>

    {{-- Tab: Confirmed Invitees --}}
    <div class="sf-section active" id="tab-confirmed">
        <section class="hs-table-card">
            <div class="pf-card-header">
                <div>
                    <span class="pf-section-kicker">STAKEHOLDER INVITEES</span>
                    <h2>Confirmed Invitees</h2>
                </div>
                <span class="pf-record-count"><span>{{ $confirmedInvitations->count() }}</span> confirmed</span>
            </div>

            @if($confirmedInvitations->isEmpty())
                <div class="hs-empty py-5">
                    <i class="fa-regular fa-calendar-xmark fa-2x mb-3"></i>
                    <div>No confirmed invitees yet.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="hs-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Confirmed Name</th>
                                <th>Organization</th>
                                <th>Contact</th>
                                <th>Confirmed At</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($confirmedInvitations as $i => $inv)
                            <tr>
                                <td class="hs-id">{{ $i + 1 }}</td>
                                <td>
                                    <div class="hs-primary">{{ $inv->confirmed_name ?: ($inv->stakeholder?->name ?? 'N/A') }}</div>
                                    <div class="hs-secondary">{{ $inv->stakeholder?->email }}</div>
                                </td>
                                <td>{{ $inv->confirmed_organization ?: ($inv->stakeholder?->organization ?: '—') }}</td>
                                <td>{{ $inv->confirmed_contact ?: '—' }}</td>
                                <td>{{ $inv->confirmed_at?->format('M d, Y g:i A') ?? $inv->accepted_at?->format('M d, Y g:i A') ?? '—' }}</td>
                                <td><span class="sf-confirmed-badge"><i class="fa-solid fa-circle-check"></i> Confirmed</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Tab: Pending Invitees --}}
    <div class="sf-section" id="tab-pending">
        <section class="hs-table-card">
            <div class="pf-card-header">
                <div>
                    <span class="pf-section-kicker">STAKEHOLDER INVITEES</span>
                    <h2>Pending Invitees</h2>
                </div>
                <span class="pf-record-count"><span>{{ $pendingInvitations->count() }}</span> pending</span>
            </div>

            @if($pendingInvitations->isEmpty())
                <div class="hs-empty py-5">
                    <i class="fa-solid fa-circle-check fa-2x mb-3"></i>
                    <div>No pending invitees — all have responded.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="hs-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Stakeholder</th>
                                <th>Organization</th>
                                <th>Invite Expires</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingInvitations as $i => $inv)
                            <tr>
                                <td class="hs-id">{{ $i + 1 }}</td>
                                <td>
                                    <div class="hs-primary">{{ $inv->stakeholder?->name ?? 'N/A' }}</div>
                                    <div class="hs-secondary">{{ $inv->stakeholder?->email }}</div>
                                </td>
                                <td>{{ $inv->stakeholder?->organization ?: '—' }}</td>
                                <td>{{ $inv->token_expires_at?->format('M d, Y g:i A') ?? '—' }}</td>
                                <td><span class="sf-confirmed-badge sf-pending-badge"><i class="fa-solid fa-clock"></i> Pending</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Tab: Public Registrations --}}
    <div class="sf-section" id="tab-public">
        <section class="hs-table-card">
            <div class="pf-card-header">
                <div>
                    <span class="pf-section-kicker">PUBLIC REGISTRATIONS</span>
                    <h2>Public Participants</h2>
                </div>
                <span class="pf-record-count"><span>{{ $publicRegistrations->count() }}</span> registered</span>
            </div>

            @if($publicRegistrations->isEmpty())
                <div class="hs-empty py-5">
                    <i class="fa-regular fa-calendar-xmark fa-2x mb-3"></i>
                    <div>No public registrations for this hearing.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="hs-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Participant</th>
                                <th>Organization</th>
                                <th>Type</th>
                                <th>Registered</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($publicRegistrations as $i => $reg)
                            @php
                                $regClass = match($reg->registration_status) {
                                    'approved'  => 'hs-approved',
                                    'pending'   => 'hs-pending',
                                    'rejected'  => 'hs-rejected',
                                    'cancelled' => 'hs-cancelled-registration',
                                    default     => 'hs-inactive',
                                };
                            @endphp
                            <tr>
                                <td class="hs-id">{{ $i + 1 }}</td>
                                <td>
                                    <div class="hs-primary">{{ $reg->participant_name }}</div>
                                    <div class="hs-secondary">{{ $reg->participant_email }}</div>
                                </td>
                                <td>{{ $reg->organization ?: '—' }}</td>
                                <td>{{ str($reg->participant_type)->headline() }}</td>
                                <td>{{ $reg->registered_at?->format('M d, Y g:i A') ?? $reg->created_at?->format('M d, Y g:i A') }}</td>
                                <td><span class="hs-registration-status {{ $regClass }}">{{ str($reg->registration_status)->headline() }}</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.sf-tab');
    const sections = document.querySelectorAll('.sf-section');

    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            const target = this.dataset.tab;

            tabs.forEach(t => t.classList.remove('active'));
            sections.forEach(s => s.classList.remove('active'));

            this.classList.add('active');
            document.getElementById('tab-' + target).classList.add('active');
        });
    });
});
</script>
@endpush
@endsection

