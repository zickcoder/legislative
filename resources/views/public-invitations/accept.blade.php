@extends('layouts.app')

@section('title', 'Accept Invitation - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            {{-- Hearing Summary Card --}}
            <div class="card mb-3 border-0 shadow-sm">
                <div class="card-body bg-light rounded-3 py-3 px-4">
                    <div class="small text-muted text-uppercase fw-bold mb-1" style="letter-spacing:.06em">Hearing Details</div>
                    <h5 class="mb-2 fw-bold text-dark">{{ $hearingTitle }}</h5>
                    <div class="small text-muted">
                        <div><i class="fas fa-gavel me-1"></i> {{ $hearingLegislativeMatter }}</div>
                        <div><i class="fas fa-calendar me-1"></i> {{ is_object($hearingDate) ? $hearingDate->format('M d, Y') : $hearingDate }}</div>
                        <div><i class="fas fa-clock me-1"></i> {{ $hearingStartTime }} &ndash; {{ $hearingEndTime }}</div>
                        <div><i class="fas fa-location-dot me-1"></i> {{ $hearingVenue }}</div>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-white border-bottom">
                    <h4 class="card-title mb-0 fw-bold">
                        <i class="fas fa-user-check me-2 text-success"></i>Confirm and Accept Invitation
                    </h4>
                    <p class="text-muted small mb-0 mt-1">Please verify your details below before accepting. These will be recorded for the hearing session.</p>
                </div>
                <div class="card-body">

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

                    <form action="{{ route('public.invitation.accept.store', $token) }}" method="POST" class="needs-validation" novalidate>
                        @csrf

                        {{-- Invitee Identity Confirmation --}}
                        <div class="mb-3">
                            <label for="confirmed_name" class="form-label fw-semibold">
                                Full Name <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('confirmed_name') is-invalid @enderror"
                                   id="confirmed_name"
                                   name="confirmed_name"
                                   value="{{ old('confirmed_name', $stakeholderName) }}"
                                   maxlength="150"
                                   required>
                            <div class="form-text text-muted">Confirm your full name as it will appear on the attendance record.</div>
                            @error('confirmed_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="confirmed_organization" class="form-label fw-semibold">Organization / Agency</label>
                            <input type="text"
                                   class="form-control @error('confirmed_organization') is-invalid @enderror"
                                   id="confirmed_organization"
                                   name="confirmed_organization"
                                   value="{{ old('confirmed_organization', $stakeholderOrganization) }}"
                                   maxlength="150">
                            @error('confirmed_organization')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="confirmed_contact" class="form-label fw-semibold">Contact Number</label>
                            <input type="text"
                                   class="form-control @error('confirmed_contact') is-invalid @enderror"
                                   id="confirmed_contact"
                                   name="confirmed_contact"
                                   value="{{ old('confirmed_contact') }}"
                                   maxlength="50"
                                   placeholder="e.g. 09171234567">
                            @error('confirmed_contact')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Consent notice --}}
                        <div class="alert alert-info py-2 px-3 small mb-4">
                            <i class="fas fa-circle-info me-1"></i>
                            By submitting, you confirm that the information above is accurate and that you agree to attend
                            <strong>{{ $hearingTitle }}</strong> on {{ is_object($hearingDate) ? $hearingDate->format('M d, Y') : $hearingDate }}.
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-check me-2"></i>Confirm and Accept Invitation
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="text-center mt-2">
                <a href="{{ route('hearings.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back to Hearings
                </a>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('.needs-validation');
        Array.from(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton && form.checkValidity()) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
                }
                form.classList.add('was-validated');
            }, false);
        });
    });
</script>
@endpush
