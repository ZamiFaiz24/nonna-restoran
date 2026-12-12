<style>
    .mon-page{display:flex;flex-direction:column;gap:1.2rem}
    .mon-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
    .mon-eyebrow{margin:0 0 .25rem;color:var(--brand);font-size:.68rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
    .mon-title{margin:0;font-size:1.55rem;font-weight:800;letter-spacing:-.02em}
    .mon-sub{margin:.35rem 0 0;color:var(--muted);font-size:.86rem}
    .mon-readonly{display:inline-flex;align-items:center;gap:.35rem;padding:.35rem .65rem;border:1px solid var(--line-strong);border-radius:999px;background:var(--surface-muted);color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
    .mon-presets{display:flex;flex-wrap:wrap;gap:.4rem}
    .mon-preset{display:inline-flex;align-items:center;padding:.38rem .7rem;border:1px solid var(--line-strong);border-radius:999px;background:#FFFFFF;color:var(--ink);font-size:.72rem;font-weight:800;text-decoration:none;white-space:nowrap;transition:background-color .15s ease,border-color .15s ease,color .15s ease}
    .mon-preset:hover{background:var(--surface-muted)}
    .mon-preset.is-active{border-color:var(--brand);background:var(--brand);color:#FFFFFF}
    .mon-filter{display:flex;align-items:flex-end;flex-wrap:wrap;gap:.55rem;padding:.75rem .9rem;border:1px solid var(--line);border-radius:12px;background:var(--surface-muted)}
    .mon-field{display:flex;flex-direction:column;gap:.25rem;color:var(--muted);font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
    .mon-field--grow{flex:1 1 180px}
    .mon-input{min-width:0;padding:.45rem .6rem;border:1px solid var(--line-strong);border-radius:8px;background:#FFFFFF;color:var(--ink);font:inherit;font-size:.8rem;outline:none}
    .mon-input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(194,65,12,.12)}
    .mon-btn{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;padding:.5rem .85rem;border:1px solid transparent;border-radius:8px;font:inherit;font-size:.8rem;font-weight:800;text-decoration:none;cursor:pointer;white-space:nowrap}
    .mon-btn--brand{background:var(--brand);color:#FFFFFF}
    .mon-btn--brand:hover{background:var(--brand-strong)}
    .mon-btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
    .mon-btn--ghost:hover{background:var(--surface-muted)}
    .mon-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.7rem}
    .mon-stat{padding:.9rem 1rem;border:1px solid var(--line);border-radius:14px;background:#FFFFFF}
    .mon-stat--brand{border-color:#F0D6C8;background:var(--brand-soft)}
    .mon-stat__label{margin:0;color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase}
    .mon-stat__value{margin:.3rem 0 0;font-size:1.35rem;font-weight:800;line-height:1.1;letter-spacing:-.02em}
    .mon-stat__note{margin:.35rem 0 0;color:var(--muted);font-size:.7rem;font-weight:600}
    .mon-card{border:1px solid var(--line);border-radius:16px;background:#FFFFFF;overflow:hidden}
    .mon-card__head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.6rem;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
    .mon-card__title{margin:0;font-size:1rem;font-weight:800;letter-spacing:-.01em}
    .mon-card__meta{margin:.2rem 0 0;color:var(--muted);font-size:.72rem;font-weight:600}
    .mon-table-wrap{overflow-x:auto}
    .mon-table{width:100%;min-width:820px;border-collapse:collapse;font-size:.83rem}
    .mon-table th,.mon-table td{padding:.7rem 1.15rem;border-bottom:1px solid #F4F0EA;text-align:left;vertical-align:middle}
    .mon-table th{background:#FBF8F4;color:var(--muted);font-size:.65rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap}
    .mon-table tbody tr:last-child td{border-bottom:0}
    .mon-table tbody tr:hover{background:#FDFBF8}
    .mon-table .is-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
    .mon-table strong{font-weight:800}
    .mon-subtext{display:block;margin-top:.15rem;color:var(--muted);font-size:.7rem;font-weight:600}
    .mon-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.22rem .55rem;border:1px solid transparent;border-radius:999px;font-size:.68rem;font-weight:800;white-space:nowrap}
    .mon-badge::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor;opacity:.9}
    .mon-badge--warn{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
    .mon-badge--info{border-color:#BFDBFE;background:#DBEAFE;color:#1E40AF}
    .mon-badge--success{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
    .mon-badge--muted{border-color:var(--line);background:var(--surface-muted);color:var(--muted)}
    .mon-badge--danger{border-color:#FECACA;background:#FEF2F2;color:#991B1B}
    .mon-link{color:var(--brand-strong);font-size:.76rem;font-weight:800;text-decoration:none;white-space:nowrap}
    .mon-link:hover{text-decoration:underline}
    .mon-empty{padding:2.5rem 1.5rem;text-align:center;color:var(--muted);font-size:.85rem}
    .mon-pagination{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.6rem;padding:.85rem 1.15rem;border-top:1px solid var(--line)}
    .mon-page-link{display:inline-flex;align-items:center;padding:.38rem .65rem;border:1px solid var(--line-strong);border-radius:8px;background:#FFFFFF;color:var(--ink);font-size:.72rem;font-weight:800;text-decoration:none}
    .mon-page-link:hover{background:var(--surface-muted)}
    .mon-page-link.is-disabled{border-color:var(--line);background:var(--surface-muted);color:var(--muted);cursor:not-allowed}
    .mon-page-info{color:var(--muted);font-size:.72rem;font-weight:700}
    .mon-back{display:inline-flex;align-items:center;gap:.35rem;color:var(--brand-strong);font-size:.78rem;font-weight:800;text-decoration:none}
    .mon-back:hover{text-decoration:underline}
    .mon-detail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem}
    .mon-panel{border:1px solid var(--line);border-radius:16px;background:#FFFFFF;overflow:hidden}
    .mon-panel__head{padding:.85rem 1.1rem;border-bottom:1px solid var(--line);background:#FBF8F4}
    .mon-panel__head h2{margin:0;font-size:.9rem;font-weight:800}
    .mon-panel__body{padding:1rem 1.1rem}
    .mon-kv{display:grid;grid-template-columns:120px minmax(0,1fr);gap:.45rem .8rem;margin:0;font-size:.83rem}
    .mon-kv dt{color:var(--muted);font-weight:700}
    .mon-kv dd{margin:0;font-weight:600;overflow-wrap:anywhere}
    .mon-totals{display:flex;flex-direction:column;gap:.45rem;font-size:.84rem}
    .mon-total-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;color:var(--muted);font-weight:600}
    .mon-total-row span:last-child{color:var(--ink);font-weight:800;font-variant-numeric:tabular-nums}
    .mon-total-row--grand{margin-top:.35rem;padding-top:.6rem;border-top:1px solid var(--line);color:var(--ink);font-size:.95rem;font-weight:800}
    .mon-total-row--grand span:last-child{font-size:1.02rem}
    .mon-item-name{display:flex;flex-direction:column;gap:.15rem}
    .mon-item-name strong{font-weight:800}
    .mon-item-name span{color:var(--muted);font-size:.7rem;font-weight:600}
    .mon-alert{margin:0;padding:.75rem 1rem;border:1px solid #FECACA;border-radius:10px;background:#FEF2F2;color:#991B1B;font-size:.82rem}
    @media (max-width:760px){
        .mon-head{align-items:flex-start}
        .mon-filter{width:100%}
        .mon-field{flex:1 1 140px}
        .mon-field--grow{flex:1 1 100%}
        .mon-filter .mon-btn{flex:1 1 auto}
        .mon-kv{grid-template-columns:1fr}
        .mon-kv dt{margin-top:.25rem}
    }
</style>
