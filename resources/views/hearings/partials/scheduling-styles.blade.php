<style>
    .hs-page { width: 100%; }
    .hs-heading-actions { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:flex-end; }
    .hs-heading-actions .pf-action { text-decoration:none; }

    /* Hearing Scheduling landing-page primary action */
    .hs-add-hearing {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        min-height:42px;
        padding:10px 16px;
        border:1px solid #0a1f3d;
        border-radius:10px;
        background:#0a1f3d;
        color:#fff !important;
        font-size:12px;
        font-weight:800;
        line-height:1;
        text-decoration:none;
        box-shadow:0 7px 14px rgba(10,31,61,.12);
        transition:transform .15s ease, background .15s ease, box-shadow .15s ease;
    }
    .hs-add-hearing:hover {
        background:#102d55;
        color:#fff !important;
        transform:translateY(-1px);
        box-shadow:0 9px 18px rgba(10,31,61,.16);
    }

    /* Compact icon-only table actions so actions never determine row height. */
    .hs-actions {
        display:flex;
        align-items:center;
        justify-content:flex-end;
        gap:6px;
        flex-wrap:nowrap;
        white-space:nowrap;
    }
    .hs-actions .hs-icon-action {
        width:34px !important;
        min-width:34px;
        height:34px !important;
        min-height:34px;
        padding:0 !important;
        margin:0;
        display:inline-flex !important;
        align-items:center;
        justify-content:center;
        border-radius:9px;
        line-height:1;
        font-size:12px;
    }
    .hs-actions form { margin:0; padding:0; }
    .hs-actions .hs-icon-action i { margin:0; }
    @media (max-width: 1180px) {
        .hs-actions { justify-content:flex-start; }
    }

    .hs-table-card,
    .hs-panel,
    .hs-form-card,
    .hs-qr-card,
    .hs-alert,
    .hs-accordion {
        background:#fff;
        border:1px solid #e3e8ef;
        border-radius:14px;
        box-shadow:0 8px 22px rgba(10,31,61,.04);
    }

    .hs-table-card { overflow:hidden; }
    .hs-empty { padding:40px 20px; text-align:center; color:#738196; font-size:13px; }
    .hs-table-wrap { overflow-x:auto; }
    .hs-table { width:100%; border-collapse:collapse; min-width:980px; }
    .hs-table th {
        padding:11px 15px;
        background:#f7f9fb;
        border-bottom:1px solid #e3e8ef;
        text-align:left;
        font-size:10px;
        font-weight:800;
        text-transform:uppercase;
        letter-spacing:.08em;
        color:#738196;
        white-space:nowrap;
    }
    .hs-table td {
        padding:10px 15px;
        border-bottom:1px solid #edf1f5;
        font-size:13px;
        color:#3e4b5f;
        vertical-align:middle;
    }
    .hs-table tbody tr:last-child td { border-bottom:0; }
    .hs-table tbody tr:hover { background:#fbfcfe; }
    .hs-id { font-family:'IBM Plex Mono',monospace; color:#0a1f3d; font-weight:800; }
    .hs-primary { color:#0a1f3d; font-weight:750; }
    .hs-secondary { color:#738196; font-size:11px; margin-top:3px; }
    .hs-secondary.mt-1 { margin-top:4px !important; }
    .hs-actions { display:flex; flex-wrap:wrap; gap:6px; justify-content:flex-end; }

    .hs-status,
    .hs-registration-status,
    .hs-session-status {
        display:inline-flex;
        align-items:center;
        gap:6px;
        border-radius:999px;
        padding:6px 9px;
        font-size:10px;
        font-weight:800;
        text-transform:uppercase;
        letter-spacing:.04em;
        white-space:nowrap;
    }
    .hs-status::before,
    .hs-registration-status::before,
    .hs-session-status::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .hs-scheduled { background:#eef4fb; color:#48688f; }
    .hs-postponed { background:#fbf6e6; color:#8a6d1e; }
    .hs-cancelled { background:#fdf0f0; color:#a24b4b; }
    .hs-completed { background:#eef7f1; color:#2e6b4e; }
    .hs-pending { background:#fbf6e6; color:#8a6d1e; }
    .hs-approved { background:#eef7f1; color:#2e6b4e; }
    .hs-rejected { background:#fdf0f0; color:#a24b4b; }
    .hs-cancelled-registration { background:#f3f5f7; color:#6e7b8c; }
    .hs-active { background:#eef7f1; color:#2e6b4e; }
    .hs-inactive { background:#f3f5f7; color:#6e7b8c; }

    .hs-form-shell { max-width: 1080px; }
    .hs-form-card { padding:22px; }
    .hs-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
    .hs-field-full { grid-column:1/-1; }
    .hs-field label { display:block; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.07em; color:#536176; margin-bottom:7px; }
    .hs-field label span { color:#b35b42; }
    .hs-control,
    .hs-field textarea,
    .hs-field select,
    .hs-field input {
        width:100%;
        border:1px solid #d9e0e8;
        border-radius:10px;
        background:#fff;
        padding:10px 12px;
        color:#27364b;
        outline:none;
        transition:border-color .15s ease, box-shadow .15s ease;
        font:inherit;
    }
    .hs-control:focus,
    .hs-field textarea:focus,
    .hs-field select:focus,
    .hs-field input:focus {
        border-color:#8ba9c8;
        box-shadow:0 0 0 3px rgba(72,104,143,.10);
    }
    .hs-readonly { background:#f7f9fb !important; color:#64748a !important; cursor:not-allowed; }
    .hs-help { display:block; margin-top:6px; font-size:11px; color:#7b8797; line-height:1.45; }
    .hs-error { display:block; margin-top:6px; color:#a24b4b; font-size:11px; }
    .hs-form-actions { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:8px; padding-top:4px; }

    .hs-map-box { border:1px solid #dfe5ec; border-radius:12px; overflow:hidden; background:#f7f9fb; }
    .hs-map { height:410px; width:100%; }
    .hs-search-row { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:8px; }
    .hs-search-results { margin-top:8px; display:grid; gap:6px; }
    .hs-search-result { width:100%; text-align:left; border:1px solid #e2e7ee; background:#fff; padding:9px 11px; border-radius:9px; color:#33445a; font-size:12px; cursor:pointer; }
    .hs-search-result:hover { background:#f7f9fb; }
    .hs-location-meta { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; margin-top:12px; }

    .hs-accordion { overflow:hidden; margin-top:16px; }
    .hs-accordion summary { list-style:none; cursor:pointer; padding:18px 20px; display:flex; align-items:center; justify-content:space-between; gap:16px; }
    .hs-accordion summary::-webkit-details-marker { display:none; }
    .hs-accordion summary::after { content:'\25BC'; color:#8491a1; font-size:11px; transition:transform .18s ease; }
    .hs-accordion[open] summary::after { transform:rotate(180deg); }
    .hs-accordion-summary-copy { min-width:0; }
    .hs-section-kicker { display:block; font-size:10px; letter-spacing:.1em; text-transform:uppercase; font-weight:800; color:#738196; }
    .hs-accordion-title { margin-top:4px; font-size:16px; font-weight:800; color:#0a1f3d; }
    .hs-accordion-meta { color:#738196; font-size:11px; white-space:nowrap; }
    .hs-accordion-body { border-top:1px solid #edf1f5; padding:0; }

    .hs-info-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0; }
    .hs-info-item { padding:16px 20px; border-bottom:1px solid #edf1f5; }
    .hs-info-item:nth-child(odd) { border-right:1px solid #edf1f5; }
    .hs-info-label { font-size:10px; text-transform:uppercase; letter-spacing:.08em; color:#7b8797; font-weight:800; margin-bottom:5px; }
    .hs-info-value { color:#26364b; font-size:13px; line-height:1.55; }
    .hs-info-wide { grid-column:1/-1; border-right:0 !important; }

    .hs-map-detail { padding:18px 20px 20px; }
    .hs-coordinates { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-top:12px; }
    .hs-coordinate-card { background:#f7f9fb; border:1px solid #e4e9ef; border-radius:10px; padding:11px 12px; }
    .hs-coordinate-label { font-size:9px; text-transform:uppercase; letter-spacing:.08em; color:#7b8797; font-weight:800; }
    .hs-coordinate-value { margin-top:5px; color:#0a1f3d; font-family:'IBM Plex Mono',monospace; font-size:12px; }

    .hs-participants-table { width:100%; border-collapse:collapse; min-width:900px; }
    .hs-participants-table th { padding:11px 12px; background:#f7f9fb; border-bottom:1px solid #e3e8ef; font-size:9px; letter-spacing:.08em; text-transform:uppercase; color:#738196; text-align:left; }
    .hs-participants-table td { padding:12px; border-bottom:1px solid #edf1f5; font-size:12px; color:#3e4b5f; vertical-align:middle; }
    .hs-participants-table tbody tr:last-child td { border-bottom:0; }
    .hs-participants-actions { display:flex; flex-wrap:wrap; gap:5px; }
    .hs-count { font-family:'IBM Plex Mono',monospace; font-weight:800; color:#0a1f3d; }

    .hs-qr-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .hs-qr-card { padding:18px; }
    .hs-qr-header { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:15px; }
    .hs-qr-title { color:#0a1f3d; font-size:15px; font-weight:800; }
    .hs-qr-subtitle { color:#738196; font-size:11px; margin-top:3px; }
    .hs-qr-placeholder { min-height:310px; border:1px dashed #cfd8e3; border-radius:12px; background:#fafbfd; display:grid; place-items:center; padding:18px; text-align:center; }
    .hs-qr-placeholder canvas { max-width:100%; height:auto !important; image-rendering:pixelated; }
    .hs-qr-placeholder-empty { color:#8a96a7; }
    .hs-qr-placeholder-empty i { font-size:40px; display:block; margin-bottom:10px; }
    .hs-qr-timer { margin-top:12px; text-align:center; font-family:'IBM Plex Mono',monospace; font-size:27px; line-height:1; font-weight:800; color:#0a1f3d; }
    .hs-qr-timer-label { margin-top:6px; color:#7b8797; font-size:10px; text-transform:uppercase; letter-spacing:.08em; text-align:center; }
    .hs-qr-actions { display:flex; flex-wrap:wrap; justify-content:center; gap:7px; margin-top:15px; }

    .hs-overlay { position:fixed; inset:0; z-index:9999; background:rgba(4,14,29,.96); display:none; align-items:center; justify-content:center; padding:28px; }
    .hs-overlay.is-open { display:flex; }
    .hs-overlay-inner { width:min(720px,100%); color:#fff; text-align:center; }
    .hs-overlay-eyebrow { color:#c9a227; font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
    .hs-overlay-title { margin-top:8px; font-size:clamp(22px,4vw,38px); font-weight:800; }
    .hs-overlay-subtitle { margin-top:5px; color:#c1ccda; font-size:13px; }
    .hs-overlay-qr { margin:26px auto 18px; width:min(520px,78vw); aspect-ratio:1; background:#fff; border-radius:16px; display:grid; place-items:center; padding:20px; }
    .hs-overlay-qr canvas { width:100% !important; height:100% !important; image-rendering:pixelated; }
    .hs-overlay-timer { font-family:'IBM Plex Mono',monospace; font-size:32px; font-weight:800; }
    .hs-overlay-close { position:absolute; top:20px; right:22px; border:1px solid rgba(255,255,255,.35); background:transparent; color:#fff; border-radius:9px; padding:9px 12px; cursor:pointer; }

    .hs-danger-note { margin:16px 20px; padding:12px 13px; border:1px solid #eed2d2; border-radius:10px; background:#fff7f7; color:#874c4c; font-size:12px; }
    .hs-lock-banner { display:flex; gap:10px; align-items:center; padding:12px 14px; background:#f3f5f7; border:1px solid #dfe4ea; border-radius:10px; color:#5d6878; font-size:12px; }

    @media (max-width: 980px) {
        .hs-form-grid,
        .hs-info-grid,
        .hs-qr-grid { grid-template-columns:1fr; }
        .hs-info-item:nth-child(odd) { border-right:0; }
        .hs-location-meta,
        .hs-coordinates { grid-template-columns:1fr; }
    }

    @media (max-width: 640px) {
        .hs-search-row { grid-template-columns:1fr; }
        .hs-heading-actions { justify-content:flex-start; }
    }
</style>
