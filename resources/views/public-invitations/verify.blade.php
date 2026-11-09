@extends('layouts.app')

@section('title', 'Invitation Verification - Legislative Management System')

@section('content')
<div class="container-fluid px-4 py-3">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title mb-0">Hearing Invitation</h4>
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
                    @error('otp')
                        <div class="alert alert-danger" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="mb-4">
                        <h5 class="fw-normal mb-3">{{ $hearingTitle }}</h5>
                        <div class="small text-muted">
                            <div><strong>Legislative Matter:</strong> {{ $hearingLegislativeMatter }}</div>
                            <div><strong>Date:</strong> {{ $hearingDate }}</div>
                            <div><strong>Time:</strong> {{ $hearingStartTime }} - {{ $hearingEndTime }}</div>
                            <div><strong>Venue:</strong> {{ $hearingVenue }}</div>
                        </div>
                    </div>

                    <div class="text-center mb-4">
                        <p class="text-muted mb-2">Please verify that you are</p>
                        <h3 class="fw-semibold mb-3">{{ $stakeholderName }}</h3>
                        @if ($otpRequested)
                            <p class="text-muted mb-2">
                                A verification code was sent to your registered email address.
                            </p>
                            <p class="small text-muted">
                                The code expires in: <strong id="otpCountdown">--:--</strong>
                            </p>
                        @else
                            <p class="text-muted">
                                To continue, we will send a verification code to your registered email address.
                            </p>
                        @endif
                    </div>

                    @if (!$otpRequested)
                        <form action="{{ route('public.invitation.request-otp', $token) }}" method="POST" id="requestOtpForm">
                            @csrf
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg" id="requestOtpButton">
                                    <i class="fas fa-paper-plane me-1"></i>
                                    Send OTP Verification
                                </button>
                            </div>
                        </form>
                    @else
                        <form action="{{ route('public.invitation.verify', $token) }}" method="POST"
                              id="verifyOtpForm" class="needs-validation" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label for="otp" class="form-label">Verification Code</label>
                                <input type="text" class="form-control form-control-lg text-center"
                                       id="otp" name="otp" maxlength="6" minlength="6"
                                       pattern="[0-9]{6}" placeholder="Enter 6-digit code"
                                       autocomplete="one-time-code" inputmode="numeric" required>
                                <div class="invalid-feedback">
                                    Please enter a valid 6-digit verification code.
                                </div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg" id="verifyOtpButton">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Verify OTP
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-3">
                            <small class="text-muted">
                                @if ($resendAvailableAt)
                                    <span id="resendCountdownText">
                                        Resend available in: <strong id="resendCountdown">--:--</strong>
                                    </span>
                                    <span id="resendAvailableText" class="d-none">You can request a new OTP now.</span>
                                @endif
                            </small>
                        </div>

                        <form action="{{ route('public.invitation.request-otp', $token) }}" method="POST" class="mt-2" id="resendOtpForm">
                            @csrf
                            <div class="d-grid">
                                <button type="submit" class="btn btn-outline-primary" id="resendOtpButton" disabled>
                                    <i class="fas fa-redo me-1"></i>
                                    Resend OTP
                                </button>
                            </div>
                        </form>
                    @endif

                    <div class="text-center mt-3">
                        <small class="text-muted">
                            Invitation expires: {{ $tokenExpiresAt->format('M d, Y H:i') }}
                        </small>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3">
                <small class="text-muted">
                    Didn't receive the code? <a href="{{ route('hearings.index') }}">Request a new invitation</a>
                </small>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const requestForm = document.getElementById('requestOtpForm');
    const requestButton = document.getElementById('requestOtpButton');
    if (requestForm && requestButton) {
        requestForm.addEventListener('submit', function () {
            requestButton.disabled = true;
            requestButton.textContent = 'Sending OTP...';
        });
    }

    const verifyForm = document.getElementById('verifyOtpForm');
    const verifyButton = document.getElementById('verifyOtpButton');
    if (verifyForm && verifyButton) {
        verifyForm.addEventListener('submit', function (event) {
            if (!verifyForm.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            verifyForm.classList.add('was-validated');
            if (verifyForm.checkValidity()) {
                verifyButton.disabled = true;
                verifyButton.textContent = 'Verifying...';
            }
        });
    }

    @if ($otpRequested && $otpExpiresAt && $resendAvailableAt)
        const otpExpiresAt = new Date(@json($otpExpiresAt->toIso8601String())).getTime();
        const resendAvailableAt = new Date(@json($resendAvailableAt->toIso8601String())).getTime();
        const otpCountdown = document.getElementById('otpCountdown');
        const otpInput = document.getElementById('otp');
        const verifyOtpButton = document.getElementById('verifyOtpButton');
        const resendCountdown = document.getElementById('resendCountdown');
        const resendCountdownText = document.getElementById('resendCountdownText');
        const resendAvailableText = document.getElementById('resendAvailableText');
        const resendOtpButton = document.getElementById('resendOtpButton');

        function formatRemainingTime(milliseconds) {
            const seconds = Math.max(0, Math.ceil(milliseconds / 1000));
            return String(Math.floor(seconds / 60)).padStart(2, '0') + ':' +
                String(seconds % 60).padStart(2, '0');
        }

        function updateCountdowns() {
            const otpRemaining = otpExpiresAt - Date.now();
            if (otpCountdown) {
                otpCountdown.textContent = otpRemaining <= 0
                    ? 'Expired'
                    : formatRemainingTime(otpRemaining);
            }
            if (otpRemaining <= 0) {
                if (otpInput) {
                    otpInput.disabled = true;
                    otpInput.value = '';
                }
                if (verifyOtpButton) {
                    verifyOtpButton.disabled = true;
                }
            }

            const resendRemaining = resendAvailableAt - Date.now();
            if (resendRemaining > 0) {
                if (resendCountdown) {
                    resendCountdown.textContent = formatRemainingTime(resendRemaining);
                }
            } else {
                if (resendCountdownText) {
                    resendCountdownText.classList.add('d-none');
                }
                if (resendAvailableText) {
                    resendAvailableText.classList.remove('d-none');
                }
                if (resendOtpButton) {
                    resendOtpButton.disabled = false;
                }
            }
        }

        updateCountdowns();
        const countdownInterval = setInterval(function () {
            updateCountdowns();
            if (Date.now() >= resendAvailableAt && Date.now() >= otpExpiresAt) {
                clearInterval(countdownInterval);
            }
        }, 1000);

        const resendForm = document.getElementById('resendOtpForm');
        if (resendForm && resendOtpButton) {
            resendForm.addEventListener('submit', function () {
                resendOtpButton.disabled = true;
                resendOtpButton.textContent = 'Sending OTP...';
            });
        }
    @endif
});
</script>
@endpush