@extends('layouts.public-feedback')

@section('title', 'Issue Logging')

@section('content')
    <section class="pf-page-heading">
        <div>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 05</span>
            <h1>Issue Logging</h1>
            <p>Review escalated feedback waiting for technical issue logging.</p>
        </div>
        <div class="pf-heading-meta">
            <span class="pf-heading-meta-label">CURRENT VIEW</span>
            <strong>Pending Review Inbox</strong>
        </div>
    </section>

    @if (session('success'))
        <section class="pf-escalation-success" role="status">
            <div class="pf-escalation-success-icon"><i class="fa-solid fa-circle-check"></i></div>
            <div class="pf-escalation-success-copy">
                <span class="pf-section-kicker">ISSUE LOGGED</span>
                <h2>{{ session('success') }}</h2>
                <p>The logged issue has been removed from the pending review inbox.</p>
            </div>
        </section>
    @endif

    <section class="pf-workspace">
        <div class="pf-table-card">
            <div class="pf-card-header">
                <div>
                    <span class="pf-section-kicker">ESCALATED FEEDBACK</span>
                    <h2>Pending Review</h2>
                    <p>Only escalated feedback that has not yet been logged as an issue appears here.</p>
                </div>

                <form method="GET" action="{{ route('issue-logging.index') }}" class="pf-issue-sort-form">
                    <label for="feedbackSort">Feedback Count</label>
                    <select id="feedbackSort" name="feedback_sort" onchange="this.form.submit()">
                        <option value="most_feedback" @selected($feedbackSort === 'most_feedback')>Highest to Lowest</option>
                        <option value="least_feedback" @selected($feedbackSort === 'least_feedback')>Lowest to Highest</option>
                        <option value="recent" @selected($feedbackSort === 'recent')>Recently Escalated</option>
                        <option value="oldest" @selected($feedbackSort === 'oldest')>Oldest Escalated</option>
                    </select>
                </form>
            </div>

            <div class="pf-table-wrap">
                <table class="pf-table">
                    <thead>
                        <tr>
                            <th class="pf-col-id">Issue ID</th>
                            <th>Related Hearing</th>
                            <th>Combined Feedback</th>
                            <th>Status</th>
                            <th class="pf-col-date">Escalated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($issues as $issue)
                            @php
                                $hearings = $issue->feedbacks
                                    ->pluck('hearing.title')
                                    ->filter()
                                    ->unique()
                                    ->values()
                                    ->implode(', ');
                            @endphp
                            <tr>
                                <td class="pf-mono">{{ $issue->issue_reference }}</td>
                                <td>{{ $hearings ?: '—' }}</td>
                                <td>
                                    <span class="pf-type-badge">
                                        {{ $issue->feedbacks_count }}
                                        {{ $issue->feedbacks_count === 1 ? 'Feedback' : 'Feedbacks' }}
                                    </span>
                                </td>
                                <td><span class="pf-stance-badge">Pending Review</span></td>
                                <td class="pf-col-date">{{ $issue->created_at?->format('M d, Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="pf-empty-state pf-empty-large">
                                        <span class="pf-empty-icon"><i class="fa-regular fa-circle-check"></i></span>
                                        <strong>No escalated feedback is waiting for review</strong>
                                        <p>New feedback escalations will automatically appear here.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pf-table-footer">
                <span>{{ $issues->count() }} pending issue {{ $issues->count() === 1 ? 'record' : 'records' }}</span>
                <span>View only</span>
            </div>
        </div>

        <aside class="pf-actions-card" aria-label="Issue logging actions">
            <div class="pf-actions-heading">
                <span class="pf-section-kicker">OPERATIONS</span>
                <h2>Issue Actions</h2>
                <p>Log pending escalations or manage issues that have already been recorded.</p>
            </div>

            <div class="pf-actions-stack">
                <a href="{{ route('issue-logging.create') }}" class="pf-action pf-action-primary">
                    <span class="pf-action-icon"><i class="fa-solid fa-plus"></i></span>
                    <span><strong>ADD ISSUE</strong><small>Log a pending escalation</small></span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>

                <a href="{{ route('issue-logging.view-all') }}" class="pf-action">
                    <span class="pf-action-icon"><i class="fa-solid fa-list"></i></span>
                    <span><strong>VIEW ALL ISSUES</strong><small>Review the complete issue register</small></span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>

                <a href="{{ route('issue-logging.modify') }}" class="pf-action">
                    <span class="pf-action-icon"><i class="fa-regular fa-pen-to-square"></i></span>
                    <span><strong>MODIFY ISSUE</strong><small>Filter issues to edit</small></span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>
            </div>

            <div class="pf-action-note">
                <i class="fa-solid fa-circle-info"></i>
                <span>Pending escalations disappear from this inbox after they are logged.</span>
            </div>
        </aside>
    </section>
@endsection
