@extends('layouts.public-feedback')

@section('title', 'Add Public Feedback')

@section('content')
    <section class="pf-form-heading">
        <a href="{{ route('public-feedback.index') }}" class="pf-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Feedback Lists</span>
        </a>

        <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 04 / NEW RECORD</span>
        <h1>Add Public Feedback</h1>
        <p>Record feedback received during an ongoing hearing or consultation.</p>
    </section>

    <section class="pf-form-shell">
        <form id="publicFeedbackForm"
              class="pf-form-card"
              method="POST"
              action="{{ route('public-feedback.store') }}"
              novalidate>
            @csrf

            <div class="pf-form-grid">
                <div class="pf-field pf-field-full">
                    <label for="hearingSearch">Hearing Title <span>*</span></label>
                    <div class="pf-combobox"
                         data-combobox
                         data-target="hearing_id"
                         data-placeholder="Search ongoing hearings...">
                        <input type="hidden" name="hearing_id" id="hearing_id" value="{{ old('hearing_id') }}">
                        <div class="pf-combobox-control" role="combobox" aria-expanded="false" aria-controls="hearingOptions">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text"
                                   id="hearingSearch"
                                   class="pf-combobox-input"
                                   autocomplete="off"
                                   placeholder="Search ongoing hearings..."
                                   data-combobox-input
                                   aria-autocomplete="list">
                            <button type="button" class="pf-combobox-toggle" data-combobox-toggle aria-label="Open hearing list">
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </div>
                        <div id="hearingOptions" class="pf-combobox-menu" data-combobox-menu role="listbox"></div>
                    </div>
                    <small class="pf-field-help">Select the hearing first so the participant list can be loaded.</small>
                    @error('hearing_id')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label for="providerSearch">Feedback Provider <span>*</span></label>
                    <div class="pf-combobox pf-combobox-disabled"
                         data-combobox
                         data-target="hearing_registration_id"
                         data-placeholder="Select a hearing first">
                        <input type="hidden" name="hearing_registration_id" id="hearing_registration_id" value="{{ old('hearing_registration_id') }}">
                        <div class="pf-combobox-control" role="combobox" aria-expanded="false" aria-controls="providerOptions">
                            <i class="fa-solid fa-user"></i>
                            <input type="text"
                                   id="providerSearch"
                                   class="pf-combobox-input"
                                   autocomplete="off"
                                   placeholder="Select a hearing first"
                                   data-combobox-input
                                   aria-autocomplete="list"
                                   disabled>
                            <button type="button" class="pf-combobox-toggle" data-combobox-toggle aria-label="Open participant list" disabled>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </div>
                        <div id="providerOptions" class="pf-combobox-menu" data-combobox-menu role="listbox"></div>
                    </div>
                    <small class="pf-field-help">Only participants associated with the selected hearing will appear here.</small>
                    @error('hearing_registration_id')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label>Feedback Type <span>*</span></label>
                    <div class="pf-segmented" role="radiogroup" aria-label="Feedback type">
                        <label class="pf-choice">
                            <input type="radio" name="feedback_type" value="Oral Feedback" @checked(old('feedback_type') === 'Oral Feedback')>
                            <span>Oral Feedback</span>
                        </label>
                        <label class="pf-choice">
                            <input type="radio" name="feedback_type" value="External Feedback" @checked(old('feedback_type') === 'External Feedback')>
                            <span>External Feedback</span>
                        </label>
                    </div>
                    @error('feedback_type')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label for="feedbackTitle">Feedback Title <span>*</span></label>
                    <input id="feedbackTitle"
                           name="feedback_title"
                           type="text"
                           class="pf-control"
                           value="{{ old('feedback_title') }}"
                           placeholder="Enter a short, clear title for the feedback."
                           maxlength="255"
                           required>
                    @error('feedback_title')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label>Stance <span>*</span></label>
                    <div class="pf-segmented pf-segmented-stance" role="radiogroup" aria-label="Stance">
                        @foreach (['In Favor', 'Against', 'Neutral', 'With Ammends'] as $stance)
                            <label class="pf-choice">
                                <input type="radio" name="stance" value="{{ $stance }}" @checked(old('stance') === $stance)>
                                <span>{{ $stance }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('stance')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label for="feedbackDetails">Feedback Details <span>*</span></label>
                    <textarea id="feedbackDetails"
                              name="feedback_details"
                              class="pf-control pf-textarea"
                              rows="8"
                              placeholder="Write the complete feedback details here..."
                              required>{{ old('feedback_details') }}</textarea>
                    <div class="pf-textarea-footer">
                        <small>Provide enough detail to preserve the meaning of the feedback accurately.</small>
                        <span id="feedbackDetailsCounter">0 / 5000</span>
                    </div>
                    @error('feedback_details')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="pf-form-actions">
                <a href="{{ route('public-feedback.index') }}" class="pf-secondary-btn">Cancel</a>
                <button type="submit" class="pf-primary-btn" id="confirmFeedbackButton">
                    <span>Confirm &amp; Save</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>

            <div id="feedbackFormNotice" class="pf-form-notice" hidden></div>
        </form>

        <aside class="pf-form-aside">
            <div class="pf-form-aside-icon"><i class="fa-regular fa-comments"></i></div>
            <span class="pf-section-kicker">ENTRY GUIDANCE</span>
            <h2>Keep the record clear.</h2>
            <p>Choose the hearing first. The participant list is then limited to registrations associated with that hearing.</p>

            <div class="pf-guidance-list">
                <div><span>01</span><strong>Select hearing</strong></div>
                <div><span>02</span><strong>Select provider</strong></div>
                <div><span>03</span><strong>Record feedback</strong></div>
                <div><span>04</span><strong>Confirm entry</strong></div>
            </div>
        </aside>
    </section>
@endsection

@push('head')
    <script>
        window.publicFeedbackConfig = {
            hearings: {{ Js::from(
                $ongoingHearings->map(fn ($hearing) => [
                    'id' => $hearing->id,
                    'title' => $hearing->title,
                    'hearing_date' => optional($hearing->hearing_date)->format('M d, Y'),
                    'start_time' => $hearing->start_time,
                    'end_time' => $hearing->end_time,
                    'venue' => $hearing->venue,
                ])->values()
            ) }},
            participantsUrl: {{ Js::from(route('public-feedback.participants')) }},
            saveEnabled: true,
        };
    </script>
@endpush
