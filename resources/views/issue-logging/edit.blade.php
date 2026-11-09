@extends('layouts.public-feedback')

@section('title', 'Modify Issue')

@section('content')
<section class="pf-form-heading">
    <a href="{{ route('issue-logging.modify') }}" class="pf-back-link">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Back to Modify Issue</span>
    </a>

    <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 05 / EDIT RECORD</span>
    <h1>Modify Issue</h1>
    <p>Edit the logged issue while keeping its existing Issue ID and linked feedback.</p>
</section>

<section class="pf-form-shell">
    <form class="pf-form-card" method="POST" action="{{ route('issue-logging.update', $issue) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="pf-form-grid">
            <div class="pf-field pf-field-full">
                <label for="issueReference">Issue ID</label>
                <input id="issueReference" type="text" class="pf-control" value="{{ $issue->issue_reference }}" readonly>
                <small class="pf-field-help">The Issue ID is fixed because it is already referenced by the linked feedback.</small>
            </div>

            <div class="pf-field">
                <label for="issueTitle">Issue Title <span>*</span></label>
                <input id="issueTitle" type="text" name="issue_title" class="pf-control"
                       value="{{ old('issue_title', $issue->issue_title) }}" maxlength="255" required>
                @error('issue_title') <span class="pf-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="pf-field">
                <label for="urgencyLevel">Urgency Level <span>*</span></label>
                <select id="urgencyLevel" name="urgency_level" class="pf-control" required>
                    @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'priority' => 'Priority'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('urgency_level', $issue->urgency_level) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('urgency_level') <span class="pf-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="pf-field pf-field-full">
                <label for="targetIssue">Target Issue <span>*</span></label>
                <input id="targetIssue" type="text" name="target_issue" class="pf-control"
                       value="{{ old('target_issue', $issue->target_issue) }}" maxlength="255" required>
                @error('target_issue') <span class="pf-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="pf-field pf-field-full">
                <label for="issueDetails">Issue Details <span>*</span></label>
                <textarea id="issueDetails" name="issue_details" class="pf-control pf-textarea"
                          rows="8" maxlength="10000" required>{{ old('issue_details', $issue->issue_details) }}</textarea>
                <div class="pf-textarea-footer">
                    <small>Update the technical description while preserving the issue context.</small>
                    <span id="issueDetailsCounter">0 / 10000</span>
                </div>
                @error('issue_details') <span class="pf-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="pf-form-actions">
            <a href="{{ route('issue-logging.modify') }}" class="pf-secondary-btn">Cancel</a>
            <button type="submit" class="pf-primary-btn">
                <span>Save Changes</span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </div>
    </form>

    <aside class="pf-form-aside">
        <div class="pf-form-aside-icon"><i class="fa-regular fa-pen-to-square"></i></div>
        <span class="pf-section-kicker">EDIT GUIDANCE</span>
        <h2>Keep the logged issue accurate.</h2>
        <p>The source feedback and Issue ID remain linked. Only the technical issue fields are editable from this page.</p>
        <div class="pf-guidance-list">
            <div><span>01</span><strong>Review title</strong></div>
            <div><span>02</span><strong>Review target</strong></div>
            <div><span>03</span><strong>Review urgency</strong></div>
            <div><span>04</span><strong>Save changes</strong></div>
        </div>
    </aside>
</section>
@endsection

@push('head')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const details = document.getElementById('issueDetails');
    const counter = document.getElementById('issueDetailsCounter');

    if (!details || !counter) return;

    const updateCounter = () => {
        counter.textContent = `${details.value.length} / 10000`;
    };

    details.addEventListener('input', updateCounter);
    updateCounter();
});
</script>
@endpush
