@extends('layouts.public-feedback')

@section('title', 'Modify Feedback')

@section('content')

<div class="pf-view-all">

    {{-- =========================================================
         PAGE HEADER
    ========================================================== --}}

    <section class="pf-page-heading pf-view-heading">

        <div>

            <a
                href="{{ route('public-feedback.index') }}"
                class="pf-back-link"
            >
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Feedback Module</span>
            </a>

            <span class="pf-eyebrow">
                <span class="pf-eyebrow-dot"></span>
                MODULE 04 / MODIFY
            </span>

            <h1>Modify Feedback</h1>

            <p>
                Select one feedback record to modify or edit.
                Escalated feedback cannot be modified.
            </p>

        </div>


        <div class="pf-heading-meta pf-heading-meta-blue">

            <span class="pf-heading-meta-label">
                TOTAL RECORDS
            </span>

            <strong>
                {{ $feedbacks->count() }}
            </strong>

        </div>

    </section>


    {{-- =========================================================
         MAIN FEEDBACK TABLE
    ========================================================== --}}

    <section class="pf-feedback-view-card">

        <div class="pf-view-card-header">

            <div>

                <span class="pf-section-kicker pf-kicker-blue">
                    FEEDBACK REGISTER
                </span>

                <h2>
                    Select Feedback to Modify
                </h2>

                <p>
                    Enable selection mode and choose one feedback record.
                    Feedback already converted into an issue cannot be modified.
                </p>

            </div>


            <button
                type="button"
                class="pf-filter-toggle"
                id="feedbackFilterToggle"
                aria-expanded="{{ collect([
                    request('search'),
                    request('hearing_id'),
                    request('date_from'),
                    request('date_to'),
                    request('feedback_type'),
                    request('stance'),
                ])->filter(fn ($value) => filled($value))->isNotEmpty() ? 'true' : 'false' }}"
            >

                <i class="fa-solid fa-filter"></i>

                <span>
                    Filter Feedback
                </span>

            </button>

        </div>


        {{-- =====================================================
             FILTER PANEL
        ====================================================== --}}

        <div
            class="pf-feedback-filter-panel
            {{ collect([
                request('search'),
                request('hearing_id'),
                request('date_from'),
                request('date_to'),
                request('feedback_type'),
                request('stance'),
            ])->filter(fn ($value) => filled($value))->isNotEmpty() ? 'is-open' : '' }}"
            id="feedbackFilterPanel"
        >

            <form
                method="GET"
                action="{{ route('public-feedback.modify') }}"
                class="pf-filter-grid"
            >

                <div class="pf-filter-field pf-filter-wide">

                    <label for="feedbackSearch">
                        Search
                    </label>

                    <input
                        id="feedbackSearch"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search hearing, provider, title, or details..."
                    >

                </div>


                <div class="pf-filter-field pf-filter-wide">

                    <label for="filterHearing">
                        Hearing Title
                    </label>

                    <select
                        id="filterHearing"
                        name="hearing_id"
                    >

                        <option value="">
                            All hearings
                        </option>

                        @foreach ($hearings as $hearing)

                            <option
                                value="{{ $hearing->id }}"
                                @selected(
                                    (string) request('hearing_id') ===
                                    (string) $hearing->id
                                )
                            >
                                {{ $hearing->title }}
                            </option>

                        @endforeach

                    </select>

                </div>


                <div class="pf-filter-field">

                    <label for="dateFrom">
                        Date From
                    </label>

                    <input
                        id="dateFrom"
                        type="date"
                        name="date_from"
                        value="{{ request('date_from') }}"
                    >

                </div>


                <div class="pf-filter-field">

                    <label for="dateTo">
                        Date To
                    </label>

                    <input
                        id="dateTo"
                        type="date"
                        name="date_to"
                        value="{{ request('date_to') }}"
                    >

                </div>


                <div class="pf-filter-field">

                    <label for="filterType">
                        Feedback Type
                    </label>

                    <select
                        id="filterType"
                        name="feedback_type"
                    >

                        <option value="">
                            All types
                        </option>

                        <option
                            value="Oral Feedback"
                            @selected(request('feedback_type') === 'Oral Feedback')
                        >
                            Oral Feedback
                        </option>

                        <option
                            value="External Feedback"
                            @selected(request('feedback_type') === 'External Feedback')
                        >
                            External Feedback
                        </option>

                    </select>

                </div>


                <div class="pf-filter-field">

                    <label for="filterStance">
                        Stance
                    </label>

                    <select
                        id="filterStance"
                        name="stance"
                    >

                        <option value="">
                            All stances
                        </option>

                        <option
                            value="In Favor"
                            @selected(request('stance') === 'In Favor')
                        >
                            In Favor
                        </option>

                        <option
                            value="Against"
                            @selected(request('stance') === 'Against')
                        >
                            Against
                        </option>

                        <option
                            value="Neutral"
                            @selected(request('stance') === 'Neutral')
                        >
                            Neutral
                        </option>

                        <option
                            value="With Ammends"
                            @selected(request('stance') === 'With Ammends')
                        >
                            With Ammends
                        </option>

                    </select>

                </div>


                <div class="pf-filter-actions">

                    <a
                        href="{{ route('public-feedback.modify') }}"
                        class="pf-filter-clear"
                    >
                        Clear filters
                    </a>

                    <button
                        type="submit"
                        class="pf-filter-apply"
                    >
                        <i class="fa-solid fa-check"></i>
                        Apply Filters
                    </button>

                </div>

            </form>

        </div>


        {{-- =====================================================
             TABLE
        ====================================================== --}}

        <div class="pf-table-wrap pf-view-table-wrap">

            <table
                class="pf-table pf-feedback-register-table"
                id="modifyFeedbackTable"
            >

                <thead>

                    <tr>

                        <th
                            scope="col"
                            class="pf-selection-column pf-col-select"
                        >
                            Select
                        </th>

                        <th
                            scope="col"
                            class="pf-col-id"
                        >
                            ID
                        </th>

                        <th scope="col">
                            Hearing Title
                        </th>

                        <th scope="col">
                            Feedback Provider
                        </th>

                        <th scope="col">
                            Type
                        </th>

                        <th scope="col">
                            Feedback Title
                        </th>

                        <th scope="col">
                            Stance
                        </th>

                        <th
                            scope="col"
                            class="pf-col-date"
                        >
                            Date
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse ($feedbacks as $feedback)

                        @php
                            $isEscalated = $feedback->issues->contains(function ($issue) {
                            return in_array(
                                $issue->status,
                                ['pending_approval', 'approved', 'open'],
                                true
                            );
                        });
                        @endphp


                        <tr
                            class="{{ $isEscalated ? 'opacity-50' : '' }}"
                        >

                            {{-- SELECT --}}

                            <td class="pf-selection-column pf-col-select">

                                <label
                                    class="pf-feedback-select-control"
                                    title="{{ $isEscalated
                                        ? 'This feedback has already been escalated and cannot be modified.'
                                        : 'Select feedback ' . $feedback->id
                                    }}"
                                >

                                    <input
                                        type="checkbox"
                                        class="pf-modify-feedback-checkbox"
                                        value="{{ $feedback->id }}"
                                        data-edit-url="{{ route('public-feedback.edit', $feedback) }}"
                                        @disabled($isEscalated)
                                    >

                                    <span></span>

                                </label>

                            </td>


                            {{-- ID --}}

                            <td class="pf-mono">

                                {{ str_pad(
                                    (string) $feedback->id,
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                ) }}

                            </td>


                            {{-- HEARING --}}

                            <td>

                                <strong class="pf-table-primary">
                                    {{ $feedback->hearing?->title ?? '—' }}
                                </strong>

                            </td>


                            {{-- PROVIDER --}}

                            <td>

                                {{ $feedback->hearingRegistration?->participant_name ?? '—' }}

                            </td>


                            {{-- TYPE --}}

                            <td>

                                <span class="pf-type-badge">
                                    {{ $feedback->feedback_type }}
                                </span>

                            </td>


                            {{-- TITLE --}}

                            <td>

                                {{ $feedback->feedback_title }}

                            </td>


                            {{-- STANCE --}}

                            <td>

                                <span class="pf-stance-badge">
                                    {{ $feedback->stance }}
                                </span>

                            </td>


                            {{-- DATE --}}

                            <td class="pf-col-date">

                                <div>
                                    {{ $feedback->created_at?->format('M d, Y') }}
                                </div>


                                @if ($isEscalated)

                                    <div class="pf-badge pf-badge-escalated">
                                        Escalated — cannot modify
                                    </div>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8">

                                <div class="pf-empty-state pf-empty-large">

                                    <span class="pf-empty-icon">
                                        <i class="fa-regular fa-message"></i>
                                    </span>

                                    <strong>
                                        No feedback records match this view
                                    </strong>

                                    <p>
                                        Try clearing the filters or record
                                        a new feedback entry from the Add Feedback page.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- =====================================================
             SELECTION TOOLBAR
        ====================================================== --}}

        <div class="pf-selection-toolbar">

            <div class="pf-selection-summary">

                <span
                    class="pf-selection-status"
                    id="modifySelectionModeStatus"
                >
                    Selection mode is OFF
                </span>

                <span
                    class="pf-selection-count"
                    id="modifySelectedFeedbackCount"
                >
                    0 selected
                </span>

            </div>


            <div class="pf-view-actions">

                <button
                    type="button"
                    class="pf-view-action pf-select-mode-btn"
                    id="toggleModifySelection"
                >

                    <i class="fa-solid fa-check-double"></i>

                    <span>
                        Select Feedbacks
                    </span>

                </button>


                <button
                    type="button"
                    class="pf-view-action pf-escalate-btn"
                    id="modifyFeedbackButton"
                    disabled
                >

                    <i class="fa-regular fa-pen-to-square"></i>

                    <span>
                        Modify Feedback
                    </span>

                </button>


                <a
                    href="{{ route('public-feedback.index') }}"
                    class="pf-view-action pf-back-action"
                >

                    <i class="fa-solid fa-arrow-left"></i>

                    <span>
                        Back
                    </span>

                </a>

            </div>

        </div>

    </section>

