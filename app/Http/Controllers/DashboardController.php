<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Hearing;
use App\Models\HearingRegistration;
use App\Models\Issue;
use App\Models\PublicFeedback;
use App\Models\ResponseActionTracking;
use App\Models\Stakeholder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        /*
         * ============================================================
         * HEARINGS
         * ============================================================
         */

        $scheduledHearings = Hearing::query()
            ->where('status', 'scheduled')
            ->get();

        $upcomingHearingsCount = $scheduledHearings
            ->filter(fn (Hearing $hearing) => $hearing->isUpcoming())
            ->count();

        $ongoingHearingsCount = $scheduledHearings
            ->filter(fn (Hearing $hearing) => $hearing->isOngoing())
            ->count();

        /*
         * Today's hearings.
         *
         * Cancelled hearings are excluded.
         * Completed hearings are excluded from the active dashboard list.
         */
        $todayHearings = Hearing::query()
            ->whereDate('hearing_date', today())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->orderBy('start_time')
            ->get()
            ->filter(function (Hearing $hearing) {
                return in_array(
                    $hearing->effective_status,
                    ['scheduled', 'ongoing', 'postponed'],
                    true
                );
            })
            ->values();

        /*
         * ============================================================
         * STAKEHOLDERS / REGISTRATIONS
         * ============================================================
         */

        $activeStakeholdersCount = Stakeholder::query()
            ->where('status', 'active')
            ->count();

        $approvedParticipantsCount = HearingRegistration::query()
            ->where('registration_status', 'approved')
            ->count();

        $pendingRegistrationsCount = HearingRegistration::query()
            ->where('registration_status', 'pending')
            ->count();

        /*
         * ============================================================
         * ATTENDANCE
         * ============================================================
         */

        $presentAttendanceCount = Attendance::query()
            ->where('status', 'present')
            ->count();

        /*
         * ============================================================
         * PUBLIC FEEDBACK
         * ============================================================
         */

        $feedbackRecordsCount = PublicFeedback::query()->count();

        /*
         * ============================================================
         * MODULE 05 — ISSUE LOGGING
         * ============================================================
         *
         * pending_approval = Issue is waiting for formal logging.
         */

        $pendingIssuesCount = Issue::query()
            ->where('status', 'pending_approval')
            ->count();

        /*
         * ============================================================
         * MODULE 06 — RESPONSE & ACTION TRACKING
         * ============================================================
         */

        $pendingDeliberationCount = ResponseActionTracking::query()
            ->where('tracking_status', 'pending_deliberation')
            ->whereNull('finalized_at')
            ->count();

        $activeActionsCount = ResponseActionTracking::query()
            ->whereNull('finalized_at')
            ->count();

        /*
         * Resolved records that have not yet received a committee
         * decision/finalization.
         */
        $decisionPendingCount = ResponseActionTracking::query()
            ->where('tracking_status', 'resolved')
            ->whereNull('committee_decision')
            ->whereNull('finalized_at')
            ->count();

        /*
         * ============================================================
         * RECENT ACTIVITY
         * ============================================================
         *
         * Build a small cross-module activity feed.
         */

        $recentActivity = collect();

        $latestHearing = Hearing::query()
            ->latest('created_at')
            ->first();

        if ($latestHearing) {
            $recentActivity->push([
                'icon' => 'fa-solid fa-calendar-days',
                'type' => 'Hearing',
                'title' => 'Hearing record created',
                'description' => $latestHearing->title,
                'timestamp' => $latestHearing->created_at,
            ]);
        }

        $latestRegistration = HearingRegistration::query()
            ->latest('created_at')
            ->first();

        if ($latestRegistration) {
            $recentActivity->push([
                'icon' => 'fa-solid fa-user-plus',
                'type' => 'Registration',
                'title' => 'Participant registration recorded',
                'description' => $latestRegistration->participant_name,
                'timestamp' => $latestRegistration->created_at,
            ]);
        }

        $latestAttendance = Attendance::query()
            ->with('hearingRegistration')
            ->latest('updated_at')
            ->first();

        if ($latestAttendance) {
            $recentActivity->push([
                'icon' => 'fa-solid fa-user-check',
                'type' => 'Attendance',
                'title' => $latestAttendance->status === 'present'
                    ? 'Participant attendance recorded'
                    : 'Attendance record updated',
                'description' => $latestAttendance->hearingRegistration?->participant_name
                    ?? 'Attendance record',
                'timestamp' => $latestAttendance->updated_at,
            ]);
        }

        $latestFeedback = PublicFeedback::query()
            ->latest('created_at')
            ->first();

        if ($latestFeedback) {
            $recentActivity->push([
                'icon' => 'fa-solid fa-comments',
                'type' => 'Feedback',
                'title' => 'Public feedback recorded',
                'description' => $latestFeedback->feedback_title,
                'timestamp' => $latestFeedback->created_at,
            ]);
        }

        $latestIssue = Issue::query()
            ->latest('created_at')
            ->first();

        if ($latestIssue) {
            $recentActivity->push([
                'icon' => 'fa-solid fa-triangle-exclamation',
                'type' => 'Issue',
                'title' => 'Issue record created',
                'description' => $latestIssue->issue_reference,
                'timestamp' => $latestIssue->created_at,
            ]);
        }

        $latestAction = ResponseActionTracking::query()
            ->latest('updated_at')
            ->first();

        if ($latestAction) {
            $recentActivity->push([
                'icon' => 'fa-solid fa-clipboard-check',
                'type' => 'Action',
                'title' => 'Response & action updated',
                'description' => $latestAction->action_reference,
                'timestamp' => $latestAction->updated_at,
            ]);
        }

        $recentActivity = $recentActivity
            ->sortByDesc('timestamp')
            ->take(8)
            ->values();

        /*
         * ============================================================
         * ANALYTICS CHARTS (Super Admin only)
         * ============================================================
         */
        $chartData = null;
        if (Auth::check() && Auth::user()->role?->name === 'super_admin') {
            $isMysql = \Illuminate\Support\Facades\DB::getDriverName() === 'mysql';
            $hearingMonthSql = $isMysql ? "DATE_FORMAT(hearing_date, '%Y-%m')" : "strftime('%Y-%m', hearing_date)";
            $createdMonthSql = $isMysql ? "DATE_FORMAT(created_at, '%Y-%m')"   : "strftime('%Y-%m', created_at)";

            // Hearings per month (last 6 months)
            $hearingsByMonth = Hearing::query()
                ->selectRaw("{$hearingMonthSql} as month, count(*) as total")
                ->where('hearing_date', '>=', now()->subMonths(6)->startOfMonth())
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            // Hearing status breakdown
            $allHearings = Hearing::query()->get();
            $hearingStatusBreakdown = [
                'Scheduled' => $allHearings->filter(fn($h) => $h->effective_status === 'scheduled')->count(),
                'Ongoing'   => $allHearings->filter(fn($h) => $h->effective_status === 'ongoing')->count(),
                'Completed' => $allHearings->where('status', 'completed')->count(),
                'Postponed' => $allHearings->where('status', 'postponed')->count(),
                'Cancelled' => $allHearings->where('status', 'cancelled')->count(),
            ];

            // Registration status breakdown
            $registrationStatusBreakdown = [
                'Approved' => HearingRegistration::where('registration_status', 'approved')->count(),
                'Pending'  => HearingRegistration::where('registration_status', 'pending')->count(),
                'Rejected' => HearingRegistration::where('registration_status', 'rejected')->count(),
                'Cancelled'=> HearingRegistration::where('registration_status', 'cancelled')->count(),
            ];

            // Feedback vs Issues per month (last 6 months)
            $feedbackByMonth = PublicFeedback::query()
                ->selectRaw("{$createdMonthSql} as month, count(*) as total")
                ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
                ->groupBy('month')
                ->orderBy('month')
                ->get()->keyBy('month');

            $issuesByMonth = Issue::query()
                ->selectRaw("{$createdMonthSql} as month, count(*) as total")
                ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
                ->groupBy('month')
                ->orderBy('month')
                ->get()->keyBy('month');

            // Build month labels for the last 6 months
            $months = collect(range(5, 0))->map(fn($i) => now()->subMonths($i)->format('Y-m'));
            $monthLabels = $months->map(fn($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y'));

            $chartData = [
                'hearingsByMonth' => [
                    'labels' => $hearingsByMonth->pluck('month')
                        ->map(fn($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y'))
                        ->values(),
                    'data'   => $hearingsByMonth->pluck('total')->values(),
                ],
                'hearingStatus' => [
                    'labels' => array_keys($hearingStatusBreakdown),
                    'data'   => array_values($hearingStatusBreakdown),
                ],
                'registrationStatus' => [
                    'labels' => array_keys($registrationStatusBreakdown),
                    'data'   => array_values($registrationStatusBreakdown),
                ],
                'feedbackVsIssues' => [
                    'labels'   => $monthLabels->values(),
                    'feedback' => $months->map(fn($m) => $feedbackByMonth->get($m)?->total ?? 0)->values(),
                    'issues'   => $months->map(fn($m) => $issuesByMonth->get($m)?->total ?? 0)->values(),
                ],
            ];
        }

        /*
         * ============================================================
         * DASHBOARD
         * ============================================================
         */

        return view('dashboard', [
            'upcomingHearingsCount'   => $upcomingHearingsCount,
            'ongoingHearingsCount'    => $ongoingHearingsCount,
            'activeStakeholdersCount' => $activeStakeholdersCount,
            'approvedParticipantsCount' => $approvedParticipantsCount,
            'feedbackRecordsCount'    => $feedbackRecordsCount,
            'pendingIssuesCount'      => $pendingIssuesCount,
            'pendingDeliberationCount'=> $pendingDeliberationCount,
            'activeActionsCount'      => $activeActionsCount,
            'pendingRegistrationsCount' => $pendingRegistrationsCount,
            'presentAttendanceCount'  => $presentAttendanceCount,
            'decisionPendingCount'    => $decisionPendingCount,
            'todayHearings'           => $todayHearings,
            'recentActivity'          => $recentActivity,
            'chartData'               => $chartData,
        ]);
    }
}