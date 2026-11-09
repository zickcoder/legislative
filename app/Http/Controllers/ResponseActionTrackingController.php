<?php

namespace App\Http\Controllers;

use App\Models\ResponseActionHistory;
use App\Models\ResponseActionTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ResponseActionTrackingController extends Controller
{
    private function baseQuery()
    {
        return ResponseActionTracking::query()->with(['issue.feedbacks', 'histories.changedBy']);
    }

    private function urgencyRank(?string $urgency): int
    {
        return match ($urgency) {
            'priority' => 1,
            'high' => 2,
            'medium' => 3,
            'low' => 4,
            default => 5,
        };
    }

    private function sortByUrgency($records)
    {
        return $records->sortBy(fn ($record) => [
            $this->urgencyRank($record->issue?->urgency_level),
            $record->issue?->issue_reference ?? '',
        ])->values();
    }

    public function index()
    {
        $actions = $this->sortByUrgency(
            $this->baseQuery()->whereNull('finalized_at')->get()
        );

        return view('response-actions.index', compact('actions'));
    }

    public function viewAll(Request $request)
    {
        $query = $this->baseQuery();

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('action_reference', 'like', "%{$search}%")
                    ->orWhereHas('issue', function ($issueQuery) use ($search) {
                        $issueQuery->where('issue_reference', 'like', "%{$search}%")
                            ->orWhere('issue_title', 'like', "%{$search}%")
                            ->orWhere('target_issue', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('tracking_status')) {
            $query->where('tracking_status', $request->string('tracking_status')->toString());
        }

        if ($request->filled('committee_decision')) {
            $query->where('committee_decision', $request->string('committee_decision')->toString());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('updated_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('updated_at', '<=', $request->date('date_to'));
        }

        $actions = $query->get();
        $sort = $request->input('sort', 'urgency');

        $actions = match ($sort) {
            'recent' => $actions->sortByDesc('updated_at')->values(),
            'oldest' => $actions->sortBy('updated_at')->values(),
            'most_feedback' => $actions->sortByDesc(fn ($item) => $item->issue?->feedbacks?->count() ?? 0)->values(),
            default => $this->sortByUrgency($actions),
        };

        return view('response-actions.view-all', [
            'actions' => $actions,
            'sort' => $sort,
            'filters' => [
                'search' => $request->input('search', ''),
                'tracking_status' => $request->input('tracking_status', ''),
                'committee_decision' => $request->input('committee_decision', ''),
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
        ]);
    }

    public function edit(ResponseActionTracking $responseAction)
    {
        $responseAction->load(['issue.feedbacks.hearing', 'histories.changedBy']);
        abort_if($responseAction->isFinalized(), 404);

        return view('response-actions.edit', ['action' => $responseAction]);
    }

    public function update(Request $request, ResponseActionTracking $responseAction)
    {
        abort_if($responseAction->isFinalized(), 404);

        $validated = $request->validate([
            'tracking_status' => ['required', Rule::in(['pending_deliberation', 'deferred', 'referred_to_twg', 'resolved'])],
            'action_taken_notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $previousStatus = $responseAction->tracking_status;
        $previousNotes = $responseAction->action_taken_notes;

        if ($previousStatus === $validated['tracking_status']
            && $previousNotes === ($validated['action_taken_notes'] ?? null)) {
            return redirect()->route('response-actions.edit', $responseAction)
                ->with('success', 'No changes were made to this action.');
        }

        DB::transaction(function () use ($responseAction, $validated, $previousStatus) {
            $movingAwayFromResolved = $previousStatus === 'resolved'
                && $validated['tracking_status'] !== 'resolved';

            $responseAction->update([
                'tracking_status' => $validated['tracking_status'],
                'action_taken_notes' => $validated['action_taken_notes'] ?? null,
                'updated_by' => Auth::id(),
                'committee_decision' => $movingAwayFromResolved ? null : $responseAction->committee_decision,
                'justification_notes' => $movingAwayFromResolved ? null : $responseAction->justification_notes,
            ]);

            ResponseActionHistory::create([
                'response_action_tracking_id' => $responseAction->id,
                'previous_status' => $previousStatus,
                'new_status' => $responseAction->tracking_status,
                'committee_decision' => $responseAction->committee_decision,
                'action_taken_notes' => $responseAction->action_taken_notes,
                'justification_notes' => $responseAction->justification_notes,
                'changed_by' => Auth::id(),
                'changed_at' => now(),
            ]);
        });

        return redirect()->route('response-actions.edit', $responseAction)
            ->with('success', 'Action status has been updated.');
    }

    public function finalize(Request $request, ResponseActionTracking $responseAction)
    {
        abort_if($responseAction->isFinalized(), 404);

        if ($responseAction->tracking_status !== 'resolved') {
            return back()->with('error', 'The action must be marked Resolved before it can be finalized.');
        }

        $validated = $request->validate([
            'committee_decision' => ['required', Rule::in(['approved', 'rejected', 'amended'])],
            'justification_notes' => ['required', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($responseAction, $validated) {
            $responseAction->update([
                'committee_decision' => $validated['committee_decision'],
                'justification_notes' => $validated['justification_notes'],
                'finalized_at' => now(),
                'updated_by' => Auth::id(),
            ]);

            ResponseActionHistory::create([
                'response_action_tracking_id' => $responseAction->id,
                'previous_status' => 'resolved',
                'new_status' => 'resolved',
                'committee_decision' => $responseAction->committee_decision,
                'action_taken_notes' => $responseAction->action_taken_notes,
                'justification_notes' => $responseAction->justification_notes,
                'changed_by' => Auth::id(),
                'changed_at' => now(),
            ]);
        });

        return redirect()->route('response-actions.index')
            ->with('success', "{$responseAction->action_reference} has been finalized and locked.");
    }

    public function history(ResponseActionTracking $responseAction)
    {
        $responseAction->load(['issue.feedbacks', 'histories.changedBy']);
        return view('response-actions.history', ['action' => $responseAction]);
    }
}
