@extends('layouts.public-feedback')

@section('title', 'Response & Action Tracking')

@section('content')
<section class="pf-page-heading">
    <div>
        <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 06</span>
        <h1>Response &amp; Action Tracking</h1>
        <p>Manage the committee's active deliberation agenda and carry each issue toward final decision.</p>
    </div>
    <div class="pf-heading-meta">
        <span class="pf-heading-meta-label">CURRENT VIEW</span>
        <strong>Meeting Dashboard</strong>
    </div>
</section>

@if (session('success'))
    <section class="pf-escalation-success" role="status">
        <div class="pf-escalation-success-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div class="pf-escalation-success-copy">
            <span class="pf-section-kicker">ACTION UPDATED</span>
            <h2>{{ session('success') }}</h2>
        </div>
    </section>
@endif

@if (session('error'))
    <section class="pf-alert pf-alert-error" role="alert">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span>{{ session('error') }}</span>
    </section>
@endif

<section class="pf-workspace">
    <div class="pf-table-card">
        <div class="pf-card-header">
            <div>
                <span class="pf-section-kicker">ACTIVE MEETING AGENDA</span>
                <h2>Unresolved Queue</h2>
                <p>Urgent issues are automatically placed first. Finalized actions leave this queue.</p>
            </div>
            <span class="pf-record-count"><span>{{ $actions->count() }}</span> {{ $actions->count() === 1 ? 'active action' : 'active actions' }}</span>
        </div>

        <div class="pf-table-wrap">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th class="pf-col-id">Action ID</th>
                        <th>Issue</th>
                        <th>Urgency</th>
                        <th>Feedback Count</th>
                        <th>Tracking Status</th>
                        <th class="pf-col-date">Last Updated</th>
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
                        <td>{{ $action->issue?->feedbacks?->count() ?? 0 }}</td>
                        <td><span class="pf-stance-badge">{{ \App\Models\ResponseActionTracking::statusLabel($action->tracking_status) }}</span></td>
                        <td class="pf-col-date">{{ $action->updated_at?->format('M d, Y h:i A') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="pf-empty-state pf-empty-large">
                                <span class="pf-empty-icon"><i class="fa-regular fa-circle-check"></i></span>
                                <strong>No active issues are waiting for deliberation</strong>
                                <p>When a logged Issue enters Module 06, it will appear here automatically.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pf-table-footer">
            <span>Automatic priority order: Priority → High → Medium → Low</span>
            <span>View only</span>
        </div>
    </div>

    <aside class="pf-actions-card" aria-label="Response and action operations">
        <div class="pf-actions-heading">
            <span class="pf-section-kicker">OPERATIONS</span>
            <h2>Action Operations</h2>
            <p>Open the highest-priority active action or review the complete ledger.</p>
        </div>

        <div class="pf-actions-stack">
            @if ($actions->isNotEmpty())
                <a href="{{ route('response-actions.edit', $actions->first()) }}" class="pf-action pf-action-primary">
                    <span class="pf-action-icon"><i class="fa-regular fa-pen-to-square"></i></span>
                    <span><strong>UPDATE ACTION</strong><small>Open the highest-priority active action</small></span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>
            @endif

            <a href="{{ route('response-actions.view-all') }}" class="pf-action">
                <span class="pf-action-icon"><i class="fa-solid fa-list"></i></span>
                <span><strong>VIEW ALL</strong><small>Review active and finalized history</small></span>
                <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
            </a>
        </div>

        <div class="pf-action-note">
            <i class="fa-solid fa-lock"></i>
            <span>Finalized actions are locked and removed from the active agenda.</span>
        </div>
    </aside>
</section>
@endsection
