@extends('layouts.public-feedback')

@section('title', 'Update Response & Action')

@section('content')
<section class="pf-form-heading">
    <div>
        <a href="{{ route('response-actions.index') }}" class="pf-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Meeting Dashboard</span>
        </a>
        <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 06 / ACTION</span>
        <h1>Update Response &amp; Action</h1>
        <p>Record committee deliberation and finalize the decision when the Issue is resolved.</p>
    </div>
    <div class="pf-heading-meta pf-heading-meta-blue">
        <span class="pf-heading-meta-label">ACTION ID</span>
        <strong>{{ $action->action_reference }}</strong>
    </div>
</section>

@if (session('success'))
    <section class="pf-escalation-success" role="status">
        <div class="pf-escalation-success-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div class="pf-escalation-success-copy">
            <span class="pf-section-kicker">UPDATE COMPLETE</span>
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

<section class="pf-form-shell">
    <div>
        <div class="pf-form-card">
            <div class="pf-form-grid">
                <div class="pf-field"><label>Action ID</label><input type="text" class="pf-control" value="{{ $action->action_reference }}" readonly></div>
                <div class="pf-field"><label>Issue ID</label><input type="text" class="pf-control" value="{{ $action->issue?->issue_reference }}" readonly></div>
                <div class="pf-field pf-field-full"><label>Issue Title</label><input type="text" class="pf-control" value="{{ $action->issue?->issue_title ?: 'Untitled Issue' }}" readonly></div>
                <div class="pf-field"><label>Urgency</label><input type="text" class="pf-control" value="{{ str($action->issue?->urgency_level)->headline() }}" readonly></div>
                <div class="pf-field"><label>Linked Feedback</label><input type="text" class="pf-control" value="{{ $action->issue?->feedbacks?->count() ?? 0 }} feedback records" readonly></div>
            </div>
        </div>

        <form class="pf-form-card" method="POST" action="{{ route('response-actions.update', $action) }}" style="margin-top:18px;">
            @csrf
            @method('PUT')
            <div class="pf-form-grid">
                <div class="pf-field pf-field-full">
                    <label for="trackingStatus">Tracking Status <span>*</span></label>
                    <select id="trackingStatus" name="tracking_status" class="pf-control" required>
                        <option value="pending_deliberation" @selected(old('tracking_status', $action->tracking_status) === 'pending_deliberation')>Pending Deliberation</option>
                        <option value="deferred" @selected(old('tracking_status', $action->tracking_status) === 'deferred')>Deferred / Postponed</option>
                        <option value="referred_to_twg" @selected(old('tracking_status', $action->tracking_status) === 'referred_to_twg')>Referred to TWG</option>
                        <option value="resolved" @selected(old('tracking_status', $action->tracking_status) === 'resolved')>Resolved</option>
                    </select>
                    @error('tracking_status')<span class="pf-field-error">{{ $message }}</span>@enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label for="actionTakenNotes">Action Taken / Meeting Notes</label>
                    <textarea id="actionTakenNotes" name="action_taken_notes" class="pf-control pf-textarea" rows="8" maxlength="10000" placeholder="Record the exact instruction, referral, postponement, or deliberation note...">{{ old('action_taken_notes', $action->action_taken_notes) }}</textarea>
                    @error('action_taken_notes')<span class="pf-field-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="pf-form-actions">
                <a href="{{ route('response-actions.history', $action) }}" class="pf-secondary-btn">View History</a>
                <button type="submit" class="pf-primary-btn"><span>Save Update</span><i class="fa-solid fa-arrow-right"></i></button>
            </div>
        </form>

        @if ($action->tracking_status === 'resolved')
            <form class="pf-form-card" method="POST" action="{{ route('response-actions.finalize', $action) }}" style="margin-top:18px;">
                @csrf
                <div class="pf-form-grid">
                    <div class="pf-field pf-field-full">
                        <span class="pf-section-kicker pf-kicker-gold">FINAL RESOLUTION</span>
                        <h2 style="margin:8px 0 0;">Committee decision</h2>
                        <p style="margin:6px 0 0;">Finalization locks the record permanently.</p>
                    </div>

                    <div class="pf-field pf-field-full">
                        <label for="committeeDecision">Committee Decision <span>*</span></label>
                        <select id="committeeDecision" name="committee_decision" class="pf-control" required>
                            <option value="">Select decision</option>
                            <option value="approved" @selected(old('committee_decision', $action->committee_decision) === 'approved')>Approved</option>
                            <option value="amended" @selected(old('committee_decision', $action->committee_decision) === 'amended')>Amended</option>
                            <option value="rejected" @selected(old('committee_decision', $action->committee_decision) === 'rejected')>Rejected</option>
                        </select>
                        @error('committee_decision')<span class="pf-field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="pf-field pf-field-full">
                        <label for="justificationNotes">Justification Notes <span>*</span></label>
                        <textarea id="justificationNotes" name="justification_notes" class="pf-control pf-textarea" rows="8" maxlength="10000" placeholder="Record the committee's official rationale..." required>{{ old('justification_notes', $action->justification_notes) }}</textarea>
                        @error('justification_notes')<span class="pf-field-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="pf-form-actions">
                    <div class="pf-action-note" style="margin:0;">
                        <i class="fa-solid fa-lock"></i>
                        <span>After finalization, this record cannot be edited from Module 06.</span>
                    </div>
                    <button type="submit" class="pf-primary-btn"><span>Finalize Action</span><i class="fa-solid fa-lock"></i></button>
                </div>
            </form>
        @endif
    </div>

    <aside class="pf-form-aside">
        <div class="pf-form-aside-icon"><i class="fa-solid fa-gavel"></i></div>
        <span class="pf-section-kicker">DELIBERATION GUIDANCE</span>
        <h2>Keep the meeting record exact.</h2>
        <p>Use the status to describe what the committee decided and the notes to preserve the exact instruction or action.</p>
        <div class="pf-guidance-list">
            <div><span>01</span><strong>Record status</strong></div>
            <div><span>02</span><strong>Write exact notes</strong></div>
            <div><span>03</span><strong>Resolve when complete</strong></div>
            <div><span>04</span><strong>Finalize decision</strong></div>
        </div>
    </aside>
</section>
@endsection
