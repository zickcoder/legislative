<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use App\Models\HearingRegistration;
use App\Models\Issue;
use App\Models\PublicFeedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PublicFeedbackController extends Controller
{
    public function index()
{
    $feedbacks = PublicFeedback::with([
        'hearing',
        'hearingRegistration',
    ])
    ->latest()
    ->get();

    return view('public-feedback.index', compact('feedbacks'));
}

    public function viewAll(Request $request)
    { 
        $feedbackQuery = PublicFeedback::query()
            ->with([
                'hearing:id,title,hearing_date',
                'hearingRegistration:id,participant_name',
                'issues:id,issue_reference',
            ]);

        if ($request->filled('hearing_id')) {
            $feedbackQuery->where('hearing_id', $request->integer('hearing_id'));
        }

        if ($request->filled('date_from')) {
            $feedbackQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $feedbackQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('feedback_type')) {
            $feedbackQuery->where('feedback_type', $request->input('feedback_type'));
        }

        if ($request->filled('stance')) {
            $feedbackQuery->where('stance', $request->input('stance'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $feedbackQuery->where(function ($query) use ($search) {
                $query->where('feedback_title', 'like', "%{$search}%")
                    ->orWhere('feedback_details', 'like', "%{$search}%")
                    ->orWhereHas('hearingRegistration', function ($providerQuery) use ($search) {
                        $providerQuery->where('participant_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('hearing', function ($hearingQuery) use ($search) {
                        $hearingQuery->where('title', 'like', "%{$search}%");
                    });
            });
        }

        $feedbacks = $feedbackQuery
            ->orderByDesc('created_at')
            ->get();

        $hearings = Hearing::query()
            ->orderByDesc('hearing_date')
            ->orderByDesc('start_time')
            ->get(['id', 'title', 'hearing_date']);

        $issueSort = $request->input('issue_sort', 'recent');

        $issueQuery = Issue::query()
            ->with(['feedbacks:id'])
            ->withCount('feedbacks');

        match ($issueSort) {
            'oldest' => $issueQuery->orderBy('created_at'),
            'most_feedback' => $issueQuery->orderByDesc('feedbacks_count')->orderByDesc('created_at'),
            'least_feedback' => $issueQuery->orderBy('feedbacks_count')->orderByDesc('created_at'),
            default => $issueQuery->orderByDesc('created_at'),
        };

        $recentIssues = $issueQuery->limit(10)->get();

        return view('public-feedback.view-all', [
            'feedbacks' => $feedbacks,
            'hearings' => $hearings,
            'issueSort' => $issueSort,
            'recentIssues' => $recentIssues,
            'filters' => $request->only([
                'hearing_id',
                'date_from',
                'date_to',
                'feedback_type',
                'stance',
                'search',
            ]),
        ]);
    }

    public function create()
    {
        $ongoingHearings = Hearing::query()
            ->orderBy('hearing_date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (Hearing $hearing) => $hearing->isOngoing())
            ->values();

        return view('public-feedback.create', compact('ongoingHearings'));
    }

    public function participants(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'hearing_id' => ['required', 'integer', 'exists:hearings,id'],
        ]);

        $participants = HearingRegistration::query()
            ->where('hearing_id', $validated['hearing_id'])
            ->orderBy('participant_name')
            ->get([
                'id',
                'participant_name',
                'organization',
                'participant_type',
                'registration_status',
            ]);

        return response()->json([
            'participants' => $participants,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'hearing_id' => ['required', 'integer', 'exists:hearings,id'],
            'hearing_registration_id' => ['required', 'integer', 'exists:hearing_registrations,id'],
            'feedback_type' => ['required', 'string', 'in:Oral Feedback,External Feedback'],
            'feedback_title' => ['required', 'string', 'max:255'],
            'stance' => ['required', 'string', 'in:In Favor,Against,Neutral,With Ammends'],
            'feedback_details' => ['required', 'string', 'max:5000'],
        ]);

        $hearing = Hearing::findOrFail($validated['hearing_id']);

        if (!$hearing->isOngoing()) {
            return back()
                ->withInput()
                ->with('error', 'Feedback can only be recorded while the selected hearing is ongoing.');
        }

        $registrationBelongsToHearing = HearingRegistration::query()
            ->whereKey($validated['hearing_registration_id'])
            ->where('hearing_id', $validated['hearing_id'])
            ->exists();

        if (!$registrationBelongsToHearing) {
            return back()
                ->withInput()
                ->with('error', 'The selected feedback provider is not registered for the selected hearing.');
        }

        PublicFeedback::create([
            'hearing_id' => $validated['hearing_id'],
            'hearing_registration_id' => $validated['hearing_registration_id'],
            'feedback_type' => $validated['feedback_type'],
            'feedback_title' => $validated['feedback_title'],
            'stance' => $validated['stance'],
            'feedback_details' => $validated['feedback_details'],
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('public-feedback.index')
            ->with('success', 'Feedback record saved successfully.');
    }

    public function escalate(Request $request)
    {
        $validated = $request->validate([
            'feedback_ids' => ['required', 'array', 'min:1'],
            'feedback_ids.*' => ['integer', 'distinct', 'exists:public_feedbacks,id'],
        ]);

        $feedbackIds = array_values(array_unique(array_map('intval', $validated['feedback_ids'])));

        $alreadyEscalatedIds = DB::table('issue_feedback')
    ->join('issues', 'issues.id', '=', 'issue_feedback.issue_id')
    ->whereIn('issue_feedback.feedback_id', $feedbackIds)
    ->where('issues.status', '!=', 'rejected')
    ->pluck('issue_feedback.feedback_id')
    ->map(fn ($id) => (int) $id)
    ->all();

        if ($alreadyEscalatedIds) {
            return back()
                ->with('error', 'One or more selected feedback records have already been escalated. Please remove them from the selection and try again.');
        }

        $issue = DB::transaction(function () use ($feedbackIds) {
            $issue = Issue::create([
                'issue_reference' => 'TEMP-' . uniqid(),
                'status' => 'pending_approval',
                'source' => 'public_feedback',
                'created_by' => Auth::id(),
            ]);

            $issue->update([
                'issue_reference' => 'ISS-' . str_pad((string) $issue->id, 6, '0', STR_PAD_LEFT),
            ]);

            $issue->feedbacks()->attach($feedbackIds);

            return $issue->fresh();
        });

        return redirect()
            ->route('public-feedback.view-all')
            ->with('issue_reference', $issue->issue_reference)
            ->with('issue_feedback_count', count($feedbackIds));
    }

    public function modifyIndex(Request $request)
    {
        $query = PublicFeedback::with([
            'hearing',
            'hearingRegistration',
            'issues',
        ]);

        // Hearing filter
        if ($request->filled('hearing_id')) {
            $query->where('hearing_id', $request->hearing_id);
        }

        // Date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Feedback type
        if ($request->filled('feedback_type')) {
            $query->where('feedback_type', $request->feedback_type);
        }

        // Stance
        if ($request->filled('stance')) {
            $query->where('stance', $request->stance);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('feedback_title', 'like', "%{$search}%")
                    ->orWhere('feedback_details', 'like', "%{$search}%")
                    ->orWhereHas('hearingRegistration', function ($registrationQuery) use ($search) {
                        $registrationQuery->where(
                            'participant_name',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('hearing', function ($hearingQuery) use ($search) {
                        $hearingQuery->where(
                            'title',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        $feedbacks = $query
            ->latest()
            ->get();

        $hearings = Hearing::query()
            ->where('status', 'scheduled')
            ->orderBy('hearing_date')
            ->orderBy('start_time')
            ->get();

        return view('public-feedback.modify', compact(
            'feedbacks',
            'hearings'
        ));
    }

    public function edit(PublicFeedback $feedback)
    {
        $feedback->load([
            'hearing',
            'hearingRegistration',
        ]);

        $hearings = Hearing::query()
            ->where(function ($query) use ($feedback) {
                $query->where('status', 'scheduled')
                    ->orWhere('id', $feedback->hearing_id);
            })
            ->orderBy('hearing_date')
            ->orderBy('start_time')
            ->get();

        $participants = HearingRegistration::query()
            ->where('hearing_id', $feedback->hearing_id)
            ->orderBy('participant_name')
            ->get();

        return view('public-feedback.edit', compact(
            'feedback',
            'hearings',
            'participants'
        ));
    }

    public function update(Request $request, PublicFeedback $feedback)
    {
        $validated = $request->validate([
            'hearing_id' => [
                'required',
                'exists:hearings,id',
            ],

            'hearing_registration_id' => [
                'required',
                'exists:hearing_registrations,id',
            ],

            'feedback_type' => [
                'required',
                'in:Oral Feedback,External Feedback',
            ],

            'feedback_title' => [
                'required',
                'string',
                'max:255',
            ],

            'stance' => [
                'required',
                'in:In favor,Against,Neutral,With Ammends',
            ],

            'feedback_details' => [
                'required',
                'string',
            ],
        ]);

        $registrationBelongsToHearing = HearingRegistration::query()
            ->where('id', $validated['hearing_registration_id'])
            ->where('hearing_id', $validated['hearing_id'])
            ->exists();

        if (!$registrationBelongsToHearing) {
            return back()
                ->withInput()
                ->withErrors([
                    'hearing_registration_id' =>
                        'The selected participant does not belong to the selected hearing.',
                ]);
        }

        $feedback->update([
            'hearing_id' => $validated['hearing_id'],
            'hearing_registration_id' => $validated['hearing_registration_id'],
            'feedback_type' => $validated['feedback_type'],
            'feedback_title' => $validated['feedback_title'],
            'stance' => $validated['stance'],
            'feedback_details' => $validated['feedback_details'],
        ]);

        return redirect()
            ->route('public-feedback.index')
            ->with('success', 'Feedback updated successfully.');
    }

    public function deleteIndex(Request $request)
    {
        $query = PublicFeedback::with([
            'hearing',
            'hearingRegistration',
            'issues',
        ]);

        if ($request->filled('hearing_id')) {
            $query->where('hearing_id', $request->hearing_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('feedback_type')) {
            $query->where('feedback_type', $request->feedback_type);
        }

        if ($request->filled('stance')) {
            $query->where('stance', $request->stance);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('feedback_title', 'like', "%{$search}%")
                    ->orWhere('feedback_details', 'like', "%{$search}%")
                    ->orWhereHas('hearingRegistration', function ($registrationQuery) use ($search) {
                        $registrationQuery->where(
                            'participant_name',
                            'like',
                            "%{$search}%"
                        );
                    })
                    ->orWhereHas('hearing', function ($hearingQuery) use ($search) {
                        $hearingQuery->where(
                            'title',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        $feedbacks = $query
            ->latest()
            ->get();

        $hearings = Hearing::orderBy('hearing_date')
            ->orderBy('start_time')
            ->get();

        return view('public-feedback.delete', compact(
            'feedbacks',
            'hearings'
        ));
    }

    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'feedback_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'feedback_ids.*' => [
                'integer',
                'exists:public_feedbacks,id',
            ],
        ]);

        $feedbacks = PublicFeedback::with('issues')
            ->whereIn('id', $validated['feedback_ids'])
            ->get();

        $escalatedFeedbacks = [];
        foreach ($feedbacks as $feedback) {
            if ($feedback->issues->contains(function ($issue) {
                return in_array(
                    $issue->status,
                    ['pending_approval', 'approved', 'open'],
                    true
                );
            })) {
                $escalatedFeedbacks[] = $feedback;
            }
        }

        if (!empty($escalatedFeedbacks)) {
            $ids = collect($escalatedFeedbacks)
                ->pluck('id')
                ->map(fn ($id) => str_pad($id, 4, '0', STR_PAD_LEFT))
                ->implode(', ');

            return back()->with(
                'error',
                "Feedback {$ids} cannot be deleted because it has already been escalated to an issue."
            );
        }

        foreach ($feedbacks as $feedback) {
            $feedback->delete();
        }

        return redirect()
            ->route('public-feedback.index')
            ->with('success', 'Selected feedback was deleted successfully.');
    }



    public function approveEscalation(Issue $issue)
{
    if ($issue->status !== 'pending_approval') {
        return back()->with(
            'error',
            'Only pending escalation requests can be approved.'
        );
    }

    $issue->update([
        'status' => 'approved',
        'approved_by' => Auth::id(),
        'approved_at' => now(),

        'rejected_by' => null,
        'rejected_at' => null,
        'rejection_reason' => null,
    ]);

    return back()->with(
        'success',
        "Issue {$issue->issue_reference} has been approved."
    );
}

public function rejectEscalation(Request $request, Issue $issue)
{
    if ($issue->status !== 'pending_approval') {
        return back()->with(
            'error',
            'Only pending escalation requests can be rejected.'
        );
    }

    $validated = $request->validate([
        'rejection_reason' => [
            'required',
            'string',
            'max:2000',
        ],
    ]);

    $issue->update([
        'status' => 'rejected',
        'rejected_by' => Auth::id(),
        'rejected_at' => now(),
        'rejection_reason' => $validated['rejection_reason'],

        'approved_by' => null,
        'approved_at' => null,
    ]);

    return back()->with(
        'success',
        "Issue {$issue->issue_reference} has been rejected."
    );
}
}
