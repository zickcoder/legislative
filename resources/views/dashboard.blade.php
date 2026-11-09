@extends('layouts.public-feedback')

@section('title', 'Dashboard')

@section('content')

<style>
    .db-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 28px;
    }

    .db-stat-card {
        background: #fff;
        border: 1px solid #e3e8ef;
        border-radius: 14px;
        padding: 18px;
        min-height: 142px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 8px 22px rgba(10, 31, 61, .045);
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .db-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(10, 31, 61, .08);
    }

    .db-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .db-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: #f6f1df;
        color: #0a1f3d;
        font-size: 15px;
    }

    .db-stat-label {
        font-size: 10px;
        letter-spacing: .1em;
        text-transform: uppercase;
        font-weight: 800;
        color: #738196;
    }

    .db-stat-value {
        margin-top: 10px;
        font-size: 30px;
        line-height: 1;
        font-weight: 800;
        color: #0a1f3d;
        font-family: 'IBM Plex Mono', monospace;
    }

    .db-stat-note {
        margin-top: 10px;
        font-size: 12px;
        color: #738196;
    }

    .db-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.7fr) minmax(320px, .9fr);
        gap: 18px;
        margin-bottom: 18px;
    }

    .db-panel {
        background: #fff;
        border: 1px solid #e3e8ef;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 8px 22px rgba(10, 31, 61, .04);
    }

    .db-panel-header {
        padding: 18px 20px;
        border-bottom: 1px solid #edf1f5;
        display: flex;
        justify-content: space-between;
        gap: 16px;
        align-items: center;
    }

    .db-panel-header h2 {
        margin: 3px 0 0;
        font-size: 18px;
        color: #0a1f3d;
    }

    .db-panel-body {
        padding: 8px 0;
    }

    .db-hearing-row {
        padding: 17px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        border-bottom: 1px solid #edf1f5;
    }

    .db-hearing-row:last-child {
        border-bottom: 0;
    }

    .db-hearing-time {
        width: 92px;
        flex: 0 0 92px;
        font-family: 'IBM Plex Mono', monospace;
        font-size: 13px;
        font-weight: 700;
        color: #0a1f3d;
    }

    .db-hearing-main {
        min-width: 0;
        flex: 1;
    }

    .db-hearing-title {
        font-weight: 750;
        color: #0a1f3d;
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .db-hearing-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 12px;
        color: #738196;
    }

    .db-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .db-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .db-status-ongoing {
        color: #2e6b4e;
        background: #eef7f1;
    }

    .db-status-upcoming {
        color: #48688f;
        background: #eef4fb;
    }

    .db-status-postponed {
        color: #8a6d1e;
        background: #fbf6e6;
    }

    .db-empty {
        padding: 40px 20px;
        text-align: center;
        color: #738196;
        font-size: 13px;
    }

    .db-attention-list {
        display: grid;
    }

    .db-attention-item {
        padding: 16px 20px;
        display: flex;
        gap: 13px;
        align-items: flex-start;
        border-bottom: 1px solid #edf1f5;
    }

    .db-attention-item:last-child {
        border-bottom: 0;
    }

    .db-attention-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: grid;
        place-items: center;
        flex: 0 0 34px;
        background: #f6f1df;
        color: #0a1f3d;
    }

    .db-attention-copy strong {
        display: block;
        color: #0a1f3d;
        font-size: 13px;
        margin-bottom: 3px;
    }

    .db-attention-copy span {
        color: #738196;
        font-size: 12px;
        line-height: 1.45;
    }

    .db-count {
        font-family: 'IBM Plex Mono', monospace;
        font-weight: 800;
        color: #0a1f3d;
    }

    .db-workflow {
        background: #0a1f3d;
        border-radius: 14px;
        padding: 22px;
        margin-bottom: 18px;
        color: #fff;
        overflow-x: auto;
    }

    .db-workflow-header {
        margin-bottom: 18px;
    }

    .db-workflow-header .pf-section-kicker {
        color: #c9a227;
    }

    .db-workflow-header h2 {
        margin: 4px 0 0;
        color: #fff;
        font-size: 18px;
    }

    .db-workflow-strip {
        min-width: 900px;
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 0;
    }

    .db-workflow-step {
        position: relative;
        padding: 12px 14px;
        border-top: 1px solid rgba(255,255,255,.12);
        border-bottom: 1px solid rgba(255,255,255,.12);
    }

    .db-workflow-step:not(:last-child)::after {
        content: '→';
        position: absolute;
        right: -7px;
        top: 50%;
        transform: translateY(-50%);
        color: #c9a227;
        font-size: 18px;
        z-index: 2;
        background: #0a1f3d;
        padding: 0 4px;
    }

    .db-workflow-number {
        font-family: 'IBM Plex Mono', monospace;
        color: #c9a227;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .08em;
    }

    .db-workflow-label {
        margin-top: 5px;
        font-size: 12px;
        font-weight: 700;
        color: #fff;
    }

    .db-workflow-value {
        margin-top: 7px;
        font-family: 'IBM Plex Mono', monospace;
        font-size: 21px;
        font-weight: 800;
    }

    .db-activity-panel {
        margin-bottom: 10px;
    }

    .db-activity-row {
        padding: 15px 20px;
        display: grid;
        grid-template-columns: 34px minmax(0, 1fr) auto;
        gap: 13px;
        align-items: center;
        border-bottom: 1px solid #edf1f5;
    }

    .db-activity-row:last-child {
        border-bottom: 0;
    }

    .db-activity-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: grid;
        place-items: center;
        background: #eef4fb;
        color: #48688f;
    }

    .db-activity-title {
        font-size: 13px;
        font-weight: 750;
        color: #0a1f3d;
    }

    .db-activity-description {
        margin-top: 2px;
        color: #738196;
        font-size: 12px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .db-activity-time {
        color: #8a96a7;
        font-size: 11px;
        white-space: nowrap;
    }

    @media (max-width: 1100px) {
        .db-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .db-main-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 680px) {
        .db-stat-grid {
            grid-template-columns: 1fr;
        }

        .db-hearing-row {
            align-items: flex-start;
            flex-direction: column;
        }

        .db-hearing-time {
            width: auto;
        }

        .db-activity-row {
            grid-template-columns: 34px minmax(0, 1fr);
        }

        .db-activity-time {
            grid-column: 2;
        }
    }
</style>

<section class="pf-page-heading">
    <div>
        <span class="pf-eyebrow">
            <span class="pf-eyebrow-dot"></span>
            SYSTEM DASHBOARD
        </span>

        <h1>Public Hearing and Consultation Dashboard</h1>

        <p>
            Overview of hearings, participation, public feedback,
            issues, and response actions across the legislative workflow.
        </p>
    </div>

    <div class="pf-heading-meta">
        <span class="pf-heading-meta-label">TODAY</span>
        <strong>{{ now()->format('M d, Y') }}</strong>
    </div>
</section>

{{-- SYSTEM OVERVIEW --}}
<section>
    <div class="pf-section-kicker mb-3">SYSTEM OVERVIEW</div>

    <div class="db-stat-grid">

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Upcoming Hearings</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $upcomingHearingsCount }}</div>
            <div class="db-stat-note">Scheduled hearings that have not started</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Ongoing Hearings</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-bolt"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $ongoingHearingsCount }}</div>
            <div class="db-stat-note">Hearings currently in progress</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Active Stakeholders</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-users"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $activeStakeholdersCount }}</div>
            <div class="db-stat-note">Stakeholders currently marked active</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Approved Participants</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-user-check"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $approvedParticipantsCount }}</div>
            <div class="db-stat-note">Approved hearing registrations</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Feedback Records</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-comments"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $feedbackRecordsCount }}</div>
            <div class="db-stat-note">Recorded public feedback entries</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Issues Pending Review</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $pendingIssuesCount }}</div>
            <div class="db-stat-note">Issues awaiting formal logging</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Pending Deliberation</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-scale-balanced"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $pendingDeliberationCount }}</div>
            <div class="db-stat-note">Response actions awaiting deliberation</div>
        </div>

        <div class="db-stat-card">
            <div class="db-stat-top">
                <span class="db-stat-label">Active Actions</span>
                <span class="db-stat-icon">
                    <i class="fa-solid fa-clipboard-check"></i>
                </span>
            </div>

            <div class="db-stat-value">{{ $activeActionsCount }}</div>
            <div class="db-stat-note">Unfinalized response & action records</div>
        </div>

    </div>
