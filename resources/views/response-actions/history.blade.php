@extends('layouts.public-feedback')

@section('title', 'Action History')

@section('content')
<div class="pf-view-all">
    <section class="pf-page-heading pf-view-heading">
        <div>
            <a href="{{ route('response-actions.edit', $action) }}" class="pf-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Action</span>
            </a>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 06 / HISTORY</span>
            <h1>Action History</h1>
            <p>{{ $action->action_reference }} · {{ $action->issue?->issue_reference }}</p>
        </div>
        <div class="pf-heading-meta pf-heading-meta-blue">
            <span class="pf-heading-meta-label">RECORD STATE</span>
            <strong>{{ $action->isFinalized() ? 'Finalized / Locked' : 'Active' }}</strong>
        </div>
    </section>

    <section class="pf-feedback-view-card">
        <div class="pf-view-card-header">
            <div>
                <span class="pf-section-kicker pf-kicker-blue">AUDIT HISTORY</span>
                <h2>State Changes</h2>
                <p>Every saved status transition is preserved in chronological order.</p>
            </div>
        </div>

        <div class="pf-table-wrap">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th class="pf-col-date">Changed</th>
                        <th>Previous Status</th>
                        <th>New Status</th>
                        <th>Decision</th>
                        <th>Changed By</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($action->histories as $history)
                    <tr>
                        <td class="pf-col-date">{{ $history->changed_at?->format('M d, Y h:i A') ?? '—' }}</td>
                        <td>{{ $history->previous_status ? \App\Models\ResponseActionTracking::statusLabel($history->previous_status) : 'Initial Record' }}</td>
                        <td><span class="pf-stance-badge">{{ \App\Models\ResponseActionTracking::statusLabel($history->new_status) }}</span></td>
                        <td>{{ \App\Models\ResponseActionTracking::decisionLabel($history->committee_decision) }}</td>
                        <td>{{ $history->changedBy?->name ?? '—' }}</td>
                        <td>{{ $history->action_taken_notes ?: $history->justification_notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="pf-empty-state pf-empty-large">
                                <span class="pf-empty-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                                <strong>No history recorded</strong>
                                <p>The initial Module 06 tracking event should appear here.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pf-selection-toolbar">
            <div class="pf-selection-summary">
                <span class="pf-selection-status">Historical record</span>
                <span class="pf-selection-count">{{ $action->histories->count() }} events</span>
            </div>
            <div class="pf-view-actions">
                <a href="{{ route('response-actions.edit', $action) }}" class="pf-view-action pf-back-action">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back</span>
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
