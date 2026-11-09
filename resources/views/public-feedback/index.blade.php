@extends('layouts.public-feedback')

@section('title', 'Public Feedback Collection')

@section('content')
    <section class="pf-page-heading">
        <div>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 04</span>
            <h1>Public Feedback Collection</h1>
            <p>Review feedback records submitted for legislative hearings and consultations.</p>
        </div>

        <div class="pf-heading-meta">
            <span class="pf-heading-meta-label">CURRENT VIEW</span>
            <strong>Feedback Lists</strong>
        </div>
    </section>

    <section class="pf-workspace">
        <div class="pf-table-card">
            <div class="pf-card-header">
                <div>
                    <span class="pf-section-kicker">FEEDBACK LISTS</span>
                    <h2>Submitted Feedback</h2>
                </div>

                <span class="pf-record-count">
                    <span>{{ $feedbacks->count() }}</span>
                    {{ $feedbacks->count() === 1 ? 'record' : 'records' }}
                </span>
            </div>

            <div class="pf-table-wrap">
                <table class="pf-table">
                    <thead>
                        <tr>
                            <th scope="col" class="pf-col-id">ID</th>
                            <th scope="col">Hearing Title</th>
                            <th scope="col">Feedback Provider</th>
                            <th scope="col">Type</th>
                            <th scope="col">Feedback Title</th>
                            <th scope="col">Stance</th>
                            <th scope="col" class="pf-col-date">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($feedbacks as $feedback)
                            <tr>
                                <td class="pf-mono">{{ str_pad((string) $feedback->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    {{ $feedback->hearing?->title ?? '—' }}
                                </td>
                                <td>
                                    {{ $feedback->hearingRegistration?->participant_name ?? '—' }}
                                </td>
                                <td>
                                    <span class="pf-type-badge">{{ $feedback->feedback_type ?? '—' }}</span>
                                </td>
                                <td>
                                    {{ $feedback->feedback_title ?? '—' }}
                                </td>
                                <td>
                                    <span class="pf-stance-badge">{{ $feedback->stance ?? '—' }}</span>
                                </td>
                                <td class="pf-col-date">
                                    {{ $feedback->created_at?->format('M d, Y') ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="pf-empty-state">
                                        <span class="pf-empty-icon"><i class="fa-regular fa-message"></i></span>
                                        <strong>No feedback records yet</strong>
                                        <p>Once feedback has been recorded, the entries will appear in this table.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pf-table-footer">
                <span>Display table only</span>
                <span>No inline editing or row actions</span>
            </div>
        </div>

        <aside class="pf-actions-card" aria-label="Feedback actions">
            <div class="pf-actions-heading">
                <span class="pf-section-kicker">OPERATIONS</span>
                <h2>Feedback Actions</h2>
                <p>Choose an operation from the controls beside the feedback list.</p>
            </div>

            <div class="pf-actions-stack">
                <a href="{{ route('public-feedback.create') }}" class="pf-action pf-action-primary">
                    <span class="pf-action-icon"><i class="fa-solid fa-plus"></i></span>
                    <span>
                        <strong>ADD FEEDBACK</strong>
                        <small>Create a new feedback record</small>
                    </span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>

                <a href="{{ route('public-feedback.modify') }}" class="pf-action">
                    <span class="pf-action-icon"><i class="fa-regular fa-pen-to-square"></i></span>
                    <span>
                        <strong>MODIFY FEEDBACK</strong>
                        <small>Filter feedback to edit</small>
                    </span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>

                <a href="{{ route('public-feedback.delete') }}" class="pf-action pf-action-danger">
                    <span class="pf-action-icon"><i class="fa-regular fa-trash-can"></i></span>
                    <span>
                        <strong>DISCARD FEEDBACK</strong>
                        <small>Select feedbacks to delete</small>
                    </span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>

                <a href="{{ route('public-feedback.view-all') }}" class="pf-action">
                    <span class="pf-action-icon"><i class="fa-solid fa-list"></i></span>
                    <span>
                        <strong>VIEW ALL</strong>
                        <small>Open the complete feedback view</small>
                    </span>
                    <i class="fa-solid fa-arrow-right pf-action-arrow"></i>
                </a>
            </div>

            <div class="pf-action-note">
                <i class="fa-solid fa-circle-info"></i>
                <span>The table is for viewing only. Operations are kept outside the table.</span>
            </div>
        </aside>
    </section>
@endsection
