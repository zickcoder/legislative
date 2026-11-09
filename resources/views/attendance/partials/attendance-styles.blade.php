<style>
.attendance-page{padding-bottom:3rem}
.attendance-toolbar{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end}
.attendance-filter-card,.attendance-panel{background:#fff;border:1px solid #dbe3ee;border-radius:16px;box-shadow:0 10px 28px rgba(10,32,68,.05)}
.attendance-kicker{font-size:.72rem;letter-spacing:.18em;text-transform:uppercase;font-weight:800;color:#315c95}
.attendance-page h1,.attendance-page h2{font-family:Georgia,'Times New Roman',serif;color:#08264d}
.attendance-stat{border-left:3px solid #c9a227;padding-left:1rem}
.attendance-stat .value{font-size:1.65rem;font-weight:800;color:#08264d}
.attendance-stat .label{font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;color:#68778c;font-weight:800}
.attendance-table{margin:0}
.attendance-table thead th{font-size:.68rem;letter-spacing:.08em;text-transform:uppercase;color:#5b6c84;background:#f7f9fc;border-bottom:1px solid #dfe6ef;white-space:nowrap}
.attendance-table tbody td{vertical-align:middle;border-color:#e8edf4;font-size:.86rem}
.attendance-row{cursor:pointer;transition:background .15s ease}
.attendance-row:hover{background:#f7fbff}
.attendance-id{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.76rem;color:#315c95}
.attendance-title{font-weight:750;color:#08264d}
.attendance-secondary{font-size:.74rem;color:#748299}
.attendance-badge{display:inline-flex;align-items:center:gap:.35rem;border-radius:999px;padding:.36rem .65rem;font-size:.7rem;font-weight:800;letter-spacing:.02em}
.attendance-badge.scheduled{background:#edf4ff;color:#315c95}
.attendance-badge.ongoing{background:#e8f7ef;color:#197043}
.attendance-badge.completed{background:#eef5ef;color:#2f7145}
.attendance-badge.missing{background:#fff5dc;color:#8a6500}
.attendance-badge.checked{background:#e8f7ef;color:#197043}
.attendance-badge.notset{background:#f1f3f6;color:#68778c}
.attendance-actions{display:flex;gap:.35rem;align-items:center;flex-wrap:wrap}
.attendance-button{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;border:1px solid #cbd7e6;background:#fff;color:#12365f;border-radius:9px;padding:.45rem .7rem;font-size:.74rem;font-weight:800;text-decoration:none}
.attendance-button:hover{background:#f5f8fc;color:#08264d}
.attendance-button.primary{background:#082e68;border-color:#082e68;color:#fff}
.attendance-button.success{background:#1d7548;border-color:#1d7548;color:#fff}
.attendance-button.danger{color:#9a2e2e;border-color:#e4bbbb}
.attendance-detail-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem}
.attendance-detail-card{padding:1rem 1.05rem;border:1px solid #e0e6ef;border-radius:12px;background:#fbfcfe}
.attendance-detail-label{font-size:.66rem;text-transform:uppercase;letter-spacing:.12em;color:#77879e;font-weight:800;margin-bottom:.3rem}
.attendance-detail-value{font-weight:750;color:#08264d}
.attendance-table-detail thead th{font-size:.67rem}
.attendance-table-detail tbody td{font-size:.8rem}
.attendance-empty{padding:3rem 1rem;text-align:center;color:#708096}
.attendance-alert{border-radius:12px;border:1px solid #d9e2ee;padding:.8rem 1rem}
@media(max-width:900px){.attendance-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.attendance-detail-grid{grid-template-columns:1fr}.attendance-toolbar>*{width:100%}}
</style>