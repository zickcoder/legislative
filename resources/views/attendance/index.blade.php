@extends('layouts.public-feedback')

@section('title', $mode === 'internal' ? 'Attendance Tracking' : 'Your Attendance')

@section('content')
    @include('attendance.partials.attendance-styles')

    @if ($mode === 'public')
        <div class="container-fluid px-4 py-4">
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="attendance-panel p-4 p-lg-5">
                <div class="attendance-kicker mb-2">Participant Attendance</div>
                <h1 class="mb-2">Your Attendance</h1>

                @if (!$registration)
                    <p class="text-muted mb-0">{{ $message ?? 'Your approved attendance registration could not be found.' }}</p>
                @else
                    <div class="attendance-detail-grid mt-4">
                        <div class="attendance-detail-card">
                            <div class="attendance-detail-label">Participant</div>
                            <div class="attendance-detail-value">{{ $registration->participant_name }}</div>
                        </div>
                        <div class="attendance-detail-card">
                            <div class="attendance-detail-label">Hearing</div>
                            <div class="attendance-detail-value">{{ $hearing->title }}</div>
                        </div>
                        <div class="attendance-detail-card">
                            <div class="attendance-detail-label">Check-In</div>
                            <div class="attendance-detail-value">{{ $attendance?->check_in_at?->format('M d, Y g:i A') ?? 'Not checked in' }}</div>
                        </div>
                        <div class="attendance-detail-card">
                            <div class="attendance-detail-label">Check-Out</div>
                            <div class="attendance-detail-value">{{ $attendance?->check_out_at?->format('M d, Y g:i A') ?? 'Not checked out' }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @else
        @php
            $filters = $filters ?? ['search' => '', 'date_from' => '', 'date_to' => ''];
            $hearings = $hearings ?? collect();
            $completedHearings = $completedHearings ?? collect();
            $ongoingCount = $hearings->filter(fn($h) => $h->effective_status === 'ongoing')->count();
            $scheduledCount = $hearings->filter(fn($h) => $h->effective_status === 'scheduled')->count();
            $completedCount = $completedHearings->count();
        @endphp

        <div class="container-fluid px-4 py-4 attendance-page">
            @if (session('error'))
                <div class="attendance-alert alert alert-danger mb-3">{{ session('error') }}</div>
            @endif
            @if (session('success'))
                <div class="attendance-alert alert alert-success mb-3">{{ session('success') }}</div>
            @endif

            <section class="mb-4">
                <div class="attendance-kicker mb-2">MODULE 03</div>
                <div class="d-flex justify-content-between align-items-end gap-3 flex-wrap">
                    <div>
                        <h1 class="mb-2">Attendance Tracking</h1>
                        <p class="text-muted mb-0">Monitor scheduled and upcoming hearings and open their attendance records.</p>
                    </div>
                    <div class="d-flex gap-4 flex-wrap">
                        <div class="attendance-stat">
                            <div class="value">{{ $hearings->count() }}</div>
                            <div class="label">Visible Hearings</div>
                        </div>
                        <div class="attendance-stat">
                            <div class="value">{{ $scheduledCount }}</div>
                            <div class="label">Scheduled</div>
                        </div>
                        <div class="attendance-stat">
                            <div class="value">{{ $ongoingCount }}</div>
                            <div class="label">Ongoing</div>
                        </div>
                        <div class="attendance-stat">
                            <div class="value">{{ $completedCount }}</div>
                            <div class="label">Completed</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="attendance-filter-card p-3 p-lg-4 mb-4">
                <form method="GET" action="{{ route('attendance.index') }}" class="attendance-toolbar">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-bold text-muted">Filter Hearing</label>
                        <input type="text" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="Search title, legislative matter, or venue">
                    </div>
                    <div>
                        <label class="form-label small fw-bold text-muted">From</label>
                        <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                    </div>
                    <div>
                        <label class="form-label small fw-bold text-muted">To</label>
                        <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="attendance-button primary">Apply Filter</button>
                        <a href="{{ route('attendance.index') }}" class="attendance-button">Reset</a>
                    </div>
                </form>
            </section>

            <section class="attendance-panel overflow-hidden">
                <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="attendance-kicker mb-1">HEARING MONITOR</div>
                        <h2 class="h4 mb-0">Scheduled / Upcoming Hearings</h2>
                    </div>
                    <span class="small text-muted">{{ $hearings->count() }} record(s)</span>
                </div>

                <div class="table-responsive">
                    <table class="table attendance-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hearing</th>
                                <th>Details</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Venue</th>
                                <th>Participants</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($hearings as $hearing)
                                @php $status = $hearing->effective_status; @endphp
                                <tr class="attendance-row" tabindex="0" role="link" data-href="{{ route('attendance.hearing', $hearing) }}">
                                    <td class="attendance-id">{{ str_pad((string)$hearing->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <div class="attendance-title">{{ $hearing->title }}</div>
                                        <div class="attendance-secondary">{{ $hearing->legislative_matter }}</div>
                                    </td>
                                    <td>
                                        <div class="attendance-secondary">{{ $hearing->description ?: 'No additional description.' }}</div>
                                    </td>
                                    <td>{{ $hearing->hearing_date->format('M d, Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }}</td>
                                    <td>{{ $hearing->venue }}</td>
                                    <td>{{ $hearing->approved_registrations_count }}</td>
                                    <td>
                                        <span class="attendance-badge {{ $status === 'ongoing' ? 'ongoing' : 'scheduled' }}">
                                            <i class="fa-solid fa-circle"></i>{{ str($status)->headline() }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('attendance.hearing', $hearing) }}" class="attendance-button" onclick="event.stopPropagation();">
                                            <i class="fa-solid fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="attendance-empty">No scheduled or upcoming hearings match the current filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="attendance-panel overflow-hidden mt-4">
                <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="attendance-kicker mb-1">ATTENDANCE ARCHIVE</div>
                        <h2 class="h4 mb-0">Completed Hearings</h2>
                    </div>
                    <span class="small text-muted">{{ $completedHearings->count() }} record(s)</span>
                </div>

                <div class="table-responsive">
                    <table class="table attendance-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hearing</th>
                                <th>Details</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Venue</th>
                                <th>Participants</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($completedHearings as $hearing)
                                <tr class="attendance-row" tabindex="0" role="link" data-href="{{ route('attendance.hearing', $hearing) }}">
                                    <td class="attendance-id">{{ str_pad((string)$hearing->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <div class="attendance-title">{{ $hearing->title }}</div>
                                        <div class="attendance-secondary">{{ $hearing->legislative_matter }}</div>
                                    </td>
                                    <td>
                                        <div class="attendance-secondary">{{ $hearing->description ?: 'No additional description.' }}</div>
                                    </td>
                                    <td>{{ $hearing->hearing_date->format('M d, Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }}</td>
                                    <td>{{ $hearing->venue }}</td>
                                    <td>{{ $hearing->approved_registrations_count }}</td>
                                    <td>
                                        <span class="attendance-badge completed">
                                            <i class="fa-solid fa-circle"></i>Completed
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('attendance.hearing', $hearing) }}" class="attendance-button" onclick="event.stopPropagation();">
                                                <i class="fa-solid fa-eye"></i> View
                                            </a>
                                            <a href="{{ route('attendance.export', $hearing) }}" class="attendance-button primary" onclick="event.stopPropagation();">
                                                <i class="fa-solid fa-file-csv"></i> Export CSV
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="attendance-empty">No completed hearings match the current filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    @endif
@endsection

@if ($mode === 'internal')
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.attendance-row[data-href]').forEach(function (row) {
                row.addEventListener('click', function () {
                    window.location.href = row.dataset.href;
                });
                row.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        window.location.href = row.dataset.href;
                    }
                });
            });
        });
    </script>
    @endpush
@endif
