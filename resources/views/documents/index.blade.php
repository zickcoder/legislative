@extends('layouts.public-feedback')

@section('title', 'Documents Archive')

@section('content')
@include('hearings.partials.scheduling-styles')

<div class="hs-page">
    <section class="pf-page-heading">
        <div>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 08</span>
            <h1>2023–2024 Documents Archive</h1>
            <p>Access, search, and download archived legislative documents, resolutions, ordinances, and reports.</p>
        </div>
        <div class="hs-heading-actions">
            <span class="pf-heading-meta">
                <span class="pf-heading-meta-label">TOTAL DOCUMENTS</span>
                <strong>{{ $documents->total() }}</strong>
            </span>
            @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
                <a href="{{ route('documents.create') }}" class="hs-add-hearing">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span>Upload Document</span>
                </a>
            @endif
        </div>
    </section>

    @if (session('success'))
        <div class="hs-alert pf-alert pf-alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="hs-alert pf-alert pf-alert-error" role="alert">{{ session('error') }}</div>
    @endif

    {{-- Filters --}}
    <section class="hs-table-card mb-4" style="background:#fff; border-radius:12px; padding:18px 24px; border:1px solid #e2e8f0; margin-bottom:24px;">
        <div class="pf-card-header mb-3" style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span class="pf-section-kicker" style="font-size:11px; font-weight:700; color:#64748b; letter-spacing:0.05em; text-transform:uppercase;">FILTER ARCHIVE</span>
                <h2 style="font-size:18px; margin:2px 0 0; color:#1e293b;">Search Documents</h2>
            </div>
        </div>
        <form method="GET" action="{{ route('documents.index') }}" style="display:flex; gap:16px; flex-wrap:wrap; align-items:flex-end;">
            <div style="flex: 1 1 140px;">
                <label class="form-label" style="font-size:12px; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Legislative Year</label>
                <select name="year" class="form-select" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:13px;">
                    <option value="">All Years</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" @selected(request('year') === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1 1 180px;">
                <label class="form-label" style="font-size:12px; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Document Type</label>
                <select name="document_type" class="form-select" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:13px;">
                    <option value="">All Types</option>
                    @foreach($documentTypes as $key => $label)
                        <option value="{{ $key }}" @selected(request('document_type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1 1 220px;">
                <label class="form-label" style="font-size:12px; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Keywords</label>
                <input type="text" name="search" class="form-control" placeholder="Search title, reference..." value="{{ request('search') }}" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:13px;">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="pf-action" style="padding:7px 16px; font-size:13px; font-weight:600; background:#0f172a; color:#fff; border-radius:6px; border:none; cursor:pointer;">
                    <i class="fa-solid fa-magnifying-glass"></i> Search
                </button>
                <a href="{{ route('documents.index') }}" class="pf-action" style="padding:7px 14px; font-size:13px; font-weight:600; background:#f1f5f9; color:#334155; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center;">
                    Clear
                </a>
            </div>
        </form>
    </section>

    <section class="hs-table-card">
        <div class="pf-card-header">
            <div>
                <span class="pf-section-kicker">ARCHIVED RECORDS</span>
                <h2>Legislative Documents List</h2>
            </div>
            <span class="pf-record-count">
                <span>{{ $documents->total() }}</span>
                {{ $documents->total() === 1 ? 'document' : 'documents' }}
            </span>
        </div>

        @if($documents->isEmpty())
            <div class="hs-empty py-5">
                <i class="fa-regular fa-folder-open fa-2x mb-3" style="color:#94a3b8;"></i>
                <div class="fw-semibold">No archived documents found matching the criteria.</div>
                @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
                    <a href="{{ route('documents.create') }}" class="pf-action pf-action-primary mt-3 d-inline-flex">
                        <i class="fa-solid fa-plus"></i> Upload First Document
                    </a>
                @endif
            </div>
        @else
            <div class="hs-table-wrap">
                <table class="hs-table">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Title & Description</th>
                            <th>Type</th>
                            <th>Year</th>
                            <th>File</th>
                            <th>Uploaded By</th>
                            <th>Date Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($documents as $doc)
                            @php
                                $typeClass = match($doc->document_type) {
                                    'ordinance'        => 'hs-completed',
                                    'resolution'       => 'hs-scheduled',
                                    'committee_report' => 'hs-postponed',
                                    'minutes'          => 'hs-inactive',
                                    default            => 'hs-inactive',
                                };
                            @endphp
                            <tr>
                                <td class="hs-id" style="white-space:nowrap;">{{ $doc->reference_number ?? '—' }}</td>
                                <td>
                                    <div class="hs-primary">{{ $doc->title }}</div>
                                    @if($doc->description)
                                        <div class="hs-secondary">{{ \Illuminate\Support\Str::limit($doc->description, 70) }}</div>
                                    @endif
                                </td>
                                <td><span class="hs-status {{ $typeClass }}">{{ $doc->getDocumentTypeLabel() }}</span></td>
                                <td><strong>{{ $doc->year }}</strong></td>
                                <td>
                                    <div class="hs-primary" style="font-size:12px;">{{ $doc->file_name }}</div>
                                    <div class="hs-secondary">{{ $doc->file_size }}</div>
                                </td>
                                <td>{{ $doc->user?->name ?? 'System' }}</td>
                                <td>{{ $doc->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="hs-actions">
                                        <a href="{{ route('documents.download', $doc) }}" class="pf-action pf-action-small hs-icon-action" title="Download Document" aria-label="Download Document">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                        @if(auth()->user()->role?->name === 'super_admin' || auth()->user()->role?->name === 'legislative_officer')
                                            <form action="{{ route('documents.destroy', $doc) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pf-action pf-action-small pf-action-danger hs-icon-action" title="Delete Document" aria-label="Delete Document" onclick="return confirm('Delete this archived document? This cannot be undone.')">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pf-table-footer" style="padding:16px 20px;">
                {{ $documents->links() }}
            </div>
        @endif
    </section>
</div>
@endsection

