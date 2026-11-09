@extends('layouts.public-feedback')

@section('title', 'Upload Legislative Document')

@section('content')
@include('hearings.partials.scheduling-styles')

<div class="hs-page">
    <section class="pf-page-heading">
        <div>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 08</span>
            <h1>Upload Document to Archive</h1>
            <p>Upload official legislative files (ordinances, resolutions, committee reports, etc.)</p>
        </div>
        <div class="hs-heading-actions">
            <a href="{{ route('documents.index') }}" class="pf-action">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Archive</span>
            </a>
        </div>
    </section>

    <section class="hs-table-card" style="background:#fff; border-radius:12px; padding:24px; border:1px solid #e2e8f0;">
        <div class="pf-card-header mb-4">
            <div>
                <span class="pf-section-kicker" style="font-size:11px; font-weight:700; color:#64748b; letter-spacing:0.05em; text-transform:uppercase;">ARCHIVAL RECORD</span>
                <h2 style="font-size:18px; margin:2px 0 0; color:#1e293b;">Document Information</h2>
            </div>
        </div>

        @if($errors->any())
            <div class="hs-alert pf-alert pf-alert-error mb-4" role="alert" style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px;">
                <strong>Please fix the errors below:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:20px; margin-bottom:20px;">
                <div style="grid-column: 1 / -1;">
                    <label for="title" style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px;">Document Title <span style="color:#ef4444;">*</span></label>
                    <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="e.g. An Ordinance Regulating Traffic Along Major Thoroughfares" style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:14px;">
                    @error('title')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label for="reference_number" style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px;">Reference Number / Code</label>
                    <input type="text" class="form-control @error('reference_number') is-invalid @enderror" id="reference_number" name="reference_number" value="{{ old('reference_number') }}" placeholder="e.g. ORD-2023-014 or RES-2024-08" maxlength="100" style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:14px;">
                    @error('reference_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label for="year" style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px;">Legislative Year <span style="color:#ef4444;">*</span></label>
                    <select class="form-select @error('year') is-invalid @enderror" id="year" name="year" required style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:14px;">
                        <option value="">Select Year...</option>
                        @foreach($years as $yr)
                            <option value="{{ $yr }}" @selected(old('year') === $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                    @error('year')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="document_type" style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px;">Document Classification <span style="color:#ef4444;">*</span></label>
                    <select class="form-select @error('document_type') is-invalid @enderror" id="document_type" name="document_type" required style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:14px;">
                        <option value="">Select Type...</option>
                        @foreach($documentTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('document_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('document_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="description" style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px;">Description / Summary</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" maxlength="2000" placeholder="Brief background or synopsis of this legislative document..." style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:14px;">{{ old('description') }}</textarea>
                    @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="file" style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px;">Upload File <span style="color:#ef4444;">*</span></label>
                    <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt" style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:14px;">
                    <small class="text-muted" style="display:block; margin-top:4px;">Supported: PDF, Word (doc, docx), Excel (xls, xlsx), PowerPoint (ppt, pptx), TXT. Max: 25MB.</small>
                    @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>

            <div style="display:flex; gap:12px; margin-top:28px;">
                <button type="submit" class="pf-action" style="padding:10px 24px; font-size:14px; font-weight:600; background:#0f172a; color:#fff; border-radius:8px; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Upload Document
                </button>
                <a href="{{ route('documents.index') }}" class="pf-action" style="padding:10px 20px; font-size:14px; font-weight:600; background:#f1f5f9; color:#475569; border-radius:8px; text-decoration:none; display:inline-flex; align-items:center;">
                    Cancel
                </a>
            </div>
        </form>
    </section>
</div>
@endsection