</div>


{{-- =============================================================
     JAVASCRIPT
============================================================== --}}

@push('head')

<script>

document.addEventListener('DOMContentLoaded', function () {

    const filterToggle =
        document.getElementById('feedbackFilterToggle');

    const filterPanel =
        document.getElementById('feedbackFilterPanel');


    const selectionToggle =
        document.getElementById('toggleModifySelection');

    const selectionStatus =
        document.getElementById('modifySelectionModeStatus');

    const selectionCount =
        document.getElementById('modifySelectedFeedbackCount');

    const modifyButton =
        document.getElementById('modifyFeedbackButton');

    const checkboxes =
        Array.from(
            document.querySelectorAll(
                '.pf-modify-feedback-checkbox'
            )
        );


    let selectionMode = false;


    /* =========================================================
       FILTER TOGGLE
    ========================================================== */

    if (filterToggle && filterPanel) {

        filterToggle.addEventListener('click', function () {

            const isOpen =
                filterPanel.classList.toggle('is-open');

            filterToggle.setAttribute(
                'aria-expanded',
                isOpen ? 'true' : 'false'
            );

        });

    }


    /* =========================================================
       SELECTION MODE
    ========================================================== */

    function updateSelectionUI() {

        const selected =
            checkboxes.filter(
                checkbox => checkbox.checked
            );


        selectionCount.textContent =
            `${selected.length} selected`;


        if (!selectionMode) {

            selectionStatus.textContent =
                'Selection mode is OFF';

            modifyButton.disabled = true;

            return;

        }


        selectionStatus.textContent =
            'Selection mode is ON';


        /*
         * Modify only supports ONE feedback at a time.
         */
        modifyButton.disabled =
            selected.length !== 1;

    }


    function setSelectionMode(enabled) {

        selectionMode = enabled;


        checkboxes.forEach(function (checkbox) {

            /*
             * Escalated feedback stays disabled
             * permanently.
             */
            if (checkbox.disabled) {
                return;
            }


            checkbox.disabled = !enabled;


            if (!enabled) {
                checkbox.checked = false;
            }

        });


        selectionToggle.classList.toggle(
            'is-active',
            enabled
        );


        selectionToggle.querySelector('span').textContent =
            enabled
                ? 'Cancel Selection'
                : 'Select Feedbacks';


        updateSelectionUI();

    }


    selectionToggle.addEventListener(
        'click',
        function () {

            setSelectionMode(!selectionMode);

        }
    );


    checkboxes.forEach(function (checkbox) {

        checkbox.addEventListener(
            'change',
            function () {

                /*
                 * Only one feedback may be selected.
                 */
                if (this.checked) {

                    checkboxes.forEach(function (other) {

                        if (other !== checkbox) {
                            other.checked = false;
                        }

                    });

                }

                updateSelectionUI();

            }
        );

    });


    /* =========================================================
       MODIFY
    ========================================================== */

    modifyButton.addEventListener(
        'click',
        function () {

            const selected =
                checkboxes.find(
                    checkbox => checkbox.checked
                );


            if (!selected) {
                return;
            }


            window.location =
                selected.dataset.editUrl;

        }
    );


    updateSelectionUI();

});

</script>

@endpush

@endsection