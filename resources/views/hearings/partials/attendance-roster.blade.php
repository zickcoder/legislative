<div
    class="card mb-4"
    id="registeredParticipants"
    data-attendance-roster-url="{{ route('hearings.attendance-roster', $hearing) }}"
>
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h4 mb-1">Attendance roster</h2>
            <p class="small text-muted mb-0">Approved participants for this hearing</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted">Check-In session</span>
            @if ($attendanceRoster['checkInSessionActive'])
                <span class="badge bg-success">Active</span>
                @if ($attendanceRoster['checkInSessionExpiresAt'])
                    <span class="small text-muted">
                        Expires {{ $attendanceRoster['checkInSessionExpiresAt']->format('g:i A') }}
                    </span>
                @endif
            @else
                <span class="badge bg-secondary">Inactive</span>
            @endif
        </div>
    </div>

    <div class="card-body pb-0">
        <dl class="row g-0 text-center mb-3">
            <div class="col-6 col-lg border-end mb-3">
                <dt class="small fw-normal text-muted">Approved participants</dt>
                <dd class="h4 mb-0" data-roster-count="approved">{{ $attendanceRoster['approvedCount'] }}</dd>
            </div>
            <div class="col-6 col-lg border-end mb-3">
                <dt class="small fw-normal text-muted">Checked in</dt>
                <dd class="h4 mb-0 text-success" data-roster-count="checked-in">{{ $attendanceRoster['checkedInCount'] }}</dd>
            </div>
            <div class="col-6 col-lg border-end mb-3">
                <dt class="small fw-normal text-muted">Not checked in</dt>
                <dd class="h4 mb-0" data-roster-count="not-checked-in">{{ $attendanceRoster['notCheckedInCount'] }}</dd>
            </div>
            <div class="col-6 col-lg border-end mb-3">
                <dt class="small fw-normal text-muted">Late</dt>
                <dd class="h4 mb-0 text-warning" data-roster-count="late">{{ $attendanceRoster['lateCount'] }}</dd>
            </div>
            <div class="col-6 col-lg mb-3">
                <dt class="small fw-normal text-muted">No-show</dt>
                <dd class="h4 mb-0 text-danger" data-roster-count="no-show">{{ $attendanceRoster['noShowCount'] }}</dd>
            </div>
        </dl>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Participant</th>
                    <th scope="col">Type</th>
                    <th scope="col">Registration</th>
                    <th scope="col">Attendance</th>
                    <th scope="col">Timing</th>
                    <th scope="col">Check-in</th>
                    <th scope="col">Check-in type</th>
                    <th scope="col">Check-out</th>
                    <th scope="col">Check-out type</th>
                    <th scope="col">Checkout state</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attendanceRoster['registrations'] as $participant)
                    @php
                        $attendance = $participant->attendance;
                        $hasCheckedIn = $attendance?->check_in_at !== null;
                        $isNoShow = !$hasCheckedIn
                            && $attendance
                            && ($attendance->attendance_timing === 'no_show' || $attendance->status === 'absent');
                        $hasAttendanceActivity = $hasCheckedIn
                            || $attendance?->check_out_at !== null
                            || $attendance?->status === 'present'
                            || $attendance?->check_in_type !== null
                            || $attendance?->attendance_timing !== null;
                        $canMarkNoShow = !$hasAttendanceActivity
                            && !$isNoShow
                            && !in_array($attendance?->checkout_state, ['checked_out', 'missing', 'manually_resolved'], true);
                    @endphp
                    <tr data-registration-id="{{ $participant->id }}">
                        <td class="fw-semibold">{{ $participant->participant_name }}</td>
                        <td>{{ ucfirst($participant->participant_type) }}</td>
                        <td><span class="badge bg-success">Approved</span></td>
                        <td>
                            @if ($isNoShow)
                                <span class="badge bg-danger">No Show</span>
                            @elseif ($attendance?->check_out_at)
                                <span class="badge bg-primary">Checked Out</span>
                            @elseif ($hasCheckedIn && $attendance->checkout_state === 'missing')
                                <span class="badge bg-warning text-dark">Missing Checkout</span>
                            @elseif ($hasCheckedIn)
                                <span class="badge bg-success">{{ 'Present' . ($attendance->attendance_timing
                                    ? ' / ' . ucfirst(str_replace('_', ' ', $attendance->attendance_timing))
                                    : '') }}</span>
                            @else
                                <span class="text-muted">Not Checked In</span>
                            @endif
                        </td>
                        <td>
                            @if ($hasCheckedIn)
                                {{ $attendance->attendance_timing
                                    ? ucfirst(str_replace('_', ' ', $attendance->attendance_timing))
                                    : '—' }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $attendance?->check_in_at?->format('g:i A') ?? '—' }}</td>
                        <td>{{ $attendance?->check_in_type === 'qr'
                            ? 'QR'
                            : ($attendance?->check_in_type
                                ? ucfirst(str_replace('_', ' ', $attendance->check_in_type))
                                : '—') }}
                        </td>
                        <td>{{ $attendance?->check_out_at?->format('g:i A') ?? '—' }}</td>
                        <td>{{ $attendance?->check_out_type ? ucfirst(str_replace('_', ' ', $attendance->check_out_type)) : '—' }}</td>
                        <td>
                            @if (!$hasCheckedIn)
                                {{ $isNoShow ? 'No Show' : '—' }}
                            @elseif ($attendance->check_out_at || $attendance->checkout_state === 'checked_out')
                                <span class="badge bg-success">Checked Out</span>
                            @elseif ($attendance->checkout_state === 'missing')
                                <span class="badge bg-warning text-dark">Missing Checkout</span>
                            @elseif ($attendance->checkout_state === 'manually_resolved')
                                <span class="badge bg-secondary">Resolved</span>
                            @else
                                <span class="text-muted">Pending</span>
                            @endif
                        </td>
                        <td>
                            @if ($canMarkNoShow && $attendanceRoster['checkInWindowClosed'])
                                <form
                                    action="{{ route('hearings.attendance.mark-no-show', [$hearing, $participant]) }}"
                                    method="POST"
                                    onsubmit="return confirm('Confirm this participant did not attend?')"
                                >
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Mark No Show
                                    </button>
                                </form>
                            @elseif ($canMarkNoShow)
                                <span class="small text-muted">Available after the scheduled hearing end</span>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center text-muted py-4">
                            No approved participants are registered for this hearing yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p id="attendanceRosterRefreshStatus" class="small text-muted px-3 pt-2 mb-0" role="status" aria-live="polite"></p>
</div>
