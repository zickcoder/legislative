@extends('layouts.public-feedback')

@section('title', 'Stakeholder Registration')

@section('content')
    @include('stakeholders.partials.registration-styles')

    @php
        $totalStakeholders = $stakeholders->count();
        $activeStakeholders = $stakeholders->where('status', 'active')->count();
        $inactiveStakeholders = $stakeholders->where('status', 'inactive')->count();
        $canManage = auth()->check() && in_array(auth()->user()->role?->name, ['super_admin', 'legislative_officer'], true);
        $inviteRouteTemplate = route('hearings.stakeholders.invitations.store', [
            'hearing' => '__HEARING__',
            'stakeholder' => '__STAKEHOLDER__',
        ]);
    @endphp

    <div class="sr-page">
        <section class="pf-page-heading">
            <div>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 02</span>
                <h1>Stakeholder Registration</h1>
                <p>Register, manage, and invite stakeholders for legislative hearings.</p>
            </div>
            <div class="sr-heading-actions">
                <span class="pf-heading-meta">
                    <span class="pf-heading-meta-label">TOTAL STAKEHOLDERS</span>
                    <strong>{{ $totalStakeholders }}</strong>
                </span>
                @if($canManage)
                    <a href="{{ route('stakeholders.create') }}" class="sr-primary-action">
                        <i class="fa-solid fa-plus"></i>
                        <span>Add Stakeholder</span>
                    </a>
                @endif
            </div>
        </section>

        @if(session('success'))
            <div class="pf-alert pf-alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="pf-alert pf-alert-error" role="alert">{{ session('error') }}</div>
        @endif

        <section class="sr-stat-strip mb-3">
            <div class="sr-stat">
                <div class="sr-stat-label">Total Stakeholders</div>
                <div class="sr-stat-value">{{ $totalStakeholders }}</div>
            </div>
            <div class="sr-stat">
                <div class="sr-stat-label">Active</div>
                <div class="sr-stat-value">{{ $activeStakeholders }}</div>
            </div>
            <div class="sr-stat">
                <div class="sr-stat-label">Inactive</div>
                <div class="sr-stat-value">{{ $inactiveStakeholders }}</div>
            </div>
        </section>

        <section class="sr-card">
            <div class="sr-card-header">
                <div>
                    <span class="sr-kicker">STAKEHOLDER LIST</span>
                    <div class="sr-card-title">List of All Stakeholders</div>
                </div>
                <span class="sr-record-count">{{ $totalStakeholders }} {{ $totalStakeholders === 1 ? 'record' : 'records' }}</span>
            </div>

            @if($stakeholders->isEmpty())
                <div class="sr-empty">
                    <div class="sr-empty-icon"><i class="fa-regular fa-address-card"></i></div>
                    <div class="fw-semibold">No stakeholders have been registered.</div>
                    @if($canManage)
                        <a href="{{ route('stakeholders.create') }}" class="pf-action pf-action-primary mt-3 d-inline-flex">
                            <i class="fa-solid fa-plus"></i> Add the first stakeholder
                        </a>
                    @endif
                </div>
            @else
                <div class="sr-table-wrap">
                    <table class="sr-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Stakeholder Type</th>
                                <th>Organization</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stakeholders as $stakeholder)
                                <tr>
                                    <td class="sr-id">{{ str_pad((string) $stakeholder->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <div class="sr-primary">{{ $stakeholder->name }}</div>
                                        @if($stakeholder->email)
                                            <div class="sr-secondary">{{ $stakeholder->email }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $stakeholder->stakeholder_type ?: '—' }}</td>
                                    <td>{{ $stakeholder->organization ?: '—' }}</td>
                                    <td class="sr-contact">
                                        <div>{{ $stakeholder->phone ?: '—' }}</div>
                                        @if(!$stakeholder->phone && $stakeholder->email)
                                            <div class="sr-secondary">{{ $stakeholder->email }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="sr-status {{ $stakeholder->status === 'active' ? 'sr-active' : 'sr-inactive' }}">
                                            {{ ucfirst($stakeholder->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="sr-actions">
                                            <a href="{{ route('stakeholders.show', $stakeholder) }}" class="pf-action pf-action-small sr-icon-action" title="View Stakeholder" aria-label="View Stakeholder">
                                                <i class="fa-regular fa-eye"></i>
                                            </a>

                                            @if($canManage)
                                                <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="pf-action pf-action-small sr-icon-action" title="Edit Stakeholder" aria-label="Edit Stakeholder">
                                                    <i class="fa-solid fa-pen"></i>
                                                </a>

                                                @if($stakeholder->status === 'active' && $stakeholder->email)
                                                    <button
                                                        type="button"
                                                        class="pf-action pf-action-primary sr-invite-action"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#stakeholderInviteModal"
                                                        data-stakeholder-id="{{ $stakeholder->id }}"
                                                        data-stakeholder-name="{{ $stakeholder->name }}"
                                                        data-stakeholder-email="{{ $stakeholder->email }}"
                                                        data-invite-route-template="{{ route('hearings.stakeholders.invitations.store', ['hearing' => '__HEARING__', 'stakeholder' => $stakeholder]) }}"
                                                    >
                                                        <i class="fa-regular fa-paper-plane"></i>
                                                        <span>Invite</span>
                                                    </button>
                                                @else
                                                    <button
                                                        type="button"
                                                        class="pf-action sr-invite-action"
                                                        disabled
                                                        title="Only active stakeholders with a registered email can be invited."
                                                    >
                                                        <i class="fa-regular fa-paper-plane"></i>
                                                        <span>Invite</span>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                        @if($canManage && (!$stakeholder->email || $stakeholder->status !== 'active'))
                                            <div class="sr-disabled-note">
                                                @if($stakeholder->status !== 'active')
                                                    Inactive stakeholders cannot be invited.
                                                @else
                                                    Add an email address before inviting.
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="sr-table-footer">
                <span>Use View to open the stakeholder record and invitation history.</span>
                <span>Invite is available for active stakeholders with an email address.</span>
            </div>
        </section>
    </div>

    @if($canManage)
        <div class="modal fade" id="stakeholderInviteModal" tabindex="-1" aria-labelledby="stakeholderInviteModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4">
                    <form id="stakeholderInviteForm" method="POST">
                        @csrf
                        <div class="modal-header border-0">
                            <div>
                                <span class="pf-section-kicker">STAKEHOLDER INVITATION</span>
                                <h2 class="modal-title h5 mb-0" id="stakeholderInviteModalLabel">Invite Stakeholder</h2>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body pt-0">
                            <div class="sr-modal-note mb-3">
                                Send a secure invitation to the stakeholder for a selected legislative hearing. The existing invitation and OTP workflow will be used.
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Stakeholder</label>
                                <div class="form-control bg-light" id="inviteStakeholderName">—</div>
                                <div class="sr-hearing-meta" id="inviteStakeholderEmail">—</div>
                            </div>

                            <div class="mb-2">
                                <label for="inviteHearingId" class="form-label fw-semibold">Select Hearing *</label>
                                <select class="form-select" name="hearing_id" id="inviteHearingId" required>
                                    <option value="">Select a hearing</option>
                                    @forelse($eligibleHearings as $hearing)
                                        @php($hearingStatus = $hearing->effective_status)
                                        <option value="{{ $hearing->id }}">
                                            {{ $hearing->title }} — {{ $hearing->hearing_date?->format('M d, Y') ?? $hearing->hearing_date }} · {{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }}–{{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }} · {{ str($hearingStatus)->headline() }}
                                        </option>
                                    @empty
                                        <option value="" disabled>No eligible hearings are available.</option>
                                    @endforelse
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="pf-action" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="pf-action pf-action-primary" id="stakeholderInviteSubmit" @disabled($eligibleHearings->isEmpty())>
                                <i class="fa-regular fa-paper-plane"></i>
                                Send Invitation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const modal = document.getElementById('stakeholderInviteModal');
                    const form = document.getElementById('stakeholderInviteForm');
                    const nameField = document.getElementById('inviteStakeholderName');
                    const emailField = document.getElementById('inviteStakeholderEmail');
                    const hearingSelect = document.getElementById('inviteHearingId');
                    const submitButton = document.getElementById('stakeholderInviteSubmit');
                    const routeTemplate = @json($inviteRouteTemplate);

                    document.querySelectorAll('[data-stakeholder-id]').forEach(function (button) {
                        button.addEventListener('click', function () {
                            const template = this.dataset.inviteRouteTemplate || routeTemplate.replace('__STAKEHOLDER__', this.dataset.stakeholderId);
                            form.dataset.routeTemplate = template;
                            form.action = template;
                            nameField.textContent = this.dataset.stakeholderName || '—';
                            emailField.textContent = this.dataset.stakeholderEmail || '—';
                            hearingSelect.value = '';
                            if (submitButton) {
                                submitButton.disabled = false;
                                submitButton.innerHTML = '<i class="fa-regular fa-paper-plane"></i> Send Invitation';
                            }
                        });
                    });

                    if (form) {
                        form.addEventListener('submit', function (event) {
                            if (!hearingSelect.value) {
                                event.preventDefault();
                                hearingSelect.focus();
                                return;
                            }

                            const template = form.dataset.routeTemplate || routeTemplate;
                            form.action = template.replace('__HEARING__', hearingSelect.value);

                            if (submitButton) {
                                submitButton.disabled = true;
                                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending...';
                            }
                        });
                    }

                    if (modal) {
                        modal.addEventListener('hidden.bs.modal', function () {
                            hearingSelect.value = '';
                            if (submitButton) {
                                submitButton.disabled = false;
                                submitButton.innerHTML = '<i class="fa-regular fa-paper-plane"></i> Send Invitation';
                            }
                        });
                    }
                });
            </script>
        @endpush
    @endif
@endsection
