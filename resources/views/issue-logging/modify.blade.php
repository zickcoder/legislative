@extends('layouts.public-feedback')

@section('title', 'Modify Issue')

@section('content')
<div class="pf-view-all">
    <section class="pf-page-heading pf-view-heading">
        <div>
            <a href="{{ route('issue-logging.index') }}" class="pf-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Issue Logging</span>
            </a>

            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 05 / MODIFY</span>
            <h1>Modify Issue</h1>
            <p>Select one logged issue to edit. Pending-review escalations are handled from Add Issue.</p>
        </div>

        <div class="pf-heading-meta pf-heading-meta-blue">
            <span class="pf-heading-meta-label">EDITABLE ISSUES</span>
            <strong>{{ $issues->count() }}</strong>
        </div>
    </section>

    @if (session('success'))
        <section class="pf-escalation-success" role="status">
            <div class="pf-escalation-success-icon"><i class="fa-solid fa-circle-check"></i></div>
            <div class="pf-escalation-success-copy">
                <span class="pf-section-kicker">UPDATE COMPLETE</span>
                <h2>{{ session('success') }}</h2>
            </div>
        </section>
    @endif

    <section class="pf-feedback-view-card">
        <div class="pf-view-card-header">
            <div>
                <span class="pf-section-kicker pf-kicker-blue">PRIMARY TABLE</span>
                <h2>Logged Issue Register</h2>
                <p>Enable selection mode, choose one issue, then open the same form used to create an issue.</p>
            </div>

            <button type="button" class="pf-filter-toggle" id="issueModifyFilterToggle" aria-expanded="{{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'true' : 'false' }}">
                <i class="fa-solid fa-filter"></i>
                <span>Filter Issues</span>
            </button>
        </div>

        <div class="pf-feedback-filter-panel {{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'is-open' : '' }}" id="issueModifyFilterPanel">
            <form method="GET" action="{{ route('issue-logging.modify') }}" class="pf-filter-grid">
                <div class="pf-filter-field pf-filter-wide">
                    <label for="modifyIssueSearch">Search</label>
                    <input id="modifyIssueSearch" type="search" name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="Search Issue ID, title, target issue, or details...">
                </div>

                <div class="pf-filter-field">
                    <label for="modifyUrgency">Urgency</label>
                    <select id="modifyUrgency" name="urgency_level">
                        <option value="">All urgency levels</option>
                        @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'priority' => 'Priority'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['urgency_level'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pf-filter-field">
                    <label for="modifyStatus">Status</label>
                    <select id="modifyStatus" name="status">
                        <option value="">All statuses</option>
                        <option value="approved" @selected($filters['status'] === 'approved')>Approved</option>
                        <option value="open" @selected($filters['status'] === 'open')>Open</option>
                        <option value="in_progress" @selected($filters['status'] === 'in_progress')>In Progress</option>
                        <option value="resolved" @selected($filters['status'] === 'resolved')>Resolved</option>
                        <option value="closed" @selected($filters['status'] === 'closed')>Closed</option>
                    </select>
                </div>

                <div class="pf-filter-field">
                    <label for="modifyDateFrom">Logged From</label>
                    <input id="modifyDateFrom" type="date" name="date_from" value="{{ $filters['date_from'] }}">
                </div>

                <div class="pf-filter-field">
                    <label for="modifyDateTo">Logged To</label>
                    <input id="modifyDateTo" type="date" name="date_to" value="{{ $filters['date_to'] }}">
                </div>

                <div class="pf-filter-field">
                    <label for="modifySort">Sort</label>
                    <select id="modifySort" name="sort">
                        <option value="recent" @selected($sort === 'recent')>Recently Logged</option>
                        <option value="oldest" @selected($sort === 'oldest')>Oldest Logged</option>
                        <option value="most_feedback" @selected($sort === 'most_feedback')>Most Feedback Count</option>
                        <option value="least_feedback" @selected($sort === 'least_feedback')>Least Feedback Count</option>
                    </select>
                </div>

                <div class="pf-filter-actions">
                    <button type="submit" class="pf-primary-btn">Apply Filters</button>
                    <a href="{{ route('issue-logging.modify') }}" class="pf-secondary-btn">Clear</a>
                </div>
            </form>
        </div>

        <form id="issueModifyForm">
            <div class="pf-table-wrap">
                <table class="pf-table">
                    <thead>
                        <tr>
                            <th class="pf-col-id">Select</th>
                            <th>Issue ID</th>
                            <th>Issue Title</th>
                            <th>Target Issue</th>
                            <th>Urgency</th>
                            <th>Feedback Count</th>
                            <th>Status</th>
                            <th class="pf-col-date">Logged</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($issues as $issue)
                            <tr>
                                <td class="pf-col-id">
                                    <input type="checkbox"
                                           class="issue-select"
                                           value="{{ $issue->id }}"
                                           data-edit-url="{{ route('issue-logging.edit', $issue) }}"
                                           aria-label="Select {{ $issue->issue_reference }}">
                                </td>
                                <td class="pf-mono">{{ $issue->issue_reference }}</td>
                                <td><strong class="pf-table-primary">{{ $issue->issue_title ?: '—' }}</strong></td>
                                <td>{{ $issue->target_issue ?: '—' }}</td>
                                <td><span class="pf-type-badge">{{ str($issue->urgency_level)->headline() }}</span></td>
                                <td>{{ $issue->feedbacks_count }}</td>
                                <td><span class="pf-stance-badge">{{ str($issue->status)->headline() }}</span></td>
                                <td class="pf-col-date">{{ $issue->logged_at?->format('M d, Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="pf-empty-state pf-empty-large">
                                        <span class="pf-empty-icon"><i class="fa-regular fa-pen-to-square"></i></span>
                                        <strong>No editable issues match this view</strong>
                                        <p>Only issues that have already been logged are listed here.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pf-selection-toolbar">
                <div class="pf-selection-summary">
                    <span class="pf-selection-status" id="issueSelectionStatus">Selection mode is OFF</span>
                    <span class="pf-selection-count" id="selectedIssueCount">0 selected</span>
                </div>

                <div class="pf-view-actions">
                    <button type="button" class="pf-view-action pf-select-mode-btn" id="toggleIssueSelection">
                        <i class="fa-solid fa-check-double"></i>
                        <span>Select Issues</span>
                    </button>

                    <button type="button" class="pf-view-action pf-escalate-btn" id="modifyIssueButton" disabled>
                        <i class="fa-regular fa-pen-to-square"></i>
                        <span>Modify Issue</span>
                    </button>

                    <a href="{{ route('issue-logging.index') }}" class="pf-view-action pf-back-action">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Back</span>
                    </a>
                </div>
            </div>
        </form>
    </section>
</div>
@endsection

@push('head')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('issueModifyFilterToggle');
    const panel = document.getElementById('issueModifyFilterPanel');
    const selectionToggle = document.getElementById('toggleIssueSelection');
    const modifyButton = document.getElementById('modifyIssueButton');
    const status = document.getElementById('issueSelectionStatus');
    const count = document.getElementById('selectedIssueCount');
    const checkboxes = [...document.querySelectorAll('.issue-select')];

    let selectionMode = false;

    if (toggle && panel) {
        toggle.addEventListener('click', function () {
            const open = panel.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    const refreshSelection = () => {
        const selected = checkboxes.filter(box => box.checked);
        count.textContent = `${selected.length} selected`;
        status.textContent = selectionMode ? 'Selection mode is ON' : 'Selection mode is OFF';
        modifyButton.disabled = !(selectionMode && selected.length === 1);
    };

    const setSelectionMode = (enabled) => {
        selectionMode = enabled;

        checkboxes.forEach(box => {
            box.disabled = !enabled;
            if (!enabled) box.checked = false;
        });

        selectionToggle.innerHTML = enabled
            ? '<i class="fa-solid fa-xmark"></i><span>Exit Selection</span>'
            : '<i class="fa-solid fa-check-double"></i><span>Select Issues</span>';

        refreshSelection();
    };

    selectionToggle.addEventListener('click', function () {
        setSelectionMode(!selectionMode);
    });

    checkboxes.forEach(box => {
        box.disabled = true;

        box.addEventListener('change', function () {
            if (!selectionMode) {
                box.checked = false;
                return;
            }

            checkboxes.forEach(other => {
                if (other !== box) other.checked = false;
            });

            refreshSelection();
        });
    });

    modifyButton.addEventListener('click', function () {
        const selected = checkboxes.find(box => box.checked);
        if (selected) window.location.href = selected.dataset.editUrl;
    });

    refreshSelection();
});
</script>
@endpush