</section>

{{-- TODAY + ATTENTION --}}
<section class="db-main-grid">

    <div class="db-panel">
        <div class="db-panel-header">
            <div>
                <span class="pf-section-kicker">TODAY'S SCHEDULE</span>
                <h2>Today's Hearings</h2>
            </div>

            <span class="pf-record-count">
                <span>{{ $todayHearings->count() }}</span>
                {{ $todayHearings->count() === 1 ? 'hearing' : 'hearings' }}
            </span>
        </div>

        <div class="db-panel-body">

            @forelse ($todayHearings as $hearing)

                @php
                    $status = $hearing->effective_status;

                    $statusClass = match ($status) {
                        'ongoing' => 'db-status-ongoing',
                        'postponed' => 'db-status-postponed',
                        default => 'db-status-upcoming',
                    };
                @endphp

                <div class="db-hearing-row">

                    <div class="db-hearing-time">
                        {{ \Carbon\Carbon::parse($hearing->start_time)->format('h:i A') }}
                    </div>

                    <div class="db-hearing-main">
                        <div class="db-hearing-title">
                            {{ $hearing->title }}
                        </div>

                        <div class="db-hearing-meta">
                            <span>
                                <i class="fa-solid fa-location-dot me-1"></i>
                                {{ $hearing->venue ?: 'Venue not specified' }}
                            </span>

                            <span>
                                <i class="fa-regular fa-clock me-1"></i>
                                {{ \Carbon\Carbon::parse($hearing->start_time)->format('h:i A') }}
                                –
                                {{ \Carbon\Carbon::parse($hearing->end_time)->format('h:i A') }}
                            </span>
                        </div>
                    </div>

                    <span class="db-status {{ $statusClass }}">
                        {{ str($status)->headline() }}
                    </span>

                </div>

            @empty

                <div class="db-empty">
                    <i class="fa-regular fa-calendar-xmark fa-2x mb-3"></i>
                    <div>No active or upcoming hearings scheduled for today.</div>
                </div>

            @endforelse

        </div>
    </div>

    <aside class="db-panel">

        <div class="db-panel-header">
            <div>
                <span class="pf-section-kicker">STAFF ATTENTION</span>
                <h2>Attention Required</h2>
            </div>
        </div>

        <div class="db-attention-list">

            @if ($ongoingHearingsCount > 0)
                <div class="db-attention-item">
                    <div class="db-attention-icon">
                        <i class="fa-solid fa-bolt"></i>
                    </div>

                    <div class="db-attention-copy">
                        <strong>
                            {{ $ongoingHearingsCount }}
                            {{ $ongoingHearingsCount === 1 ? 'hearing is' : 'hearings are' }}
                            ongoing
                        </strong>
                        <span>Attendance and live hearing operations may require attention.</span>
                    </div>
                </div>
            @endif

            @if ($pendingRegistrationsCount > 0)
                <div class="db-attention-item">
                    <div class="db-attention-icon">
                        <i class="fa-solid fa-user-clock"></i>
                    </div>

                    <div class="db-attention-copy">
                        <strong>
                            {{ $pendingRegistrationsCount }}
                            pending registration{{ $pendingRegistrationsCount === 1 ? '' : 's' }}
                        </strong>
                        <span>Participant registrations are awaiting review.</span>
                    </div>
                </div>
            @endif

            @if ($pendingIssuesCount > 0)
                <div class="db-attention-item">
                    <div class="db-attention-icon">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>

                    <div class="db-attention-copy">
                        <strong>
                            {{ $pendingIssuesCount }}
                            issue{{ $pendingIssuesCount === 1 ? '' : 's' }} pending review
                        </strong>
                        <span>Module 05 has issues waiting for formal logging.</span>
                    </div>
                </div>
            @endif

            @if ($pendingDeliberationCount > 0)
                <div class="db-attention-item">
                    <div class="db-attention-icon">
                        <i class="fa-solid fa-scale-balanced"></i>
                    </div>

                    <div class="db-attention-copy">
                        <strong>
                            {{ $pendingDeliberationCount }}
                            action{{ $pendingDeliberationCount === 1 ? '' : 's' }} pending deliberation
                        </strong>
                        <span>Module 06 has records waiting for committee consideration.</span>
                    </div>
                </div>
            @endif

            @if ($decisionPendingCount > 0)
                <div class="db-attention-item">
                    <div class="db-attention-icon">
                        <i class="fa-solid fa-gavel"></i>
                    </div>

                    <div class="db-attention-copy">
                        <strong>
                            {{ $decisionPendingCount }}
                            decision{{ $decisionPendingCount === 1 ? '' : 's' }} pending
                        </strong>
                        <span>Resolved actions still need a committee decision and finalization.</span>
                    </div>
                </div>
            @endif

            @if (
                $ongoingHearingsCount === 0 &&
                $pendingRegistrationsCount === 0 &&
                $pendingIssuesCount === 0 &&
                $pendingDeliberationCount === 0 &&
                $decisionPendingCount === 0
            )
                <div class="db-empty">
                    <i class="fa-solid fa-circle-check fa-2x mb-3"></i>
                    <div>No immediate action items require attention.</div>
                </div>
            @endif

        </div>

    </aside>

