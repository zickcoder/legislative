@extends('layouts.app')

@section('title', 'Check-In QR')

@section('content')
    <div class="container py-5">
        <div class="mx-auto" style="max-width: 38rem;">
            @if (!$qrIsValid)
                <section class="border-start border-5 border-danger bg-white p-4 p-md-5 shadow-sm" aria-labelledby="scan-result-title">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger"
                              style="width: 3rem; height: 3rem;" aria-hidden="true">
                            <i class="fas fa-times"></i>
                        </span>
                        <h1 id="scan-result-title" class="h3 mb-0">This check-in QR is no longer valid</h1>
                    </div>
                    <p class="text-muted mb-0">
                        The code may have expired, been refreshed, or ended. Ask hearing staff to display the current check-in QR.
                    </p>
                </section>
            @elseif (!$registration)
                <section class="border-start border-5 border-warning bg-white p-4 p-md-5 shadow-sm" aria-labelledby="scan-result-title">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning"
                              style="width: 3rem; height: 3rem;" aria-hidden="true">
                            <i class="fas fa-user-lock"></i>
                        </span>
                        <h1 id="scan-result-title" class="h3 mb-0">No approved registration found</h1>
                    </div>
                    <p class="text-muted mb-3">
                        This QR is active for <strong>{{ $hearing->title }}</strong>, but there is no approved participant registration for this hearing in your session.
                    </p>
                    <p class="small text-muted mb-0">
                        Check that you registered for this hearing and that staff approved your registration.
                    </p>
                </section>
            @else
                <section class="border-start border-5 border-success bg-white p-4 p-md-5 shadow-sm" aria-labelledby="scan-result-title">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success"
                              style="width: 3rem; height: 3rem;" aria-hidden="true">
                            <i class="fas fa-check"></i>
                        </span>
                        <div>
                            <h1 id="scan-result-title" class="h3 mb-1">Check-in QR is valid</h1>
                            <p class="text-muted mb-0">This code is active for the hearing below.</p>
                        </div>
                    </div>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Hearing</dt>
                        <dd class="col-sm-8">{{ $hearing->title }}</dd>

                        <dt class="col-sm-4">Participant</dt>
                        <dd class="col-sm-8">{{ $registration->participant_name }}</dd>

                        <dt class="col-sm-4">Session</dt>
                        <dd class="col-sm-8">Check-In</dd>

                        <dt class="col-sm-4">Eligibility</dt>
                        <dd class="col-sm-8">Approved registration</dd>

                        <dt class="col-sm-4">Code expires</dt>
                        <dd class="col-sm-8">{{ $session->expires_at->format('M j, Y g:i:s A') }}</dd>
                    </dl>

                    <p class="small text-muted mt-4 mb-0">
                        Your registration is eligible for this hearing. Check in while the hearing window is open.
                    </p>

                    <div class="mt-4 pt-4 border-top">
                        <h2 class="h5">Check in</h2>
                        <p class="text-muted">
                            Confirm your location to complete check-in. Your device must allow location access.
                        </p>
                        <p class="small text-muted">
                            Location is reported by your browser and may be inaccurate or manipulated; it is not cryptographic proof of physical presence.
                        </p>
                        <form
                            id="qrCheckInForm"
                            action="{{ route('attendance.check-in-qr.check-in', ['token' => request()->route('token')]) }}"
                            method="POST"
                        >
                            @csrf
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                            <input type="hidden" name="accuracy">
                            <button type="submit" class="btn btn-primary" id="qrCheckInButton">
                                Check In
                            </button>
                            <p id="qrCheckInResult" class="mt-3 mb-0" role="status" aria-live="polite"></p>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
