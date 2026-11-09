@extends('layouts.app')

@section('title', 'Verify OTP - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
        <h1 class="h2">Verify Your Registration</h1>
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

    <div id="otpExpiredNotice" class="alert alert-warning {{ $otpExpired ? '' : 'd-none' }}" role="status">
        Your verification code has expired. Request a new code to continue.
    </div>
    @if (!$otpExpired && $otpExpiresAt)
        <p class="text-muted">
            This code expires at
            <strong id="otpExpiresAt">{{ $otpExpiresAt->format('M j, Y g:i A') }}</strong>.
        </p>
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

    @if (app()->environment('local') && session('dev_otp'))
        <div class="alert alert-info mb-4">
            <h5>Development Only</h5>
            <p><strong>OTP for testing:</strong> {{ session('dev_otp') }}</p>
            <p class="text-muted">This OTP is displayed only in local development environment.</p>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <h4 class="mb-0">{{ $hearing->title }}</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Legislative Matter</h6>
                        <p class="lead">{{ $hearing->legislative_matter }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Date</h6>
                        <p class="lead">{{ $hearing->hearing_date }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Time</h6>
                        <p class="lead">{{ $hearing->start_time }} - {{ $hearing->end_time }}</p>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Venue</h6>
                        <p class="lead">{{ $hearing->venue }}</p>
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
                        ][(in_array($hearing->effective_status, ['scheduled', 'postponed', 'cancelled', 'completed'], true) ? $hearing->effective_status : 'scheduled')] ?? 'secondary' }} fs-5">
                            {{ ucfirst(in_array($hearing->effective_status, ['scheduled', 'postponed', 'cancelled', 'completed'], true) ? $hearing->effective_status : 'scheduled') }}
                        </span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <h6 class="text-muted">Description</h6>
                        <p>{{ nl2br($hearing->description) }}</p>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <h6 class="text-muted">Participant Information</h6>
                <p><strong>Name:</strong> {{ session('public_registration_data.participant_name') }}</p>
                <p><strong>Email:</strong> {{ str_repeat('*', strlen(session('public_registration_data.participant_email')) - 8) }}
                    {{ substr(session('public_registration_data.participant_email'), -8) }}</p>
                @if (session('public_registration_data.participant_phone'))
                    <p><strong>Phone:</strong> {{ session('public_registration_data.participant_phone') }}</p>
                @endif
                @if (session('public_registration_data.organization'))
                    <p><strong>Organization:</strong> {{ session('public_registration_data.organization') }}</p>
                @endif
            </div>

            <form action="{{ route('public.hearing.registration.verify.store', $hearing) }}" method="POST" class="mt-4 needs-validation" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="otp" class="form-label required">Enter the 6-digit OTP sent to your email *</label>
                    <input type="text" class="form-control @error('otp') is-invalid @enderror" id="otp" name="otp" inputmode="numeric" pattern="[0-9]*" size="6" maxlength="6" required autocomplete="one-time-code" @disabled($otpExpired)>
                    @error('otp')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted form-text">
                        Check your email for the OTP. It is valid for {{ $otpLifetimeMinutes }} minutes.
                    </small>
                </div>

                <div class="mb-3">
                    <p class="text-muted">
                        Attempts remaining:
                        <strong>{{ max(0, config('otp.max_attempts') - session('otp_attempts', 0)) }}</strong>
                        of {{ config('otp.max_attempts') }}
                    </p>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="{{ route('public.hearing.registration.create', $hearing) }}" class="btn btn-outline-secondary me-md-2">
                        <i class="fas fa-arrow-left me-1"></i> Back to Form
                    </a>
                    <button type="submit" class="btn btn-primary" id="verifyOtpButton" @disabled($otpExpired)>
                        <i class="fas fa-check me-1"></i> Verify OTP
                    </button>
                </div>
            </form>

            <form
                action="{{ route('public.hearing.registration.resend-otp', $hearing) }}"
                method="POST"
                class="mt-3"
                id="resendOtpForm"
            >
                @csrf
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <small class="text-muted" id="resendOtpCountdown">
                        @if (!$otpCanResend)
                            A new code is available at {{ $otpResendAvailableAt->format('g:i A') }}.
                        @else
                            You can request a new verification code.
                        @endif
                    </small>
                    <button type="submit" class="btn btn-outline-primary" id="resendOtpButton" @disabled(!$otpCanResend)>
                        Resend OTP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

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
                }

                // Disable submit button to prevent double submission
                const submitButton = form.querySelector('button[type="submit"]')
                if (submitButton) {
                    submitButton.disabled = true
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Verifying...'
                }

                form.classList.add('was-validated')
            }, false)
        })

        // OTP input restrictions
        const otpInput = document.getElementById('otp')
        const verifyOtpButton = document.getElementById('verifyOtpButton')
        const resendOtpForm = document.getElementById('resendOtpForm')
        const resendOtpButton = document.getElementById('resendOtpButton')
        const resendOtpCountdown = document.getElementById('resendOtpCountdown')

        @if ($otpExpiresAt)
            const otpExpiresAt = new Date(@json($otpExpiresAt->toIso8601String())).getTime()
        @else
            const otpExpiresAt = Date.now()
        @endif
        const resendAvailableAt = new Date(
            @json($otpResendAvailableAt->toIso8601String())
        ).getTime()

        function updateOtpState() {
            const now = Date.now()
            const otpExpired = now >= otpExpiresAt
            const resendReady = now >= resendAvailableAt

            if (otpInput && otpExpired) {
                otpInput.disabled = true
                otpInput.value = ''
            }
            if (verifyOtpButton && otpExpired) {
                verifyOtpButton.disabled = true
            }
            if (otpExpired) {
                document.getElementById('otpExpiredNotice')?.classList.remove('d-none')
            }
            if (resendOtpButton) {
                resendOtpButton.disabled = !resendReady
            }
            if (resendOtpCountdown) {
                resendOtpCountdown.textContent = resendReady
                    ? 'You can request a new verification code.'
                    : 'A new code can be requested in ' +
                        Math.ceil((resendAvailableAt - now) / 60000) + ' minute(s).'
            }
        }

        updateOtpState()
        const otpStateInterval = setInterval(updateOtpState, 1000)

        if (resendOtpForm && resendOtpButton) {
            resendOtpForm.addEventListener('submit', function () {
                resendOtpButton.disabled = true
                resendOtpButton.textContent = 'Sending...'
            })
        }

        if (otpInput) {
            // Restrict to numeric input only
            otpInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '')

                // Limit to 6 digits
                if (this.value.length > 6) {
                    this.value = this.value.slice(0, 6)
                }
            })

            // Handle paste events
            otpInput.addEventListener('paste', function(e) {
                e.preventDefault()
                const pastedText = (e.clipboardData || window.clipboardData).getData('text')
                const numericText = pastedText.replace(/[^0-9]/g, '')
                this.value = numericText.slice(0, 6)
            })
        }
    })
</script>
@endpush
@endsection