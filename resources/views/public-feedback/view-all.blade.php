@extends('layouts.public-feedback')

@section('title', 'View All Feedback')

@section('content')
    <div class="pf-view-all">
        <section class="pf-page-heading pf-view-heading">
            <div>
                <a href="{{ route('public-feedback.index') }}" class="pf-back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back to Feedback Module</span>
                </a>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 04 / COMPLETE VIEW</span>
                <h1>View All Feedback</h1>
                <p>Review every recorded feedback and escalate related records into a single issue reference when needed.</p>
            </div>

            <div class="pf-heading-meta pf-heading-meta-blue">
                <span class="pf-heading-meta-label">TOTAL RECORDS</span>
                <strong>{{ $feedbacks->count() }}</strong>
            </div>
        </section>

        @if (session('issue_reference'))
            <section class="pf-escalation-success" role="status">
                <div class="pf-escalation-success-icon"><i class="fa-solid fa-circle-check"></i></div>
                <div class="pf-escalation-success-copy">
                    <span class="pf-section-kicker">FEEDBACK SUCCESSFULLY ESCALATED</span>
                    <h2>Your ID for this Issue is:</h2>
                    <div class="pf-issue-reference-row">
                        <strong id="issueReferenceValue">{{ session('issue_reference') }}</strong>
                        <button type="button" class="pf-copy-issue-btn" id="copyIssueReference" data-copy-target="issueReferenceValue">
                            <i class="fa-regular fa-copy"></i>
                            Copy Issue ID
                        </button>
                    </div>
                    <p>
                        {{ session('issue_feedback_count') }} feedback {{ session('issue_feedback_count') === 1 ? 'record has' : 'records have' }} been linked to this issue.
                        Keep this Issue ID for future reference in the Issue Logging Module.
                    </p>
                </div>
            </section>
        @endif

        <section class="pf-feedback-view-card">
            <div class="pf-view-card-header">
                <div>
                    <span class="pf-section-kicker pf-kicker-blue">PRIMARY TABLE</span>
                    <h2>All Submitted Feedback</h2>
                    <p>This is the complete feedback register. Selection is only available after you enable selection mode.</p>
                </div>

                <button type="button" class="pf-filter-toggle" id="feedbackFilterToggle" aria-expanded="{{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'true' : 'false' }}">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter Feedback</span>
                </button>
            </div>

            <div class="pf-feedback-filter-panel {{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'is-open' : '' }}" id="feedbackFilterPanel">
                <form method="GET" action="{{ route('public-feedback.view-all') }}" class="pf-filter-grid">
                    <div class="pf-filter-field pf-filter-wide">
                        <label for="feedbackSearch">Search</label>
                        <input id="feedbackSearch" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search hearing, provider, title, or details...">
                    </div>

                    <div class="pf-filter-field pf-filter-wide">
                        <label for="filterHearing">Hearing Title</label>
                        <select id="filterHearing" name="hearing_id">
                            <option value="">All hearings</option>
                            @foreach ($hearings as $hearing)
                                <option value="{{ $hearing->id }}" @selected((string) ($filters['hearing_id'] ?? '') === (string) $hearing->id)>
                                    {{ $hearing->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pf-filter-field">
                        <label for="dateFrom">Date From</label>
                        <input id="dateFrom" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    </div>

                    <div class="pf-filter-field">
                        <label for="dateTo">Date To</label>
                        <input id="dateTo" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    </div>

                    <div class="pf-filter-field">
                        <label for="filterType">Feedback Type</label>
                        <select id="filterType" name="feedback_type">
                            <option value="">All types</option>
                            <option value="Oral Feedback" @selected(($filters['feedback_type'] ?? '') === 'Oral Feedback')>Oral Feedback</option>
                            <option value="External Feedback" @selected(($filters['feedback_type'] ?? '') === 'External Feedback')>External Feedback</option>
                        </select>
                    </div>

                    <div class="pf-filter-field">
                        <label for="filterStance">Stance</label>
                        <select id="filterStance" name="stance">
                            <option value="">All stances</option>
                            <option value="In Favor" @selected(($filters['stance'] ?? '') === 'In Favor')>In Favor</option>
                            <option value="Against" @selected(($filters['stance'] ?? '') === 'Against')>Against</option>
                            <option value="Neutral" @selected(($filters['stance'] ?? '') === 'Neutral')>Neutral</option>
                            <option value="With Ammends" @selected(($filters['stance'] ?? '') === 'With Ammends')>With Ammends</option>
                        </select>
                    </div>

                    <div class="pf-filter-actions">
                        <a href="{{ route('public-feedback.view-all') }}" class="pf-filter-clear">Clear filters</a>
                        <button type="submit" class="pf-filter-apply">
                            <i class="fa-solid fa-check"></i>
                            Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <form id="escalateFeedbackForm" method="POST" action="{{ route('public-feedback.escalate') }}">
                @csrf
                <div class="pf-table-wrap pf-view-table-wrap">
                    <table class="pf-table pf-feedback-register-table" id="feedbackRegisterTable">
                        <thead>
                            <tr>
                                <th scope="col" class="pf-selection-column pf-col-select">Select</th>
                                <th scope="col" class="pf-col-id">ID</th>
                                <th scope="col">Hearing Title</th>
                                <th scope="col">Feedback Provider</th>
                                <th scope="col">Type</th>
                                <th scope="col">Feedback Title</th>
                                <th scope="col">Stance</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="pf-col-date">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($feedbacks as $feedback)
                                <tr>
                                    <td class="pf-selection-column pf-col-select">
                                        <label class="pf-feedback-select-control" title="Select feedback {{ $feedback->id }}">
                                            <input type="checkbox"
                                                   class="pf-feedback-checkbox"
                                                   name="feedback_ids[]"
                                                   value="{{ $feedback->id }}"
                                                   disabled>
                                            <span></span>
                                        </label>
                                    </td>
                                    <td class="pf-mono">{{ str_pad((string) $feedback->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td>
                                        <strong class="pf-table-primary">{{ $feedback->hearing?->title ?? '—' }}</strong>
                                    </td>
                                    <td>{{ $feedback->hearingRegistration?->participant_name ?? '—' }}</td>
                                    <td><span class="pf-type-badge">{{ $feedback->feedback_type }}</span></td>
                                    <td>{{ $feedback->feedback_title }}</td>
                                    <td><span class="pf-stance-badge">{{ $feedback->stance }}</span></td>
                                    <td>
                                        @php
                                            $feedbackIssueStatus = $feedback->issues
                                                ->sortByDesc('created_at')
                                                ->first()?->status;

                                            $feedbackStatusLabel = match ($feedbackIssueStatus) {
                                                null => 'Not Escalated',
                                                'pending_approval' => 'Pending Escalation Approval',
                                                'rejected' => 'Rejected / Available',
                                                'approved', 'open', 'in_progress', 'resolved', 'closed' => 'Escalated',
                                                default => str($feedbackIssueStatus)->headline(),
                                            };
                                        @endphp

                                        <span class="pf-stance-badge">
                                            {{ $feedbackStatusLabel }}
                                        </span>
                                    </td>
                                    <td class="pf-col-date">{{ $feedback->created_at?->format('M d, Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="pf-empty-state pf-empty-large">
                                            <span class="pf-empty-icon"><i class="fa-regular fa-message"></i></span>
                                            <strong>No feedback records match this view</strong>
                                            <p>Try clearing the filters or record a new feedback entry from the Add Feedback page.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pf-selection-toolbar">
                    <div class="pf-selection-summary">
                        <span class="pf-selection-status" id="selectionModeStatus">Selection mode is OFF</span>
                        <span class="pf-selection-count" id="selectedFeedbackCount">0 selected</span>
                    </div>

                    <div class="pf-view-actions">
                        <button type="button" class="pf-view-action pf-select-mode-btn" id="toggleFeedbackSelection">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Select Feedbacks</span>
                        </button>
                        <button type="button" class="pf-view-action pf-escalate-btn" id="openEscalationConfirm" disabled>
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            <span>Escalate Feedback</span>
                        </button>
                        <a href="{{ route('public-feedback.index') }}" class="pf-view-action pf-back-action">
                            <i class="fa-solid fa-arrow-left"></i>
                            <span>Back</span>
                        </a>
                    </div>
                </div>
            </form>
        </section>

        <section class="pf-issues-card">
            <div class="pf-issues-header">
                <div>
                    <span class="pf-section-kicker pf-kicker-gold">ESCALATION HISTORY</span>
                    <h2>Recently Created Issues</h2>
                    <p>Reference issues created from escalated feedback. This table is intentionally separate from the feedback register.</p>
                </div>

                <form method="GET" action="{{ route('public-feedback.view-all') }}" class="pf-issue-sort-form">
                    @foreach ($filters as $key => $value)
                        @if (filled($value))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="issueSort">Filter by</label>
                    <select id="issueSort" name="issue_sort" onchange="this.form.submit()">
                        <option value="recent" @selected($issueSort === 'recent')>Recently Created</option>
                        <option value="oldest" @selected($issueSort === 'oldest')>Oldest Created</option>
                        <option value="most_feedback" @selected($issueSort === 'most_feedback')>Most Feedback Count</option>
                        <option value="least_feedback" @selected($issueSort === 'least_feedback')>Least Feedback Count</option>
                    </select>
                </form>
            </div>

            <div class="pf-issues-table-wrap">
                <table class="pf-issues-table">
                    <thead>
                        <tr>
                         <th>Created At</th>
                            <th>Feedback IDs</th>
                            <th>Issue ID</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentIssues as $issue)
                            <tr>
                                <td>{{ $issue->created_at?->format('M d, Y h:i A') }}</td>
                                <td>
                                    <span class="pf-feedback-id-list">
                                        {{ $issue->feedbacks->pluck('id')->map(fn ($id) => '#' . $id)->join(', ') }}
                                    </span>
                                    <span class="pf-feedback-count-badge">{{ $issue->feedbacks_count }} {{ $issue->feedbacks_count === 1 ? 'feedback' : 'feedbacks' }}</span>
                                </td>
                               <td>
    <strong class="pf-issue-id-badge">
        {{ $issue->issue_reference }}
    </strong>
</td>

                                <td>
                                    @switch($issue->status)

                                        @case('pending_approval')
                                            <span class="pf-issue-status pf-issue-status-pending">
                                                Pending Escalation Approval
                                            </span>
                                            @break

                                        @case('approved')
                                        @case('open')
                                            <span class="pf-issue-status pf-issue-status-approved">
                                                Approved
                                            </span>
                                            @break

                                        @case('rejected')
                                            <span class="pf-issue-status pf-issue-status-rejected">
                                                Rejected
                                            </span>
                                            @break

                                        @default
                                            <span class="pf-issue-status">
                                                {{ ucfirst(str_replace('_', ' ', $issue->status)) }}
                                            </span>

                                    @endswitch
</td>
                            </tr>
                        @empty
                            <tr>
                               <td colspan="4" class="pf-issues-empty">No escalated issues have been created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="pf-confirm-backdrop" id="escalationConfirmModal" hidden>
        <div class="pf-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="escalationModalTitle">
            <button type="button" class="pf-confirm-close" id="closeEscalationConfirm" aria-label="Close confirmation">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <span class="pf-confirm-icon"><i class="fa-solid fa-arrow-up-right-from-square"></i></span>
            <span class="pf-section-kicker">CONFIRM ESCALATION</span>
            <h2 id="escalationModalTitle">Escalate selected feedback?</h2>
            <p id="escalationModalMessage">You are about to create a new Issue ID for the selected feedback.</p>
            <div class="pf-confirm-selection-summary" id="escalationModalCount">0 feedback selected</div>
            <div class="pf-confirm-actions">
                <button type="button" class="pf-confirm-cancel" id="cancelEscalation">Cancel</button>
                <button type="submit" form="escalateFeedbackForm" class="pf-confirm-submit">
                    <i class="fa-solid fa-check"></i>
                    Yes, Escalate
                </button>
            </div>
        </div>
    </div>
@endsection
