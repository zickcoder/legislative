@extends('layouts.public-feedback')

@section('title', 'Audit Logs')

@section('content')
@include('hearings.partials.scheduling-styles')

<div class="hs-page">
    <section class="pf-page-heading">
        <div>
            <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 07</span>
            <h1>Audit Logs</h1>
            <p>Track administrative activity and actions across the system.</p>
        </div>
        <div class="hs-heading-actions">
            <span class="pf-heading-meta">
                <span class="pf-heading-meta-label">TOTAL LOGS</span>
                <strong>{{ $logs->total() }}</strong>
            </span>
        </div>
    </section>

    @if (session('success'))
        <div class="hs-alert pf-alert pf-alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="hs-alert pf-alert pf-alert-error" role="alert">{{ session('error') }}</div>
    @endif

    {{-- Filters --}}
    <section class="hs-table-card mb-4" style="background:#fff; border-radius:12px; padding:18px 24px; border:1px solid #e2e8f0; margin-bottom: 24px;">
        <div class="pf-card-header mb-3" style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span class="pf-section-kicker" style="font-size:11px; font-weight:700; color:#64748b; letter-spacing:0.05em; text-transform:uppercase;">FILTER</span>
                <h2 style="font-size:18px; margin:2px 0 0; color:#1e293b;">Search Activity Logs</h2>
            </div>
        </div>
        <form method="GET" action="{{ route('audit-logs.index') }}" style="display:flex; gap:16px; flex-wrap:wrap; align-items:flex-end;">
            <div style="flex: 1 1 180px;">
                <label class="form-label" style="font-size:12px; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Module</label>
                <select name="module" class="form-select" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:13px;">
                    <option value="">All Modules</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" @selected(request('module') === $mod)>{{ $mod }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1 1 200px;">
                <label class="form-label" style="font-size:12px; font-weight:600; color:#475569; display:block; margin-bottom:4px;">User Name</label>
                <input type="text" name="user_name" class="form-control" placeholder="Search by name..." value="{{ request('user_name') }}" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:13px;">
            </div>
            <div style="flex: 1 1 160px;">
                <label class="form-label" style="font-size:12px; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Date</label>
                <input type="date" name="date" class="form-control" value="{{ request('date') }}" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; font-size:13px;">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="pf-action" style="padding:7px 16px; font-size:13px; font-weight:600; background:#0f172a; color:#fff; border-radius:6px; border:none; cursor:pointer;">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                <a href="{{ route('audit-logs.index') }}" class="pf-action" style="padding:7px 14px; font-size:13px; font-weight:600; background:#f1f5f9; color:#334155; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center;">
                    Clear
                </a>
            </div>
        </form>
    </section>

    <section class="hs-table-card">
        <div class="pf-card-header">
            <div>
                <span class="pf-section-kicker">AUDIT TRAIL</span>
                <h2>System Activity History</h2>
            </div>
            <span class="pf-record-count">
                <span>{{ $logs->total() }}</span>
                {{ $logs->total() === 1 ? 'record' : 'records' }}
            </span>
        </div>

        @if($logs->isEmpty())
            <div class="hs-empty py-5">
                <i class="fa-solid fa-clock-rotate-left fa-2x mb-3" style="color:#94a3b8;"></i>
                <div class="fw-semibold">No audit logs recorded yet.</div>
            </div>
        @else
            <div class="hs-table-wrap">
                <table class="hs-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Module</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            @php
                                $badgeClass = match(true) {
                                    str_contains($log->action, 'created')   => 'hs-scheduled',
                                    str_contains($log->action, 'deleted')   => 'hs-cancelled',
                                    str_contains($log->action, 'cancelled') => 'hs-cancelled',
                                    str_contains($log->action, 'completed') => 'hs-completed',
                                    str_contains($log->action, 'login')     => 'hs-postponed',
                                    default => 'hs-inactive',
                                };
                            @endphp
                            <tr>
                                <td class="hs-id" style="white-space:nowrap;">
                                    {{ $log->created_at->format('M d, Y') }}<br>
                                    <small class="text-muted">{{ $log->created_at->format('g:i A') }}</small>
                                </td>
                                <td>
                                    <div class="hs-primary">{{ $log->user_name ?? ($log->user?->name ?? 'System / Guest') }}</div>
                                </td>
                                <td><span class="hs-status hs-inactive">{{ $log->module }}</span></td>
                                <td><span class="hs-status {{ $badgeClass }}">{{ $log->action }}</span></td>
                                <td>{{ $log->description }}</td>
                                <td><small class="text-muted">{{ $log->ip_address ?? '—' }}</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pf-table-footer" style="padding:16px 20px;">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
</div>
@endsection

