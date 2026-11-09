@extends('layouts.public-feedback')

@section('title', 'Hearing Scheduling')

@section('content')
    @include('hearings.partials.scheduling-styles')

    <div class="hs-page">
        <section class="pf-page-heading">
            <div>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 01</span>
                <h1>Hearing Scheduling</h1>
                <p>Schedule, review, and manage legislative hearings from one central list.</p>
            </div>
            <div class="hs-heading-actions">
                <span class="pf-heading-meta">
                    <span class="pf-heading-meta-label">TOTAL HEARINGS</span>
                    <strong>{{ $hearings->count() }}</strong>
                </span>
                <a href="{{ route('hearings.calendar') }}" class="pf-action">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Calendar View</span>
                </a>
                @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
                    <a href="{{ route('hearings.create') }}" class="hs-add-hearing">
                        <i class="fa-solid fa-plus"></i>
                        <span>Add Hearing</span>
                    </a>
                @endif
            </div>
        </section>

        @if (session('success'))
            <div class="hs-alert pf-alert pf-alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="hs-alert pf-alert pf-alert-error" role="alert">{{ session('error') }}</div>
        @endif

        <section class="hs-table-card">
            <div class="pf-card-header">
                <div>
                    <span class="pf-section-kicker">HEARING LIST</span>
                    <h2>Scheduled Hearings</h2>
                </div>
                <span class="pf-record-count">
                    <span>{{ $hearings->count() }}</span>
                    {{ $hearings->count() === 1 ? 'record' : 'records' }}
                </span>
            </div>

            @if($hearings->isEmpty())
                <div class="hs-empty py-5">
                    <i class="fa-regular fa-calendar-xmark fa-2x mb-3"></i>
                    <div class="fw-semibold">No hearings have been scheduled.</div>
                    @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
                        <a href="{{ route('hearings.create') }}" class="pf-action pf-action-primary mt-3 d-inline-flex">
                            <i class="fa-solid fa-plus"></i> Create the first hearing
                        </a>
                    @endif
                </div>
            @else
                <div class="hs-table-wrap">
                    <table class="hs-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hearing Title</th>
                                <th>Legislative Matter</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Venue</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($hearings as $hearing)
                                @php
                                    $status = $hearing->effective_status;
                                    $statusClass = match ($status) {
                                        'scheduled' => 'hs-scheduled',
                                        'postponed' => 'hs-postponed',
                                        'cancelled' => 'hs-cancelled',
                                        'completed' => 'hs-completed',
                                        default => 'hs-inactive',
                                    };
                                    $isCompleted = $status === 'completed';
                                @endphp
                                <tr>
                                    <td class="hs-id">{{ str_pad((string) $hearing->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <div class="hs-primary">{{ $hearing->title }}</div>
                                        <div class="hs-secondary">{{ \Illuminate\Support\Str::limit($hearing->description, 72) }}</div>
                                    </td>
                                    <td>{{ $hearing->legislative_matter }}</td>
                                    <td>{{ $hearing->hearing_date?->format('M d, Y') ?? $hearing->hearing_date }}</td>
                                    <td>
                                        {{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }}
                                        –
                                        {{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }}
                                    </td>
                                    <td>{{ $hearing->venue }}</td>
                                    <td><span class="hs-status {{ $statusClass }}">{{ str($status)->headline() }}</span></td>
                                    <td>
                                        <div class="hs-actions">
                                            <a href="{{ route('hearings.show', $hearing) }}" class="pf-action pf-action-small hs-icon-action" title="View Hearing" aria-label="View Hearing">
                                                <i class="fa-regular fa-eye"></i>
                                            </a>

                                            @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
                                                @if(!$isCompleted)
                                                    <a href="{{ route('hearings.edit', $hearing) }}" class="pf-action pf-action-small hs-icon-action" title="Edit Hearing" aria-label="Edit Hearing">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </a>

                                                    @if(!in_array($status, ['cancelled'], true))
                                                        <a href="{{ route('hearings.postpone.form', $hearing) }}" class="pf-action pf-action-small hs-icon-action" title="Postpone Hearing" aria-label="Postpone Hearing">
                                                            <i class="fa-solid fa-calendar-days"></i>
                                                        </a>
                                                        <button type="button" class="pf-action pf-action-small hs-icon-action" title="Cancel Hearing" aria-label="Cancel Hearing" data-bs-toggle="modal" data-bs-target="#cancelModal{{ $hearing->id }}">
                                                            <i class="fa-solid fa-ban"></i>
                                                        </button>
                                                    @endif

                                                    @if(!in_array($status, ['cancelled'], true))
                                                        <form action="{{ route('hearings.complete', $hearing) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="pf-action pf-action-small hs-icon-action" title="Complete Hearing" aria-label="Complete Hearing" onclick="return confirm('Mark this hearing as completed? Once completed, it will be locked for editing.')">
                                                                <i class="fa-solid fa-check"></i>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    <form action="{{ route('hearings.destroy', $hearing) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="pf-action pf-action-small pf-action-danger hs-icon-action" title="Delete Hearing" aria-label="Delete Hearing" onclick="return confirm('Delete this hearing? This cannot be undone.')">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="pf-table-footer">
                <span>Use View to open the full hearing workflow.</span>
                <span>Completed hearings are locked.</span>
            </div>
        </section>
    </div>

    {{-- Cancellation modals are kept outside the table markup. --}}
    @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
        @foreach($hearings as $hearing)
            @if($hearing->effective_status !== 'completed' && $hearing->effective_status !== 'cancelled')
                <div class="modal fade" id="cancelModal{{ $hearing->id }}" tabindex="-1" aria-labelledby="cancelModalLabel{{ $hearing->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 rounded-4">
                            <form action="{{ route('hearings.cancel', $hearing) }}" method="POST">
                                @csrf
                                <div class="modal-header border-0">
                                    <div>
                                        <span class="pf-section-kicker">HEARING CANCELLATION</span>
                                        <h2 class="modal-title h5 mb-0" id="cancelModalLabel{{ $hearing->id }}">Cancel Hearing</h2>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body pt-0">
                                    <p class="small text-muted">You are cancelling <strong>{{ $hearing->title }}</strong>. A reason is required and will be kept with the hearing record.</p>
                                    <label for="cancelReason{{ $hearing->id }}" class="form-label fw-semibold">Why Cancel? *</label>
                                    <textarea class="form-control" id="cancelReason{{ $hearing->id }}" name="reason" rows="4" required maxlength="5000"></textarea>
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
        @endforeach
    @endif
@endsection