</section>

{{-- WORKFLOW --}}
<section class="db-workflow">

    <div class="db-workflow-header">
        <span class="pf-section-kicker">LEGISLATIVE WORKFLOW</span>
        <h2>Six-Module Operational Flow</h2>
    </div>

    <div class="db-workflow-strip">

        <div class="db-workflow-step">
            <div class="db-workflow-number">01</div>
            <div class="db-workflow-label">Hearing Scheduling</div>
            <div class="db-workflow-value">{{ $upcomingHearingsCount + $ongoingHearingsCount }}</div>
        </div>

        <div class="db-workflow-step">
            <div class="db-workflow-number">02</div>
            <div class="db-workflow-label">Stakeholder Registration</div>
            <div class="db-workflow-value">{{ $approvedParticipantsCount }}</div>
        </div>

        <div class="db-workflow-step">
            <div class="db-workflow-number">03</div>
            <div class="db-workflow-label">Attendance Tracking</div>
            <div class="db-workflow-value">{{ $presentAttendanceCount }}</div>
        </div>

        <div class="db-workflow-step">
            <div class="db-workflow-number">04</div>
            <div class="db-workflow-label">Public Feedback</div>
            <div class="db-workflow-value">{{ $feedbackRecordsCount }}</div>
        </div>

        <div class="db-workflow-step">
            <div class="db-workflow-number">05</div>
            <div class="db-workflow-label">Issue Logging</div>
            <div class="db-workflow-value">{{ $pendingIssuesCount }}</div>
        </div>

        <div class="db-workflow-step">
            <div class="db-workflow-number">06</div>
            <div class="db-workflow-label">Response &amp; Actions</div>
            <div class="db-workflow-value">{{ $activeActionsCount }}</div>
        </div>

    </div>

