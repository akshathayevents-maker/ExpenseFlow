<x-admin-layout :title="$plan->reference().' · '.$plan->title">
@include('inventory.plans._style')
@include('inventory._confirm')
@php
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $lines = collect($progress['lines']);
    $st = $plan->status;
    $order = ['draft' => 0, 'submitted' => 1, 'rejected' => 1, 'approved' => 2, 'ordered' => 3, 'completed' => 4, 'cancelled' => 4];
    $steps = [
        ['Prepared', $plan->created_at?->format('d M')],
        [$st === 'rejected' ? 'Sent back' : 'Approval', $st === 'rejected' ? $plan->rejected_at?->format('d M') : $plan->approved_at?->format('d M')],
        ['Buying', $plan->purchases->count() ? $plan->purchases->count().' '.Str::plural('purchase', $plan->purchases->count()) : null],
        ['Receiving', $progress['awaiting'] ? $progress['awaiting'].' awaiting' : null],
        [$st === 'cancelled' ? 'Cancelled' : 'Closed', $plan->completed_at?->format('d M')],
    ];
    $now = match ($st) { 'draft' => 0, 'submitted', 'rejected' => 1, 'approved' => 2, 'ordered' => $progress['awaiting'] || $progress['open_purchases'] ? 3 : 4, default => 5 };
    $stateLabel = ['as_planned' => 'As planned', 'short' => 'Short', 'over' => 'More than planned', 'awaiting' => 'Awaiting goods', 'not_bought' => 'Not bought', 'dropped' => 'Not approved'];
    $approving = auth()->user()->can('approve', $plan) && $st === 'submitted';
    $canBuy = auth()->user()->can('buy', $plan);
    $toBuy = $lines->filter(fn ($l) => $l['to_order'] > 0);
    $showProgress = in_array($st, ['ordered', 'completed'], true) || $plan->purchases->isNotEmpty();
    $buyMode = $canBuy && $toBuy->isNotEmpty();
