@extends('layouts.app')

@section('title', 'Registration Details - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
        <h1 class="h2">Registration Details</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="{{ route('hearing-registrations.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Registrations
            </a>
            @if ($registration->registration_status === 'pending')
                <div class="btn-group">
                    <form action="{{ route('hearing-registrations.approve', $registration) }}" method="POST" class="me-2">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success dropdown-toggle">
                            <i class="fas fa-check me-1"></i> Approve
                        </button>
                    </form>
                    <form action="{{ route('hearing-registrations.reject', $registration) }}" method="POST" class="me-2"
                        onsubmit="return confirm('Are you sure you want to reject this registration? This action cannot be undone.');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger dropdown-toggle">
                            <i class="fas fa-times me-1"></i> Reject
                        </button>
                    </form>
                    <form action="{{ route('hearing-registrations.cancel', $registration) }}" method="POST"
                        onsubmit="return confirm('Are you sure you want to cancel this registration? This action cannot be undone.');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning dropdown-toggle">
                            <i class="fas fa-ban me-1"></i> Cancel
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="row mb-4">
                <div class="col-12">
                    <h3 class="mb-3">Registration Information</h3>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="text-muted">Participant Name</h6>
                        <p class="lead">{{ $registration->participant_name }}</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="text-muted">Participant Type</h6>
                        <p class="lead">
                            <span class="badge bg-{{ $registration->participant_type === 'public' ? 'info' : 'secondary' }} fs-6">
                                {{ ucfirst($registration->participant_type) }}
                            </span>
                        </p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="text-muted">Email</h6>
                        <p class="lead">{{ $registration->participant_email ?? '<span class="text-muted">Not provided</span>' }}</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="text-muted">Phone</h6>
                        <p class="lead">{{ $registration->participant_phone ?? '<span class="text-muted">Not provided</span>' }}</p>
                    </div>
                </div>
                <div class="col-12">
                    <div class="mb-3">
                        <h6 class="text-muted">Organization</h6>
                        <p class="lead">{{ $registration->organization ?? '<span class="text-muted">Not provided</span>' }}</p>
                    </div>
                </div>
                <div class="col-12">
                    <div class="mb-3">
                        <h6 class="text-muted">Registration Status</h6>
                        <span class="badge bg-{{ [
                            'pending' => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            'cancelled' => 'secondary'
                        ][$registration->registration_status] ?? 'secondary' }} fs-5">
                            {{ ucfirst($registration->registration_status) }}
                        </span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="text-muted">Registered At</h6>
                        <p class="lead">
                            @if ($registration->registered_at)
                                {{ $registration->registered_at->format('M d, Y H:i') }}
                            @else
                                <span class="text-muted">Not recorded</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <h6 class="text-muted">Approved At</h6>
                        <p class="lead">
                            @if ($registration->approved_at)
                                {{ $registration->approved_at->format('M d, Y H:i') }}
                            @else
                                <span class="text-muted">Not approved</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="col-12">
                    <div class="mb-3">
                        <h6 class="text-muted">Notes</h6>
                        <p class="lead">{{ nl2br($registration->notes ?? '') }}</p>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12">
                    <h3 class="mb-3">Hearing</h3>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Title</h6>
                        <p class="lead">{{ $registration->hearing->title }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Legislative Matter</h6>
                        <p class="lead">{{ $registration->hearing->legislative_matter }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Date</h6>
                        <p class="lead">{{ $registration->hearing->hearing_date }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Start Time</h6>
                        <p class="lead">{{ $registration->hearing->start_time }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">End Time</h6>
                        <p class="lead">{{ $registration->hearing->end_time }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Venue</h6>
                        <p class="lead">{{ $registration->hearing->venue }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Status</h6>
                        <span class="badge bg-{{ [
                            'scheduled' => 'info',
                            'postponed' => 'warning',
                            'cancelled' => 'danger',
                            'completed' => 'success'
                        ][$registration->hearing->status] ?? 'secondary' }} fs-5">
                            {{ ucfirst($registration->hearing->status) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <h3 class="mb-3">Stakeholder</h3>
                </div>
                @if ($registration->stakeholder)
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted">Stakeholder Name</h6>
                            <p class="lead">{{ $registration->stakeholder->name }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted">Stakeholder Type</h6>
                            <p class="lead">{{ $registration->stakeholder->stakeholder_type }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted">Organization</h6>
                            <p class="lead">{{ $registration->stakeholder->organization ?? '<span class="text-muted">Not provided</span>' }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted">Contact Details</h6>
                            <p class="lead">
                                {{ $registration->stakeholder->email ?? '<span class="text-muted">No email</span>' }}<br>
                                {{ $registration->stakeholder->phone ?? '<span class="text-muted">No phone</span>' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="col-12">
                        <p class="lead text-muted">This is a public participant.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-header">Registration Overview</h5>
                </div>
                <div class="card-body">
                    <p class="card-text">
                        This registration is for a <strong>{{ ucfirst($registration->participant_type) }}</strong> participant.
                    </p>
                    <hr>
                    <p class="small text-muted">
                        Registration ID: {{ $registration->id }}<br>
                        Hearing ID: {{ $registration->hearing_id }}<br>
                        Stakeholder ID: @if ($registration->stakeholder_id){{ $registration->stakeholder_id }} @else None @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add loading states to form buttons
    const forms = document.querySelectorAll('form[method="POST"]')
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            const submitButtons = form.querySelectorAll('button[type="submit"]')
            submitButtons.forEach(function(button) {
                button.disabled = true
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processing...'
            })
        })
    })
})
</script>
@endpush
@endsection