</section>

{{-- RECENT ACTIVITY --}}
<section class="db-panel db-activity-panel">

    <div class="db-panel-header">
        <div>
            <span class="pf-section-kicker">SYSTEM ACTIVITY</span>
            <h2>Recent Activity</h2>
        </div>
    </div>

    <div class="db-panel-body">

        @forelse ($recentActivity as $activity)

            <div class="db-activity-row">

                <div class="db-activity-icon">
                    <i class="{{ $activity['icon'] }}"></i>
                </div>

                <div>
                    <div class="db-activity-title">
                        {{ $activity['title'] }}
                    </div>

                    <div class="db-activity-description">
                        {{ $activity['description'] }}
                    </div>
                </div>

                <div class="db-activity-time">
                    {{ $activity['timestamp']->diffForHumans() }}
                </div>

            </div>

        @empty

            <div class="db-empty">
                No recent activity is available yet.
            </div>

        @endforelse

    </div>

</section>

{{-- ANALYTICS CHARTS (Super Admin only) --}}
@if(!is_null($chartData))
<section style="margin-top: 30px; margin-bottom: 25px;">
    <div style="background: #fff; border: 2px solid #cbd5e1; border-radius: 16px; padding: 24px 28px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 16px; margin-bottom: 24px;">
            <div>
                <span class="pf-section-kicker" style="font-size: 12px; font-weight: 800; color: #475569; letter-spacing: 0.08em;">DATA ANALYTICS</span>
                <h2 style="font-size: 20px; font-weight: 800; color: #0a1f3d; margin: 3px 0 0;">System Performance &amp; Analytics Overview</h2>
            </div>
            <span style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; letter-spacing: 0.04em;">
                <i class="fa-solid fa-chart-line me-1"></i> SUPER ADMIN INSIGHTS
            </span>
        </div>

        <style>
            .db-charts-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 22px;
            }
            .db-chart-card {
                background: #ffffff;
                border: 2px solid #cbd5e1;
                border-radius: 14px;
                padding: 22px;
                box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
                transition: border-color .2s ease, box-shadow .2s ease;
            }
            .db-chart-card:hover {
                border-color: #94a3b8;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1);
            }
            .db-chart-title {
                font-size: 11px;
                font-weight: 800;
                letter-spacing: .08em;
                text-transform: uppercase;
                color: #64748b;
                margin-bottom: 4px;
            }
            .db-chart-label {
                font-size: 16px;
                font-weight: 800;
                color: #0a1f3d;
                margin-bottom: 16px;
            }
            @media (max-width: 900px) {
                .db-charts-grid { grid-template-columns: 1fr; }
            }
        </style>

        <div class="db-charts-grid">
            <div class="db-chart-card">
                <div class="db-chart-title">HEARINGS</div>
                <div class="db-chart-label">Hearings Per Month</div>
                <canvas id="chartHearingsByMonth" height="200"></canvas>
            </div>
            <div class="db-chart-card">
                <div class="db-chart-title">STATUS BREAKDOWN</div>
                <div class="db-chart-label">Hearing Status Distribution</div>
                <canvas id="chartHearingStatus" height="200"></canvas>
            </div>
            <div class="db-chart-card">
                <div class="db-chart-title">REGISTRATIONS</div>
                <div class="db-chart-label">Registration Status Overview</div>
                <canvas id="chartRegistrationStatus" height="200"></canvas>
            </div>
            <div class="db-chart-card">
                <div class="db-chart-title">FEEDBACK vs ISSUES</div>
                <div class="db-chart-label">Monthly Feedback and Issues</div>
                <canvas id="chartFeedbackVsIssues" height="200"></canvas>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function() {
    const chartData = @json($chartData);

    const palette = {
        blue:    '#48688f',
        green:   '#2e6b4e',
        gold:    '#c9a227',
        red:     '#b94040',
        grey:    '#5a5a5a',
        purple:  '#6b48a0',
        blueLight: 'rgba(72,104,143,.18)',
        greenLight: 'rgba(46,107,78,.18)',
    };

    // 1. Hearings per month (bar)
    new Chart(document.getElementById('chartHearingsByMonth'), {
        type: 'bar',
        data: {
            labels: chartData.hearingsByMonth.labels,
            datasets: [{
                label: 'Hearings',
                data: chartData.hearingsByMonth.data,
                backgroundColor: palette.blue,
                borderRadius: 6,
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });

    // 2. Hearing status (doughnut)
    new Chart(document.getElementById('chartHearingStatus'), {
        type: 'doughnut',
        data: {
            labels: chartData.hearingStatus.labels,
            datasets: [{
                data: chartData.hearingStatus.data,
                backgroundColor: [palette.blue, palette.green, palette.grey, palette.gold, palette.red],
                borderWidth: 2,
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
    });

    // 3. Registration status (doughnut)
    new Chart(document.getElementById('chartRegistrationStatus'), {
        type: 'doughnut',
        data: {
            labels: chartData.registrationStatus.labels,
            datasets: [{
                data: chartData.registrationStatus.data,
                backgroundColor: [palette.green, palette.gold, palette.red, palette.grey],
                borderWidth: 2,
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
    });

    // 4. Feedback vs Issues per month (line)
    new Chart(document.getElementById('chartFeedbackVsIssues'), {
        type: 'line',
        data: {
            labels: chartData.feedbackVsIssues.labels,
            datasets: [
                {
                    label: 'Feedback',
                    data: chartData.feedbackVsIssues.feedback,
                    borderColor: palette.blue,
                    backgroundColor: palette.blueLight,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                },
                {
                    label: 'Issues',
                    data: chartData.feedbackVsIssues.issues,
                    borderColor: palette.red,
                    backgroundColor: palette.greenLight,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
})();
</script>
@endpush
@endif

@endsection