@endphp
@push('styles')
<style>
.pv-tbl{width:100%;border-collapse:collapse;font-size:.86rem}
.pv-tbl th{padding:8px 12px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted);text-align:left;white-space:nowrap}
.pv-tbl td{padding:10px 12px;border-top:1px solid var(--ef-border);vertical-align:middle}
.pv-tbl .r{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.pv-tbl td b{font-weight:750}
.pv-tbl small{display:block;font-size:.72rem;color:var(--ef-muted)}
.pv-tbl input{width:110px;min-height:40px;padding:4px 8px;border-radius:8px;border:1px solid var(--ef-border);font-size:16px;text-align:right;font-weight:700}
.pv-diff{font-size:.72rem;font-weight:800}
.pv-diff.--up{color:var(--ef-danger)}
.pv-diff.--down{color:var(--ef-emerald-dk)}
@media (max-width:759.98px){
  .pv-tbl thead{display:none}
  .pv-tbl,.pv-tbl tbody,.pv-tbl tr{display:block;width:100%}
  .pv-tbl tr{padding:10px 14px;border-top:1px solid var(--ef-border)}
  .pv-tbl td{display:flex;justify-content:space-between;gap:10px;padding:3px 0;border:0;text-align:right}
  .pv-tbl td::before{content:attr(data-l);font-size:.72rem;font-weight:700;color:var(--ef-muted);text-align:left}
  .pv-tbl td:first-child{display:block;text-align:left}
  .pv-tbl td:first-child::before{display:none}
}
.pr-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--ef-border)}
.pr-find{flex:1 1 200px;min-width:0;min-height:38px;padding:5px 10px;border-radius:9px;border:1px solid var(--ef-border);font-size:16px;background:var(--ef-surface)}
.pr-chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none}
.pr-chips::-webkit-scrollbar{display:none}
.pr-chip{flex:0 0 auto;min-height:32px;padding:0 11px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.76rem;font-weight:700;color:var(--ef-ink-2);cursor:pointer;white-space:nowrap}
.pr-chip.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
/* one dense line per item: # · item · Req → Appr → Bought → Recvd · status */
.pr-head,.pr{display:grid;grid-template-columns:28px minmax(0,1fr) 72px 88px 104px 96px 128px;gap:10px;align-items:center;padding:0 14px}
.pr-head{position:sticky;top:0;z-index:2;padding-top:7px;padding-bottom:7px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.62rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.pr-head .r{text-align:right}
.pr{position:relative;min-height:52px;padding-top:7px;padding-bottom:9px;border-bottom:1px solid var(--ef-border);border-left:3px solid var(--tone,transparent)}
.pr:nth-child(even){background:color-mix(in srgb,var(--ef-gold) 2%,transparent)}
.pr[hidden]{display:none}
.pr:hover{background:color-mix(in srgb,var(--ef-gold) 5%,transparent)}
.pr[data-tone=as_planned],.pr[data-tone=approved]{--tone:var(--ef-emerald)}
.pr[data-tone=short],.pr[data-tone=not_bought]{--tone:var(--ef-amber)}
.pr[data-tone=over]{--tone:var(--ef-bluegray)}
.pr[data-tone=awaiting]{--tone:var(--ef-info)}
.pr[data-tone=submitted],.pr[data-tone=planned]{--tone:var(--ef-gold)}
.pr[data-tone=dropped]{--tone:var(--ef-border-strong);opacity:.6}
.pr-no{width:24px;height:24px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:800;background:color-mix(in srgb,var(--tone,#999) 14%,transparent);color:color-mix(in srgb,var(--tone,#666) 75%,#000)}
.pr-name{min-width:0;line-height:1.25}
.pr-name b{font-size:.9rem;font-weight:750;color:var(--ef-ink);margin-right:6px}
.pr-name span[lang=ta]{font-size:.84rem;font-weight:600;color:var(--ef-ink-2)}
.pr-pri{font-style:normal;font-weight:900;font-size:.7rem;margin-left:5px;padding:0 5px;border-radius:5px;vertical-align:1px}
.pr-pri.--urgent{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.pr-pri.--high{background:color-mix(in srgb,var(--ef-amber) 12%,transparent);color:color-mix(in srgb,var(--ef-amber) 62%,#000)}
.pr-name small{display:flex;flex-wrap:wrap;gap:2px 8px;font-size:.72rem;color:var(--ef-muted)}
.pr-name small:empty{display:none}
.pr-name em{font-style:normal;font-weight:700}
.pr-name em.--bad{color:var(--ef-danger)}
.pr-name em.--info{color:color-mix(in srgb,var(--ef-info) 75%,#000)}
.pr-q{text-align:right;font-weight:800;font-size:.9rem;font-variant-numeric:tabular-nums;white-space:nowrap;color:var(--ef-ink)}
.pr-q u{text-decoration:none;font-weight:600;font-size:.7rem;color:var(--ef-muted);margin-left:2px}
.pr-q.--chg{color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.pr-q.--chg::after{content:"changed";display:block;font-size:.6rem;font-weight:800;color:color-mix(in srgb,var(--ef-gold) 70%,#000);text-transform:uppercase}
.pr-q.--x{color:var(--ef-danger);text-decoration:line-through}
.pr-q.--warn{color:color-mix(in srgb,var(--ef-amber) 62%,#000)}
/* Received is the figure that matters — larger, with a soft highlight */
.pr-q[data-k=Recvd]{font-size:1.15rem;font-weight:900;padding:3px 8px;border-radius:8px;background:color-mix(in srgb,var(--tone,var(--ef-emerald)) 10%,transparent)}
.pr-q[data-k=Recvd] u{font-size:.74rem}
.pr-q input{width:84px;min-height:34px;padding:3px 7px;border-radius:8px;border:1px solid var(--ef-gold);font-size:16px;font-weight:800;text-align:right;background:#fff}
.pr-dim{color:var(--ef-faint);font-weight:600}
.pr-st{text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:2px}
.pr-st small{font-size:.7rem;font-weight:700;color:var(--ef-muted)}
.pr-bar{position:absolute;left:0;right:0;bottom:0;height:2px;background:linear-gradient(90deg,var(--tone,var(--ef-emerald)) var(--p),transparent var(--p))}
.pr-none{padding:16px;text-align:center;color:var(--ef-muted);margin:0}
/* phones: line 1 = # · item · status, line 2 = Req · Appr · Bought · Recvd in four even columns */
@media (max-width:759.98px){
  .pr-head{display:none}
  .pr{grid-template-columns:24px repeat(4,minmax(0,1fr));gap:4px 8px;padding:8px 12px 10px}
  .pr-no{grid-column:1;grid-row:1}
  .pr-name{grid-column:2/5;grid-row:1}
  .pr-st{grid-column:5;grid-row:1}
  .pr-q{grid-row:2;text-align:left;font-size:.84rem}
  .pr-q[data-k=Recvd]{font-size:1.05rem}
  .pr-q[data-k=Req]{grid-column:2}.pr-q[data-k=Appr]{grid-column:3}.pr-q[data-k=Bought]{grid-column:4}.pr-q[data-k=Recvd]{grid-column:5}
  .pr-q::before{content:attr(data-k);display:block;font-size:.58rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
  .pr-q input{width:100%}
  .pr-q u{margin-left:2px}
}
.pv-purch{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.pv-purch:first-child{border-top:0}
.pv-purch:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.pv-purch small{display:block;font-size:.74rem;color:var(--ef-muted)}
.pv-sum{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.pv-sum div{padding:10px 14px;background:linear-gradient(var(--tint,transparent),var(--tint,transparent)),var(--ef-surface)}
.pv-sum small{display:block;font-size:.72rem;font-weight:700;color:var(--ef-muted)}
.pv-sum strong{font-size:1.2rem;font-weight:800;color:var(--acc,var(--ef-ink))}
@media (max-width:639.98px){.pv-sum{grid-template-columns:repeat(2,minmax(0,1fr))}}
.pv-check{display:flex;gap:8px;align-items:flex-start;font-size:.86rem;font-weight:600;color:var(--ef-ink);margin:8px 0}
.pv-check input{width:18px;height:18px;margin-top:2px;accent-color:var(--ef-emerald)}
/* buy list: compact rows, inputs side by side on phones */
.pv-step>span{display:flex;flex-direction:column}
.pv-sub{font-style:normal;font-weight:600;font-size:.74rem;color:var(--ef-muted)}
.pb-list{border-top:1px solid var(--ef-border)}
.pb-h,.pb-row{display:grid;grid-template-columns:minmax(0,1fr) 170px 170px 100px;gap:12px;align-items:center;padding:10px 14px}
.pb-h{background:var(--ef-bg-subtle);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted);border-bottom:1px solid var(--ef-border)}
.pb-h span:last-child,.pb-amt{text-align:right}
.pb-row{border-bottom:1px solid var(--ef-border)}
.pb-row.--off{opacity:.55}
.pb-it b{display:block;font-weight:750;overflow-wrap:anywhere}
.pb-it small{display:block;font-size:.74rem;color:var(--ef-muted)}
.pb-in{position:relative;display:flex;min-width:0;align-items:center;margin:0;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-surface);min-height:44px;padding:0 10px;gap:4px}
.pb-in:focus-within{border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.pb-in input{flex:1;min-width:0;border:0;outline:0;background:transparent;font-size:16px;font-weight:700;text-align:right;color:var(--ef-ink);padding:0}
.pb-in em{font-style:normal;font-size:.76rem;font-weight:700;color:var(--ef-muted)}
.pb-in .--pre{order:-1}
.pb-cap{display:none}
.pb-amt{font-weight:800;font-variant-numeric:tabular-nums}
.pb-amt.--none{color:var(--ef-faint);font-weight:600;font-size:.78rem}
.pb-bar{display:flex;align-items:center;gap:10px}
.pb-sum{margin-right:auto;font-size:.84rem;color:var(--ef-muted)}
.pb-sum b{color:var(--ef-ink);font-size:1rem}
@media (max-width:719.98px){
 .pb-h{display:none}
 .pb-row{grid-template-columns:minmax(0,1fr) minmax(0,1fr);grid-template-areas:"it amt" "q r";gap:8px 10px;padding:12px 14px}
 .pb-it{grid-area:it}.pb-amt{grid-area:amt;align-self:start}
 .pb-row .pb-in:nth-of-type(1){grid-area:q}.pb-row .pb-in:nth-of-type(2){grid-area:r}
 .pb-cap{display:block;position:absolute;top:-7px;left:9px;padding:0 4px;background:var(--ef-surface);font-size:.62rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-muted)}
 .pv-buy{padding-bottom:64px}
 .pb-bar{position:fixed;left:0;right:0;bottom:0;z-index:1030;margin:0;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:var(--ef-surface);border-top:1px solid var(--ef-border);box-shadow:0 -6px 16px rgba(0,0,0,.06)}
 .pb-bar .pl-btn{flex:0 0 auto}
}
/* receive shortcut */
.pv-recv{display:flex;margin:0 14px 12px;justify-content:center;white-space:normal;text-align:center}
/* next step + guided buying */
.pv-next{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 16px;border-radius:14px;border:1px solid color-mix(in srgb,var(--ef-info) 35%,transparent);background:color-mix(in srgb,var(--ef-info) 7%,var(--ef-surface));border-left:4px solid var(--ef-info)}
.pv-next>.bi{font-size:1.4rem;color:color-mix(in srgb,var(--ef-info) 75%,#000)}
.pv-next>div{flex:1 1 240px;min-width:0;display:flex;flex-direction:column;gap:2px}
.pv-next b{font-size:.98rem}.pv-next span{font-size:.84rem;color:var(--ef-muted)}
.pv-step{display:flex;align-items:center;gap:8px;font-weight:800;font-size:.9rem;margin-bottom:8px}
.pv-step b{width:24px;height:24px;border-radius:50%;background:var(--ef-ink);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.76rem}
.pv-step em{font-style:normal;font-weight:600;font-size:.74rem;color:var(--ef-muted)}
.pv-sup{display:grid;grid-template-columns:minmax(0,1.2fr) auto minmax(0,1.2fr) minmax(0,.8fr);gap:10px;align-items:end;padding:12px;border:1px dashed var(--ef-border);border-radius:12px}
.pv-or{font-size:.74rem;font-weight:800;color:var(--ef-muted);text-transform:uppercase;padding-bottom:12px}
.pv-sup.--err{border:1.5px solid var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 5%,transparent)}
.pv-sup.--err select,.pv-sup.--err [data-shop]{border-color:var(--ef-danger)}
.pv-sup.--ok{border-style:solid;border-color:var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 4%,transparent)}
.pv-ferr{grid-column:1/-1;color:var(--ef-danger);font-size:.82rem;font-weight:700}
@media (max-width:719.98px){.pv-sup{grid-template-columns:1fr}.pv-or{padding:0;text-align:center}}
.pv-review{border:1px solid var(--ef-border);border-radius:12px;padding:10px 12px;margin-bottom:10px;font-size:.86rem;background:var(--ef-bg-subtle)}
.pv-review .--k{color:var(--ef-muted)}
.pv-review ul{margin:6px 0 0;padding-left:18px}
.pv-review .--warn{color:var(--ef-danger);font-weight:700}
@keyframes pvShake{0%,100%{transform:none}25%{transform:translateX(-5px)}75%{transform:translateX(5px)}}
.pv-sup.--shake{animation:pvShake .3s 2}

/* ── redesign: hero · reference list · action zone · receipts ── */
.pv-hero{border-radius:20px;padding:18px 20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 24%,var(--ef-ink)));display:flex;flex-direction:column;gap:14px}
.pv-hero-top{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-start}
.pv-hero-back{color:var(--ef-gold-hi);font-size:.8rem;font-weight:800;text-decoration:none}
.pv-hero h1{margin:2px 0 4px;font-size:1.45rem;font-weight:850;color:#fff}
.pv-hero p{margin:0;font-size:.8rem;color:rgba(255,255,255,.65);display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.pv-hero-acts .pl-btn{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.2);color:#fff}
.pv-hero-acts .pl-btn.--bad{color:color-mix(in srgb,var(--ef-danger) 55%,#fff)}
.pv-hero-acts .pl-btn.--main{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.pv-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.pv-kpis>div{padding:10px 12px;border-radius:12px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1)}
.pv-kpis small{display:block;font-size:.64rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:rgba(255,255,255,.55)}
.pv-kpis strong{display:block;font-size:1.35rem;font-weight:850;font-variant-numeric:tabular-nums}
.pv-kpis span{font-size:.72rem;color:rgba(255,255,255,.6)}
.pv-kpis .--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.pv-kpis .--gold small,.pv-kpis .--gold span{color:color-mix(in srgb,var(--ef-ink) 70%,transparent)}
.pv-kpis .--hot{border-color:color-mix(in srgb,var(--ef-danger) 60%,transparent);background:color-mix(in srgb,var(--ef-danger) 18%,transparent)}
.pv-steps{display:flex;gap:4px}
.pv-steps>div{flex:1;display:flex;align-items:center;gap:6px;padding-top:8px;border-top:3px solid rgba(255,255,255,.14);font-size:.74rem;font-weight:750;color:rgba(255,255,255,.45);min-width:0}
.pv-steps b{flex:0 0 20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.66rem;background:rgba(255,255,255,.1)}
.pv-steps span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pv-steps .--done{border-color:var(--ef-emerald);color:rgba(255,255,255,.8)}.pv-steps .--done b{background:var(--ef-emerald)}
.pv-steps .--now{border-color:var(--ef-gold);color:#fff}.pv-steps .--now b{background:var(--ef-gold);color:var(--ef-ink)}
.pv-steps .--stop{border-color:var(--ef-danger)}.pv-steps .--stop b{background:var(--ef-danger)}
.pv-cta{display:flex;align-items:center;gap:12px;padding:10px 12px 10px 16px;border-radius:14px;background:rgba(255,255,255,.08);border:1px solid color-mix(in srgb,var(--ef-gold) 45%,transparent)}
.pv-cta>.bi{font-size:1.3rem;color:var(--ef-gold-hi)}.pv-cta>div{flex:1;min-width:0}.pv-cta b{font-size:.92rem}
.pv-cta-btn{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 16px;border-radius:11px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;font-size:.85rem;text-decoration:none}
/* items = quiet reference */
.pv-items{--acc:var(--ef-border-strong);box-shadow:none;background:var(--ef-bg-subtle)}
.pv-hero p .pl-chip{background:rgba(255,255,255,.92)}
.pv-items .pl-ph{background:transparent}
.pv-items .pl-ph h2{font-size:.82rem;text-transform:uppercase;letter-spacing:.06em;color:var(--ef-muted)}
.pv-items .pr-list{background:var(--ef-surface)}
/* buy = action zone */
.pv-act{border:2px solid var(--ef-gold);box-shadow:0 10px 28px color-mix(in srgb,var(--ef-gold) 18%,transparent);scroll-margin-top:80px}
.pv-act-h{display:flex;align-items:center;gap:12px;padding:14px 16px;background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));border-bottom:1px solid color-mix(in srgb,var(--ef-gold) 30%,var(--ef-border))}
.pv-act-h h2{margin:0;font-size:1.1rem;font-weight:850}.pv-act-h small{font-size:.78rem;color:var(--ef-muted)}
.pv-act-ic{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--ef-gold);color:var(--ef-ink);font-size:1.15rem}
.pv-act .pv-step b{background:var(--ef-gold);color:var(--ef-ink)}
.pv-tip{display:flex;gap:6px;align-items:flex-start;margin:0 0 10px;font-size:.78rem;color:var(--ef-muted)}
/* purchases = receipts */
.pv-rcpt .pl-ph{background:transparent}
.pv-rcpt .pv-purch{border-left:4px solid var(--ef-emerald);margin:0 12px 10px;border:1px dashed var(--ef-border);border-left:4px solid var(--ef-emerald);border-radius:12px}
.pv-rcpt .pv-purch:first-of-type{margin-top:4px}
@media (max-width:639.98px){.pv-hero{padding:14px}.pv-hero h1{font-size:1.2rem}.pv-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.pv-steps span{display:none}.pv-steps .--now{flex:2}.pv-steps .--now span{display:inline;overflow:visible}.pv-cta{flex-wrap:wrap}.pv-cta-btn{flex:1 1 100%;justify-content:center}}

/* buy mode: the purchase form is the page */
.pv-kpis.--slim>div{padding:7px 10px}.pv-kpis.--slim strong{font-size:1.05rem}.pv-kpis.--slim span{display:none}
.pv-act{border-width:3px}
.pv-act-h{padding:18px;background:linear-gradient(135deg,color-mix(in srgb,var(--ef-gold) 22%,var(--ef-surface)),color-mix(in srgb,var(--ef-gold) 8%,var(--ef-surface)))}
.pv-act-h h2{font-size:1.25rem}
.pv-act-ic{width:48px;height:48px;font-size:1.4rem;border-radius:14px}
.pv-act .pb-row{padding-top:14px;padding-bottom:14px}
.pv-act .pb-it b{font-size:1rem}
.pv-act .pb-it small{color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:700}
.pv-act .pb-in{min-height:48px;border-width:1.5px}
.pv-act .pb-in input{font-size:1.05rem}
.pv-act [data-buy-btn]{min-height:50px;padding:0 26px;font-size:1rem;background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.pv-act .pv-sup{border-style:solid;border-color:color-mix(in srgb,var(--ef-gold) 40%,var(--ef-border));background:color-mix(in srgb,var(--ef-gold) 4%,var(--ef-surface))}
@media (max-width:639.98px){.pv-kpis.--slim{display:none}}
.pv-fold{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-bg-subtle)}
.pv-fold>summary{display:flex;align-items:center;gap:8px;padding:12px 16px;cursor:pointer;list-style:none;font-weight:800;font-size:.88rem;color:var(--ef-ink-2)}
.pv-fold>summary::-webkit-details-marker{display:none}
.pv-fold>summary span{flex:1;font-weight:600;font-size:.78rem;color:var(--ef-muted)}
.pv-fold[open]>summary .bi-chevron-down{transform:rotate(180deg)}
.pv-fold .pv-items{margin:0 10px 10px}
</style>
@endpush

<div class="pl">
    @if(session('success'))<div class="alert alert-success mb-0">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="pl-err">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="pl-err"><b>Please fix:</b><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@if($errors->hasAny(['vendor_id', 'supplier_name']))<a href="#act-buy" style="color:inherit;font-weight:800">Go to the supplier field ↓</a>@endif</div>@endif
    @php
        $buyErr = $errors->hasAny(['vendor_id', 'supplier_name', 'purchase_date', 'lines']) || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'lines.'));
        $next = match (true) {
            $canBuy && $toBuy->isNotEmpty() => ['bi-cart-check', 'Next: buy the approved items', $plan->purchases->isEmpty() ? 'Pick the supplier / shop, check quantities and rates, then press Create purchase. You can buy part now and the rest from another shop later.' : $toBuy->count().' '.Str::plural('item', $toBuy->count()).' still to buy — make another purchase for them, or close the plan if they are not needed.', '#act-buy', 'Go to buying'],
            $plan->purchases->contains(fn ($pu) => auth()->user()->can('receive', $pu)) => ['bi-box-arrow-in-down', 'Next: receive the goods when they arrive', 'Open Receive, check the quantities, type the bill rates, attach the bill photo and submit — stock goes up then.', route('inventory.purchases.receive-form', $plan->purchases->first(fn ($pu) => auth()->user()->can('receive', $pu))), 'Receive goods'],
            $approving => ['bi-check2-square', 'Next: review and approve', 'Check each quantity (you can reduce it), then approve or send it back.', '#pvApprove', 'Go to items'],
            auth()->user()->can('submit', $plan) => ['bi-send', 'Next: send for approval', 'Check the items below. When the list is right, press Send for approval at the top.', null, null],
            $st === 'submitted' => ['bi-hourglass-split', 'Waiting for approval', 'An admin will review this plan. You will be able to buy once it is approved.', null, null],
            default => null,
        };
    @endphp
    @php
        $dueDays = $plan->planned_date ? (int) today()->diffInDays($plan->planned_date, false) : null;
        $dueTxt = $dueDays === null ? null : ($dueDays < 0 ? abs($dueDays).'d overdue' : ($dueDays === 0 ? 'needed today' : ($dueDays === 1 ? 'needed tomorrow' : 'needed in '.$dueDays.'d')));
    @endphp
    <section class="pv-hero">
        <div class="pv-hero-top">
            <div style="flex:1 1 300px;min-width:0">
                <a class="pv-hero-back" href="{{ route('inventory.plans.index') }}"><i class="bi bi-arrow-left"></i> Purchase plans</a>
                <h1>{{ $plan->title }}</h1>
                <p><span class="pl-chip" data-s="{{ $st }}">{{ $plan->statusLabel() }}</span> {{ $plan->reference() }} · by {{ $plan->creator?->name }}@if($plan->approver) · approved by {{ $plan->approver->name }}@endif</p>
            </div>
            <div class="pl-acts pv-hero-acts">
            @can('update', $plan)<a href="{{ route('inventory.plans.edit', $plan) }}" class="pl-btn"><i class="bi bi-pencil"></i> Edit</a>@endcan
            @can('submit', $plan)
                <form method="POST" action="{{ route('inventory.plans.submit', $plan) }}">@csrf<button class="pl-btn --main"><i class="bi bi-send"></i> Send for approval</button></form>
            @endcan
            @can('cancel', $plan)
                @php
                    $cancelPoints = ['It can\'t be approved or bought after this.', 'This can\'t be undone.'];
                @endphp
                <form method="POST" action="{{ route('inventory.plans.cancel', $plan) }}" data-confirm-tone="bad"
                      data-confirm-title="Cancel this plan?"
                      data-confirm-what="{{ $plan->reference() }} · {{ $plan->title }} · {{ $plan->items->count() }} {{ Str::plural('item', $plan->items->count()) }}"
                      data-confirm-points='@json($cancelPoints)'
                      data-confirm-ok="Yes, cancel plan">@csrf<button class="pl-btn --bad"><i class="bi bi-x-circle"></i> Cancel</button></form>
            @endcan
            </div>
        </div>
        <div class="pv-kpis {{ $buyMode ? '--slim' : '' }}">
            <div class="{{ $dueDays !== null && $dueDays <= 0 && ! in_array($st, ['completed', 'cancelled'], true) ? '--hot' : '' }}"><small>Needed by</small><strong>{{ $plan->planned_date?->format('d M') ?? '—' }}</strong>@if($dueTxt && ! in_array($st, ['completed', 'cancelled'], true))<span>{{ $dueTxt }}</span>@endif</div>
            <div><small>Items</small><strong>{{ $lines->count() }}</strong><span>on the plan</span></div>
            <div class="{{ $toBuy->isNotEmpty() && in_array($st, ['approved', 'ordered'], true) ? '--gold' : '' }}"><small>Still to buy</small><strong>{{ in_array($st, ['approved', 'ordered'], true) ? $toBuy->count() : '—' }}</strong><span>{{ in_array($st, ['approved', 'ordered'], true) ? Str::plural('item', $toBuy->count()) : 'after approval' }}</span></div>
            <div><small>Spent</small><strong>₹{{ number_format($progress['spent'], 0) }}</strong><span>{{ $plan->purchases->count() }} {{ Str::plural('purchase', $plan->purchases->count()) }}</span></div>
        </div>
        <nav class="pv-steps" aria-label="Progress">
            @foreach($steps as $i => [$label, $sub])
                <div class="{{ $i < $now ? '--done' : ($i === $now ? '--now' : '') }} {{ ($st === 'rejected' && $i === 1) || ($st === 'cancelled' && $i === 4) ? '--stop' : '' }}"><b>{{ $i < $now ? '✓' : $i + 1 }}</b><span>{{ $label }}</span></div>
            @endforeach
        </nav>
        @if($next && ! $buyMode)
        <div class="pv-cta">
            <i class="bi {{ $next[0] }}"></i>
            <div><b>{{ $next[1] }}</b></div>
            @if($next[3])<a href="{{ $next[3] }}" class="pv-cta-btn">{{ $next[4] }} <i class="bi {{ str_starts_with($next[3], '#') ? 'bi-arrow-down' : 'bi-arrow-right' }}"></i></a>@endif
        </div>
        @endif
    </section>
    @if($st === 'rejected')<div class="pl-err"><b>Sent back by {{ $plan->rejecter?->name }}:</b> {{ $plan->rejection_reason }} — edit the plan and send it again.</div>@endif
    @if($plan->approval_note)<div class="alert alert-info mb-0"><b>Approval note:</b> {{ $plan->approval_note }}</div>@endif

    @if($plan->notes)<p class="pl-note"><i class="bi bi-sticky"></i> {{ $plan->notes }}</p>@endif

    {{-- Buy from the plan --}}
    @if($canBuy && $toBuy->isNotEmpty())
        <form method="POST" action="{{ route('inventory.plans.buy', $plan) }}" id="act-buy" class="pv-buy {{ $buyErr ? '--err' : '' }}" novalidate>
            @csrf
            <input type="hidden" name="client_token" value="{{ Str::uuid() }}">
            <section class="pl-panel pv-act">
                <div class="pv-act-h"><span class="pv-act-ic"><i class="bi bi-cart-check"></i></span><div style="flex:1;min-width:0"><h2>Go shopping · {{ $toBuy->count() }} {{ Str::plural('item', $toBuy->count()) }} to buy</h2><small>Pick the shop, check quantities, create the purchase</small></div></div>
                @php $supErr = $errors->hasAny(['vendor_id', 'supplier_name']); @endphp
                <div class="pl-pb">
                    <div class="pv-step"><b>1</b> Where are you buying from? <em>required</em></div>
                    <div class="pv-sup {{ $supErr ? '--err' : '' }}" data-sup>
                        <label class="pl-field">Supplier (saved list)<select name="vendor_id" data-vendor><option value="">— not in the list —</option>@foreach($vendors as $v)<option value="{{ $v->id }}" @selected(old('vendor_id') == $v->id)>{{ $v->name }}</option>@endforeach</select></label>
                        <span class="pv-or">or</span>
                        <label class="pl-field">Shop name<input name="supplier_name" data-shop maxlength="150" value="{{ old('supplier_name') }}" placeholder="e.g. Ukkadam market"></label>
                        <label class="pl-field">Purchase date<input type="date" name="purchase_date" required value="{{ old('purchase_date', now()->toDateString()) }}"></label>
                        <div class="pv-ferr" data-sup-err @unless($supErr) hidden @endunless><i class="bi bi-exclamation-circle"></i> Choose a supplier from the list <b>or</b> type the shop name.</div>
                    </div>
                    <div class="pv-step" style="margin-top:14px;margin-bottom:0"><b>2</b> <span>Check what you are buying now<em class="pv-sub">Set qty 0 to buy it later · leave rate empty if not known</em></span></div>
                </div>
                <div style="overflow-x:auto">
                <div class="pb-list">
                    <div class="pb-h"><span>Item</span><span>Buy now</span><span>Rate ₹ / unit</span><span>Amount</span></div>
                    @foreach($toBuy as $l)
                        <div class="pb-row" data-brow>
                            <div class="pb-it"><b>{{ $l['name'] }}</b><small>{{ $q($l['to_order']) }} {{ $l['unit'] }} left to buy</small></div>
                            <label class="pb-in"><span class="pb-cap">Qty</span>
                                <input data-bq data-name="{{ $l['name'] }}" data-unit="{{ $l['unit'] }}" type="number" step="0.001" min="0" max="{{ $l['to_order'] }}" inputmode="decimal" name="lines[{{ $l['id'] }}][quantity]" value="{{ old('lines.'.$l['id'].'.quantity', $q($l['to_order'])) }}" aria-label="Buy now {{ $l['name'] }}"><em>{{ $l['unit'] }}</em></label>
                            <label class="pb-in"><span class="pb-cap">Rate</span><em class="--pre">₹</em>
                                <input data-br type="number" step="0.01" min="0" inputmode="decimal" name="lines[{{ $l['id'] }}][rate]" value="{{ old('lines.'.$l['id'].'.rate', $l['estimate']) }}" placeholder="later" aria-label="Rate {{ $l['name'] }}"></label>
                            <span class="pb-amt" data-amt>—</span>
                        </div>
                    @endforeach
                </div>
                </div>
                <div class="pl-pb" style="border-top:1px solid var(--ef-border)">
                    <div class="pv-step"><b>3</b> Confirm</div>
                    <div class="pv-review" data-review aria-live="polite"></div>
                    <p class="pv-tip"><i class="bi bi-info-circle"></i> No rate? Leave it — it's filled at receiving. Stock rises only when goods arrive.</p>
                    <div class="pb-bar"><span class="pb-sum" data-bar-sum>—</span><button class="pl-btn --main" data-buy-btn><i class="bi bi-cart-check"></i> Create purchase</button></div>
                </div>
            </section>
        </form>
    @endif


    @if($buyMode)<details class="pv-fold"><summary><i class="bi bi-list-check"></i> Plan details <span>{{ $lines->count() }} {{ Str::plural('item', $lines->count()) }} · requested vs approved</span><i class="bi bi-chevron-down"></i></summary>@endif
    {{-- Items: plan vs approval vs what was bought and received --}}
    <form method="POST" action="{{ route('inventory.plans.approve', $plan) }}" id="pvApprove">
        @csrf
        <section class="pl-panel pv-items">
            <div class="pl-ph"><h2><i class="bi bi-list-check"></i> What's on the plan</h2>
                @php $estTotal = $plan->items->sum(fn ($i) => (float) $i->estimated_unit_cost * $i->allowedQuantity()); @endphp
                <span class="--r">{{ $lines->count() }} {{ Str::plural('item', $lines->count()) }} · estimate {{ $estTotal > 0 ? '₹'.number_format($estTotal, 0) : 'not given' }}@if($progress['spent'] > 0) · spent <b style="color:var(--ef-ink)">₹{{ number_format($progress['spent'], 0) }}</b>@endif</span></div>
            @php
                $stCounts = $lines->countBy('state');
                $filters = collect(['short' => 'Short', 'not_bought' => 'Not bought', 'awaiting' => 'Awaiting', 'over' => 'More', 'as_planned' => 'As planned', 'dropped' => 'Not approved'])
                    ->filter(fn ($l, $k) => ($stCounts[$k] ?? 0) > 0);
            @endphp
            @if($lines->count() > 6 || ($showProgress && $filters->count() > 1))
                <div class="pr-tools">
                    <input type="search" class="pr-find" placeholder="Find item — English / தமிழ்" data-pr-find aria-label="Find item">
                    @if($showProgress && $filters->count() > 1)
                        <div class="pr-chips" role="group" aria-label="Filter by status">
                            <button type="button" class="pr-chip --on" data-pr-f="">All {{ $lines->count() }}</button>
                            @foreach($filters as $k => $label)<button type="button" class="pr-chip" data-pr-f="{{ $k }}" data-s="{{ $k }}">{{ $label }} {{ $stCounts[$k] }}</button>@endforeach
                        </div>
                    @endif
                </div>
            @endif
            <div class="pr-head" aria-hidden="true"><span>#</span><span>Item</span><span class="r">Req.</span><span class="r">{{ $approving ? 'Approve' : 'Appr.' }}</span><span class="r">Bought</span><span class="r">Recvd</span><span class="r">Status</span></div>
            <div class="pr-list">
                @foreach($lines as $n => $l)
                    @php
                        $base = max($l['allowed'], 0.001);
                        $pctRecv = min(100, round($l['received'] / $base * 100));
                        $spentItem = $l['avg_rate'] !== null ? $l['avg_rate'] * $l['ordered'] : null;
                        $approvedShown = $plan->approved_at || in_array($st, ['approved', 'ordered', 'completed'], true);
                        $changed = $approvedShown && abs($l['allowed'] - $l['requested']) > 0.0005;
                        $tone = $showProgress ? $l['state'] : ($approving ? 'submitted' : ($approvedShown ? 'as_planned' : 'planned'));
                        $u = $l['unit'];
                    @endphp
                    <div class="pr" data-line="{{ $l['id'] }}" data-tone="{{ $tone }}" data-state="{{ $l['state'] }}" data-s="{{ mb_strtolower($l['name'].' '.$l['name_ta']) }}">
                        <span class="pr-no">{{ $n + 1 }}</span>
                        <div class="pr-name">
                            <b>{{ $l['name'] }}</b>@if($l['name_ta'])<span lang="ta">{{ $l['name_ta'] }}</span>@endif
                            @if(in_array($l['priority'], ['urgent', 'high'], true))<i class="pr-pri --{{ $l['priority'] }}" title="{{ ucfirst($l['priority']) }} priority">{{ $l['priority'] === 'urgent' ? '!!' : '!' }}</i>@endif
                            <small>
                                @if($l['notes']){{ $l['notes'] }}@endif
                                @if($l['rejected'] > 0)<em class="--bad">{{ $q($l['rejected']) }} rejected</em>@endif
                                @if($l['closed'] > 0)<em class="--bad">{{ $q($l['closed']) }} not coming</em>@endif
                                @if($l['to_order'] > 0 && in_array($st, ['approved', 'ordered'], true))<em class="--info">{{ $q($l['to_order']) }} still to buy</em>@endif
                                @if($l['price_diff'])<em class="pv-diff {{ $l['price_diff'] > 0 ? '--up' : '--down' }}">{{ $l['price_diff'] > 0 ? '+' : '' }}{{ $l['price_diff'] }}% vs est.</em>@endif
                            </small>
                        </div>
                        <span class="pr-q" data-k="Req">{{ $q($l['requested']) }}<u>{{ $u }}</u></span>
                        <span class="pr-q {{ $changed ? '--chg' : '' }} {{ $approvedShown && $l['allowed'] <= 0 ? '--x' : '' }}" data-k="Appr">
                            @if($approving)<input type="number" step="0.001" min="0" name="approved[{{ $l['id'] }}]" value="{{ $q($l['requested']) }}" aria-label="Approve quantity for {{ $l['name'] }}">
                            @elseif($approvedShown){{ $q($l['allowed']) }}<u>{{ $u }}</u>
                            @else<span class="pr-dim">—</span>@endif
                        </span>
                        <span class="pr-q" data-k="Bought">@if($l['ordered'] > 0){{ $q($l['ordered']) }}<u>{{ $l['avg_rate'] ? '@₹'.number_format($l['avg_rate'], 2) : $u }}</u>@else<span class="pr-dim">—</span>@endif</span>
                        <span class="pr-q {{ $l['received'] > 0 && $l['state'] !== 'as_planned' ? '--warn' : '' }}" data-k="Recvd">@if($l['ordered'] > 0 || $l['received'] > 0){{ $q($l['received']) }}<u>{{ $u }}</u>@else<span class="pr-dim">—</span>@endif</span>
                        <span class="pr-st">
                            @if($showProgress)<span class="pl-chip" data-s="{{ $l['state'] }}">{{ $stateLabel[$l['state']] }}</span>
                            @elseif($approving)<span class="pl-chip" data-s="submitted">To approve</span>
                            @else<span class="pl-chip" data-s="{{ $approvedShown ? 'approved' : 'draft' }}">{{ $approvedShown ? 'Approved' : 'Requested' }}</span>@endif
                            @if($spentItem)<small>₹{{ number_format($spentItem, 0) }}</small>@endif
                        </span>
                        @if($showProgress && $l['allowed'] > 0)<i class="pr-bar" style="--p:{{ $pctRecv }}%" aria-hidden="true"></i>@endif
                    </div>
                @endforeach
                @foreach($progress['extras'] as $x)
                    <div class="pr" data-tone="over" data-state="over" data-s="{{ mb_strtolower($x['name']) }}">
                        <span class="pr-no">+</span>
                        <div class="pr-name"><b>{{ $x['name'] }}</b><small>not on the plan — added when receiving</small></div>
                        <span class="pr-q" data-k="Req"><span class="pr-dim">—</span></span><span class="pr-q" data-k="Appr"><span class="pr-dim">—</span></span><span class="pr-q" data-k="Bought"><span class="pr-dim">—</span></span>
                        <span class="pr-q" data-k="Recvd">{{ $q($x['received']) }}<u>{{ $x['unit'] }}</u></span>
                        <span class="pr-st"><span class="pl-chip" data-s="over">Extra</span></span>
                    </div>
                @endforeach
                <p class="pr-none" data-pr-none hidden>No items match.</p>
            </div>
            @if($approving)
                <div class="pl-pb" style="border-top:1px solid var(--ef-border)">
                    <label class="pl-field">Note to the creator <span style="font-weight:500">(optional)</span><input name="approval_note" maxlength="500" placeholder="e.g. buy onions from the market, not the supermarket"></label>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
                        <button class="pl-btn --ok"><i class="bi bi-check2-circle"></i> Approve plan</button>
                        <button type="button" class="pl-btn --bad" data-bs-toggle="collapse" data-bs-target="#pvReject"><i class="bi bi-arrow-return-left"></i> Send back</button>
                    </div>
                    <p class="pl-note" style="margin-top:6px">Set a quantity to 0 to leave that item out. Changes are shown to the creator.</p>
                </div>
            @endif
        </section>
    </form>
    @if($buyMode)</details>@endif
    @if($approving)
        <form method="POST" action="{{ route('inventory.plans.reject', $plan) }}" class="collapse" id="pvReject">
            @csrf
            <section class="pl-panel" style="--acc:var(--ef-danger)"><div class="pl-pb">
                <label class="pl-field">Why is it sent back?<textarea name="reason" required minlength="3" maxlength="500" placeholder="e.g. Rice already in stock — remove it"></textarea></label>
                <button class="pl-btn --bad" style="margin-top:8px"><i class="bi bi-arrow-return-left"></i> Send back to {{ $plan->creator?->name }}</button>
            </div></section>
        </form>
    @elseif(auth()->user()->isAdmin() && $st === 'draft')
        <form method="POST" action="{{ route('inventory.plans.approve', $plan) }}">@csrf
            <button class="pl-btn --ok"><i class="bi bi-check2-circle"></i> Approve as is</button>
        </form>
    @endif

    @if($showProgress)
        <div class="pv-sum">
            <div style="--acc:color-mix(in srgb,var(--ef-info) 75%,#000)"><small>Purchases</small><strong>{{ $plan->purchases->whereNotIn('status', ['cancelled', 'rejected'])->count() }}</strong></div>
            <div style="--acc:color-mix(in srgb,var(--ef-gold) 75%,#000)"><small>Spent</small><strong>₹{{ number_format($progress['spent'], 0) }}</strong></div>
            <div style="--acc:{{ $progress['awaiting'] ? 'color-mix(in srgb,var(--ef-info) 75%,#000)' : 'var(--ef-faint)' }}"><small>Items awaiting goods</small><strong>{{ $progress['awaiting'] }}</strong></div>
            <div style="--acc:{{ $progress['differences'] ? 'color-mix(in srgb,var(--ef-amber) 62%,#000)' : 'var(--ef-emerald)' }};--tint:{{ $progress['differences'] ? 'color-mix(in srgb,var(--ef-amber) 6%,transparent)' : 'color-mix(in srgb,var(--ef-emerald) 5%,transparent)' }}"><small>Differences from plan</small><strong>{{ $progress['differences'] ?: 'None' }}</strong></div>
        </div>
    @endif

    {{-- Purchases made from the plan --}}
    @if($plan->purchases->isNotEmpty())
        <section class="pl-panel pv-rcpt">
            <div class="pl-ph"><h2><i class="bi bi-receipt"></i> Purchases made</h2></div>
            @foreach($plan->purchases as $pu)
                <a class="pv-purch" href="{{ route('inventory.purchases.show', $pu) }}">
                    <span><b>{{ $pu->reference() }}</b> · {{ $pu->vendor?->name ?? $pu->supplier_name }}<small>{{ $pu->purchase_date?->format('d M Y') }} · {{ $pu->items_count }} items · ₹{{ number_format((float) $pu->grand_total, 0) }}</small></span>
                    <span class="pl-chip" data-s="{{ in_array($pu->status, ['received', 'completed'], true) ? 'as_planned' : ($pu->status === 'cancelled' || $pu->status === 'rejected' ? 'dropped' : 'awaiting') }}">{{ $pu->statusLabel() }}</span>
                </a>
                @can('receive', $pu)
                    <a class="pl-btn --ok pv-recv" href="{{ route('inventory.purchases.receive-form', $pu) }}"><i class="bi bi-box-arrow-in-down"></i> Goods came? Receive {{ $pu->reference() }} — enter rates &amp; upload bill</a>
                @endcan
            @endforeach
            @if($progress['open_purchases'])<p class="pl-note" style="padding:8px 14px;border-top:1px solid var(--ef-border)">When goods arrive, open the purchase and use <b>Receive goods</b>: record what came, anything rejected, a different rate, or extra items.</p>@endif
        </section>
    @endif

    {{-- Close the plan --}}
    @if(auth()->user()->can('close', $plan) && $plan->purchases->isNotEmpty())
        <section class="pl-panel" style="--acc:{{ $progress['all_as_planned'] ? 'var(--ef-emerald)' : 'color-mix(in srgb,var(--ef-amber) 62%,#000)' }}">
            <div class="pl-ph"><h2><i class="bi bi-flag"></i> Close the plan</h2></div>
            <div class="pl-pb">
                @if($progress['open_purchases'])
                    <p class="pl-note">{{ $progress['open_purchases'] }} {{ Str::plural('purchase', $progress['open_purchases']) }} still open. Receive the goods (or close / cancel the purchase) before closing the plan.</p>
                @elseif($progress['all_as_planned'])
                    <form method="POST" action="{{ route('inventory.plans.close', $plan) }}">@csrf
                        <p class="pl-note" style="margin-bottom:8px"><i class="bi bi-check-circle-fill" style="color:var(--ef-emerald)"></i> Everything was received as planned.</p>
                        <button class="pl-btn --ok"><i class="bi bi-check2-all"></i> Close plan</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('inventory.plans.close', $plan) }}">@csrf
                        <p class="pl-note" style="margin-bottom:6px">What arrived differs from the plan:</p>
                        <ul class="pl-note" style="margin:0 0 8px;padding-left:18px">
                            @foreach($lines->whereIn('state', ['short', 'over', 'not_bought']) as $l)
                                <li><b style="color:var(--ef-ink)">{{ $l['name'] }}</b> — approved {{ $q($l['allowed']) }}, received {{ $q($l['received']) }} {{ $l['unit'] }} ({{ strtolower($stateLabel[$l['state']]) }})</li>
                            @endforeach
                            @foreach($progress['extras'] as $x)<li><b style="color:var(--ef-ink)">{{ $x['name'] }}</b> — {{ $q($x['received']) }} {{ $x['unit'] }} received but not planned</li>@endforeach
                        </ul>
                        <label class="pl-field">Explain the difference<textarea name="closing_note" required maxlength="1000" placeholder="e.g. Shop had only 20 kg onions; tomatoes rejected (spoiled)">{{ old('closing_note') }}</textarea></label>
                        @if($lines->contains(fn ($l) => $l['allowed'] > 0 && $l['received'] + 0.0005 < $l['allowed']))
                            <label class="pv-check"><input type="checkbox" name="replan" value="1" checked> Put the shortfall into a new draft plan (to buy it later)</label>
                        @endif
                        <button class="pl-btn --main"><i class="bi bi-flag"></i> Close plan with differences</button>
                    </form>
                @endif
            </div>
        </section>
    @endif

    @if($st === 'completed')
        <section class="pl-panel" style="--acc:var(--ef-bluegray)"><div class="pl-pb">
            <p class="pl-note"><b style="color:var(--ef-ink)">Closed</b> {{ $plan->completed_at?->format('d M Y') }} by {{ $plan->closer?->name }}@if($plan->closing_note) — {{ $plan->closing_note }}@endif</p>
            @if($plan->shortfallPlan)<p class="pl-note" style="margin-top:6px">Shortfall moved to <a href="{{ route('inventory.plans.show', $plan->shortfallPlan) }}">{{ $plan->shortfallPlan->reference() }} · {{ $plan->shortfallPlan->title }}</a></p>@endif
        </div></section>
    @endif
</div>
@push('scripts')
<script>
(() => {
    const f = document.getElementById('act-buy'); if (!f) return;
    const sup = f.querySelector('[data-sup]'), ven = f.querySelector('[data-vendor]'), shop = f.querySelector('[data-shop]'), err = f.querySelector('[data-sup-err]'), rv = f.querySelector('[data-review]');
    const esc = t => String(t).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    const who = () => ven.value ? ven.options[ven.selectedIndex].text : shop.value.trim();
    function review() {
        const rows = [...f.querySelectorAll('[data-bq]')].map(q => ({n: q.dataset.name, u: q.dataset.unit, q: parseFloat(q.value) || 0, r: parseFloat(q.closest('[data-brow]').querySelector('[data-br]').value) || 0})).filter(x => x.q > 0);
        const tot = rows.reduce((a, x) => a + x.q * x.r, 0), unpriced = rows.filter(x => !x.r).length, w = who();
        f.querySelectorAll('[data-brow]').forEach(r => { const q = parseFloat(r.querySelector('[data-bq]').value) || 0, rt = parseFloat(r.querySelector('[data-br]').value) || 0, a = r.querySelector('[data-amt]');
            r.classList.toggle('--off', !q); a.classList.toggle('--none', !(q && rt)); a.textContent = !q ? 'later' : (rt ? '₹' + Math.round(q * rt).toLocaleString('en-IN') : 'rate later'); });
        const bar = f.querySelector('[data-bar-sum]'); if (bar) bar.innerHTML = `<b>${rows.length}</b> ${rows.length === 1 ? 'item' : 'items'}${tot ? ' · <b>₹' + Math.round(tot).toLocaleString('en-IN') + '</b>' : ''}`;
        sup.classList.toggle('--ok', !!w); if (w) { sup.classList.remove('--err'); err.hidden = true; }
        rv.innerHTML = `<div><span class="--k">Buying from</span> ${w ? '<b>' + esc(w) + '</b>' : '<span class="--warn">not chosen yet — step 1</span>'}</div>`
            + `<div><span class="--k">Items</span> <b>${rows.length}</b>${rows.length ? ' · total <b>₹' + Math.round(tot).toLocaleString('en-IN') + '</b>' + (unpriced ? ` <span class="--k">(+ ${unpriced} without rate — priced at receiving)</span>` : '') : ' <span class="--warn">— enter at least one quantity</span>'}</div>`
            + (rows.length ? '<ul>' + rows.map(x => `<li>${esc(x.n)} — ${+x.q.toFixed(3)} ${esc(x.u)}${x.r ? ' @ ₹' + x.r : ''}</li>`).join('') + '</ul>' : '');
    }
    f.addEventListener('input', review); f.addEventListener('change', review); review();
    f.addEventListener('submit', e => {
        if (!who()) {
            e.preventDefault(); sup.classList.add('--err'); err.hidden = false;
            sup.scrollIntoView({behavior: 'smooth', block: 'center'}); sup.classList.remove('--shake'); void sup.offsetWidth; sup.classList.add('--shake');
            setTimeout(() => ven.focus({preventScroll: true}), 350);
        }
    });
    if (f.classList.contains('--err')) setTimeout(() => sup.scrollIntoView({block: 'center'}), 60);
})();
</script>
<script>
(() => {
    const rows = [...document.querySelectorAll('.pr[data-s]')], find = document.querySelector('[data-pr-find]'), none = document.querySelector('[data-pr-none]');
    if (!rows.length) return;
    let f = '';
    function apply() {
        const t = (find?.value || '').trim().toLowerCase(); let n = 0;
        rows.forEach(r => { const v = (!f || r.dataset.state === f) && (!t || r.dataset.s.includes(t)); r.hidden = !v; if (v) n++; });
        if (none) none.hidden = n > 0;
        document.querySelectorAll('[data-pr-f]').forEach(b => b.classList.toggle('--on', b.dataset.prF === f));
    }
    document.querySelectorAll('[data-pr-f]').forEach(b => b.addEventListener('click', () => { f = b.dataset.prF; apply(); }));
    find?.addEventListener('input', apply);
})();
</script>
@endpush
</x-admin-layout>
