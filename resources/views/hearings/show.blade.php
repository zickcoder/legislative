@extends('layouts.public-feedback')

@section('title', 'Hearing Details')

@section('content')
    @include('hearings.partials.scheduling-styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

    @php
        $status = $hearing->effective_status;
        $statusClass = match ($status) {
            'scheduled' => 'hs-scheduled',
            'postponed' => 'hs-postponed',
            'cancelled' => 'hs-cancelled',
            'completed' => 'hs-completed',
            default => 'hs-inactive',
        };
        $registrationCount = $registrations->count();
        $pendingRegistrationCount = $registrations->where('registration_status', 'pending')->count();
        $approvedRegistrationCount = $registrations->where('registration_status', 'approved')->count();
        $checkInActive = $checkInQrSession && $checkInQrSession->is_active;
        $checkOutActive = $checkOutQrSession && $checkOutQrSession->is_active && $checkOutQrSession->expires_at->isFuture();
    @endphp

    <div class="hs-page">
        @if(session('error'))
            <div class="hs-alert pf-alert pf-alert-error mb-3" role="alert">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="hs-alert pf-alert pf-alert-success mb-3" role="status">{{ session('success') }}</div>
        @endif

        <section class="pf-page-heading">
            <div>
                <a href="{{ route('hearings.index') }}" class="pf-back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back to Hearing Scheduling</span>
                </a>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 01 / HEARING DETAILS</span>
                <h1>{{ $hearing->title }}</h1>
                <p>{{ $hearing->legislative_matter }}</p>
            </div>

            <div class="hs-heading-actions">
                <span class="hs-status {{ $statusClass }}">{{ str($status)->headline() }}</span>
                @if($isCompleted)
                    <span class="hs-lock-banner"><i class="fa-solid fa-lock"></i> View only</span>
                @endif
            </div>
        </section>

        <section class="hs-qr-grid">
            <article class="hs-qr-card" id="checkInQrPanel">
                <div class="hs-qr-header">
                    <div>
                        <div class="hs-qr-title">Check-In QR</div>
                        <div class="hs-qr-subtitle">Temporary code for participant check-in.</div>
                    </div>
                    <span class="hs-session-status {{ $checkInActive ? 'hs-active' : 'hs-inactive' }}">
                        {{ $checkInActive ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                @if($canManageQr && $checkInActive)
                    <div id="checkInQrRefresh"
                         data-session-status-url="{{ route('hearings.check-in-qr.show', $hearing) }}"
                         data-refresh-url="{{ route('hearings.check-in-qr.refresh', $hearing) }}"
                         data-csrf-token="{{ csrf_token() }}"
                         data-expires-at="{{ $checkInQrSession->expires_at->toIso8601String() }}">
                        <div class="hs-qr-placeholder">
                            <div>
                                <canvas id="checkInQrCanvas"
                                        data-scan-url="{{ route('attendance.check-in-qr.scan', ['token' => $checkInQrSession->token]) }}"
                                        aria-label="Temporary check-in QR code"></canvas>
                                <p id="checkInQrError" class="hs-error mt-2" hidden>
                                    The QR code could not be displayed.
                                </p>
                            </div>
                        </div>
                        <div class="hs-qr-timer" id="checkInQrCountdown" role="timer" aria-live="off">--:--</div>
                        <div class="hs-qr-timer-label">Time remaining</div>
                        <div class="hs-qr-actions">
                            <form action="{{ route('hearings.check-in-qr.refresh', $hearing) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="pf-action pf-action-small"><i class="fa-solid fa-arrows-rotate"></i> Refresh QR</button>
                            </form>
                            <button type="button" class="pf-action pf-action-small" data-qr-display-button
                                    data-scan-url="{{ route('attendance.check-in-qr.scan', ['token' => $checkInQrSession->token]) }}"
                                    data-expires-at="{{ $checkInQrSession->expires_at->toIso8601String() }}"
                                    data-qr-label="CHECK-IN QR">
                                <i class="fa-solid fa-expand"></i> Display QR
                            </button>
                            <form action="{{ route('hearings.check-in-qr.end', $hearing) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="pf-action pf-action-small pf-action-danger"><i class="fa-solid fa-stop"></i> End</button>
                            </form>
                        </div>
                    </div>
                @elseif($canManageQr)
                    <div class="hs-qr-placeholder">
                        <div class="hs-qr-placeholder-empty">
                            <i class="fa-solid fa-qrcode"></i>
                            <div>No active check-in QR session.</div>
                            <div class="hs-secondary mt-1">Generate a temporary QR code for this hearing.</div>
                        </div>
                    </div>
                    <div class="hs-qr-actions">
                        <form action="{{ route('hearings.check-in-qr.start', $hearing) }}" method="POST">
                            @csrf
                            <button type="submit" class="pf-action pf-action-primary"><i class="fa-solid fa-qrcode"></i> Generate Check-In QR</button>
                        </form>
                    </div>
                @else
                    <div class="hs-qr-placeholder">
                        <div class="hs-qr-placeholder-empty">QR controls are available to authorized staff.</div>
                    </div>
                @endif
            </article>

            <article class="hs-qr-card" id="checkOutQrPanel">
                <div class="hs-qr-header">
                    <div>
                        <div class="hs-qr-title">Check-Out QR</div>
                        <div class="hs-qr-subtitle">Temporary code for participant check-out.</div>
                    </div>
                    <span class="hs-session-status {{ $checkOutActive ? 'hs-active' : 'hs-inactive' }}">
                        {{ $checkOutActive ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                @if($canManageQr && $checkOutActive)
                    <div id="checkOutQrRefresh" data-expires-at="{{ $checkOutQrSession->expires_at->toIso8601String() }}">
                        <div class="hs-qr-placeholder">
                            <div>
                                <canvas id="checkOutQrCanvas"
                                        data-scan-url="{{ route('attendance.check-out-qr.scan', ['token' => $checkOutQrSession->token]) }}"
                                        aria-label="Temporary check-out QR code"></canvas>
                                <p id="checkOutQrError" class="hs-error mt-2" hidden>
                                    The QR code could not be displayed.
                                </p>
                            </div>
                        </div>
                        <div class="hs-qr-timer" id="checkOutQrCountdown" role="timer" aria-live="off">--:--</div>
                        <div class="hs-qr-timer-label">Time remaining</div>
                        <div class="hs-qr-actions">
                            <form action="{{ route('hearings.check-out-qr.refresh', $hearing) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="pf-action pf-action-small"><i class="fa-solid fa-arrows-rotate"></i> Refresh QR</button>
                            </form>
                            <button type="button" class="pf-action pf-action-small" data-qr-display-button
                                    data-scan-url="{{ route('attendance.check-out-qr.scan', ['token' => $checkOutQrSession->token]) }}"
                                    data-expires-at="{{ $checkOutQrSession->expires_at->toIso8601String() }}"
                                    data-qr-label="CHECK-OUT QR">
                                <i class="fa-solid fa-expand"></i> Display QR
                            </button>
                            <form action="{{ route('hearings.check-out-qr.end', $hearing) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="pf-action pf-action-small pf-action-danger"><i class="fa-solid fa-stop"></i> End</button>
                            </form>
                        </div>
                    </div>
                @elseif($canManageQr)
                    <div class="hs-qr-placeholder">
                        <div class="hs-qr-placeholder-empty">
                            <i class="fa-solid fa-qrcode"></i>
                            <div>No active check-out QR session.</div>
                            <div class="hs-secondary mt-1">Generate a temporary QR code when staff are ready for check-out.</div>
                        </div>
                    </div>
                    <div class="hs-qr-actions">
                        <form action="{{ route('hearings.check-out-qr.start', $hearing) }}" method="POST">
                            @csrf
                            <button type="submit" class="pf-action pf-action-primary"><i class="fa-solid fa-qrcode"></i> Generate Check-Out QR</button>
                        </form>
                    </div>
                @else
                    <div class="hs-qr-placeholder">
                        <div class="hs-qr-placeholder-empty">QR controls are available to authorized staff.</div>
                    </div>
                @endif
            </article>
        </section>

        <div class="hs-form-actions justify-content-start my-3">
            <a href="{{ route('attendance.hearing', $hearing) }}" class="pf-action">
                <i class="fa-solid fa-list-check"></i>
                Go To Attendance
            </a>
            <a href="{{ route('hearings.session', $hearing) }}" class="pf-action">
                <i class="fa-solid fa-folder-open"></i>
                Session Folder
            </a>
            <span class="hs-help">Open the Attendance Tracking monitor or Session Folder for this hearing.</span>
        </div>

        <details class="hs-accordion" open>
            <summary>
                <div class="hs-accordion-summary-copy">
                    <span class="hs-section-kicker">HEARING INFORMATION</span>
                    <div class="hs-accordion-title">Information</div>
                </div>
                <span class="hs-accordion-meta">Automatically expanded</span>
            </summary>
            <div class="hs-accordion-body">
                <div class="hs-info-grid">
                    <div class="hs-info-item"><div class="hs-info-label">Hearing Title</div><div class="hs-info-value">{{ $hearing->title }}</div></div>
                    <div class="hs-info-item"><div class="hs-info-label">Status</div><div class="hs-info-value"><span class="hs-status {{ $statusClass }}">{{ str($status)->headline() }}</span></div></div>
                    <div class="hs-info-item"><div class="hs-info-label">Legislative Matter</div><div class="hs-info-value">{{ $hearing->legislative_matter }}</div></div>
                    <div class="hs-info-item"><div class="hs-info-label">Date</div><div class="hs-info-value">{{ $hearing->hearing_date?->format('M d, Y') ?? $hearing->hearing_date }}</div></div>
                    <div class="hs-info-item"><div class="hs-info-label">Start Time</div><div class="hs-info-value">{{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }}</div></div>
                    <div class="hs-info-item"><div class="hs-info-label">End Time</div><div class="hs-info-value">{{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }}</div></div>
                    <div class="hs-info-item"><div class="hs-info-label">Venue</div><div class="hs-info-value">{{ $hearing->venue }}</div></div>
                    @if($hearing->room_type)
                    <div class="hs-info-item"><div class="hs-info-label">Room Type</div><div class="hs-info-value">{{ $hearing->room_type }}</div></div>
                    @endif
                    @if($hearing->venue_room)
                    <div class="hs-info-item"><div class="hs-info-label">Specific Room</div><div class="hs-info-value">{{ $hearing->venue_room }}</div></div>
                    @endif
                    <div class="hs-info-item"><div class="hs-info-label">Created By</div><div class="hs-info-value">{{ App\Models\User::find($hearing->created_by)?->name ?? 'Unknown' }}</div></div>
                    <div class="hs-info-item hs-info-wide"><div class="hs-info-label">Description</div><div class="hs-info-value">{!! nl2br(e($hearing->description)) !!}</div></div>
                    <div class="hs-info-item hs-info-wide"><div class="hs-info-label">Agenda</div><div class="hs-info-value">{!! nl2br(e($hearing->agenda)) !!}</div></div>
                    <div class="hs-info-item hs-info-wide"><div class="hs-info-label">Notes</div><div class="hs-info-value">{!! $hearing->notes ? nl2br(e($hearing->notes)) : '<span class="text-muted">No notes recorded.</span>' !!}</div></div>
                </div>
                @if($isCompleted)
                    <div class="hs-lock-banner m-3"><i class="fa-solid fa-lock"></i> Completed hearings are locked. This information is view-only.</div>
                @endif
            </div>
        </details>

        <details class="hs-accordion">
            <summary>
                <div class="hs-accordion-summary-copy">
                    <span class="hs-section-kicker">VENUE &amp; GEOFENCE</span>
                    <div class="hs-accordion-title">Location</div>
                </div>
                <span class="hs-accordion-meta">View-only map</span>
            </summary>
            <div class="hs-accordion-body">
                <div class="hs-map-detail">
                    <div class="hs-info-value fw-semibold mb-3">{{ $hearing->venue }}</div>
                    <div class="hs-map-box">
                        <div id="hearingDetailMap" class="hs-map" aria-label="Hearing venue location map"></div>
                    </div>
                    <div class="hs-coordinates">
                        <div class="hs-coordinate-card"><div class="hs-coordinate-label">Latitude</div><div class="hs-coordinate-value">{{ $hearing->venue_latitude ?? 'Not set' }}</div></div>
                        <div class="hs-coordinate-card"><div class="hs-coordinate-label">Longitude</div><div class="hs-coordinate-value">{{ $hearing->venue_longitude ?? 'Not set' }}</div></div>
                        <div class="hs-coordinate-card"><div class="hs-coordinate-label">Geofence Radius</div><div class="hs-coordinate-value">{{ $hearing->geofence_radius ? $hearing->geofence_radius . ' m' : 'Not set' }}</div></div>
                    </div>
                </div>
            </div>
        </details>

        @if($canManageParticipantRegistrations)
            <details class="hs-accordion">
                <summary>
                    <div class="hs-accordion-summary-copy">
                        <span class="hs-section-kicker">HEARING-SPECIFIC REGISTRATIONS</span>
                        <div class="hs-accordion-title">Registered Participants</div>
                    </div>
                    <span class="hs-accordion-meta"><span class="hs-count">{{ $registrationCount }}</span> records</span>
                </summary>
                <div class="hs-accordion-body">
                    @if($registrationCount > 0)
                        <div class="table-responsive">
                            <table class="hs-participants-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Participant</th>
                                        <th>Type</th>
                                        <th>Organization</th>
                                        <th>Registered</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($registrations as $registration)
                                        @php
                                            $registrationStatus = $registration->registration_status;
                                            $registrationClass = match ($registrationStatus) {
                                                'pending' => 'hs-pending',
                                                'approved' => 'hs-approved',
                                                'rejected' => 'hs-rejected',
                                                'cancelled' => 'hs-cancelled-registration',
                                                default => 'hs-inactive',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="hs-id">{{ str_pad((string) $registration->id, 4, '0', STR_PAD_LEFT) }}</td>
                                            <td>
                                                <div class="hs-primary">{{ $registration->participant_name }}</div>
                                                <div class="hs-secondary">{{ $registration->participant_email }}</div>
                                            </td>
                                            <td>{{ str($registration->participant_type)->headline() }}</td>
                                            <td>{{ $registration->organization ?: '—' }}</td>
                                            <td>{{ $registration->registered_at?->format('M d, Y g:i A') ?? $registration->created_at?->format('M d, Y g:i A') }}</td>
                                            <td><span class="hs-registration-status {{ $registrationClass }}">{{ str($registrationStatus)->headline() }}</span></td>
                                            <td>
                                                <div class="hs-participants-actions">
                                                    @if($registrationStatus === 'pending')
                                                        <form action="{{ route('hearing-registrations.approve', $registration) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="return_to_hearing" value="{{ $hearing->id }}">
                                                            <button type="submit" class="pf-action pf-action-small" title="Approve registration">Approve</button>
                                                        </form>
                                                        <form action="{{ route('hearing-registrations.reject', $registration) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="return_to_hearing" value="{{ $hearing->id }}">
                                                            <button type="submit" class="pf-action pf-action-small pf-action-danger" title="Reject registration">Reject</button>
                                                        </form>
                                                        <form action="{{ route('hearing-registrations.cancel', $registration) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="return_to_hearing" value="{{ $hearing->id }}">
                                                            <button type="submit" class="pf-action pf-action-small" title="Cancel registration">Cancel</button>
                                                        </form>
                                                    @elseif($registrationStatus === 'approved')
                                                        <form action="{{ route('hearing-registrations.cancel', $registration) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="return_to_hearing" value="{{ $hearing->id }}">
                                                            <button type="submit" class="pf-action pf-action-small" title="Cancel registration">Cancel</button>
                                                        </form>
                                                    @else
                                                        <span class="hs-secondary">No action</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="hs-empty py-5">No registrations exist for this hearing.</div>
                    @endif

                    <div class="pf-table-footer">
                        <span>{{ $approvedRegistrationCount }} approved • {{ $pendingRegistrationCount }} pending</span>
                        <span>Only registrations belonging to this hearing are shown.</span>
                    </div>
                </div>
            </details>
        @endif

        @if($canManageHearing)
            <details class="hs-accordion">
                <summary>
                    <div class="hs-accordion-summary-copy">
                        <span class="hs-section-kicker">STAKEHOLDER INVITATIONS</span>
                        <div class="hs-accordion-title">Invitation Management</div>
                    </div>
                    <span class="hs-accordion-meta">{{ $invitations->count() }} records</span>
                </summary>
                <div class="hs-accordion-body p-3 p-md-4">
                    <form id="invitationForm" method="POST" class="mb-4" data-hearing-id="{{ $hearing->id }}">
                        @csrf
                        <div class="hs-form-grid">
                            <div class="hs-field">
                                <label for="stakeholder_id">Active Stakeholder</label>
                                <select id="stakeholder_id" name="stakeholder_id">
                                    <option value="">Select a stakeholder</option>
                                    @foreach($stakeholders as $stakeholder)
                                        <option value="{{ $stakeholder->id }}">{{ $stakeholder->name }}{{ $stakeholder->organization ? ' — ' . $stakeholder->organization : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="hs-field d-flex align-items-end">
                                <button type="submit" id="invitationSubmit" class="pf-action pf-action-primary" disabled>
                                    <i class="fa-solid fa-paper-plane"></i> Send Invitation
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="hs-participants-table">
                            <thead>
                                <tr><th>Stakeholder</th><th>Status</th><th>Expires</th><th>Accepted</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                @forelse($invitations as $invitation)
                                    <tr>
                                        <td>
                                            <div class="hs-primary">{{ $invitation->stakeholder?->name ?? 'N/A' }}</div>
                                            <div class="hs-secondary">{{ $invitation->stakeholder?->organization ?? '' }}</div>
                                        </td>
                                        <td><span class="hs-registration-status {{ match($invitation->invitation_status){ 'pending' => 'hs-pending', 'accepted' => 'hs-approved', 'cancelled' => 'hs-rejected', default => 'hs-inactive'} }}">{{ str($invitation->invitation_status)->headline() }}</span></td>
                                        <td>{{ $invitation->token_expires_at?->format('M d, Y g:i A') ?? '—' }}</td>
                                        <td>{{ $invitation->accepted_at?->format('M d, Y g:i A') ?? '—' }}</td>
                                        <td>
                                            <a href="{{ route('hearing-invitations.show', $invitation) }}" class="pf-action pf-action-small">View</a>
                                            @if($invitation->invitation_status === 'pending')
                                                <form action="{{ route('hearing-invitations.destroy', $invitation) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="pf-action pf-action-small pf-action-danger" onclick="return confirm('Cancel this invitation?')">Cancel</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">No stakeholder invitations for this hearing.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </details>
        @endif
    </div>

    @if($canManageHearing && !$isCompleted && $status !== 'cancelled')
        <div class="modal fade" id="cancelHearingModal" tabindex="-1" aria-labelledby="cancelHearingModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4">
                    <form action="{{ route('hearings.cancel', $hearing) }}" method="POST">
                        @csrf
                        <div class="modal-header border-0">
                            <div>
                                <span class="pf-section-kicker">HEARING CANCELLATION</span>
                                <h2 class="modal-title h5 mb-0" id="cancelHearingModalLabel">Cancel Hearing</h2>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body pt-0">
                            <p class="small text-muted">A cancellation reason is required and will be kept with the hearing notes.</p>
                            <label for="cancelReason" class="form-label fw-semibold">Why Cancel? *</label>
                            <textarea class="form-control" id="cancelReason" name="reason" rows="5" required maxlength="5000" placeholder="Explain why this hearing is being cancelled."></textarea>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="pf-action" data-bs-dismiss="modal">Keep Hearing</button>
                            <button type="submit" class="pf-action pf-action-danger">Confirm Cancellation</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if($canManageHearing)
        <div class="hs-overlay" id="qrDisplayOverlay" aria-hidden="true">
            <button type="button" class="hs-overlay-close" id="qrDisplayClose" aria-label="Close QR display">
                <i class="fa-solid fa-xmark me-1"></i> Close
            </button>
            <div class="hs-overlay-inner">
                <div class="hs-overlay-eyebrow" id="qrDisplayLabel">QR CODE</div>
                <div class="hs-overlay-title">{{ $hearing->title }}</div>
                <div class="hs-overlay-subtitle">Scan this code using the participant device.</div>
                <div class="hs-overlay-qr">
                    <canvas id="qrDisplayCanvas" aria-label="Full-screen QR code"></canvas>
                </div>
                <div class="hs-overlay-timer" id="qrDisplayCountdown">--:--</div>
                <div class="hs-overlay-subtitle">Time remaining</div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const mapElement = document.getElementById('hearingDetailMap');
        if (mapElement) {
            const latitude = Number.parseFloat(@json($hearing->venue_latitude));
            const longitude = Number.parseFloat(@json($hearing->venue_longitude));
            const radius = Number.parseFloat(@json($hearing->geofence_radius));
            const hasCoordinates = Number.isFinite(latitude) && Number.isFinite(longitude);
            const map = L.map(mapElement).setView(
                hasCoordinates ? [latitude, longitude] : [14.8136, 121.0458],
                hasCoordinates ? 16 : 13
            );
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19,
            }).addTo(map);

            if (hasCoordinates) {
                L.marker([latitude, longitude]).addTo(map);
                if (Number.isFinite(radius) && radius >= 1) {
                    L.circle([latitude, longitude], {
                        color: '#48688f',
                        fillColor: '#48688f',
                        fillOpacity: 0.15,
                        radius,
                    }).addTo(map);
                }
            }
        }

        const invitationForm = document.getElementById('invitationForm');
        const stakeholderSelect = document.getElementById('stakeholder_id');
        const invitationSubmit = document.getElementById('invitationSubmit');
        if (invitationForm && stakeholderSelect && invitationSubmit) {
            const updateInvitationForm = () => {
                const stakeholderId = stakeholderSelect.value;
                const hearingId = invitationForm.dataset.hearingId;
                if (stakeholderId) {
                    invitationForm.action = `/hearings/${hearingId}/stakeholders/${stakeholderId}/invitations`;
                    invitationSubmit.disabled = false;
                } else {
                    invitationForm.action = '#';
                    invitationSubmit.disabled = true;
                }
            };
            updateInvitationForm();
            stakeholderSelect.addEventListener('change', updateInvitationForm);
        }
    });
</script>
@endpush
