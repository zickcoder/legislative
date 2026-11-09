@extends('layouts.public-feedback')

@section('title', 'Postpone Hearing')

@section('content')
    @include('hearings.partials.scheduling-styles')

    <div class="hs-page">
        <section class="pf-page-heading">
            <div>
                <a href="{{ route('hearings.show', $hearing) }}" class="pf-back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back to Hearing</span>
                </a>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 01 / POSTPONE HEARING</span>
                <h1>Postpone Hearing</h1>
                <p>Record why the hearing is being postponed and provide its new schedule.</p>
            </div>
            <div class="pf-heading-meta">
                <span class="pf-heading-meta-label">CURRENT HEARING</span>
                <strong>{{ str_pad((string) $hearing->id, 4, '0', STR_PAD_LEFT) }}</strong>
            </div>
        </section>

        @if ($errors->any())
            <div class="hs-alert pf-alert pf-alert-error mb-3" role="alert">
                <strong>Please review the highlighted fields.</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="hs-form-shell">
            <form action="{{ route('hearings.postpone', $hearing) }}" method="POST" class="hs-form-card">
                @csrf

                <div class="pf-card-header px-0 pt-0">
                    <div>
                        <span class="pf-section-kicker">HEARING TO POSTPONE</span>
                        <h2>{{ $hearing->title }}</h2>
                    </div>
                    <span class="hs-status hs-{{ $hearing->effective_status }}">{{ str($hearing->effective_status)->headline() }}</span>
                </div>

                <div class="hs-info-grid mb-4">
                    <div class="hs-info-item">
                        <div class="hs-info-label">Current Date</div>
                        <div class="hs-info-value">{{ $hearing->hearing_date?->format('M d, Y') ?? $hearing->hearing_date }}</div>
                    </div>
                    <div class="hs-info-item">
                        <div class="hs-info-label">Current Time</div>
                        <div class="hs-info-value">{{ \Carbon\Carbon::parse($hearing->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($hearing->end_time)->format('g:i A') }}</div>
                    </div>
                    <div class="hs-info-item hs-info-wide">
                        <div class="hs-info-label">Venue</div>
                        <div class="hs-info-value">{{ $hearing->venue }}</div>
                    </div>
                </div>

                <div class="hs-form-grid">
                    <div class="hs-field hs-field-full">
                        <label for="reason">Why Postpone? <span>*</span></label>
                        <textarea id="reason" name="reason" rows="5" required maxlength="5000" placeholder="Explain why the hearing must be postponed.">{{ old('reason') }}</textarea>
                        @error('reason')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <span class="pf-section-kicker">NEW SCHEDULE</span>
                        <div class="hs-help mb-2">The same hearing record will be updated with the new schedule below.</div>
                    </div>

                    <div class="hs-field">
                        <label for="hearing_date">New Hearing Date <span>*</span></label>
                        <input type="date" id="hearing_date" name="hearing_date" value="{{ old('hearing_date', $hearing->hearing_date?->format('Y-m-d')) }}" required>
                        @error('hearing_date')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="start_time">New Start Time <span>*</span></label>
                        <input type="time" id="start_time" name="start_time" value="{{ old('start_time', $hearing->start_time) }}" required>
                        @error('start_time')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="end_time">New End Time <span>*</span></label>
                        <input type="time" id="end_time" name="end_time" value="{{ old('end_time', $hearing->end_time) }}" required>
                        @error('end_time')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <div class="hs-danger-note">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            The hearing reference remains the same. Only its schedule and status will be updated.
                        </div>
                    </div>

                    <div class="hs-field hs-field-full">
                        <div class="hs-form-actions">
                            <a href="{{ route('hearings.show', $hearing) }}" class="pf-action">Cancel</a>
                            <button type="submit" class="pf-action pf-action-primary">
                                <i class="fa-solid fa-calendar-days"></i>
                                Confirm Postponement
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
