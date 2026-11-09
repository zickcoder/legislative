@extends('layouts.public-feedback')

@section('title', 'Modify Feedback')

@section('content')
    <section class="pf-form-heading">
        <a href="{{ route('public-feedback.modify') }}" class="pf-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Modify Feedback</span>
        </a>

        <span class="pf-eyebrow">
            <span class="pf-eyebrow-dot"></span> MODULE 04 / EDIT RECORD
        </span>

        <h1>Modify Public Feedback</h1>
        <p>Edit the selected feedback record while keeping all existing information available.</p>
    </section>

    <section class="pf-form-shell">
        <form
            id="publicFeedbackEditForm"
            class="pf-form-card"
            method="POST"
            action="{{ route('public-feedback.update', $feedback) }}"
            novalidate
        >
            @csrf
            @method('PUT')

            <div class="pf-form-grid">

                {{-- Hearing --}}
                <div class="pf-field pf-field-full">
                    <label for="hearing_id">Hearing Title <span>*</span></label>

                    <select
                        name="hearing_id"
                        id="hearing_id"
                        class="pf-control"
                        required
                    >
                        @foreach($hearings as $hearing)
                            <option
                                value="{{ $hearing->id }}"
                                @selected((string) old('hearing_id', $feedback->hearing_id) === (string) $hearing->id)
                            >
                                {{ $hearing->title }}
                            </option>
                        @endforeach
                    </select>

                    <small class="pf-field-help">
                        The selected hearing remains available so you can change it when necessary.
                    </small>

                    @error('hearing_id')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Provider --}}
                <div class="pf-field pf-field-full">
                    <label for="hearing_registration_id">Feedback Provider <span>*</span></label>

                    <select
                        name="hearing_registration_id"
                        id="hearing_registration_id"
                        class="pf-control"
                        required
                    >
                        @foreach($participants as $participant)
                            <option
                                value="{{ $participant->id }}"
                                @selected((string) old('hearing_registration_id', $feedback->hearing_registration_id) === (string) $participant->id)
                            >
                                {{ $participant->participant_name }}
                            </option>
                        @endforeach
                    </select>

                    <small class="pf-field-help">
                        The existing provider is kept selected until you choose another participant.
                    </small>

                    @error('hearing_registration_id')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Feedback type --}}
                <div class="pf-field pf-field-full">
                    <label>Feedback Type <span>*</span></label>

                    <div class="pf-segmented" role="radiogroup" aria-label="Feedback type">
                        <label class="pf-choice">
                            <input
                                type="radio"
                                name="feedback_type"
                                value="Oral Feedback"
                                @checked(old('feedback_type', $feedback->feedback_type) === 'Oral Feedback')
                            >
                            <span>Oral Feedback</span>
                        </label>

                        <label class="pf-choice">
                            <input
                                type="radio"
                                name="feedback_type"
                                value="External Feedback"
                                @checked(old('feedback_type', $feedback->feedback_type) === 'External Feedback')
                            >
                            <span>External Feedback</span>
                        </label>
                    </div>

                    @error('feedback_type')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Title --}}
                <div class="pf-field pf-field-full">
                    <label for="feedbackTitle">Feedback Title <span>*</span></label>

                    <input
                        id="feedbackTitle"
                        name="feedback_title"
                        type="text"
                        class="pf-control"
                        value="{{ old('feedback_title', $feedback->feedback_title) }}"
                        placeholder="Enter a short, clear title for the feedback."
                        maxlength="255"
                        required
                    >

                    @error('feedback_title')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Stance --}}
                <div class="pf-field pf-field-full">
                    <label>Stance <span>*</span></label>

                    <div class="pf-segmented pf-segmented-stance" role="radiogroup" aria-label="Stance">
                        @foreach (['In favor', 'Against', 'Neutral', 'With Ammends'] as $stance)
                            <label class="pf-choice">
                                <input
                                    type="radio"
                                    name="stance"
                                    value="{{ $stance }}"
                                    @checked(old('stance', $feedback->stance) === $stance)
                                >
                                <span>{{ $stance }}</span>
                            </label>
                        @endforeach
                    </div>

                    @error('stance')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Details --}}
                <div class="pf-field pf-field-full">
                    <label for="feedbackDetails">Feedback Details <span>*</span></label>

                    <textarea
                        id="feedbackDetails"
                        name="feedback_details"
                        class="pf-control pf-textarea"
                        rows="8"
                        maxlength="5000"
                        placeholder="Write the complete feedback details here..."
                        required
                    >{{ old('feedback_details', $feedback->feedback_details) }}</textarea>

                    <div class="pf-textarea-footer">
                        <small>Edit the details as needed while preserving the meaning of the original feedback.</small>
                        <span id="feedbackDetailsCounter">0 / 5000</span>
                    </div>

                    @error('feedback_details')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="pf-form-actions">
                <a
                    href="{{ route('public-feedback.modify') }}"
                    class="pf-secondary-btn"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="pf-primary-btn"
                    id="confirmFeedbackButton"
                >
                    <span>Save &amp; Confirm</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>

            <div id="feedbackFormNotice" class="pf-form-notice" hidden></div>
        </form>

        <aside class="pf-form-aside">
            <div class="pf-form-aside-icon">
                <i class="fa-regular fa-pen-to-square"></i>
            </div>

            <span class="pf-section-kicker">EDIT GUIDANCE</span>

            <h2>Keep the record accurate.</h2>

            <p>
                All existing feedback information has been loaded into this form.
                Change only the fields that need correction or updating.
            </p>

            <div class="pf-guidance-list">
                <div><span>01</span><strong>Review hearing</strong></div>
                <div><span>02</span><strong>Review provider</strong></div>
                <div><span>03</span><strong>Edit feedback</strong></div>
                <div><span>04</span><strong>Save changes</strong></div>
            </div>
        </aside>
    </section>
@endsection

@push('head')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const details = document.getElementById('feedbackDetails');
            const counter = document.getElementById('feedbackDetailsCounter');

            if (!details || !counter) {
                return;
            }

            const updateCounter = () => {
                counter.textContent = `${details.value.length} / 5000`;
            };

            details.addEventListener('input', updateCounter);
            updateCounter();
        });
    </script>
@endpush
