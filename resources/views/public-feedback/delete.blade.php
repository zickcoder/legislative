@extends('layouts.public-feedback')

@section('title', 'Discard Feedback')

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
                MODULE 04 / DISCARD
            </span>

            <h1>Discard Feedback</h1>

            <p>
                Select feedback records to delete.
                Feedback already escalated or approved cannot be deleted.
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
         SINGLE MAIN TABLE CARD
    ========================================================== --}}

    <section class="pf-feedback-view-card">

        <div class="pf-view-card-header">

            <div>

                <span class="pf-section-kicker pf-kicker-blue">
                    FEEDBACK REGISTER
                </span>

                <h2>
                    Select Feedback to Discard
                </h2>

                <p>
                    Enable selection mode and choose the feedback
                    records you want to delete.
                </p>

            </div>


            {{-- FILTER TOGGLE --}}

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
             Same pattern as View All — NOT a second table.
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
                action="{{ route('public-feedback.delete') }}"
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
                        href="{{ route('public-feedback.delete') }}"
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
             DELETE FORM + MAIN TABLE
        ====================================================== --}}

        <form
            method="POST"
            action="{{ route('public-feedback.destroy') }}"
            id="delete-feedback-form"
        >

            @csrf
            @method('DELETE')


            <div class="pf-table-wrap pf-view-table-wrap">

                <table
                    class="pf-table pf-feedback-register-table"
                    id="feedbackDeleteTable"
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

                                /*
                                 * Under the new approval workflow:
                                 *
                                 * pending_approval = locked
                                 * approved         = locked
                                 * open             = locked (legacy)
                                 * rejected         = available again
                                 */

                                $isLocked = $feedback->issues->contains(function ($issue) {

                                    return in_array(
                                        $issue->status,
                                        [
                                            'pending_approval',
                                            'approved',
                                            'open',
                                        ],
                                        true
                                    );

                                });

                            @endphp


                            <tr
                                class="{{ $isLocked ? 'opacity-50' : '' }}"
                            >

                                {{-- SELECT --}}

                                <td
                                    class="pf-selection-column pf-col-select"
                                >

                                    <label
                                        class="pf-feedback-select-control"
                                        title="{{ $isLocked
                                            ? 'This feedback cannot be deleted.'
                                            : 'Select feedback ' . $feedback->id
                                        }}"
                                    >

                                        <input
                                            type="checkbox"
                                            name="feedback_ids[]"
                                            value="{{ $feedback->id }}"
                                            class="pf-delete-feedback-checkbox"
                                            @disabled($isLocked)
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


                                {{-- DATE / LOCK STATUS --}}

                                <td class="pf-col-date">

                                    <div>
                                        {{ $feedback->created_at?->format('M d, Y') }}
                                    </div>


                                    @if ($isLocked)

                                        <div class="pf-badge pf-badge-escalated">
                                            Escalated — cannot delete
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


            {{-- =================================================
                 SELECTION TOOLBAR
            ================================================== --}}

            <div class="pf-selection-toolbar">

                <div class="pf-selection-summary">

                    <span
                        class="pf-selection-status"
                        id="deleteSelectionModeStatus"
                    >
                        Selection mode is OFF
                    </span>

                    <span
                        class="pf-selection-count"
                        id="deleteSelectedFeedbackCount"
                    >
                        0 selected
                    </span>

                </div>


                <div class="pf-view-actions">

                    <button
                        type="button"
                        class="pf-view-action pf-select-mode-btn"
                        id="toggleDeleteSelection"
                    >

                        <i class="fa-solid fa-check-double"></i>

                        <span>
                            Select Feedbacks
                        </span>

                    </button>


                    <button
                        type="submit"
                        class="pf-view-action pf-action-danger"
                        id="delete-feedback-btn"
                        disabled
                    >

                        <i class="fa-regular fa-trash-can"></i>

                        <span>
                            Delete Feedback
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

        </form>

    </section>

</div>


{{-- =============================================================
     JAVASCRIPT
============================================================== --}}

@push('head')

<script>

document.addEventListener('DOMContentLoaded', function () {

    /* =========================================================
       FILTER TOGGLE
    ========================================================== */

    const filterToggle =
        document.getElementById('feedbackFilterToggle');

    const filterPanel =
        document.getElementById('feedbackFilterPanel');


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
       DELETE SELECTION
    ========================================================== */

    const selectionToggle =
        document.getElementById('toggleDeleteSelection');

    const selectionStatus =
        document.getElementById('deleteSelectionModeStatus');

    const selectionCount =
        document.getElementById('deleteSelectedFeedbackCount');

    const deleteButton =
        document.getElementById('delete-feedback-btn');

    const deleteForm =
        document.getElementById('delete-feedback-form');


    const checkboxes =
        Array.from(
            document.querySelectorAll(
                '.pf-delete-feedback-checkbox'
            )
        );


    let selectionMode = false;


    function updateSelectionUI() {

        const selected =
            checkboxes.filter(
                checkbox => checkbox.checked
            );


        selectionCount.textContent =
            `${selected.length} selected`;


        deleteButton.disabled =
            !selectionMode ||
            selected.length === 0;


        selectionStatus.textContent =
            selectionMode
                ? 'Selection mode is ON'
                : 'Selection mode is OFF';

    }


    function setSelectionMode(enabled) {

        selectionMode = enabled;


        checkboxes.forEach(function (checkbox) {

            /*
             * Locked feedback remains disabled regardless
             * of selection mode.
             */
            if (checkbox.hasAttribute('data-locked')) {
                return;
            }


            checkbox.disabled = !enabled;


            if (!enabled) {
                checkbox.checked = false;
            }

        });


        /*
         * Preserve server-side disabled state.
         */
        checkboxes.forEach(function (checkbox) {

            if (checkbox.matches(':disabled') &&
                checkbox.hasAttribute('data-locked')) {

                checkbox.disabled = true;

            }

        });


        const label =
            selectionToggle.querySelector('span');


        if (label) {

            label.textContent =
                enabled
                    ? 'Cancel Selection'
                    : 'Select Feedbacks';

        }


        selectionToggle.classList.toggle(
            'is-active',
            enabled
        );


        updateSelectionUI();

    }


    /*
     * Mark server-disabled checkboxes as locked.
     */
    checkboxes.forEach(function (checkbox) {

        if (checkbox.disabled) {
            checkbox.setAttribute('data-locked', 'true');
        }

    });


    selectionToggle.addEventListener(
        'click',
        function () {

            setSelectionMode(!selectionMode);

        }
    );


    checkboxes.forEach(function (checkbox) {

        checkbox.addEventListener(
            'change',
            updateSelectionUI
        );

    });


    /* =========================================================
       DELETE CONFIRMATION
    ========================================================== */

    deleteForm.addEventListener(
        'submit',
        function (event) {

            const selected =
                checkboxes.filter(
                    checkbox => checkbox.checked
                );


            if (selected.length === 0) {

                event.preventDefault();

                return;

            }


            const confirmed =
                window.confirm(
                    `Are you sure you want to delete ${selected.length} selected feedback record${selected.length === 1 ? '' : 's'}?`
                );


            if (!confirmed) {
                event.preventDefault();
            }

        }
    );


    updateSelectionUI();

});

</script>

@endpush

@endsection