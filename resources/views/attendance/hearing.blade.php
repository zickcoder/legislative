@extends('layouts.public-feedback')

@section('title', 'Attendance - ' . $hearing->title)

@section('content')
    @include('attendance.partials.attendance-styles')

    @php
        $status = $hearing->effective_status;
        $statusClass = match ($status) {
            'ongoing' => 'ongoing',
            'completed' => 'completed',
            default => 'scheduled',
        };
    @endphp

    <div class="container-fluid px-4 py-4 attendance-page">
        @if (session('error'))
            <div class="attendance-alert alert alert-danger mb-3">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="attendance-alert alert alert-success mb-3">{{ session('success') }}</div>
        @endif

        <section class="mb-4">
            <a href="{{ route('attendance.index') }}" class="text-decoration-none small">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Attendance Tracking
            </a>
            <div class="attendance-kicker mt-3 mb-2">MODULE 03 / VIEW HEARING ATTENDANCE</div>
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                <div>
                    <h1 class="mb-2">{{ $hearing->title }}</h1>
                    <p class="text-muted mb-0">{{ $hearing->legislative_matter }}</p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="attendance-badge {{ $statusClass }}">
                        <i class="fa-solid fa-circle"></i>{{ str($status)->headline() }}
                    </span>
                    @if ($canExport)
                        <a href="{{ route('attendance.export', $hearing) }}" class="attendance-button primary">
                            <i class="fa-solid fa-file-csv"></i> Export CSV
                        </a>
                    @endif
                </div>
            </div>
        </section>

        <section class="attendance-panel p-4 mb-4">
            <div class="attendance-detail-grid">
                <div class="attendance-detail-card">
                    <div class="attendance-detail-label">Hearing Date</div>
                    <div class="attendance-detail-value">{{ $hearing->hearing_date->format('M d, Y') }}</div>
                </div>
                <div class="attendance-detail-card">
                    <div class="attendance-detail-label">Time</div>
                    <div class="attendance-detail-value">
                        {{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }}
                    </div>
                </div>
                <div class="attendance-detail-card">
                    <div class="attendance-detail-label">Venue</div>
                    <div class="attendance-detail-value">{{ $hearing->venue }}</div>
                </div>
                <div class="attendance-detail-card">
                    <div class="attendance-detail-label">Legislative Matter</div>
                    <div class="attendance-detail-value">{{ $hearing->legislative_matter }}</div>
                </div>
            </div>
            @if ($hearing->description)
                <div class="mt-3 pt-3 border-top text-muted">{{ $hearing->description }}</div>
            @endif
        </section>

        <section class="attendance-panel p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <div class="attendance-kicker mb-1">ATTENDANCE SUMMARY</div>
                    <h2 class="h4 mb-0">Participant Monitoring</h2>
                </div>
                <div class="d-flex gap-4 flex-wrap">
                    <div class="attendance-stat"><div class="value">{{ $counts['approved'] }}</div><div class="label">Approved</div></div>
                    <div class="attendance-stat"><div class="value">{{ $counts['checked_in'] }}</div><div class="label">Checked In</div></div>
                    <div class="attendance-stat"><div class="value">{{ $counts['checked_out'] }}</div><div class="label">Checked Out</div></div>
                    <div class="attendance-stat"><div class="value">{{ $counts['missing_checkout'] }}</div><div class="label">Missing Checkout</div></div>
                </div>
            </div>
        </section>

        <section class="attendance-panel overflow-hidden">
            <div class="p-4 border-bottom">
                <div class="attendance-kicker mb-1">REGISTERED PARTICIPANTS</div>
                <h2 class="h4 mb-0">Attendance Records</h2>
                <p class="small text-muted mt-1 mb-0">Check-in and check-out source are recorded as QR or Staff.</p>
            </div>

            <div class="table-responsive">
                <table class="table attendance-table attendance-table-detail align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Details</th>
                            <th>Check-In</th>
                            <th>Check-In Type</th>
                            <th>Check-Out</th>
                            <th>Check-Out Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($registrations as $registration)
                            @php
                                $attendance = $registration->attendance;
                                $hasIn = $attendance?->check_in_at !== null;
                                $hasOut = $attendance?->check_out_at !== null;
                                $statusText = $hasOut
                                    ? 'Checked Out'
                                    : ($hasIn
                                        ? 'Present'
                                        : (($attendance?->status === 'absent' || $attendance?->attendance_timing === 'no_show') ? 'No Show' : 'Not Checked In'));
                                $statusBadge = $hasOut ? 'checked' : ($hasIn ? 'checked' : 'notset');
                            @endphp
                            <tr>
                                <td>
                                    <div class="attendance-title">{{ $registration->participant_name }}</div>
                                    <div class="attendance-secondary">{{ str($registration->participant_type)->headline() }}</div>
                                </td>
                                <td>
                                    <div>{{ $registration->organization ?: '—' }}</div>
                                    <div class="attendance-secondary">{{ $registration->participant_email ?: 'No email' }}</div>
                                </td>
                                <td>{{ $attendance?->check_in_at?->format('g:i A') ?? '—' }}</td>
                                <td>
                                    @if ($attendance?->check_in_type)
                                        <span class="attendance-badge {{ $attendance->check_in_type === 'qr' ? 'scheduled' : 'ongoing' }}">
                                            {{ $attendance->check_in_type === 'qr' ? 'QR' : 'Staff' }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($hasOut)
                                        {{ $attendance->check_out_at->format('g:i A') }}
                                    @elseif ($attendance?->checkout_state === 'missing')
                                        <span class="attendance-badge missing">Missing</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($attendance?->check_out_type)
                                        <span class="attendance-badge {{ $attendance->check_out_type === 'qr' ? 'scheduled' : 'ongoing' }}">
                                            {{ $attendance->check_out_type === 'qr' ? 'QR' : 'Staff' }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <span class="attendance-badge {{ $statusBadge }}">{{ $statusText }}</span>
                                    @if ($attendance?->attendance_timing)
                                        <div class="attendance-secondary mt-1">{{ str($attendance->attendance_timing)->headline() }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="attendance-actions">
                                        @if (!$hasIn && !$hasOut)
                                            <form action="{{ route('attendance.manual-checkin', [$hearing, $registration]) }}" method="POST" onsubmit="return confirm('Manually check in {{ addslashes($registration->participant_name) }} as staff?');">
                                                @csrf
                                                <button type="submit" class="attendance-button success"><i class="fa-solid fa-right-to-bracket"></i> Staff Check-In</button>
                                            </form>
                                        @elseif ($hasIn && !$hasOut)
                                            <form action="{{ route('attendance.manual-checkout', [$hearing, $registration]) }}" method="POST" onsubmit="return confirm('Manually check out {{ addslashes($registration->participant_name) }} as staff?');">
                                                @csrf
                                                <button type="submit" class="attendance-button primary"><i class="fa-solid fa-right-from-bracket"></i> Staff Check-Out</button>
                                            </form>
                                        @else
                                            <span class="attendance-secondary">Completed</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="attendance-empty">No approved participants are registered for this hearing.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
