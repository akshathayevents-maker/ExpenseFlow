<x-admin-layout :title="'Receive ' . $purchase->reference()">
@include('inventory._styles')

@push('styles')
<style>
/* Receive goods — desktop: items ledger + sticky bill/summary panel; phone: compact rows + bottom bar. --ef tokens only. */
.gr-page{max-width:1280px}
.gr-hd{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px 16px;padding-bottom:12px;border-bottom:1px solid var(--ef-border);margin-bottom:12px}
.gr-hd h1{margin:0;font-size:1.4rem;font-weight:800;letter-spacing:-.02em}
.gr-hd p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted)}
.gr-steps{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto}
.gr-steps span{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;background:var(--ef-bg-subtle);font-size:.76rem;font-weight:700;color:var(--ef-muted)}
.gr-steps b{width:18px;height:18px;border-radius:50%;background:var(--ef-ink);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.66rem}
.gr-layout{display:grid;gap:14px}
@media (min-width:1100px){.gr-layout{grid-template-columns:minmax(0,1fr) 360px;align-items:start}.gr-side{position:sticky;top:76px}}
.gr-side{display:flex;flex-direction:column;gap:12px;min-width:0;order:1}
.gr-items{order:2}
@media (min-width:1100px){.gr-items{order:1}.gr-side{order:2}}
.gr-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);min-width:0}
.gr-ch{display:flex;align-items:center;gap:8px;padding:11px 14px;border-bottom:1px solid var(--ef-border);font-weight:800;font-size:.95rem}
.gr-ch .bi{color:var(--ef-gold)}
.gr-ch small{margin-left:auto;font-weight:600;font-size:.76rem;color:var(--ef-muted)}
.gr-cb{padding:12px 14px}
.gr-note{font-size:.8rem;color:var(--ef-muted);margin:0}
.gr-drop{position:relative;display:flex;align-items:center;gap:10px;border:1.5px dashed color-mix(in srgb,var(--ef-gold) 55%,var(--ef-border));background:color-mix(in srgb,var(--ef-gold) 5%,transparent);border-radius:12px;padding:12px;cursor:pointer;min-height:60px}
.gr-drop:hover{border-color:var(--ef-gold)}
.gr-drop.--err{border-color:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 6%,transparent)}
.gr-drop.--ok{border-style:solid;border-color:var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 6%,transparent)}
.gr-drop .bi{font-size:1.5rem;color:var(--ef-gold)}
.gr-drop b{display:block;font-size:.9rem}.gr-drop small{display:block;font-size:.74rem;color:var(--ef-muted)}
.gr-drop input{position:absolute;width:1px;height:1px;opacity:0}
.gr-drop span{min-width:0;overflow-wrap:anywhere}
.gr-two{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
.gr-f{display:flex;flex-direction:column;gap:4px;min-width:0;margin:0}
.gr-cap{font-size:.68rem;font-weight:800;color:var(--ef-muted);text-transform:uppercase;letter-spacing:.04em}
.gr-f .ic-input{min-height:44px;font-size:16px}
.gr-scan{margin:10px 0 0;border:1px solid color-mix(in srgb,var(--ef-gold) 40%,transparent);background:color-mix(in srgb,var(--ef-gold) 7%,transparent);border-radius:12px;padding:10px 12px;font-size:.82rem}
.gr-scan h3{margin:0 0 6px;font-size:.86rem;font-weight:800;display:flex;gap:6px;align-items:center}
.gr-scan ul{margin:4px 0 0;padding-left:18px}
.gr-scan .--bad{color:var(--ef-danger)}.gr-scan .--muted{color:var(--ef-muted)}
.gr-scan.--busy h3 .bi{animation:grSpin 1s linear infinite;display:inline-block}
@keyframes grSpin{to{transform:rotate(360deg)}}
.gr-filled{background:color-mix(in srgb,var(--ef-emerald) 9%,var(--ef-surface)) !important;border-color:var(--ef-emerald) !important}
.gr-filled.--check{background:color-mix(in srgb,var(--ef-amber) 10%,var(--ef-surface)) !important;border-color:var(--ef-amber) !important}
.gr-ferr{color:var(--ef-danger);font-size:.8rem;font-weight:600;margin-top:6px}
/* totals */
.gr-tot{display:flex;flex-direction:column;gap:6px;font-size:.86rem}
.gr-tot div{display:flex;justify-content:space-between;gap:10px}
.gr-tot span{color:var(--ef-muted)}
.gr-tot b{font-variant-numeric:tabular-nums}
.gr-tot .--big{padding-top:8px;border-top:1px solid var(--ef-border);font-size:1rem}
.gr-tot .--big b{font-size:1.25rem}
.gr-gap{border-radius:10px;padding:8px 10px;font-size:.8rem;font-weight:700;background:color-mix(in srgb,var(--ef-emerald) 8%,transparent);color:var(--ef-emerald-dk)}
.gr-gap.--warn{background:color-mix(in srgb,var(--ef-amber) 12%,transparent);color:color-mix(in srgb,var(--ef-amber) 62%,#000)}
.gr-side .ic-btn--gold{width:100%;justify-content:center;min-height:48px;font-size:.95rem}
/* item ledger */
.gr-lh,.gr-row{display:grid;grid-template-columns:minmax(0,1fr) 190px 150px 110px 34px;gap:12px;align-items:center}
.gr-lh{padding:8px 14px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.gr-lh .--r{text-align:right}
.gr-line{border-bottom:1px solid var(--ef-border);border-left:3px solid var(--gr-tone,transparent);padding:10px 14px 10px 11px}
.gr-line:last-child{border-bottom:0}
.gr-line[data-state=full]{--gr-tone:var(--ef-emerald)}
.gr-line[data-state=short]{--gr-tone:var(--ef-amber);background:color-mix(in srgb,var(--ef-amber) 4%,transparent)}
.gr-line[data-state=closed]{--gr-tone:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 4%,transparent)}
.gr-name{font-weight:750;font-size:.95rem;overflow-wrap:anywhere;min-width:0}
.gr-name small{font-weight:600;color:var(--ef-ink-2)}
.gr-sub{font-size:.76rem;color:var(--ef-muted);font-weight:500;margin-top:1px}
.gr-sub .ic-chip{font-size:.66rem;padding:1px 7px}
.gr-in{position:relative;display:flex;align-items:center;gap:4px;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-surface);min-height:44px;padding:0 4px 0 10px;min-width:0}
.gr-in:focus-within{border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.gr-in input{flex:1;min-width:0;border:0 !important;box-shadow:none !important;outline:0;background:transparent !important;font-size:16px;font-weight:750;text-align:right;color:var(--ef-ink);padding:0;min-height:0}
.gr-in em{font-style:normal;font-size:.74rem;font-weight:700;color:var(--ef-muted);padding-right:6px}
.gr-in .--pre{order:-1;padding:0}
.gr-in.--need{border-color:var(--ef-gold)}
.gr-in .gr-all{border:0;background:var(--ef-bg-subtle);border-radius:8px;font-size:.7rem;font-weight:800;padding:6px 8px;color:var(--ef-ink);cursor:pointer;white-space:nowrap}
.gr-in:has(input.gr-filled){border-color:var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 7%,var(--ef-surface))}
.gr-mcap{display:none}
.gr-amt{text-align:right;font-weight:800;font-variant-numeric:tabular-nums}
.gr-amt small{display:block;font-size:.68rem;font-weight:600;color:var(--ef-muted)}
.gr-more-b{width:34px;height:34px;border-radius:9px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-muted);cursor:pointer}
.gr-more-b[aria-expanded=true]{background:var(--ef-ink);color:#fff;border-color:var(--ef-ink)}
.gr-hint{font-size:.72rem;color:color-mix(in srgb,var(--ef-gold) 70%,#000);margin-top:3px;text-align:right}
.gr-diff{font-size:.78rem;margin-top:6px;color:color-mix(in srgb,var(--ef-amber) 62%,#000);font-weight:700}
.gr-diff[hidden],.gr-more[hidden]{display:none}
.gr-more{display:grid;grid-template-columns:160px minmax(0,1fr);gap:10px;align-items:end;margin-top:10px;padding:10px;border-radius:10px;background:var(--ef-bg-subtle)}
.gr-close{grid-column:1/-1;display:flex;align-items:center;gap:8px;font-size:.86rem;font-weight:650;cursor:pointer;margin:0}
.gr-close input{width:20px;height:20px;accent-color:var(--ef-amber)}
@media (max-width:719.98px){
 .gr-hd h1{font-size:1.2rem}.gr-steps{margin-left:0}
 .gr-lh{display:none}
 .gr-items .gr-ch small{display:none}
 .gr-row{grid-template-columns:minmax(0,1fr) minmax(0,1fr) 40px;grid-template-areas:"nm nm amt" "q r mb";gap:8px 8px}
 .gr-name{grid-area:nm}.gr-amt{grid-area:amt;align-self:start}.gr-qcell{grid-area:q}.gr-rcell{grid-area:r}.gr-mb{grid-area:mb;align-self:center}
 .gr-mcap{display:block;position:absolute;top:-7px;left:9px;padding:0 4px;background:var(--ef-surface);font-size:.6rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-muted)}
 .gr-more{grid-template-columns:1fr}
 .gr-side .gr-confirm{display:none}
 .gr-page{padding-bottom:76px}
}
@media (min-width:720px){.ic-sticky.gr-bar{display:none}}
.gr-sum{display:flex;flex-direction:column;gap:2px;min-width:0;flex:1}
.gr-sum strong{font-size:1rem}
.gr-sum small{font-size:.76rem;color:var(--ef-muted)}
.gr-sum .--warn{color:color-mix(in srgb,var(--ef-amber) 62%,#000);font-weight:700}

/* ── redesign: one column in step order ── */
.gr-page{max-width:900px;margin:0 auto}
.gr-hero{border-radius:20px;padding:18px 20px;margin-bottom:14px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)))}
.gr-hero>small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.gr-hero h1{margin:2px 0;font-size:1.5rem;font-weight:850;color:#fff}
.gr-hero p{margin:0;font-size:.84rem;color:rgba(255,255,255,.7)}.gr-hero p b{color:#fff}
.gr-bar3{display:flex;gap:6px;margin-top:14px}
.gr-bar3 span{flex:1;display:flex;align-items:center;gap:6px;padding-top:8px;border-top:3px solid color-mix(in srgb,var(--ef-gold) 60%,transparent);font-size:.76rem;font-weight:750;color:rgba(255,255,255,.85)}
.gr-bar3 b{width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--ef-gold);color:var(--ef-ink);font-size:.68rem}
.gr-layout{display:flex!important;flex-direction:column;gap:14px}
.gr-side{display:contents!important}
.gr-bill{order:1}.gr-items{order:2!important}.gr-confirm{order:3}
.gr-ch{padding:13px 16px;font-size:1rem}
.gr-n{width:26px;height:26px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--ef-ink);color:#fff;font-size:.78rem;flex:0 0 auto}
.gr-req{font-size:.66rem;font-weight:800;padding:2px 8px;border-radius:999px;background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.gr-due{display:inline-block;font-size:.68rem;font-weight:800;padding:1px 8px;border-radius:999px;background:color-mix(in srgb,var(--ef-gold) 16%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.gr-drop{min-height:76px;padding:14px 16px}
.gr-drop .bi{font-size:1.9rem}
.gr-confirm{border:3px solid var(--ef-gold)!important;box-shadow:0 10px 28px color-mix(in srgb,var(--ef-gold) 18%,transparent)!important}
.gr-confirm .gr-ch{background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));border-radius:14px 14px 0 0}
.gr-confirm .gr-n{background:var(--ef-gold);color:var(--ef-ink)}
.gr-confirm .--big b{font-size:1.6rem}
.gr-gap{background:var(--ef-bg-subtle);color:var(--ef-muted)}
@media (min-width:720px){.gr-lh,.gr-row{grid-template-columns:minmax(0,1fr) 180px 150px 100px 34px}}
.gr-layout>section,.gr-side>section{width:100%;align-self:stretch}
@media (max-width:719.98px){.gr-hero{padding:14px}.gr-hero h1{font-size:1.25rem}.gr-bar3 span{font-size:.7rem}}

/* extras + bill-review dialog */
.gr-extras{border-top:1px solid var(--ef-border)}
.gr-xh{padding:10px 16px 4px;font-size:.72rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.gr-xrow{display:grid;grid-template-columns:minmax(0,1fr) 180px 150px 100px 34px;gap:12px;align-items:center;padding:10px 14px 10px 11px;border-left:3px solid var(--ef-gold);background:color-mix(in srgb,var(--ef-gold) 5%,transparent)}
.gr-xn b{display:block;font-weight:750}.gr-xn small{font-size:.72rem;color:var(--ef-muted)}
.gr-addrow{border-top:1px dashed var(--ef-border)}
.gr-addx{border:1.5px dashed color-mix(in srgb,var(--ef-gold) 55%,var(--ef-border));background:transparent;border-radius:10px;padding:9px 14px;font-weight:800;font-size:.85rem;color:color-mix(in srgb,var(--ef-gold) 70%,#000);width:100%}
.gr-rev{margin-top:8px;display:inline-flex;gap:6px;align-items:center;border:0;border-radius:10px;padding:8px 14px;background:var(--ef-gold);color:var(--ef-ink);font-weight:800;font-size:.82rem}
.gr-dlg{width:min(640px,calc(100vw - 24px));max-height:calc(100vh - 40px);padding:0;border:0;border-radius:18px;background:var(--ef-surface);color:var(--ef-ink);box-shadow:0 30px 80px rgba(0,0,0,.35)}
.gr-dlg::backdrop{background:rgba(10,10,10,.55)}
.gr-dlg[open]{display:flex;flex-direction:column}
.gr-dlg-h{display:flex;gap:12px;align-items:center;padding:16px 18px;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));color:#fff}
.gr-dlg-h h2{margin:0;font-size:1.05rem;font-weight:850;color:#fff}.gr-dlg-h p{margin:2px 0 0;font-size:.78rem;color:rgba(255,255,255,.7)}
.gr-dlg-h>div{flex:1;min-width:0}
.gr-dlg-ic{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--ef-gold);color:var(--ef-ink);font-size:1.2rem}
.gr-dlg-x{border:0;background:rgba(255,255,255,.1);color:#fff;width:34px;height:34px;border-radius:10px}
.gr-dlg-b{overflow:auto;padding:14px;display:flex;flex-direction:column;gap:12px}
.gr-dlg-f{display:flex;justify-content:flex-end;gap:8px;padding:12px 14px;border-top:1px solid var(--ef-border)}
.gr-dr{border:1px solid var(--ef-border);border-radius:14px;padding:12px;display:flex;flex-direction:column;gap:10px}
.gr-dr.--err{border-color:var(--ef-danger);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-danger) 15%,transparent)}
.gr-dr-h{font-size:.86rem}.gr-dr-h .bi{color:var(--ef-gold)}
.gr-seg{display:flex;gap:4px;padding:4px;border-radius:11px;background:var(--ef-bg-subtle)}
.gr-seg label{flex:1;margin:0;cursor:pointer}.gr-seg input{position:absolute;opacity:0;pointer-events:none}
.gr-seg span{display:block;text-align:center;padding:7px 4px;border-radius:8px;font-size:.76rem;font-weight:750;color:var(--ef-muted)}
.gr-seg input:checked+span{background:var(--ef-surface);color:var(--ef-ink);box-shadow:var(--ef-shadow)}
.gr-seg input:focus-visible+span{outline:2px solid var(--ef-gold)}
.gr-pane[hidden]{display:none}
.gr-pick{position:relative}
.gr-pc{margin-top:6px;padding:8px 10px;border-radius:10px;background:color-mix(in srgb,var(--ef-emerald) 9%,var(--ef-surface));font-weight:750;font-size:.86rem}
.gr-pc .bi{color:var(--ef-emerald)}.gr-pc small{color:var(--ef-muted);font-weight:600}
.gr-pl{display:flex;flex-direction:column}
.gr-pl button{text-align:left;border:0;border-bottom:1px solid var(--ef-border);background:var(--ef-surface);padding:9px 10px;font-size:.86rem;font-weight:650}
.gr-pl button:hover{background:var(--ef-bg-subtle)}.gr-pl small{color:var(--ef-muted)}.gr-pl p{margin:6px 2px;font-size:.8rem;color:var(--ef-muted)}
@media (max-width:719.98px){.gr-xrow{grid-template-columns:minmax(0,1fr) minmax(0,1fr) 40px;grid-template-areas:"nm nm amt" "q r x"}.gr-xn{grid-area:nm}.gr-xrow [data-xamt]{grid-area:amt}.gr-xrow>.gr-in:nth-of-type(1){grid-area:q}.gr-xrow>.gr-in:nth-of-type(2){grid-area:r}.gr-xrow [data-xrm]{grid-area:x}.gr-seg span{font-size:.7rem}.gr-dlg{max-height:calc(100vh - 16px)}}

/* dialog v3: checklist rows */
.gr-dlg{width:min(600px,calc(100vw - 20px))}
.gr-dlg-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 18px;border-bottom:1px solid var(--ef-border);background:var(--ef-bg-subtle);font-size:.82rem;color:var(--ef-muted)}
.gr-dlg-bar b{color:var(--ef-ink)}
.gr-dlg-bar:has([data-dlg-count]:empty){display:none}
.gr-dlg-b{padding:0;gap:0}
.gr-dr{border:0;border-bottom:1px solid var(--ef-border);border-radius:0;padding:0;gap:0;transition:background .15s}
.gr-dr.--err{box-shadow:inset 3px 0 0 var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 5%,transparent)}
.gr-dr-top{display:flex;align-items:center;gap:12px;padding:11px 14px 11px 16px;min-height:62px}
.gr-tick{flex:0 0 30px;height:30px;border-radius:50%;border:2px solid var(--ef-border-strong,var(--ef-border));background:var(--ef-surface);color:transparent;display:flex;align-items:center;justify-content:center;font-size:1rem;padding:0;transition:all .15s}
.gr-dr[data-c=add] .gr-tick,.gr-dr[data-c=line] .gr-tick{background:var(--ef-emerald);border-color:var(--ef-emerald);color:#fff}
.gr-dr-main{flex:1;min-width:0;border:0;background:none;padding:0;text-align:left;color:var(--ef-ink)}
.gr-dr-main b{display:block;font-size:.98rem;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gr-dr-main small{display:block;font-size:.76rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gr-dr-amt{font-size:.95rem;font-weight:850;font-variant-numeric:tabular-nums;white-space:nowrap}
.gr-dr-ex{flex:0 0 30px;height:30px;border:0;border-radius:8px;background:none;color:var(--ef-muted)}
.gr-dr.--open .gr-dr-ex i{transform:rotate(180deg);display:inline-block}
.gr-dr[data-c=ignore] .gr-dr-main b{color:var(--ef-muted);text-decoration:line-through;text-decoration-color:color-mix(in srgb,var(--ef-muted) 50%,transparent)}
.gr-dr[data-c=ignore] .gr-dr-amt{color:var(--ef-faint)}
.gr-dr[data-c=line] .gr-dr-main b{color:var(--ef-emerald)}
.gr-dr.--open{background:color-mix(in srgb,var(--ef-gold) 5%,var(--ef-surface))}
.gr-dr-edit{display:flex;flex-direction:column;gap:10px;padding:0 16px 14px 58px}
.gr-dr-edit[hidden]{display:none}
.gr-dr-bill{font-size:.74rem;font-weight:650;color:var(--ef-muted)}
.gr-dr-item{display:flex;align-items:center;gap:8px}
.gr-dr-item .gr-pc{flex:1;margin:0;padding:0;background:none;font-size:.9rem}
.gr-chg{border:1px solid var(--ef-border);background:var(--ef-surface);border-radius:9px;padding:5px 10px;font-size:.74rem;font-weight:750;color:var(--ef-muted)}
.gr-qr{display:flex;align-items:flex-end;gap:8px}
.gr-qr label{flex:1;margin:0;display:flex;flex-direction:column;gap:3px}
.gr-qr span{font-size:.64rem;font-weight:800;text-transform:uppercase;color:var(--ef-muted)}.gr-qr i{font-style:normal}
.gr-qr input{height:42px;border:1px solid var(--ef-border);border-radius:10px;padding:0 12px;font-size:1rem;font-weight:800;text-align:right;background:var(--ef-surface);color:var(--ef-ink);width:100%}
.gr-qr input:focus{outline:0;border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.gr-qr>b{padding-bottom:10px;color:var(--ef-muted)}
.gr-lnk{border:0;background:none;padding:0;font-size:.78rem;font-weight:750;color:color-mix(in srgb,var(--ef-gold) 70%,#000);align-self:flex-start}
.gr-dlg-f{align-items:center}
.gr-done{flex:1;min-height:52px;justify-content:center;font-size:1rem}
@media (max-width:719.98px){.gr-dr-edit{padding-left:16px}}

/* missing rate — loud */
.gr-miss{display:flex;align-items:center;gap:10px;margin:12px 14px 0;padding:11px 14px;border-radius:12px;text-decoration:none;font-size:.84rem;color:var(--ef-ink);background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));border:1px solid color-mix(in srgb,var(--ef-gold) 40%,var(--ef-border))}
.gr-miss[hidden]{display:none}
.gr-miss>.bi{font-size:1.15rem;color:color-mix(in srgb,var(--ef-gold) 75%,#000)}
.gr-miss span{flex:1;min-width:0}.gr-miss b{display:block}
.gr-miss em{font-style:normal;font-weight:850;font-size:.8rem;padding:6px 12px;border-radius:9px;background:var(--ef-ink);color:#fff;white-space:nowrap}
.gr-miss.--loud{background:var(--ef-danger);border-color:var(--ef-danger);color:#fff;box-shadow:0 8px 22px color-mix(in srgb,var(--ef-danger) 30%,transparent)}
.gr-miss.--loud>.bi{color:#fff}.gr-miss.--loud em{background:#fff;color:var(--ef-danger)}
.gr-line.--miss{--gr-tone:var(--ef-danger);border-left-width:6px;background:color-mix(in srgb,var(--ef-danger) 7%,var(--ef-surface))}
.gr-line.--miss .gr-rcell .gr-in{border:2px solid var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 6%,var(--ef-surface));box-shadow:0 0 0 4px color-mix(in srgb,var(--ef-danger) 14%,transparent)}
.gr-line.--miss .gr-rcell .gr-in input::placeholder{color:var(--ef-danger);font-weight:850}
.gr-line.--miss .gr-mcap{color:var(--ef-danger)}
.gr-line:not(.--miss) .gr-ferr.--row{display:none}
.gr-ferr.--row{display:flex;gap:6px;align-items:flex-start;margin-top:8px;padding:7px 10px;border-radius:9px;background:var(--ef-danger);color:#fff;font-weight:750}
@keyframes grShake{0%,100%{transform:none}25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}
.gr-line.--shake{animation:grShake .3s 2}
.gr-sum .--bad{color:var(--ef-danger);font-weight:850}

.gr-dr.--need{box-shadow:inset 4px 0 0 var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 6%,var(--ef-surface))}
.gr-dr.--need .gr-dr-main b{color:var(--ef-danger)}
.gr-dlg-help{display:flex;gap:8px;align-items:flex-start;padding:10px 16px;background:var(--ef-danger);color:#fff;font-size:.82rem}
.gr-dlg-help[hidden]{display:none}
.gr-done.--blocked{background:var(--ef-ink)!important;border-color:var(--ef-ink)!important;color:#fff!important}
.gr-new{display:flex;flex-direction:column;gap:8px;margin-top:8px;padding:12px;border:1.5px dashed color-mix(in srgb,var(--ef-gold) 55%,var(--ef-border));border-radius:12px;background:color-mix(in srgb,var(--ef-gold) 5%,var(--ef-surface))}
.gr-new>b{font-size:.86rem}.gr-new>b .bi{color:var(--ef-gold)}
.gr-new [data-nmk]{min-height:44px;justify-content:center;background:var(--ef-ink);color:#fff;border-color:var(--ef-ink)}
.gr-new [data-nerr]{color:var(--ef-danger);font-weight:700}
.gr-sim{display:flex;flex-wrap:wrap;gap:6px;font-size:.8rem;align-items:center}
.gr-pl .gr-mk{color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:800;background:color-mix(in srgb,var(--ef-gold) 6%,var(--ef-surface))}
.gr-sim button{border:1px solid var(--ef-border);border-radius:999px;background:var(--ef-surface);padding:4px 10px;font-weight:750;font-size:.8rem}
</style>
@endpush

@php
    $lines = $purchase->items->map(function ($i) {
        $factor = $i->quantity > 0 ? $i->base_quantity / $i->quantity : 1;
        return ['i' => $i, 'due' => round($i->pendingBaseQuantity() / $factor, 3)];
    })->filter(fn ($l) => $l['due'] > 0);
@endphp

<div class="ic-wrap gr-page">
    <a class="ic-back" href="{{ route('inventory.purchases.show', $purchase) }}"><i class="bi bi-arrow-left"></i> {{ $purchase->reference() }}</a>
    <header class="gr-hero">
        <small><i class="bi bi-box-arrow-in-down"></i> Receive goods</small>
        <h1>{{ $purchase->supplierLabel() }}</h1>
        <p>{{ $purchase->reference() }} · ordered {{ $purchase->purchase_date->format('d M') }} · <b>{{ $lines->count() }} {{ Str::plural('item', $lines->count()) }}</b> to check</p>
        <div class="gr-bar3" aria-hidden="true"><span><b>1</b>Bill</span><span><b>2</b>Check items</span><span><b>3</b>Confirm</span></div>
    </header>
    @if($errors->any())
        <div class="ic-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @php
        // Pre-fill as "received exactly as ordered": full due qty, ordered rate, bill = due × rate (+ tax). User only edits differences.
        // Unpriced line: suggest the item's average cost (only when units match) — shown as "check bill".
        $guess = fn ($i) => (float) $i->rate > 0 ? (float) $i->rate : ($i->unit === $i->item?->unit && (float) $i->item?->average_cost > 0 ? round((float) $i->item->average_cost, 2) : null);
        $billNeeded = ! $purchase->bill && ! $purchase->receipts()->whereNotNull('bill_path')->exists();
        $billDefault = collect($lines)->sum(fn ($l) => $l['due'] * (float) $guess($l['i']) * (1 + (float) $l['i']->tax_percent / 100));
    @endphp
    <form method="POST" data-ic-form enctype="multipart/form-data" action="{{ route('inventory.purchases.receive', $purchase) }}" id="grForm" @if($errors->any()) data-checked @endif>
        @csrf
        <input type="hidden" name="client_token" value="{{ old('client_token', $token) }}">
        <div class="gr-layout">
            <section class="gr-card gr-items" aria-label="Items" style="overflow:hidden">
                <div class="gr-ch"><b class="gr-n">2</b> Check items <small>Filled as ordered — change only what differs</small></div>
                <a href="#" class="gr-miss" data-miss hidden><i class="bi bi-exclamation-triangle-fill"></i><span data-miss-t></span><em>Fix <i class="bi bi-arrow-down"></i></em></a>
                <div class="gr-lh"><span>Item</span><span class="--r">Accepted into store</span><span class="--r">Rate on bill</span><span class="--r">Amount</span><span></span></div>
                @foreach($lines as $l)
                    @php
                        $i = $l['i']; $due = $l['due']; $k = "lines.{$i->id}";
                        $closeOld = old("$k.close");
                        $moreOpen = $closeOld || old("$k.rejected") || old("$k.remarks") || $errors->has("$k.remarks");
                        $need = (float) $i->rate <= 0;
                    @endphp
                    <div class="gr-line" data-line data-line-id="{{ $i->id }}" data-due="{{ $due }}" data-rate="{{ $i->rate }}" data-tax="{{ $i->tax_percent }}" data-need="{{ $need ? 1 : 0 }}" data-name="{{ $i->item->name }}" data-state="">
                        <div class="gr-row">
                            <div class="gr-name">{{ $i->item->name }}@if($i->item->name_ta) <small lang="ta">{{ $i->item->name_ta }}</small>@endif
                                <div class="gr-sub"><span class="gr-due">Due {{ $due + 0 }} {{ $i->unit }}</span> ordered {{ $i->quantity + 0 }} {{ $i->unit }}@if(! $need) @ ₹{{ number_format($i->rate, 2) }}@endif @if($i->tax_percent > 0) + {{ $i->tax_percent + 0 }}%@endif</div>
                            </div>
                            <div class="gr-qcell">
                                <label class="gr-in"><span class="gr-mcap">Accepted</span>
                                    <input type="number" step="0.001" min="0" max="{{ $due }}" name="lines[{{ $i->id }}][received]" value="{{ old("$k.received", $due + 0) }}" inputmode="decimal" data-recv aria-label="Received {{ $i->item->name }} ({{ $i->unit }})">
                                    <em>{{ $i->unit }}</em><button type="button" class="gr-all" data-all title="All {{ $due + 0 }}">All</button></label>
                            </div>
                            <div class="gr-rcell">
                                <label class="gr-in {{ $need ? '--need' : '' }}"><span class="gr-mcap">Rate{{ $need ? ' *' : '' }}</span><em class="--pre">₹</em>
                                    <input type="number" step="0.01" min="0" name="lines[{{ $i->id }}][rate]" value="{{ old("$k.rate", $guess($i) ? number_format($guess($i), 2, '.', '') : '') }}" placeholder="{{ $need ? 'required' : number_format($i->rate, 2, '.', '') }}" inputmode="decimal" data-rate-in aria-label="Rate on bill {{ $i->item->name }}"></label>
                                @if($need && $guess($i))<div class="gr-hint"><i class="bi bi-info-circle"></i> Last cost — check bill</div>@endif
                            </div>
                            <div class="gr-amt" data-amt>—</div>
                            <div class="gr-mb"><button type="button" class="gr-more-b" data-more aria-expanded="{{ $moreOpen ? 'true' : 'false' }}" title="Rejected / not coming / remarks"><i class="bi bi-three-dots"></i></button></div>
                        </div>
                        <div class="gr-diff" data-diff hidden></div>
                        <div class="gr-more" data-more-box @unless($moreOpen) hidden @endunless>
                            <label class="gr-f"><span class="gr-cap">Rejected / sent back ({{ $i->unit }}) — not added to stock</span>
                                <input class="ic-input" type="number" step="0.001" min="0" name="lines[{{ $i->id }}][rejected]" value="{{ old("$k.rejected") }}" inputmode="decimal" data-rej></label>
                            <label class="gr-f"><span class="gr-cap">Remarks <span data-rem-req hidden>(required)</span></span>
                                <input class="ic-input" name="lines[{{ $i->id }}][remarks]" value="{{ old("$k.remarks") }}" maxlength="300" placeholder="Why short / rejected / rate changed" data-rem></label>
                            <label class="gr-close">
                                <input type="hidden" name="lines[{{ $i->id }}][close]" value="0">
                                <input type="checkbox" name="lines[{{ $i->id }}][close]" value="1" @checked($closeOld) data-close>
                                Rest not coming — close this item
                            </label>
                        </div>
                        @error($k)<div class="gr-ferr --row"><i class="bi bi-exclamation-triangle-fill"></i> {{ $message }}</div>@enderror
                    </div>
                @endforeach
                <div class="gr-extras" data-extras hidden>
                    <div class="gr-xh"><i class="bi bi-plus-circle"></i> Extra items — not on the order</div>
                </div>
                @error('extra')<div class="gr-ferr" style="padding:0 16px">{{ $message }}</div>@enderror
                <div class="gr-cb gr-addrow"><button type="button" class="gr-addx" data-add-extra><i class="bi bi-plus-lg"></i> Add item not on the order</button></div>
                <div class="gr-cb" style="border-top:1px solid var(--ef-border)">
                    <label class="gr-f"><span class="gr-cap">Notes (optional)</span><input class="ic-input" id="notes" name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="Anything about this delivery"></label>
                </div>
            </section>

            <aside class="gr-side">
                <section class="gr-card gr-bill">
                    <div class="gr-ch"><b class="gr-n">1</b> Supplier bill @if($billNeeded)<span class="gr-req">required</span>@endif <small>Photo or PDF</small></div>
                    <div class="gr-cb">
                        <label class="gr-drop">
                            <i class="bi bi-camera"></i>
                            <span><b data-file-label>Take photo or choose file</b><small>We read the bill and fill the rates for you</small></span>
                            <input type="file" name="bill_file" accept="image/jpeg,image/png,application/pdf" capture="environment" data-file @if($billNeeded) data-required @endif>
                        </label>
                        <div class="gr-ferr" data-bill-err hidden><i class="bi bi-exclamation-circle"></i> Attach the supplier bill (photo or PDF) before confirming.</div>
                        <div class="gr-scan" data-scan hidden aria-live="polite"></div>
                        @error('bill_file')<div class="gr-ferr">{{ $message }}</div>@enderror
                        <div class="gr-two">
                            <label class="gr-f"><span class="gr-cap">Bill no.</span>
                                <input class="ic-input" name="bill_number" maxlength="100" value="{{ old('bill_number', $purchase->invoice_number) }}"></label>
                            <label class="gr-f"><span class="gr-cap">Bill amount ₹</span>
                                <input class="ic-input" type="number" step="0.01" min="0" name="bill_amount" value="{{ old('bill_amount', $billDefault > 0 ? number_format($billDefault, 2, '.', '') : '') }}" inputmode="decimal" data-bill-amt></label>
                        </div>
                    </div>
                </section>
                <section class="gr-card gr-confirm">
                    <div class="gr-ch"><b class="gr-n">3</b> Confirm</div>
                    <div class="gr-cb gr-tot">
                        <div><span>Items receiving</span><b data-t-items>0</b></div>
                        <div><span>Short / closed</span><b data-t-short>0</b></div>
                        <div class="--big"><span>Goods value</span><b>₹<span data-est>0.00</span></b></div>
                        <div class="gr-gap" data-est-note>Value of goods received</div>
                        <button class="ic-btn ic-btn--gold" type="submit"><i class="bi bi-box-arrow-in-down"></i> Confirm receipt</button>
                        <p class="gr-note" style="text-align:center">Stock goes up only after you confirm.</p>
                    </div>
                </section>
            </aside>
        </div>

        <div class="ic-sticky gr-bar">
            <div class="gr-sum">
                <strong>₹<span data-est-m>0.00</span></strong>
                <small data-est-note-m>Value of goods received</small>
            </div>
            <button class="ic-btn ic-btn--gold" type="submit"><i class="bi bi-box-arrow-in-down"></i> Confirm receipt</button>
        </div>
    </form>

    <dialog class="gr-dlg" id="grDlg" aria-labelledby="grDlgT">
        <div class="gr-dlg-h">
            <span class="gr-dlg-ic"><i class="bi bi-receipt-cutoff"></i></span>
            <div><h2 id="grDlgT" data-dlg-title>Extra items on the bill</h2><p data-dlg-sub>Tick what came. Tap a line to fix it.</p></div>
            <button type="button" class="gr-dlg-x" data-dlg-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="gr-dlg-bar"><span data-dlg-count></span><button type="button" class="gr-lnk" data-all-tog hidden>Select all</button></div>
        <div class="gr-dlg-b" data-dlg-rows></div>
        <div class="gr-dlg-help" data-dlg-help hidden></div>
        <div class="gr-dlg-f">
            <button type="button" class="ic-btn ic-btn--gold gr-done" data-dlg-apply><i class="bi bi-check2-circle"></i> <span>Done</span></button>
        </div>
    </dialog>
    @php $qaCats = \App\Models\InventoryCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']); @endphp
    <template id="grCatOpts">@foreach($qaCats as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</template>
    <template id="grUnitOpts">@foreach(config('inventory.units') as $uk => $ul)<option value="{{ $uk }}">{{ is_array($ul) ? ($ul['label'] ?? $uk) : $ul }}</option>@endforeach</template>
    <template id="grOrderOpts">@foreach($lines as $l)<option value="{{ $l['i']->id }}">{{ $l['i']->item->name }} ({{ $l['due'] + 0 }} {{ $l['i']->unit }} due)</option>@endforeach</template>
</div>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('grForm');
    if (!form) return;
    const num = v => { const n = parseFloat(v); return isFinite(n) ? n : 0; };
    const fmt = n => n.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const file = form.querySelector('[data-file]');
    file?.addEventListener('change', () => {
        form.querySelector('[data-file-label]').textContent = file.files[0] ? file.files[0].name : 'Take photo or choose file';
        if (file.files[0]) scan(file.files[0]);
    });

    // Scan the bill and pre-fill matched lines (suggestion only — nothing is saved until Confirm receipt)
    const box = form.querySelector('[data-scan]');
    const esc = t => String(t ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    const put = (el, v, check) => { if (!el || v === null || v === undefined) return; el.value = v; el.classList.add('gr-filled'); el.classList.toggle('--check', !!check); };
    async function scan(f) {
        box.hidden = false; box.className = 'gr-scan --busy';
        box.innerHTML = '<h3><i class="bi bi-arrow-repeat"></i> Reading the bill…</h3><span class="--muted">This can take up to a minute.</span>';
        const fd = new FormData(); fd.append('bill_file', f); fd.append('_token', form.querySelector('[name=_token]').value);
        let d;
        try {
            const r = await fetch(@json(route('inventory.purchases.receive-scan', $purchase)), {method: 'POST', body: fd, headers: {Accept: 'application/json'}});
            if (!r.ok) throw new Error(r.status === 422 ? 'Use a JPG, PNG or PDF up to 10 MB.' : (r.status === 429 ? 'Too many scans — wait a minute.' : 'Scan failed.'));
            d = await r.json();
        } catch (e) { box.className = 'gr-scan'; box.innerHTML = `<h3 class="--bad"><i class="bi bi-exclamation-triangle"></i> ${esc(e.message)}</h3><span class="--muted">The bill is still attached — fill the figures by hand.</span>`; return; }
        box.className = 'gr-scan';
        if (!d.ok && !d.matches.length) { box.innerHTML = `<h3 class="--bad"><i class="bi bi-exclamation-triangle"></i> Couldn't read the bill</h3><span class="--muted">${esc(d.message || '')} The bill is still attached — the order figures stay pre-filled.</span>`; return; }
        if (d.bill_number) put(form.querySelector('[name=bill_number]'), d.bill_number);
        if (d.bill_total) put(form.querySelector('[data-bill-amt]'), d.bill_total.toFixed(2));
        const rows = d.matches.map(m => {
            const line = form.querySelector(`[data-line-id="${m.line_id}"]`); if (!line) return '';
            const chk = m.confidence !== 'high', due = parseFloat(line.dataset.due);
            if (m.quantity !== null) put(line.querySelector('[data-recv]'), Math.min(m.quantity, due), chk);
            if (m.rate !== null) put(line.querySelector('[data-rate-in]'), m.rate.toFixed(2), chk);
            const diff = (m.quantity !== null && Math.abs(m.quantity - due) > 0.0005) || (m.rate !== null && m.ordered_rate > 0 && Math.abs(m.rate - m.ordered_rate) >= 0.005);
            return `<li>${esc(m.item)} ← “${esc(m.bill_name)}” ${m.quantity ?? '?'} @ ₹${m.rate ?? '?'}${diff ? ' <b class="--bad">differs from order</b>' : ''}${chk ? ' <span class="--muted">(check)</span>' : ''}</li>`;
        }).join('');
        pendingBill = d.unmatched || [];
        box.innerHTML = `<h3><i class="bi bi-magic" style="color:var(--ef-gold)"></i> Bill read — ${d.matches.length} of ${d.matches.length + d.not_on_bill.length} items matched &amp; filled</h3>`
            + (rows ? `<ul>${rows}</ul>` : '')
            + (d.not_on_bill.length ? `<div style="margin-top:6px"><b>Not found on bill:</b> ${d.not_on_bill.map(esc).join(', ')} <span class="--muted">— left as ordered, check if they came.</span></div>` : '')
            + (d.unmatched.length ? `<div style="margin-top:4px"><b>On bill but not ordered:</b> ${d.unmatched.map(u => esc(u.name)).join(', ')}</div>` : '')
            + '<div class="--muted" style="margin-top:6px">Green = filled from bill, amber = please check. Review before confirming.</div>'
            + (pendingBill.length ? `<button type="button" class="gr-rev" data-review-bill><i class="bi bi-list-check"></i> Review ${pendingBill.length} bill ${pendingBill.length === 1 ? 'line' : 'lines'} not on the order</button>` : '');
        update();
        if (pendingBill.length) openDlg(pendingBill, false);
    }

    function update() {
        let est = 0;
        form.querySelectorAll('[data-line]').forEach(line => {
            const due = num(line.dataset.due), recv = num(line.querySelector('[data-recv]').value);
            const rej = num(line.querySelector('[data-rej]').value), close = line.querySelector('[data-close]').checked;
            const rIn = line.querySelector('[data-rate-in]').value, rate = rIn === '' ? num(line.dataset.rate) : num(rIn);
            const amt = recv * rate * (1 + num(line.dataset.tax) / 100); est += amt;
            const ae = line.querySelector('[data-amt]');
            if (ae) ae.innerHTML = !recv ? '<small>not received</small>' : (rate ? '₹' + fmt(amt) : '<small>add rate</small>');
            if (rej > 0 || close) { const mb = line.querySelector('[data-more-box]'); if (mb && mb.hidden) { mb.hidden = false; line.querySelector('[data-more]').setAttribute('aria-expanded', 'true'); } }
            line.dataset.state = close ? 'closed' : (recv >= due - 0.0005 ? 'full' : (recv > 0 ? 'short' : ''));
            const diff = line.querySelector('[data-diff]'), msgs = [];
            if (rej > 0) msgs.push(`${+rej.toFixed(3)} rejected — not added to stock`);
            if (recv > 0 && recv < due - 0.0005) msgs.push(close ? `Short by ${+(due - recv).toFixed(3)} — will be closed` : `${+(due - recv).toFixed(3)} still due after this`);
            if (rIn !== '' && Math.abs(num(rIn) - num(line.dataset.rate)) >= 0.005) msgs.push(`Rate ₹${fmt(num(rIn))} vs approved ₹${fmt(num(line.dataset.rate))}`);
            diff.textContent = msgs.join(' · '); diff.hidden = !msgs.length;
            line.querySelector('[data-rem-req]').hidden = !(rej > 0 || close);
            line.querySelector('[data-rem]').required = rej > 0 || close;
        });
        form.querySelectorAll('[data-xrow]').forEach(x => {
            const a = num(x.querySelector('[data-xq]').value) * num(x.querySelector('[data-xr]').value); est += a;
            x.querySelector('[data-xamt]').textContent = a ? '₹' + fmt(a) : 'add rate';
        });
        const miss = [...form.querySelectorAll('[data-line][data-need="1"]')].filter(l => num(l.querySelector('[data-recv]').value) > 0 && l.querySelector('[data-rate-in]').value.trim() === '');
        const shown = form.hasAttribute('data-checked');
        form.querySelectorAll('[data-line]').forEach(l => l.classList.toggle('--miss', shown && miss.includes(l)));
        const mb = form.querySelector('[data-miss]');
        mb.hidden = !miss.length; form.querySelector('[data-miss-t]').innerHTML = `<b>${miss.length} ${miss.length === 1 ? 'item needs' : 'items need'} a rate</b> ${miss.map(l => esc(l.dataset.name)).join(', ')}`;
        mb.classList.toggle('--loud', shown);
        form.querySelector('[data-est]').textContent = fmt(est);
        const m = form.querySelector('[data-est-m]'); if (m) m.textContent = fmt(est);
        const lines = [...form.querySelectorAll('[data-line]')];
        const ti = form.querySelector('[data-t-items]'); if (ti) ti.textContent = lines.filter(l => num(l.querySelector('[data-recv]').value) > 0).length + ' of ' + lines.length;
        const ts = form.querySelector('[data-t-short]'); if (ts) ts.textContent = lines.filter(l => l.dataset.state === 'short' || l.dataset.state === 'closed').length;
        const bill = form.querySelector('[data-bill-amt]').value, note = form.querySelector('[data-est-note]');
        const gap = bill === '' ? 0 : num(bill) - est;
        note.textContent = Math.abs(gap) >= 1 ? `Bill ₹${fmt(num(bill))} differs by ₹${fmt(Math.abs(gap))}` : 'Value of goods received';
        note.classList.toggle('--warn', Math.abs(gap) >= 1);
        const nm = form.querySelector('[data-est-note-m]'); if (nm) { nm.textContent = miss.length ? `⚠ ${miss.length} ${miss.length === 1 ? 'rate' : 'rates'} missing` : note.textContent; nm.classList.toggle('--warn', Math.abs(gap) >= 1 && !miss.length); nm.classList.toggle('--bad', !!miss.length); }
    }
    form.addEventListener('click', e => {
        const mo = e.target.closest('[data-more]');
        if (mo) { const box = mo.closest('[data-line]').querySelector('[data-more-box]'); box.hidden = !box.hidden; mo.setAttribute('aria-expanded', String(!box.hidden)); if (!box.hidden) box.querySelector('[data-rej]').focus(); return; }
        const b = e.target.closest('[data-all]'); if (!b) return;
        const line = b.closest('[data-line]'); line.querySelector('[data-recv]').value = line.dataset.due; update();
    });
    // "Accepted" = what goes into stock. Entering a rejected qty takes it off the accepted qty (unless the user typed accepted themselves).
    form.addEventListener('input', e => {
        const line = e.target.closest('[data-line]'); if (!line) return;
        const recv = line.querySelector('[data-recv]');
        if (e.target === recv) { recv.dataset.touched = '1'; return; }
        if (e.target.matches('[data-rej]') && !recv.dataset.touched) {
            recv.value = +Math.max(0, num(line.dataset.due) - num(e.target.value)).toFixed(3);
        }
    }, true);
    const fileIn = form.querySelector('[data-file]'), billErr = form.querySelector('[data-bill-err]'), drop = fileIn?.closest('.gr-drop');
    fileIn?.addEventListener('change', () => { drop.classList.toggle('--ok', !!fileIn.files[0]); drop.classList.remove('--err'); billErr.hidden = true; });
    const goMiss = () => { const l = form.querySelector('[data-line].--miss'); if (!l) return; l.scrollIntoView({behavior: 'smooth', block: 'center'});
        l.classList.remove('--shake'); void l.offsetWidth; l.classList.add('--shake'); setTimeout(() => l.querySelector('[data-rate-in]').focus({preventScroll: true}), 400); };
    form.querySelector('[data-miss]').addEventListener('click', e => { e.preventDefault(); form.setAttribute('data-checked', ''); update(); goMiss(); });
    form.addEventListener('submit', e => {
        form.setAttribute('data-checked', ''); update();
        if (form.querySelector('[data-line].--miss')) { e.preventDefault(); e.stopImmediatePropagation(); goMiss(); return; }
        if (fileIn?.hasAttribute('data-required') && !fileIn.files[0]) {
            e.preventDefault(); e.stopImmediatePropagation();
            drop.classList.add('--err'); billErr.hidden = false; drop.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    }, true);
    // ── Bill lines not on the order: add as extra item, match to an ordered line, or ignore ──
    let pendingBill = [], xi = 0;
    const dlg = document.getElementById('grDlg'), rowsBox = dlg.querySelector('[data-dlg-rows]');
    const orderOpts = document.getElementById('grOrderOpts').innerHTML;
    const searchUrl = @json(route('inventory.items.search'));
    function addExtra(it, q, r) {
        const wrap = form.querySelector('[data-extras]'); wrap.hidden = false; const n = xi++;
        const el = document.createElement('div'); el.className = 'gr-xrow'; el.dataset.xrow = '';
        el.innerHTML = `<div class="gr-xn"><b>${esc(it.name)}</b><small>added on receipt</small></div>
            <input type="hidden" name="extra[${n}][inventory_item_id]" value="${+it.id}">
            <label class="gr-in"><span class="gr-mcap">Qty</span><input type="number" step="0.001" min="0.001" inputmode="decimal" name="extra[${n}][quantity]" value="${q || ''}" required data-xq aria-label="Quantity ${esc(it.name)}"><em>${esc(it.unit || '')}</em></label>
            <label class="gr-in"><span class="gr-mcap">Rate</span><em class="--pre">₹</em><input type="number" step="0.01" min="0" inputmode="decimal" name="extra[${n}][rate]" value="${r || ''}" data-xr aria-label="Rate ${esc(it.name)}"></label>
            <div class="gr-amt" data-xamt>—</div>
            <button type="button" class="gr-more-b" data-xrm aria-label="Remove ${esc(it.name)}"><i class="bi bi-x-lg"></i></button>`;
        wrap.appendChild(el); update();
    }
    function picker(row, sug) {
        const inp = row.querySelector('[data-pq]'), list = row.querySelector('[data-pl]'), chosen = row.querySelector('[data-pc]');
        const set = it => { row._pick = it; chosen.innerHTML = it ? `<i class="bi bi-check-circle-fill"></i> ${esc(it.name)} <small>${esc(it.unit || '')}</small>` : ''; chosen.hidden = !it; list.innerHTML = ''; row.querySelector('[data-unit]').textContent = it?.unit || ''; row.querySelector('[data-chg]').hidden = !it; if (it) row.querySelector('[data-pick]').hidden = true; };
        let t; inp.addEventListener('input', () => { clearTimeout(t); const q = inp.value.trim(); if (q.length < 2) { list.innerHTML = ''; return; }
            t = setTimeout(async () => { try { const r = await fetch(searchUrl + '?limit=6&q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}}); const d = await r.json();
                list.innerHTML = d.results.length ? d.results.map(x => `<button type="button" data-id="${x.id}" data-n="${esc(x.name)}" data-u="${esc(x.unit)}">${esc(x.name)}${x.name_ta ? ` <span lang="ta">${esc(x.name_ta)}</span>` : ''} <small>${esc(x.unit)}</small></button>`).join('') + `<button type="button" class="gr-mk" data-mkn><i class="bi bi-plus-circle"></i> None of these — create “${esc(q)}”</button>` : '';
                if (d.results.length) list.querySelector('[data-mkn]').addEventListener('click', () => newForm(q)); else newForm(q);
            } catch { list.innerHTML = '<p>Search failed.</p>'; } }, 250); });
        list.addEventListener('click', e => { const b = e.target.closest('button[data-id]'); if (b) { set({id: b.dataset.id, name: b.dataset.n, unit: b.dataset.u}); inp.value = ''; if (row._c === 'ignore') row._c = 'add'; row._sync?.(); } });
        // not in the catalogue: create it here (staff-created items are flagged for admin review)
        function newForm(q, similar) {
            list.innerHTML = `<div class="gr-new"><b><i class="bi bi-plus-circle"></i> Not in the list — create new item</b>
                ${similar ? `<div class="gr-sim">Did you mean: ${similar.map(x => `<button type="button" data-id="${x.id}" data-n="${esc(x.name)}" data-u="${esc(x.unit)}">${esc(x.name)} <small>${esc(x.unit)}</small></button>`).join('')}</div>` : ''}
                <input class="ic-input" data-nn value="${esc(q)}" maxlength="255" aria-label="New item name">
                <div class="gr-two"><select class="ic-input" data-nc aria-label="Category"><option value="">Category…</option>${document.getElementById('grCatOpts').innerHTML}</select>
                <select class="ic-input" data-nu aria-label="Unit">${document.getElementById('grUnitOpts').innerHTML}</select></div>
                <button type="button" class="ic-btn ic-btn--dark" data-nmk>${similar ? 'Create anyway' : 'Create item'}</button><small data-nerr></small></div>`;
            list.querySelector('[data-nmk]').addEventListener('click', async () => {
                const err = list.querySelector('[data-nerr]'), cat = list.querySelector('[data-nc]').value;
                if (!cat) { err.textContent = 'Choose a category.'; return; }
                const fd = new FormData(); fd.append('_token', form.querySelector('[name=_token]').value); fd.append('name', list.querySelector('[data-nn]').value.trim());
                fd.append('inventory_category_id', cat); fd.append('unit', list.querySelector('[data-nu]').value); if (similar) fd.append('confirm', '1');
                try {
                    const r = await fetch(@json(route('inventory.items.quick')), {method: 'POST', body: fd, headers: {Accept: 'application/json'}}); const d = await r.json();
                    if (r.status === 409) { newForm(list.querySelector('[data-nn]').value, d.similar); return; }
                    if (!r.ok) { err.textContent = d.message || 'Could not create.'; return; }
                    set({id: d.item.id, name: d.item.name, unit: d.item.unit}); inp.value = ''; if (row._c === 'ignore') row._c = 'add'; row._sync?.();
                } catch { err.textContent = 'Could not create — check connection.'; }
            });
        }
        set(sug || null);
    }
    function counts() {
        const rs = [...rowsBox.querySelectorAll('.gr-dr')], on = rs.filter(r => r._c !== 'ignore');
        const tot = on.reduce((a, r) => { const ln = r._c === 'line'; return a + num(r.querySelector(ln ? '[data-lq]' : '[data-dq]')?.value) * num(r.querySelector(ln ? '[data-lr]' : '[data-dr]')?.value); }, 0);
        dlg.querySelector('[data-dlg-count]').innerHTML = rs.length > 1 ? `<b>${on.length}</b> of ${rs.length} selected${tot ? ' · <b>₹' + Math.round(tot).toLocaleString('en-IN') + '</b>' : ''}` : '';
        const blocked = on.filter(r => r._c === 'add' && (!r._pick || num(r.querySelector('[data-dq]').value) <= 0));
        rs.forEach(r => r.classList.toggle('--need', blocked.includes(r)));
        const help = dlg.querySelector('[data-dlg-help]');
        help.hidden = !blocked.length;
        help.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> <span><b>${blocked.length} ticked ${blocked.length === 1 ? 'line has' : 'lines have'} no item:</b> ${blocked.map(r => esc(r._billName)).join(', ')}. Pick or create the item — or untick it.</span>`;
        dlg.querySelector('[data-dlg-apply] span').textContent = blocked.length ? `Fix ${blocked.length} ${blocked.length === 1 ? 'line' : 'lines'} first` : (on.length ? `Add ${on.length} ${on.length === 1 ? 'item' : 'items'}` : 'Skip all & close');
        dlg.querySelector('[data-dlg-apply]').classList.toggle('--blocked', !!blocked.length);
        const all = dlg.querySelector('[data-all-tog]'); all.hidden = rs.length < 2; all.textContent = on.length === rs.length ? 'Skip all' : 'Select all';
    }
    function openDlg(items, manual) {
        dlg.querySelector('[data-dlg-title]').textContent = manual ? 'Add item not on the order' : 'Extra items on the bill';
        dlg.querySelector('[data-dlg-sub]').textContent = manual ? 'Find the item, enter what came.' : 'Tick what came. Tap a line to fix it.';
        rowsBox.innerHTML = '';
        items.forEach((b, k) => {
            const row = document.createElement('div'); row.className = 'gr-dr';
            row.innerHTML = `<div class="gr-dr-top">
                    <button type="button" class="gr-tick" data-tog aria-label="Add or skip"><i class="bi bi-check-lg"></i></button>
                    <button type="button" class="gr-dr-main" data-exp><b data-nm></b><small data-sum></small></button>
                    <strong class="gr-dr-amt" data-amt2></strong>
                    <button type="button" class="gr-dr-ex" data-exp aria-label="Edit"><i class="bi bi-chevron-down"></i></button>
                </div>
                <div class="gr-dr-edit" data-edit hidden>
                    ${manual ? '' : `<div class="gr-dr-bill"><i class="bi bi-receipt"></i> Bill says “${esc(b.name)}”${b.quantity ? ' · ' + b.quantity : ''}${b.rate ? ' × ₹' + b.rate : ''}</div>`}
                    <div class="gr-pane" data-pane="add">
                        <div class="gr-dr-item"><div class="gr-pc" data-pc hidden></div><button type="button" class="gr-chg" data-chg><i class="bi bi-arrow-repeat"></i> Wrong item?</button></div>
                        <div class="gr-pick" data-pick ${b.suggest ? 'hidden' : ''}><input class="ic-input" data-pq placeholder="Type item name — English / தமிழ்" aria-label="Search item"><div class="gr-pl" data-pl></div></div>
                        <div class="gr-qr"><label><span>Qty <i data-unit></i></span><input type="number" step="0.001" min="0.001" inputmode="decimal" data-dq value="${b.quantity ?? ''}"></label><b>×</b><label><span>Rate ₹</span><input type="number" step="0.01" min="0" inputmode="decimal" data-dr value="${b.rate ?? ''}"></label></div>
                    </div>
                    ${manual ? '' : `<div class="gr-pane" data-pane="line"><label class="gr-f"><span class="gr-cap">Same as which ordered item?</span><select class="ic-input" data-dl>${orderOpts}</select></label>
                        <div class="gr-qr"><label><span>Qty</span><input type="number" step="0.001" min="0" inputmode="decimal" data-lq value="${b.quantity ?? ''}"></label><b>×</b><label><span>Rate ₹</span><input type="number" step="0.01" min="0" inputmode="decimal" data-lr value="${b.rate ?? ''}"></label></div></div>
                    <button type="button" class="gr-lnk" data-ch="line"><i class="bi bi-arrow-left-right"></i> <span>This is an item we ordered</span></button>`}
                </div>`;
            rowsBox.appendChild(row); picker(row, b.suggest);
            row._c = manual || b.suggest ? 'add' : 'ignore'; row._billName = b.name || 'new item';
            const edit = row.querySelector('[data-edit]');
            row._sync = () => {
                const c = row._c; row.dataset.c = c;
                row.querySelectorAll('[data-pane]').forEach(p => p.hidden = p.dataset.pane !== (c === 'line' ? 'line' : 'add'));
                const lnk = row.querySelector('[data-ch=line] span'); if (lnk) lnk.textContent = c === 'line' ? 'No — add as a new item' : 'This is an item we ordered';
                const ln = c === 'line', q = num(row.querySelector(ln ? '[data-lq]' : '[data-dq]').value), r = num(row.querySelector(ln ? '[data-lr]' : '[data-dr]').value);
                const sel = row.querySelector('[data-dl]');
                row.querySelector('[data-nm]').textContent = ln ? '→ ' + sel.options[sel.selectedIndex].text.replace(/\s*\(.*$/, '') : (row._pick ? row._pick.name : (manual ? 'Pick an item' : `“${b.name}” — pick item`));
                row.querySelector('[data-sum]').textContent = (q ? `${+q.toFixed(3)} ${ln ? '' : (row._pick?.unit || '')}` : 'qty?') + (r ? ` × ₹${r}` : ' · no rate') + (!ln && !manual && row._pick ? ` · bill: ${b.name}` : '');
                row.querySelector('[data-amt2]').textContent = q && r ? '₹' + Math.round(q * r).toLocaleString('en-IN') : '';
                counts();
            };
            row.addEventListener('click', e => {
                if (e.target.closest('[data-tog]')) { row._c = row._c === 'ignore' ? (row._pick ? 'add' : 'add') : 'ignore'; if (row._c !== 'ignore' && !row._pick) { edit.hidden = false; row.classList.add('--open'); row.querySelector('[data-pq]').focus(); } row._sync(); return; }
                if (e.target.closest('[data-exp]')) { edit.hidden = !edit.hidden; row.classList.toggle('--open', !edit.hidden); return; }
                if (e.target.closest('[data-ch=line]')) { row._c = row._c === 'line' ? 'add' : 'line'; row._sync(); return; }
                if (e.target.closest('[data-chg]')) { const pk = row.querySelector('[data-pick]'); pk.hidden = false; pk.querySelector('[data-pq]').focus(); }
                if (e.target.closest('[data-pl] button')) setTimeout(row._sync);
            });
            row.addEventListener('input', e => { if (e.target.closest('[data-pick]')) return; if (row._c === 'ignore') row._c = 'add'; row._sync(); });
            row.addEventListener('change', row._sync);
            if (manual) { edit.hidden = false; row.classList.add('--open'); }
            row._sync();
        });
        counts();
        dlg.showModal();
    }
    dlg.addEventListener('click', e => {
        if (e.target.closest('[data-dlg-close]') || e.target === dlg) { dlg.close(); return; }
        if (e.target.closest('[data-all-tog]')) { const rs = [...rowsBox.querySelectorAll('.gr-dr')], allOn = rs.every(r => r._c !== 'ignore');
            rs.forEach(r => { r._c = allOn ? 'ignore' : (r._c === 'ignore' && r._pick ? 'add' : r._c); r._sync(); }); return; }
        if (!e.target.closest('[data-dlg-apply]')) return;
        let bad = null;
        rowsBox.querySelectorAll('.gr-dr').forEach(row => {
            row.classList.remove('--err');
            if (row._c === 'add') { const q = num(row.querySelector('[data-dq]').value); if (!row._pick || q <= 0) { row.classList.add('--err', '--open'); row.querySelector('[data-edit]').hidden = false; bad ??= row; } }
        });
        if (bad) { bad.scrollIntoView({block: 'center', behavior: 'smooth'}); return; }
        rowsBox.querySelectorAll('.gr-dr').forEach(row => {
            if (row._c === 'add') addExtra(row._pick, row.querySelector('[data-dq]').value, row.querySelector('[data-dr]').value);
            if (row._c === 'line') {
                const line = form.querySelector(`[data-line-id="${row.querySelector('[data-dl]').value}"]`); if (!line) return;
                const q = row.querySelector('[data-lq]').value, r = row.querySelector('[data-lr]').value;
                if (q !== '') put(line.querySelector('[data-recv]'), Math.min(num(q), num(line.dataset.due)), true);
                if (r !== '') put(line.querySelector('[data-rate-in]'), num(r).toFixed(2), true);
            }
        });
        pendingBill = []; form.querySelector('[data-review-bill]')?.remove();
        dlg.close(); update();
    });
    form.addEventListener('click', e => {
        if (e.target.closest('[data-add-extra]')) openDlg([{}], true);
        if (e.target.closest('[data-review-bill]')) openDlg(pendingBill, false);
        const rm = e.target.closest('[data-xrm]'); if (rm) { rm.closest('[data-xrow]').remove(); const w = form.querySelector('[data-extras]'); w.hidden = !w.querySelector('[data-xrow]'); update(); }
    });

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
    if (form.hasAttribute('data-checked')) setTimeout(goMiss, 150);
})();
</script>
@endpush
</x-admin-layout>
