@extends('layouts.public-feedback')

@section('title', 'Add Issue')

@section('content')
    <section class="pf-form-heading">
        <a href="{{ route('issue-logging.index') }}" class="pf-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Issue Logging</span>
        </a>

        <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 05 / NEW RECORD</span>
        <h1>Add Issue</h1>
        <p>Convert one pending feedback escalation into a formally logged issue.</p>
    </section>

    <section class="pf-form-shell">
        <form class="pf-form-card" method="POST" action="{{ route('issue-logging.store') }}" novalidate>
            @csrf

            <div class="pf-form-grid">
                <div class="pf-field pf-field-full">
                    <label for="issueReference">Escalated Feedback IDs <span>*</span></label>
                    <input
                        id="issueReference"
                        type="text"
                        name="issue_reference"
                        class="pf-control"
                        list="escalatedIssueList"
                        value="{{ old('issue_reference') }}"
                        placeholder="Search or select an Issue ID..."
                        autocomplete="off"
                        required
                    >

                    <datalist id="escalatedIssueList">
                        @foreach ($pendingIssues as $pendingIssue)
                            <option value="{{ $pendingIssue->issue_reference }}">
                                {{ $pendingIssue->issue_reference }} - {{ $pendingIssue->feedbacks_count }} linked feedback
                            </option>
                        @endforeach
                    </datalist>

                    <small class="pf-field-help">
                        Choose a pending Issue ID created from escalated feedback. The Issue ID can be searched directly.
                    </small>

                    @error('issue_reference')
                        <span class="pf-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pf-field">
                    <label for="issueTitle">Issue Title <span>*</span></label>
                    <input id="issueTitle" type="text" name="issue_title" class="pf-control"
                           value="{{ old('issue_title') }}" maxlength="255"
                           placeholder="Enter the formal issue title..." required>
                    @error('issue_title') <span class="pf-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="pf-field">
                    <label for="urgencyLevel">Urgency Level <span>*</span></label>
                    <select id="urgencyLevel" name="urgency_level" class="pf-control" required>
                        <option value="">Select urgency</option>
                        @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'priority' => 'Priority'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('urgency_level') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('urgency_level') <span class="pf-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label for="targetIssue">Target Issue <span>*</span></label>
                    <input id="targetIssue" type="text" name="target_issue" class="pf-control"
                           value="{{ old('target_issue') }}" maxlength="255"
                           placeholder="Affected ordinance, section, policy, or legislative matter..." required>
                    @error('target_issue') <span class="pf-field-error">{{ $message }}</span> @enderror
                </div>

                <div class="pf-field pf-field-full">
                    <label for="issueDetails">Issue Details <span>*</span></label>
                    <textarea id="issueDetails" name="issue_details" class="pf-control pf-textarea"
                              rows="8" maxlength="10000"
                              placeholder="Write the technical issue description and context..." required>{{ old('issue_details') }}</textarea>

                    <div class="pf-textarea-footer">
                        <small>Summarize the concern clearly enough for later response and action tracking.</small>
                        <span id="issueDetailsCounter">0 / 10000</span>
                    </div>

                    @error('issue_details') <span class="pf-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="pf-form-actions">
                <a href="{{ route('issue-logging.index') }}" class="pf-secondary-btn">Cancel</a>
                <button type="submit" class="pf-primary-btn">
                    <span>Save &amp; Log Issue</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </form>

        <aside class="pf-form-aside">
            <div class="pf-form-aside-icon"><i class="fa-solid fa-scale-balanced"></i></div>
            <span class="pf-section-kicker">LOGGING GUIDANCE</span>
            <h2>Turn the escalation into a clear issue.</h2>
            <p>Select the pending Issue ID, then record the technical information that will be used for the next Response &amp; Actions module.</p>
            <div class="pf-guidance-list">
                <div><span>01</span><strong>Select Issue ID</strong></div>
                <div><span>02</span><strong>Name the issue</strong></div>
                <div><span>03</span><strong>Set urgency</strong></div>
                <div><span>04</span><strong>Save and log</strong></div>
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
