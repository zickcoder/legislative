@extends('layouts.app')

@section('title', 'Check-Out QR')

@section('content')
    <div class="container py-5">
        <div class="mx-auto" style="max-width: 38rem;">
            @if ($checkoutStatus === 'ready')
                <section class="border-start border-5 border-success bg-white p-4 p-md-5 shadow-sm" aria-labelledby="checkout-result-title">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success"
                              style="width: 3rem; height: 3rem;" aria-hidden="true">
                            <i class="fas fa-check"></i>
                        </span>
                        <div>
                            <h1 id="checkout-result-title" class="h3 mb-1">Ready for Check-Out</h1>
                            <p class="text-muted mb-0">Your check-in is confirmed for this hearing.</p>
                        </div>
                    </div>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Hearing</dt>
                        <dd class="col-sm-8">{{ $hearing->title }}</dd>

                        <dt class="col-sm-4">Participant</dt>
                        <dd class="col-sm-8">{{ $registration->participant_name }}</dd>

                        <dt class="col-sm-4">Check-in time</dt>
                        <dd class="col-sm-8">{{ $attendance->check_in_at->format('M j, Y g:i A') }}</dd>

                        <dt class="col-sm-4">Check-out</dt>
                        <dd class="col-sm-8" id="qrCheckOutTime">Not recorded</dd>
                    </dl>

                    <p class="small text-muted mt-4 mb-0">
                        Confirm below to record your check-out. The record changes only after the server accepts it.
                    </p>
                    <form
                        id="qrCheckOutForm"
                        action="{{ route('attendance.check-out-qr.complete', ['token' => request()->route('token')]) }}"
                        method="POST"
                        class="mt-4 pt-4 border-top"
                    >
                        @csrf
                        <button type="submit" class="btn btn-primary" id="qrCheckOutButton">
                            Check Out
                        </button>
                        <p id="qrCheckOutResult" class="mt-3 mb-0" role="status" aria-live="polite"></p>
                    </form>
                </section>
            @else
                @php
                    [$title, $message] = match ($checkoutStatus) {
                        'registration_unavailable' => [
                            'No approved registration found',
                            'There is no approved registration for this hearing in your participant session.',
                        ],
                        'attendance_unavailable' => [
                            'Check-in record not found',
                            'No attendance record was found for your approved registration for this hearing.',
                        ],
                        'not_checked_in' => [
                            'Check-in required',
                            'You must have a recorded check-in before you can check out.',
                        ],
                        'already_checked_out' => [
                            'Already checked out',
                            'A check-out has already been recorded for this hearing.',
                        ],
                        'checkout_not_open' => [
                            'Checkout Not Yet Open',
                            'Check-out is not open yet. Wait until the scheduled or authorized check-out time.',
                        ],
                        'checkout_missing' => [
                            'Checkout Period Ended / Missing',
                            'The check-out period has ended. Check-out is no longer available; hearing staff can review your attendance record.',
                        ],
                        'invalid_qr' => [
                            'QR Expired or Inactive',
                            'This check-out QR has expired, is inactive, or has been replaced. Ask hearing staff to display the current code.',
                        ],
                        default => [
                            'This check-out QR is no longer valid',
                            'The code may have expired, been refreshed, or ended. Ask hearing staff to display the current check-out QR.',
                        ],
                    };
                @endphp
                <section class="border-start border-5 border-warning bg-white p-4 p-md-5 shadow-sm" aria-labelledby="checkout-result-title">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning"
                              style="width: 3rem; height: 3rem;" aria-hidden="true">
                            <i class="fas fa-exclamation"></i>
                        </span>
                        <h1 id="checkout-result-title" class="h3 mb-0">{{ $title }}</h1>
                    </div>
                    <p class="text-muted mb-0">{{ $message }}</p>
                </section>
            @endif
        </div>
    </div>
@endsection
