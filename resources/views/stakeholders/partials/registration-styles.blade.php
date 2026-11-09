<style>
    .sr-page { width:100%; }
    .sr-heading-actions { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:10px; }
    .sr-primary-action {
        display:inline-flex; align-items:center; justify-content:center; gap:8px;
        min-height:42px; padding:10px 16px; border-radius:10px;
        border:1px solid #0a1f3d; background:#0a1f3d; color:#fff !important;
        font-size:12px; font-weight:800; line-height:1; text-decoration:none;
        box-shadow:0 7px 14px rgba(10,31,61,.12); transition:.15s ease;
    }
    .sr-primary-action:hover { background:#102d55; color:#fff !important; transform:translateY(-1px); }

    .sr-stat-strip { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; }
    .sr-stat {
        background:#fff; border:1px solid #e3e8ef; border-radius:14px; padding:16px 18px;
        box-shadow:0 8px 22px rgba(10,31,61,.04);
    }
    .sr-stat-label { font-size:10px; text-transform:uppercase; letter-spacing:.08em; font-weight:800; color:#738196; }
    .sr-stat-value { margin-top:5px; color:#0a1f3d; font-size:24px; line-height:1; font-weight:800; }

    .sr-card { background:#fff; border:1px solid #e3e8ef; border-radius:14px; box-shadow:0 8px 22px rgba(10,31,61,.04); overflow:hidden; }
    .sr-card-header { padding:18px 20px; border-bottom:1px solid #e8edf3; display:flex; justify-content:space-between; align-items:center; gap:12px; }
    .sr-kicker { display:block; color:#738196; font-size:10px; letter-spacing:.1em; text-transform:uppercase; font-weight:800; }
    .sr-card-title { margin-top:4px; color:#0a1f3d; font-size:18px; font-weight:800; }
    .sr-record-count { color:#0a1f3d; font-family:'IBM Plex Mono',monospace; font-size:11px; font-weight:800; }

    .sr-table-wrap { overflow-x:auto; }
    .sr-table { width:100%; min-width:1000px; border-collapse:collapse; }
    .sr-table th {
        padding:11px 15px; background:#f7f9fb; border-bottom:1px solid #e3e8ef;
        text-align:left; font-size:10px; font-weight:800; text-transform:uppercase;
        letter-spacing:.08em; color:#738196; white-space:nowrap;
    }
    .sr-table td { padding:10px 15px; border-bottom:1px solid #edf1f5; color:#3e4b5f; font-size:12px; vertical-align:middle; }
    .sr-table tbody tr:last-child td { border-bottom:0; }
    .sr-table tbody tr:hover { background:#fbfcfe; }
    .sr-id { color:#0a1f3d; font-family:'IBM Plex Mono',monospace; font-weight:800; }
    .sr-primary { color:#0a1f3d; font-weight:750; }
    .sr-secondary { margin-top:3px; color:#738196; font-size:11px; }
    .sr-contact { line-height:1.4; }

    .sr-status {
        display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:6px 9px;
        font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; white-space:nowrap;
    }
    .sr-status::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .sr-active { background:#eef7f1; color:#2e6b4e; }
    .sr-inactive { background:#f3f5f7; color:#6e7b8c; }
    .sr-disabled-note { color:#8a96a7; font-size:10px; margin-top:4px; }

    .sr-actions { display:flex; align-items:center; justify-content:flex-end; gap:6px; flex-wrap:nowrap; white-space:nowrap; }
    .sr-actions form { margin:0; }
    .sr-icon-action {
        width:34px !important; min-width:34px; height:34px !important; min-height:34px;
        padding:0 !important; display:inline-flex !important; align-items:center; justify-content:center;
        border-radius:9px; font-size:12px; line-height:1;
    }
    .sr-icon-action i { margin:0 !important; }
    .sr-invite-action {
        height:34px; min-width:34px; padding:0 10px; display:inline-flex; align-items:center; justify-content:center; gap:6px;
        border-radius:9px; font-size:11px; font-weight:800;
    }
    .sr-table-footer { display:flex; justify-content:space-between; gap:12px; padding:12px 16px; border-top:1px solid #edf1f5; color:#7b8797; font-size:10px; }

    .sr-empty { padding:42px 20px; text-align:center; color:#738196; }
    .sr-empty-icon { font-size:34px; margin-bottom:12px; color:#9aa5b5; }

    .sr-form-shell { max-width:1080px; }
    .sr-form-card { background:#fff; border:1px solid #e3e8ef; border-radius:14px; padding:22px; box-shadow:0 8px 22px rgba(10,31,61,.04); }
    .sr-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
    .sr-field-full { grid-column:1/-1; }
    .sr-field label { display:block; margin-bottom:7px; color:#536176; font-size:11px; font-weight:800; letter-spacing:.07em; text-transform:uppercase; }
    .sr-field label .required { color:#b35b42; }
    .sr-field input, .sr-field select, .sr-field textarea {
        width:100%; border:1px solid #d9e0e8; border-radius:10px; background:#fff; color:#27364b;
        padding:10px 12px; outline:none; font:inherit; transition:border-color .15s ease, box-shadow .15s ease;
    }
    .sr-field input:focus, .sr-field select:focus, .sr-field textarea:focus { border-color:#8ba9c8; box-shadow:0 0 0 3px rgba(72,104,143,.10); }
    .sr-error { margin-top:6px; color:#a24b4b; font-size:11px; }
    .sr-help { margin-top:6px; color:#7b8797; font-size:11px; line-height:1.45; }
    .sr-form-actions { display:flex; justify-content:flex-end; gap:8px; flex-wrap:wrap; padding-top:4px; }

    .sr-detail-grid { display:grid; grid-template-columns:2fr 1fr; gap:16px; }
    .sr-detail-card { background:#fff; border:1px solid #e3e8ef; border-radius:14px; box-shadow:0 8px 22px rgba(10,31,61,.04); overflow:hidden; }
    .sr-info-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .sr-info-item { padding:16px 20px; border-bottom:1px solid #edf1f5; }
    .sr-info-item:nth-child(odd) { border-right:1px solid #edf1f5; }
    .sr-info-wide { grid-column:1/-1; border-right:0 !important; }
    .sr-info-label { margin-bottom:5px; color:#7b8797; font-size:10px; text-transform:uppercase; letter-spacing:.08em; font-weight:800; }
    .sr-info-value { color:#26364b; font-size:13px; line-height:1.55; white-space:pre-wrap; }
    .sr-side-card { padding:18px; }
    .sr-side-title { color:#0a1f3d; font-size:15px; font-weight:800; }
    .sr-side-copy { margin-top:8px; color:#738196; font-size:12px; line-height:1.6; }

    .sr-history-table { width:100%; min-width:700px; border-collapse:collapse; }
    .sr-history-table th { padding:11px 12px; background:#f7f9fb; border-bottom:1px solid #e3e8ef; color:#738196; font-size:9px; text-transform:uppercase; letter-spacing:.08em; text-align:left; }
    .sr-history-table td { padding:12px; border-bottom:1px solid #edf1f5; color:#3e4b5f; font-size:12px; }
    .sr-history-table tbody tr:last-child td { border-bottom:0; }

    .sr-modal-note { color:#738196; font-size:12px; line-height:1.6; }
    .sr-hearing-meta { display:block; margin-top:3px; color:#738196; font-size:10px; }

    @media (max-width: 980px) {
        .sr-stat-strip, .sr-detail-grid { grid-template-columns:1fr; }
        .sr-form-grid, .sr-info-grid { grid-template-columns:1fr; }
        .sr-info-item:nth-child(odd) { border-right:0; }
        .sr-form-grid .sr-field-full { grid-column:auto; }
    }
</style>
