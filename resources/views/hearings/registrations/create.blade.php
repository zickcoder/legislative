@extends('layouts.app')

@section('title', 'Register for Hearing - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
        <h1 class="h2">Register for Hearing</h1>
    </div>

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="public-registration-header">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h1 class="mb-1">{{ $hearing->title }}</h1>
                <p class="mb-0">{{ $hearing->legislative_matter }}</p>
            </div>
            <div class="text-end">
                <span class="badge bg-{{ [
                    'scheduled' => 'info',
                    'postponed' => 'warning',
                    'cancelled' => 'danger',
                    'completed' => 'success'
                ][$hearing->status] ?? 'secondary' }} fs-5">
                    {{ ucfirst($hearing->status) }}
                </span>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card registration-info-card">
                <div class="card-header">
                    <h5 class="mb-0">Date</h5>
                </div>
                <div class="card-body">
                    <p class="lead mb-0">{{ $hearing->hearing_date }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card registration-info-card">
                <div class="card-header">
                    <h5 class="mb-0">Time</h5>
                </div>
                <div class="card-body">
                    <p class="lead mb-0">{{ $hearing->start_time }} - {{ $hearing->end_time }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card registration-info-card">
                <div class="card-header">
                    <h5 class="mb-0">Venue</h5>
                </div>
                <div class="card-body">
                    <p class="lead mb-0">{{ $hearing->venue }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h4 class="mb-0">Hearing Description</h4>
        </div>
        <div class="card-body">
            <p>{{ nl2br($hearing->description) }}</p>
        </div>
    </div>

    <form action="{{ route('public.hearing.registration.store', $hearing) }}" method="POST" class="mt-4 needs-validation" novalidate>
        @csrf

        <div class="mb-3">
            <p class="text-muted">You are registering as a public participant. Your registration will be recorded with participant type: Public and no stakeholder association.</p>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="participant_name" class="form-label required">Participant Name *</label>
                    <input type="text" class="form-control @error('participant_name') is-invalid @enderror" id="participant_name" name="participant_name" value="{{ old('participant_name') }}" required maxlength="255">
                    @error('participant_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="participant_email" class="form-label required">Participant Email *</label>
                    <input type="email" class="form-control @error('participant_email') is-invalid @enderror" id="participant_email" name="participant_email" value="{{ old('participant_email') }}" required maxlength="255">
                    @error('participant_email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="participant_phone" class="form-label">Participant Phone</label>
                    <input type="tel" class="form-control @error('participant_phone') is-invalid @enderror" id="participant_phone" name="participant_phone" value="{{ old('participant_phone') }}" maxlength="50" inputmode="tel">
                    @error('participant_phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="organization" class="form-label">Organization</label>
                    <input type="text" class="form-control @error('organization') is-invalid @enderror" id="organization" name="organization" value="{{ old('organization') }}" maxlength="255">
                    @error('organization')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="notes" class="form-label">Notes</label>
            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
            @error('notes')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
            <a href="{{ url()->previous() ?? route('welcome') }}" class="btn btn-outline-secondary me-md-2">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Submit Registration
            </button>
        </div>
    </form>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Bootstrap validation
        const forms = document.querySelectorAll('.needs-validation')
        Array.from(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                } else {
                    // Disable submit button to prevent double submission
                    const submitButton = form.querySelector('button[type="submit"]')
                    if (submitButton) {
                        submitButton.disabled = true
                        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...'
                    }
                }
                form.classList.add('was-validated')
            }, false)
        })
    })
    </script>
    @endpush
@endsection