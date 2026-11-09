@extends('layouts.app')

@section('title', 'Hearing Registrations - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
        <h1 class="h2">Hearing Registrations</h1>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($registrations->isEmpty())
        <div class="alert alert-info">
            No registrations found.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-sm align-middle">
                <thead>
                    <tr>
                        <th>Participant Name</th>
                        <th>Participant Type</th>
                        <th>Hearing</th>
                        <th>Organization</th>
                        <th>Email</th>
                        <th>Registration Status</th>
                        <th>Registered At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registrations as $registration)
                        <tr>
                            <td>{{ $registration->participant_name }}</td>
                            <td>
                                <span class="badge bg-{{ $registration->participant_type === 'public' ? 'info' : 'secondary' }} fs-6">
                                    {{ ucfirst($registration->participant_type) }}
                                </span>
                            </td>
                            <td>
                                {{ $registration->hearing ? $registration->hearing->title : '<span class="text-muted">N/A</span>' }}
                            </td>
                            <td>{{ $registration->organization ?? '&ndash;' }}</td>
                            <td>{{ $registration->participant_email ?? '&ndash;' }}</td>
                            <td>
                                <span class="badge bg-{{ [
                                    'pending' => 'warning',
                                    'approved' => 'success',
                                    'rejected' => 'danger',
                                    'cancelled' => 'secondary'
                                ][$registration->registration_status] ?? 'secondary' }} fs-6">
                                    {{ ucfirst($registration->registration_status) }}
                                </span>
                            </td>
                            <td>
                                @if ($registration->registered_at)
                                    {{ $registration->registered_at->format('M d, Y H:i') }}
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('hearing-registrations.show', $registration) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i> View
                                </a>
                                @if ($registration->registration_status === 'pending' &&
                                     (auth()->user()->role?->name === 'super_admin' ||
                                      auth()->user()->role?->name === 'legislative_officer' ||
                                      auth()->user()->role?->name === 'staff_member'))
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
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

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