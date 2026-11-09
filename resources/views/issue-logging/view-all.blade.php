@extends('layouts.public-feedback')

@section('title', 'View All Issues')

@section('content')
<div class="pf-view-all">
    <section class="pf-page-heading pf-view-heading">
        <div>
            <a href="{{ route('issue-logging.index') }}" class="pf-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Issue Logging</span>
            </a>

            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 05 / COMPLETE VIEW</span>
            <h1>View All Issues</h1>
            <p>Review every issue that has been logged from escalated public feedback.</p>
        </div>

        <div class="pf-heading-meta pf-heading-meta-blue">
            <span class="pf-heading-meta-label">TOTAL ISSUES</span>
            <strong>{{ $issues->count() }}</strong>
        </div>
    </section>

    <section class="pf-feedback-view-card">
        <div class="pf-view-card-header">
            <div>
                <span class="pf-section-kicker pf-kicker-blue">PRIMARY TABLE</span>
                <h2>Issue Register</h2>
                <p>View-only register of formally logged issues and their linked feedback counts.</p>
            </div>

            <button type="button" class="pf-filter-toggle" id="issueFilterToggle" aria-expanded="{{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'true' : 'false' }}">
                <i class="fa-solid fa-filter"></i>
                <span>Filter Issues</span>
            </button>
        </div>

        <div class="pf-feedback-filter-panel {{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'is-open' : '' }}" id="issueFilterPanel">
            <form method="GET" action="{{ route('issue-logging.view-all') }}" class="pf-filter-grid">
                <div class="pf-filter-field pf-filter-wide">
                    <label for="issueSearch">Search</label>
                    <input id="issueSearch" type="search" name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="Search Issue ID, title, target issue, or details...">
                </div>

                <div class="pf-filter-field">
                    <label for="issueUrgency">Urgency</label>
                    <select id="issueUrgency" name="urgency_level">
                        <option value="">All urgency levels</option>
                        @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'priority' => 'Priority'] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['urgency_level'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pf-filter-field">
                    <label for="issueStatus">Status</label>
                    <select id="issueStatus" name="status">
                        <option value="">All statuses</option>
                        <option value="approved" @selected($filters['status'] === 'approved')>Approved</option>
                        <option value="open" @selected($filters['status'] === 'open')>Open</option>
                        <option value="in_progress" @selected($filters['status'] === 'in_progress')>In Progress</option>
                        <option value="resolved" @selected($filters['status'] === 'resolved')>Resolved</option>
                        <option value="closed" @selected($filters['status'] === 'closed')>Closed</option>
                        <option value="rejected" @selected($filters['status'] === 'rejected')>Rejected</option>
                    </select>
                </div>

                <div class="pf-filter-field">
                    <label for="issueDateFrom">Logged From</label>
                    <input id="issueDateFrom" type="date" name="date_from" value="{{ $filters['date_from'] }}">
                </div>

                <div class="pf-filter-field">
                    <label for="issueDateTo">Logged To</label>
                    <input id="issueDateTo" type="date" name="date_to" value="{{ $filters['date_to'] }}">
                </div>

                <div class="pf-filter-field">
                    <label for="issueSort">Sort</label>
                    <select id="issueSort" name="sort">
                        <option value="recent" @selected($sort === 'recent')>Recently Logged</option>
                        <option value="oldest" @selected($sort === 'oldest')>Oldest Logged</option>
                        <option value="most_feedback" @selected($sort === 'most_feedback')>Most Feedback Count</option>
                        <option value="least_feedback" @selected($sort === 'least_feedback')>Least Feedback Count</option>
                    </select>
                </div>

                <div class="pf-filter-actions">
                    <button type="submit" class="pf-primary-btn">Apply Filters</button>
                    <a href="{{ route('issue-logging.view-all') }}" class="pf-secondary-btn">Clear</a>
                </div>
            </form>
        </div>

        <div class="pf-table-wrap">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th class="pf-col-id">Issue ID</th>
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
                        @php
                            $statusLabel = match ($issue->status) {
                                'pending_approval' => 'Pending Review',
                                'approved' => 'Approved',
                                'open' => 'Open',
                                'in_progress' => 'In Progress',
                                'resolved' => 'Resolved',
                                'closed' => 'Closed',
                                'rejected' => 'Rejected',
                                default => str($issue->status)->headline(),
                            };
                        @endphp

                        <tr>
                            <td class="pf-mono">{{ $issue->issue_reference }}</td>
                            <td><strong class="pf-table-primary">{{ $issue->issue_title ?: '—' }}</strong></td>
                            <td>{{ $issue->target_issue ?: '—' }}</td>
                            <td><span class="pf-type-badge">{{ str($issue->urgency_level)->headline() ?: '—' }}</span></td>
                            <td>{{ $issue->feedbacks_count }}</td>
                            <td><span class="pf-stance-badge">{{ $statusLabel }}</span></td>
                            <td class="pf-col-date">{{ $issue->logged_at?->format('M d, Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="pf-empty-state pf-empty-large">
                                    <span class="pf-empty-icon"><i class="fa-regular fa-folder-open"></i></span>
                                    <strong>No logged issues match this view</strong>
                                    <p>Try clearing the filters or log a pending escalation first.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pf-selection-toolbar">
            <div class="pf-selection-summary">
                <span class="pf-selection-status">View-only mode</span>
                <span class="pf-selection-count">{{ $issues->count() }} issue {{ $issues->count() === 1 ? 'record' : 'records' }}</span>
            </div>

            <div class="pf-view-actions">
                <a href="{{ route('issue-logging.modify') }}" class="pf-view-action pf-select-mode-btn">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <span>Modify Issue</span>
                </a>

                <a href="{{ route('issue-logging.index') }}" class="pf-view-action pf-back-action">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back</span>
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('head')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('issueFilterToggle');
    const panel = document.getElementById('issueFilterPanel');

    if (!toggle || !panel) return;

    toggle.addEventListener('click', function () {
        const open = panel.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});
</script>
@endpush
