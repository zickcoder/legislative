<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\ResponseActionHistory;
use App\Models\ResponseActionTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IssueLoggingController extends Controller
{
    private function pendingIssueQuery()
    {
        return Issue::query()
            ->where('status', 'pending_approval')
            ->with(['feedbacks.hearing', 'feedbacks.hearingRegistration'])
            ->withCount('feedbacks');
    }

    private function loggedIssueQuery()
    {
        return Issue::query()
            ->whereNotIn('status', ['pending_approval', 'rejected'])
            ->with(['feedbacks.hearing', 'feedbacks.hearingRegistration'])
            ->withCount('feedbacks');
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder->where('issue_reference', 'like', "%{$search}%")
                    ->orWhere('issue_title', 'like', "%{$search}%")
                    ->orWhere('target_issue', 'like', "%{$search}%")
                    ->orWhere('issue_details', 'like', "%{$search}%");
            });
        }

        if ($request->filled('urgency_level')) {
            $query->where('urgency_level', $request->string('urgency_level')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('logged_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('logged_at', '<=', $request->date('date_to'));
        }

        return $query;
    }

    private function applySort($query, string $sort)
    {
        return match ($sort) {
            'most_feedback' => $query->orderByDesc('feedbacks_count')->orderByDesc('logged_at'),
            'least_feedback' => $query->orderBy('feedbacks_count')->orderByDesc('logged_at'),
            'oldest' => $query->orderBy('logged_at')->orderBy('id'),
            default => $query->orderByDesc('logged_at')->orderByDesc('id'),
        };
    }

    public function index(Request $request)
    {
        $sort = $request->input('feedback_sort', 'most_feedback');

        $issues = $this->applySort(
            $this->pendingIssueQuery(),
            $sort
        )->get();

        return view('issue-logging.index', [
            'issues' => $issues,
            'feedbackSort' => $sort,
        ]);
    }

    public function create()
    {
        $pendingIssues = $this->pendingIssueQuery()
            ->orderByDesc('created_at')
            ->get();

        return view('issue-logging.create', compact('pendingIssues'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'issue_reference' => ['required', 'string', 'max:30', 'exists:issues,issue_reference'],
            'issue_title' => ['required', 'string', 'max:255'],
            'target_issue' => ['required', 'string', 'max:255'],
            'urgency_level' => ['required', Rule::in(['low', 'medium', 'high', 'priority'])],
            'issue_details' => ['required', 'string', 'max:10000'],
        ]);

        $issue = Issue::query()
            ->where('issue_reference', $validated['issue_reference'])
            ->where('status', 'pending_approval')
            ->first();

        if (! $issue) {
            return back()
                ->withErrors([
                    'issue_reference' => 'That Issue ID is no longer waiting for review. Refresh the Issue Logging inbox and choose another Issue ID.',
                ])
                ->withInput();
        }

        DB::transaction(function () use ($issue, $validated) {
            $issue->update([
                'issue_title' => $validated['issue_title'],
                'target_issue' => $validated['target_issue'],
                'urgency_level' => $validated['urgency_level'],
                'issue_details' => $validated['issue_details'],
                'status' => 'approved',
                'logged_by' => Auth::id(),
                'logged_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            // Create Module 06 tracking record in the same transaction
            $tracking = ResponseActionTracking::create([
                'action_reference' => 'TEMP-ACT',
                'issue_id' => $issue->id,
                'tracking_status' => 'pending_deliberation',
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $tracking->update([
                'action_reference' => 'ACT-' . now()->format('Y') . '-' .
                    str_pad((string) $tracking->id, 4, '0', STR_PAD_LEFT),
            ]);

            ResponseActionHistory::create([
                'response_action_tracking_id' => $tracking->id,
                'previous_status' => null,
                'new_status' => 'pending_deliberation',
                'committee_decision' => null,
                'action_taken_notes' => null,
                'justification_notes' => null,
                'changed_by' => Auth::id(),
                'changed_at' => now(),
            ]);
        });

        return redirect()
            ->route('issue-logging.index')
            ->with('success', "Issue {$issue->issue_reference} has been logged and approved.");
    }

    public function viewAll(Request $request)
    {
        $sort = $request->input('sort', 'recent');
        $query = $this->loggedIssueQuery();

        $this->applyFilters($query, $request);
        $this->applySort($query, $sort);

        return view('issue-logging.view-all', [
            'issues' => $query->get(),
            'sort' => $sort,
            'filters' => [
                'search' => $request->input('search', ''),
                'urgency_level' => $request->input('urgency_level', ''),
                'status' => $request->input('status', ''),
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
        ]);
    }

    public function modify(Request $request)
    {
        $sort = $request->input('sort', 'recent');
        $query = $this->loggedIssueQuery();

        $this->applyFilters($query, $request);
        $this->applySort($query, $sort);

        return view('issue-logging.modify', [
            'issues' => $query->get(),
            'sort' => $sort,
            'filters' => [
                'search' => $request->input('search', ''),
                'urgency_level' => $request->input('urgency_level', ''),
                'status' => $request->input('status', ''),
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
        ]);
    }

    public function edit(Issue $issue)
    {
        abort_if(in_array($issue->status, ['pending_approval', 'rejected'], true), 404);

        return view('issue-logging.edit', compact('issue'));
    }

    public function update(Request $request, Issue $issue)
    {
        abort_if(in_array($issue->status, ['pending_approval', 'rejected'], true), 404);

        $validated = $request->validate([
            'issue_title' => ['required', 'string', 'max:255'],
            'target_issue' => ['required', 'string', 'max:255'],
            'urgency_level' => ['required', Rule::in(['low', 'medium', 'high', 'priority'])],
            'issue_details' => ['required', 'string', 'max:10000'],
        ]);

        $issue->update($validated);

        return redirect()
            ->route('issue-logging.modify')
            ->with('success', "Issue {$issue->issue_reference} has been updated.");
    }
}
