@extends('layouts.public-feedback')

@section('title', 'View All Response & Actions')

@section('content')
<div class="pf-view-all">
    <section class="pf-page-heading pf-view-heading">
        <div>
            <a href="{{ route('response-actions.index') }}" class="pf-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Meeting Dashboard</span>
            </a>

            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 06 / COMPLETE VIEW</span>
            <h1>View All Response &amp; Actions</h1>
            <p>Review current deliberation records and permanently finalized committee decisions.</p>
        </div>

        <div class="pf-heading-meta pf-heading-meta-blue">
            <span class="pf-heading-meta-label">TOTAL RECORDS</span>
            <strong>{{ $actions->count() }}</strong>
        </div>
    </section>

    @if (session('success'))
        <section class="pf-escalation-success" role="status">
            <div class="pf-escalation-success-icon"><i class="fa-solid fa-circle-check"></i></div>
            <div class="pf-escalation-success-copy">
                <span class="pf-section-kicker">ACTION COMPLETE</span>
                <h2>{{ session('success') }}</h2>
            </div>
        </section>
    @endif

    <section class="pf-feedback-view-card">
        <div class="pf-view-card-header">
            <div>
                <span class="pf-section-kicker pf-kicker-blue">ACTION REGISTER</span>
                <h2>Response &amp; Action Ledger</h2>
                <p>The register includes active deliberations and finalized legislative history.</p>
            </div>
            <button type="button" class="pf-filter-toggle" id="responseFilterToggle" aria-expanded="{{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'true' : 'false' }}">
                <i class="fa-solid fa-filter"></i>
                <span>Filter Actions</span>
            </button>
        </div>

        <div class="pf-feedback-filter-panel {{ collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty() ? 'is-open' : '' }}" id="responseFilterPanel">
            <form method="GET" action="{{ route('response-actions.view-all') }}" class="pf-filter-grid">
                <div class="pf-filter-field pf-filter-wide">
                    <label for="responseSearch">Search</label>
                    <input id="responseSearch" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search Action ID, Issue ID, issue title, or target issue...">
                </div>

                <div class="pf-filter-field">
                    <label for="trackingStatus">Tracking Status</label>
                    <select id="trackingStatus" name="tracking_status">
                        <option value="">All statuses</option>
                        <option value="pending_deliberation" @selected($filters['tracking_status'] === 'pending_deliberation')>Pending Deliberation</option>
                        <option value="deferred" @selected($filters['tracking_status'] === 'deferred')>Deferred / Postponed</option>
                        <option value="referred_to_twg" @selected($filters['tracking_status'] === 'referred_to_twg')>Referred to TWG</option>
                        <option value="resolved" @selected($filters['tracking_status'] === 'resolved')>Resolved</option>
                    </select>
                </div>

                <div class="pf-filter-field">
                    <label for="committeeDecision">Committee Decision</label>
                    <select id="committeeDecision" name="committee_decision">
                        <option value="">All decisions</option>
                        <option value="approved" @selected($filters['committee_decision'] === 'approved')>Approved</option>
                        <option value="rejected" @selected($filters['committee_decision'] === 'rejected')>Rejected</option>
                        <option value="amended" @selected($filters['committee_decision'] === 'amended')>Amended</option>
                    </select>
                </div>

                <div class="pf-filter-field">
                    <label for="responseDateFrom">Updated From</label>
                    <input id="responseDateFrom" type="date" name="date_from" value="{{ $filters['date_from'] }}">
                </div>

                <div class="pf-filter-field">
                    <label for="responseDateTo">Updated To</label>
                    <input id="responseDateTo" type="date" name="date_to" value="{{ $filters['date_to'] }}">
                </div>

                <div class="pf-filter-field">
                    <label for="responseSort">Sort</label>
                    <select id="responseSort" name="sort">
                        <option value="urgency" @selected($sort === 'urgency')>Urgency</option>
                        <option value="recent" @selected($sort === 'recent')>Recently Updated</option>
                        <option value="oldest" @selected($sort === 'oldest')>Oldest Updated</option>
                        <option value="most_feedback" @selected($sort === 'most_feedback')>Most Feedback</option>
                    </select>
                </div>

                <div class="pf-filter-actions">
                    <button type="submit" class="pf-primary-btn">Apply Filters</button>
                    <a href="{{ route('response-actions.view-all') }}" class="pf-secondary-btn">Clear</a>
                </div>
            </form>
        </div>

        <div class="pf-table-wrap">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th class="pf-col-id">Action ID</th>
                        <th>Issue</th>
                        <th>Urgency</th>
                        <th>Tracking Status</th>
                        <th>Decision</th>
                        <th>State</th>
                        <th class="pf-col-date">Updated</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($actions as $action)
                    <tr>
                        <td class="pf-mono">{{ $action->action_reference }}</td>
                        <td>
                            <strong class="pf-table-primary">{{ $action->issue?->issue_reference }}</strong>
                            <div>{{ $action->issue?->issue_title ?: 'Untitled Issue' }}</div>
                        </td>
                        <td><span class="pf-type-badge">{{ str($action->issue?->urgency_level)->headline() ?: '—' }}</span></td>
                        <td>{{ \App\Models\ResponseActionTracking::statusLabel($action->tracking_status) }}</td>
                        <td>{{ \App\Models\ResponseActionTracking::decisionLabel($action->committee_decision) }}</td>
                        <td><span class="pf-stance-badge">{{ $action->isFinalized() ? 'Finalized / Locked' : 'Active' }}</span></td>
                        <td class="pf-col-date">{{ $action->updated_at?->format('M d, Y h:i A') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="pf-empty-state pf-empty-large">
                                <span class="pf-empty-icon"><i class="fa-regular fa-folder-open"></i></span>
                                <strong>No response/action records match this view</strong>
                                <p>Logged Issues will create records here when they enter Module 06.</p>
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
                <span class="pf-selection-count">{{ $actions->count() }} records</span>
            </div>
            <div class="pf-view-actions">
                <a href="{{ route('response-actions.index') }}" class="pf-view-action pf-back-action">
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
    const toggle = document.getElementById('responseFilterToggle');
    const panel = document.getElementById('responseFilterPanel');
    if (!toggle || !panel) return;

    toggle.addEventListener('click', function () {
        const open = panel.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});
</script>
@endpush
