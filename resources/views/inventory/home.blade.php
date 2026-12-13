<x-admin-layout title="Store & Inventory">
@include('inventory._styles')
@include('inventory._item-picker')

@push('styles')
<style>
/* Store overview — every section has its own look: dark hero (title, search, health numbers), red/amber task cards,
   blue request tickets, amber low-stock shelf, violet deliveries, green movement timeline, dark shortcut strip. */
.sd{display:flex;flex-direction:column;gap:14px;width:100%}

/* 1 · hero */
.sd-hero{border-radius:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)))}
.sd-head{display:grid;grid-template-columns:minmax(0,1fr);gap:12px 18px;align-items:center;padding:18px 20px 16px}
.sd-title h1{margin:0;font-size:1.45rem;font-weight:850;letter-spacing:-.02em;color:#fff}
.sd-title p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.72)}
.sd-title p b{color:var(--ef-gold-hi)}
.sd-acts{display:flex;flex-wrap:wrap;gap:8px}
.sd-act{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:8px 14px;border-radius:11px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap}
.sd-act:hover{background:rgba(255,255,255,.16);color:#fff}
.sd-act .bi{color:var(--ef-gold-hi)}
.sd-act.--main{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.sd-act.--main .bi{color:inherit}
.sd-act.--main:hover{filter:brightness(1.06);color:var(--ef-ink)}
@media (min-width:768px){.sd-head{grid-template-columns:minmax(0,1fr) auto}.sd-find{grid-column:1/-1;grid-row:2}}
@media (min-width:1500px){.sd-head{grid-template-columns:auto minmax(280px,1fr) auto;gap:12px 28px}.sd-find{grid-column:2;grid-row:1}}
@media (max-width:767.98px){.sd-head{padding:16px}.sd-acts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.sd-act.--main{grid-column:1/-1}.sd-title h1{font-size:1.25rem}}
.sd-search{position:relative}
.sd-search>.bi-search{position:absolute;left:14px;top:22px;transform:translateY(-50%);color:var(--ef-faint);z-index:2;pointer-events:none}
.sd-search .ic-input{min-height:44px;padding-left:40px;font-size:16px;border-radius:11px;border-color:transparent}
.sd-found{display:none;align-items:center;gap:10px;margin-top:8px;padding:10px 12px;border-radius:12px;background:var(--ef-surface);color:var(--ef-ink)}
.sd-found.--on{display:flex;flex-wrap:wrap}
.sd-found-main{flex:1 1 180px;min-width:0}
.sd-found-main strong{display:block;overflow-wrap:anywhere}
.sd-found-main span{font-size:.8rem;color:var(--ef-muted)}
.sd-found-acts{display:flex;gap:6px;flex-wrap:wrap}
.sd-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1px;border-top:1px solid rgba(255,255,255,.13);background:rgba(255,255,255,.1);border-radius:0 0 20px 20px;overflow:hidden}
@media (min-width:1000px){.sd-kpis{grid-template-columns:repeat(var(--n,6),minmax(0,1fr))}}
@media (max-width:999.98px){.sd-kpi:last-child:nth-child(3n+2){grid-column:span 2}}
.sd-kpi{--k:#fff;position:relative;display:flex;flex-direction:column;gap:1px;padding:12px 20px;background:#1b1813;color:#fff;text-decoration:none;min-width:0}
.sd-kpi:hover{background:#2a251c;color:#fff}
.sd-kpi:focus-visible{outline:2px solid var(--ef-gold-hi);outline-offset:-3px}
.sd-kpi small{display:flex;align-items:center;gap:6px;font-size:.74rem;font-weight:700;color:rgba(255,255,255,.72);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sd-kpi small .bi{color:var(--k)}
.sd-kpi strong{font-size:1.5rem;font-weight:850;font-variant-numeric:tabular-nums;line-height:1.2;color:var(--k);white-space:nowrap}
.sd-kpi em{font-style:normal;font-size:.74rem;color:rgba(255,255,255,.62);line-height:1.3}
.sd-kpi[data-tone=ok]{--k:#6fd3a4}.sd-kpi[data-tone=warn]{--k:#f0c97a}.sd-kpi[data-tone=bad]{--k:#f59a90}
.sd-kpi[data-tone=info]{--k:#93c1ee}.sd-kpi[data-tone=req]{--k:#c0b4f4}.sd-kpi[data-tone=val]{--k:#fff}
.sd-kpi.--zero strong{color:rgba(255,255,255,.5)}
@media (max-width:639.98px){.sd-kpi{padding:10px 12px}.sd-kpi strong{font-size:1.15rem}.sd-kpi em{display:none}}

/* 2 · needs attention: one card per task, sharing the full width */
.na-h{display:flex;flex-wrap:wrap;align-items:baseline;gap:2px 10px;margin:2px 2px 8px}
.na-h h2{margin:0;font-size:1.05rem;font-weight:850;color:var(--ef-ink)}
.na-h .bi{color:var(--ef-danger)}
.na-sum{font-size:.82rem;color:var(--ef-muted)}
.na-sum b{color:var(--ef-danger)}
.na-body{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,235px),1fr));gap:12px}
.na-card{--c:var(--ef-danger);display:grid;grid-template-columns:minmax(0,1fr) auto;align-content:start;gap:0 12px;padding:14px 16px;border-radius:16px;border:1px solid color-mix(in srgb,var(--c) 30%,var(--ef-border));background:color-mix(in srgb,var(--c) 8%,var(--ef-surface));color:var(--ef-ink);text-decoration:none;transition:transform .15s,box-shadow .15s}
.na-card:hover{color:var(--ef-ink);transform:translateY(-2px);box-shadow:0 10px 24px color-mix(in srgb,var(--c) 20%,transparent)}
.na-card:focus-visible{outline:2px solid var(--ef-ink);outline-offset:2px}
.na-card[data-tone=warn]{--c:#b87a1c}.na-card[data-tone=info]{--c:#2c5784}
.na-who{display:flex;align-items:center;gap:7px;font-size:.74rem;font-weight:800;color:color-mix(in srgb,var(--c) 82%,#000)}
.na-n{grid-column:2;grid-row:1/4;align-self:center;font-size:2.5rem;font-weight:900;line-height:1;color:var(--c);font-variant-numeric:tabular-nums}
.na-t{margin-top:5px;font-size:1rem;font-weight:800;line-height:1.25}
.na-s{font-size:.8rem;color:var(--ef-muted);line-height:1.35}
.na-go{grid-column:1/-1;display:flex;align-items:center;gap:6px;margin-top:10px;font-size:.84rem;font-weight:800;color:color-mix(in srgb,var(--c) 85%,#000)}
.na-card.--first{background:linear-gradient(150deg,color-mix(in srgb,var(--c) 92%,#000),color-mix(in srgb,var(--c) 68%,#000));border-color:transparent;color:#fff}
.na-card.--first :is(.na-who,.na-n,.na-go){color:#fff}
.na-card.--first .na-s{color:rgba(255,255,255,.85)}
.na-card.--later{border-style:dashed;background:var(--ef-surface)}
@media (prefers-reduced-motion:reduce){.na-card{transition:none}.na-card:hover{transform:none}}
@media (max-width:575.98px){.na-card{padding:12px 14px}.na-n{font-size:2rem}.na-go{margin-top:6px}}
.sd-clear{display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:16px;border:1px solid color-mix(in srgb,var(--ef-emerald) 30%,var(--ef-border));background:color-mix(in srgb,var(--ef-emerald) 7%,var(--ef-surface));color:var(--ef-muted);font-size:.9rem}
.sd-clear .bi{font-size:1.5rem;color:var(--ef-emerald)}

/* 3 · work area */
.sd-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:14px}
.sd-req-c{grid-area:req}.sd-low-c{grid-area:low}.sd-arr-c{grid-area:arr}.sd-mv-c{grid-area:mv}.sd-go-c{grid-area:go}
.sd-grid{grid-template-areas:"req" "low" "arr" "mv" "go"}
.sd-grid.--noarr{grid-template-areas:"req" "low" "mv" "go"}
.sd-grid.--staff{grid-template-areas:"req" "go"}
@media (min-width:992px){
  .sd-grid{grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);grid-template-rows:auto 1fr auto auto;grid-template-areas:"req low" "mv low" "mv arr" "mv go"}
  .sd-grid.--noarr{grid-template-rows:auto 1fr auto;grid-template-areas:"req low" "mv low" "mv go"}
  .sd-grid.--staff{grid-template-rows:auto;grid-template-areas:"req go"}
}
@media (min-width:1600px){
  .sd-grid{grid-template-columns:minmax(0,1.15fr) minmax(0,1fr) minmax(0,1.1fr);grid-template-rows:auto 1fr auto;grid-template-areas:"req low mv" "go low mv" "go arr mv"}
  .sd-grid.--noarr{grid-template-rows:auto 1fr;grid-template-areas:"req low mv" "go low mv"}
  .sd-grid.--staff{grid-template-rows:auto;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);grid-template-areas:"req go"}
}
.sd-card{--acc:var(--ef-gold);display:flex;flex-direction:column;border:1px solid color-mix(in srgb,var(--acc) 26%,var(--ef-border));border-radius:16px;background:var(--ef-surface);min-width:0;overflow:hidden;box-shadow:0 1px 2px rgba(19,17,16,.04)}
.sd-card-h{display:flex;align-items:center;gap:10px;padding:12px 14px}
.sd-card-h h2{margin:0;font-size:1rem;font-weight:800;color:var(--ef-ink);display:flex;align-items:center;gap:10px;min-width:0}
.sd-card-h h2 .bi{flex:0 0 auto;width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:var(--acc);color:#fff;font-size:1rem}
.sd-more{margin-left:auto;display:inline-flex;align-items:center;gap:5px;min-height:34px;font-size:.8rem;font-weight:800;color:color-mix(in srgb,var(--acc) 80%,#000);text-decoration:none;white-space:nowrap}
.sd-more:hover{text-decoration:underline;color:var(--ef-ink)}
.sd-card-b{padding:0 14px 14px}
.sd-empty{font-size:.88rem;color:var(--ef-muted);padding:20px 8px;text-align:center}
.sd-empty>.bi{display:block;font-size:1.7rem;margin-bottom:4px;color:var(--acc)}
.sd-empty strong{display:block;color:var(--ef-ink)}
.sd-empty a{font-weight:800;color:inherit}
.sd-ref{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.72rem}

/* requests: blue, separate tickets with a date block */
.sd-req-c{--acc:#2c5784;background:color-mix(in srgb,#3b6ea5 7%,var(--ef-surface))}
.sd-tabs{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;padding:0 14px 10px}
.sd-tabs::-webkit-scrollbar{display:none}
.sd-tab{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:4px 12px;border:1px solid color-mix(in srgb,var(--acc) 25%,var(--ef-border));border-radius:999px;background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.8rem;cursor:pointer}
.sd-tab b{min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:color-mix(in srgb,var(--acc) 14%,transparent);font-size:.68rem;display:inline-flex;align-items:center;justify-content:center}
.sd-tab[aria-selected=true]{background:var(--acc);border-color:var(--acc);color:#fff}
.sd-tab[aria-selected=true] b{background:#fff;color:var(--acc)}
.sd-pane[hidden]{display:none}
.sd-req{display:flex;align-items:center;gap:12px;margin-top:8px;padding:8px 12px 8px 8px;border:1px solid var(--ef-border);border-radius:12px;background:var(--ef-surface);color:var(--ef-ink);text-decoration:none;min-height:58px}
.sd-pane>.sd-req:first-child{margin-top:0}
.sd-req:hover{border-color:var(--acc);color:var(--ef-ink)}
.sd-when{flex:0 0 auto;width:64px;text-align:center;border-radius:9px;padding:6px 0;background:color-mix(in srgb,var(--acc) 10%,transparent);line-height:1.2}
.sd-when b{display:block;font-size:.8rem;font-weight:800}
.sd-when span{display:block;font-size:.68rem;color:var(--ef-muted);white-space:nowrap}
.sd-when.--today{background:rgba(216,154,61,.2)}.sd-when.--today b{color:#7D5218}
.sd-when.--late{background:rgba(192,57,43,.1)}.sd-when.--late b{color:var(--ef-danger)}
.sd-req-b{flex:1;min-width:0}
.sd-req-t{display:block;font-weight:750;font-size:.92rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sd-req-s{display:block;font-size:.76rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sd-req .ic-chip,.sd-row .ic-chip{flex:0 0 auto;font-size:.68rem}
@media (max-width:575.98px){.sd-req{display:grid;grid-template-columns:64px minmax(0,1fr);gap:4px 12px}.sd-req .sd-when{grid-row:1/3}.sd-req .ic-chip{justify-self:start}.sd-req-t{white-space:normal}}

/* running low: amber shelf with level bars */
.sd-low-c{--acc:#b87a1c;background:linear-gradient(180deg,rgba(216,154,61,.15),rgba(216,154,61,.04))}
.sd-item{display:flex;align-items:center;gap:12px;padding:9px 0;border-top:1px solid rgba(184,122,28,.2)}
.sd-item:first-of-type{border-top:0}
.sd-item-b{flex:1;min-width:0}
.sd-item-t{display:block;font-weight:750;font-size:.9rem;overflow-wrap:anywhere;color:var(--ef-ink);text-decoration:none}
a.sd-item-t:hover{text-decoration:underline}
.sd-item-s{display:block;font-size:.75rem;color:var(--ef-muted)}
.sd-item-s .--in{color:#2c5784;font-weight:700}
.sd-meter{height:7px;border-radius:7px;background:rgba(100,82,42,.14);margin-top:5px;overflow:hidden}
.sd-meter span{display:block;height:100%;border-radius:inherit;background:#d89a3d}
.sd-item.--out .sd-meter{background:color-mix(in srgb,var(--ef-danger) 25%,transparent)}
.sd-qty{flex:0 0 auto;text-align:right;font-variant-numeric:tabular-nums;line-height:1.15}
.sd-qty b{display:block;font-size:1.1rem;font-weight:850;color:#8a5a10}
.sd-item.--out .sd-qty b{color:var(--ef-danger)}
.sd-qty small{font-size:.7rem;color:var(--ef-muted)}

/* arriving: violet delivery slips */
.sd-arr-c{--acc:#5a4aa8;background:color-mix(in srgb,#6b5bb5 7%,var(--ef-surface))}
.sd-row{display:flex;flex-wrap:wrap;align-items:center;gap:4px 10px;margin-top:8px;padding:9px 12px;border-radius:12px;border:1px dashed color-mix(in srgb,var(--acc) 45%,transparent);background:var(--ef-surface);color:var(--ef-ink);text-decoration:none}
.sd-row:first-child{margin-top:0}
.sd-row:hover{border-style:solid;color:var(--ef-ink)}
.sd-row .sd-req-b{flex:1 1 170px}

/* movement: green timeline grouped by day */
.sd-mv-c{--acc:var(--ef-emerald);border-top:4px solid var(--acc)}
.sd-day{display:flex;align-items:center;gap:10px;margin:8px 0 2px;font-size:.76rem;font-weight:800;color:color-mix(in srgb,var(--acc) 80%,#000)}
.sd-day:first-child{margin-top:0}
.sd-day::after{content:"";flex:1;height:1px;background:var(--ef-border)}
.sd-mv{position:relative;display:flex;align-items:center;gap:12px;padding:7px 0}
.sd-mv::before{content:"";position:absolute;left:15px;top:0;bottom:0;width:2px;background:color-mix(in srgb,var(--acc) 22%,transparent)}
.sd-ico{position:relative;flex:0 0 auto;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#e9e5da;color:var(--ef-ink);font-size:.86rem}
.sd-ico.--add{color:#0A5240;background:#d8ece3}
.sd-ico.--sub{color:#8f2f26;background:#f6dedb}
.sd-mv-item{min-width:0;flex:1}
.sd-mv-item b{display:block;font-size:.9rem;font-weight:750;overflow-wrap:anywhere;line-height:1.25}
.sd-mv-item span{display:block;font-size:.76rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sd-delta{flex:0 0 auto;font-weight:850;font-size:.92rem;font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap;line-height:1.2}
.sd-delta.--add{color:var(--ef-emerald)}.sd-delta.--sub{color:var(--ef-danger)}
.sd-delta small{display:block;font-size:.7rem;font-weight:600;color:var(--ef-muted)}

/* shortcuts: dark tiles */
.sd-go-c{--acc:var(--ef-gold);align-self:start;background:var(--ef-ink);border-color:var(--ef-ink)}
.sd-go-c .sd-card-h h2{color:#fff}
.sd-go-c .sd-card-h h2 .bi{color:var(--ef-ink)}
.sd-links{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:8px;padding:0 14px 14px}
.sd-link{display:flex;align-items:center;gap:9px;min-height:46px;padding:6px 12px;border-radius:11px;background:rgba(255,255,255,.08);color:#fff;text-decoration:none;font-size:.84rem;font-weight:700;min-width:0}
.sd-link .bi{color:var(--ef-gold-hi);font-size:1.05rem}
.sd-link:hover{background:rgba(255,255,255,.17);color:#fff}
.sd-link:focus-visible,.sd-act:focus-visible{outline:2px solid var(--ef-gold-hi);outline-offset:1px}
</style>
@endpush

@php
    $u = auth()->user();
    $isStoreSide = $u->isAdmin() || $u->isManager() || $u->isStorekeeper();
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');

    // Actionable inbox — highest priority first; zero rows never shown.
    $todo = [];
    if ($admin) {
        $todo[] = ['n' => $admin['plans'] ?? 0, 'tone' => 'bad', 'tier' => 'now', 'i' => 'bi-cart3', 'who' => 'Staff are waiting', 't' => 'Purchase plans to approve', 's' => 'Staff shopping lists waiting for your OK', 'go' => 'Review', 'href' => route('inventory.plans.index', ['tab' => 'approve'])];
        $todo[] = ['n' => $admin['materials'], 'tone' => 'bad', 'tier' => 'now', 'i' => 'bi-clipboard-check', 'who' => 'Kitchen is waiting', 't' => 'Material requests to approve', 's' => 'Approve or adjust quantities', 'go' => 'Review', 'href' => route('inventory.material-requests.index', ['tab' => 'approve'])];
        $todo[] = ['n' => $admin['alerts'], 'tone' => 'bad', 'tier' => 'now', 'i' => 'bi-exclamation-triangle', 'who' => 'Stock is running out', 't' => 'Items at or below minimum', 's' => ($snapshot['outTracked'] ? $snapshot['outTracked'].' out of stock · ' : '').'reorder before the next event', 'go' => 'Plan purchase', 'href' => route('admin.purchase-plans.create')];
        $todo[] = ['n' => $admin['review'], 'tone' => 'bad', 'tier' => 'later', 'i' => 'bi-search', 'who' => 'Possible loss', 't' => 'Unusual usage to check', 's' => 'Wastage or unexplained loss reported', 'go' => 'Check', 'href' => route('inventory.material-requests.index', ['tab' => 'review'])];
        $todo[] = ['n' => $admin['purchases'], 'tone' => 'warn', 'tier' => 'now', 'i' => 'bi-bag-check', 'who' => 'Buyer is waiting', 't' => 'Purchases to approve', 's' => 'Submitted purchases need your OK', 'go' => 'Approve', 'href' => route('inventory.purchases.index', ['status' => 'submitted'])];
    }
    if ($store) {
        $todo[] = ['n' => $store['handover'], 'tone' => 'warn', 'tier' => 'now', 'i' => 'bi-box-arrow-up', 'who' => 'Kitchen is waiting', 't' => 'Materials to hand over', 's' => 'Approved, not yet collected by kitchen', 'go' => 'Hand over', 'href' => route('inventory.material-requests.index', ['tab' => 'handover'])];
        $todo[] = ['n' => $store['receive'], 'tone' => 'info', 'tier' => 'now', 'i' => 'bi-truck', 'who' => 'Goods at the gate', 't' => 'Deliveries to receive', 's' => 'Approved purchases not fully received', 'go' => 'Receive', 'href' => route('inventory.purchases.index', ['status' => 'approved'])];
        $todo[] = ['n' => $store['out'], 'tone' => '', 'tier' => 'later', 'i' => 'bi-arrow-left-right', 'who' => '', 't' => 'Materials out with kitchen', 's' => 'Record returns when they come back', 'go' => 'Open', 'href' => route('inventory.material-requests.index', ['tab' => 'out'])];
    }
    if ($admin) {
        $todo[] = ['n' => $admin['unreconciled'], 'tone' => 'warn', 'tier' => 'later', 'i' => 'bi-journal-x', 'who' => '', 't' => 'Usage not recorded', 's' => 'Past events without a usage report', 'go' => 'See', 'href' => route('inventory.reports.show', 'reconciliation')];
    }
    $todo[] = ['n' => $kitchen['usage'], 'tone' => 'info', 'tier' => 'later', 'i' => 'bi-pencil-square', 'who' => '', 't' => 'Record your usage', 's' => 'Your issued materials — report used / returned', 'go' => 'Record', 'href' => route('inventory.material-requests.index', ['tab' => 'mine'])];
    $todo = array_values(array_filter($todo, fn ($t) => $t['n'] > 0));
    $todoNow = array_values(array_filter($todo, fn ($t) => $t['tier'] === 'now'));
    $todo = array_merge($todoNow, array_values(array_filter($todo, fn ($t) => $t['tier'] !== 'now')));

    $when = function ($r) {
        $d = $r->required_date;
        return [
            'cls' => $d->isToday() ? '--today' : ($d->isPast() ? '--late' : ''),
            'day' => $d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tmrw' : $d->format('D')),
            'sub' => $r->required_time ? \Carbon\Carbon::parse($r->required_time)->format('h:i A') : $d->format('d M'),
        ];
    };

    // request tabs: only the ones relevant to this role, first non-empty is selected
    $tabs = [];
    if ($admin) $tabs['approve'] = ['To approve', $admin['queue'], $admin['materials'], route('inventory.material-requests.index', ['tab' => 'approve'])];
    if ($store) $tabs['handover'] = ['To hand over', $store['queue'], $store['handover'], route('inventory.material-requests.index', ['tab' => 'handover'])];
    if ($isStoreSide) $tabs['soon'] = ['Today & tomorrow', $upcoming, $upcoming->count(), route('inventory.material-requests.index', ['tab' => 'all'])];
    $tabs['mine'] = ['Mine', $kitchen['recent'], $kitchen['waiting'], route('inventory.material-requests.index', ['tab' => 'mine'])];
    $activeTab = collect($tabs)->search(fn ($t) => $t[1]->isNotEmpty()) ?: array_key_first($tabs);

@endphp

<div class="sd">
    <div class="sd-hero">
    <header class="sd-head">
        <div class="sd-title">
            <h1>Store &amp; Inventory</h1>
            <p>{{ now('Asia/Kolkata')->format('l, d M') }}@if($todo) · <b>{{ count($todo) }}</b> {{ count($todo) === 1 ? 'thing needs' : 'things need' }} your attention @else · all clear @endif</p>
        </div>
        <nav class="sd-acts" aria-label="Quick actions">
            <a class="sd-act --main" href="{{ route('inventory.material-requests.create') }}"><i class="bi bi-basket"></i> Request materials</a>
            <a class="sd-act" href="{{ route('inventory.purchases.create') }}"><i class="bi bi-bag-plus"></i> New purchase</a>
            @if($u->isAdmin())
                <a class="sd-act" href="{{ route('admin.inventory.bills.index') }}"><i class="bi bi-upc-scan"></i> Scan bill</a>
            @elseif($isStoreSide)
                <a class="sd-act" href="{{ route('inventory.stock') }}"><i class="bi bi-boxes"></i> Stock</a>
            @else
                <a class="sd-act" href="{{ route('inventory.material-requests.index', ['tab' => 'mine']) }}"><i class="bi bi-list-check"></i> My requests</a>
            @endif
        </nav>
    {{-- Find an item (shared English / தமிழ் / Tanglish item picker) --}}
    <div class="sd-find">
        <div class="sd-search"><i class="bi bi-search"></i>
            <div><input type="text" class="ic-input" id="icFindItem" placeholder="Find an item — English, தமிழ் or Tanglish (e.g. parupu)" autocomplete="off" aria-label="Find an item"></div>
        </div>
        <div class="sd-found" id="icFindResult" aria-live="polite"></div>
    </div>
    </header>

    {{-- Stock health strip (store-side only) --}}
    @if($snapshot)
        @php $kpis = array_values(array_filter([
            ['k' => 'in', 'l' => 'In stock', 'i' => 'bi-check2-circle', 'n' => $snapshot['in'], 'e' => 'of '.$snapshot['total'].' active items', 'tone' => 'ok', 'href' => route('inventory.stock', ['show' => 'in'])],
            ['k' => 'low', 'l' => 'Low', 'i' => 'bi-exclamation-triangle', 'n' => $snapshot['low'], 'e' => 'at or below minimum', 'tone' => 'warn', 'href' => route('inventory.stock', ['show' => 'low'])],
            ['k' => 'out', 'l' => 'Out', 'i' => 'bi-x-octagon', 'n' => $snapshot['outTracked'], 'e' => 'need reorder · '.$snapshot['out'].' empty in catalogue', 'tone' => 'bad', 'href' => route('inventory.stock', ['show' => 'out'])],
            ['k' => 'incoming', 'l' => 'Arriving', 'i' => 'bi-truck', 'n' => $snapshot['incoming'], 'e' => 'items on open purchases', 'tone' => 'info', 'href' => route('inventory.stock', ['show' => 'incoming'])],
            ['k' => 'req', 'l' => 'Requests', 'i' => 'bi-clipboard-check', 'n' => $openRequests, 'e' => 'submitted, approved or issued', 'tone' => 'req', 'href' => route('inventory.material-requests.index', ['tab' => 'all'])],
            $snapshot['value'] !== null ? ['k' => 'value', 'l' => 'Stock value', 'i' => 'bi-currency-rupee', 'n' => '₹'.number_format($snapshot['value'], 0), 'e' => 'at average cost', 'tone' => 'val', 'href' => route('inventory.stock')] : null,
        ])); @endphp
        <nav class="sd-kpis" aria-label="Stock health" data-snapshot style="--n:{{ count($kpis) }}">
            @foreach($kpis as $k)
                <a class="sd-kpi {{ $k['n'] === 0 ? '--zero' : '' }}" href="{{ $k['href'] }}" data-kpi="{{ $k['k'] }}" data-tone="{{ $k['tone'] }}">
                    <small><i class="bi {{ $k['i'] }}"></i> {{ $k['l'] }}</small><strong>{{ $k['n'] }}</strong><em>{{ $k['e'] }}</em></a>
            @endforeach
        </nav>
    @endif
    </div>

    {{-- Needs attention: one card per task, most urgent first and filled in; follow-ups are dashed --}}
    @if($todo)
        <section class="na" aria-labelledby="sdTodo" data-inbox>
            <header class="na-h">
                <h2 id="sdTodo"><i class="bi bi-lightning-charge-fill"></i> Needs your attention</h2>
                @if(count($todoNow))<span class="na-sum"><b>{{ count($todoNow) }}</b> {{ count($todoNow) === 1 ? 'is' : 'are' }} holding up others</span>@endif
            </header>
            <div class="na-body">
                @foreach($todo as $t)
                    <a class="na-card {{ $loop->first ? '--first' : '' }} {{ $t['tier'] === 'now' ? '' : '--later' }}" href="{{ $t['href'] }}" data-tone="{{ $t['tone'] ?: 'info' }}" data-tier="{{ $t['tier'] }}">
                        <span class="na-who"><i class="bi {{ $t['i'] }}"></i>{{ $t['who'] ?: 'Follow up' }}</span>
                        <span class="na-n">{{ $t['n'] }}</span>
                        <span class="na-t">{{ $t['t'] }}</span>
                        <span class="na-s">{{ $t['s'] }}</span>
                        <span class="na-go">{{ $t['go'] }} <i class="bi bi-arrow-right"></i></span>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <div class="sd-clear"><i class="bi bi-check-circle-fill"></i><span><b style="color:var(--ef-ink)">All clear.</b> Nothing is waiting on you right now.@if($kitchen['waiting']) {{ $kitchen['waiting'] }} of your requests await approval. @endif</span></div>
    @endif

    <div class="sd-grid {{ ! $isStoreSide ? '--staff' : ($arriving->isEmpty() ? '--noarr' : '') }}">
            {{-- Material requests --}}
            <section class="sd-card sd-req-c" aria-labelledby="sdReq">
                <div class="sd-card-h"><h2 id="sdReq"><i class="bi bi-clipboard-check"></i> Material requests</h2>
                    <a class="sd-more" id="sdReqAll" href="{{ $tabs[$activeTab][3] }}">View all <i class="bi bi-arrow-right"></i></a></div>
                @if(count($tabs) > 1)
                    <div class="sd-tabs" role="tablist" aria-label="Request lists">
                        @foreach($tabs as $k => $t)
                            <button type="button" class="sd-tab" role="tab" id="sdTab-{{ $k }}" aria-controls="sdPane-{{ $k }}"
                                    aria-selected="{{ $k === $activeTab ? 'true' : 'false' }}" data-all="{{ $t[3] }}">{{ $t[0] }} @if($t[2])<b>{{ $t[2] }}</b>@endif</button>
                        @endforeach
                    </div>
                @endif
                <div class="sd-card-b">
                @foreach($tabs as $k => $t)
                    <div class="sd-pane" role="tabpanel" id="sdPane-{{ $k }}" aria-labelledby="sdTab-{{ $k }}" @if($k !== $activeTab) hidden @endif>
                        @forelse($t[1] as $r)
                            @php $w = $when($r); @endphp
                            <a class="sd-req" href="{{ route('inventory.material-requests.show', $r) }}">
                                <span class="sd-when {{ $w['cls'] }}"><b>{{ $w['day'] }}</b><span>{{ $w['sub'] }}</span></span>
                                <span class="sd-req-b"><span class="sd-req-t">{{ $r->preparation_name ?: $r->forLabel() }}</span>
                                    <span class="sd-req-s"><span class="sd-ref">{{ $r->reference() }}</span>@if($k !== 'mine') · {{ $r->requester?->name }}@endif @if($r->guest_count) · {{ $r->guest_count }} people @endif</span></span>
                                @include('inventory._status', ['label' => $r->statusLabel(), 'tone' => \App\Models\MaterialRequest::statusTone($r->status)])
                            </a>
                        @empty
                            <div class="sd-empty"><i class="bi bi-inbox"></i>
                                @if($k === 'approve') No requests waiting for approval.
                                @elseif($k === 'handover') Nothing to hand over.
                                @elseif($k === 'soon') Nothing needed today or tomorrow.
                                @else You have not requested anything yet. <a href="{{ route('inventory.material-requests.create') }}">Request materials</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                @endforeach
                </div>
            </section>

            {{-- Recent stock movement --}}
            @if($isStoreSide)
                <section class="sd-card sd-mv-c" aria-labelledby="sdAct">
                    <div class="sd-card-h"><h2 id="sdAct"><i class="bi bi-clock-history"></i> Recent stock movement</h2>
                        @if($u->isAdmin() || $u->isManager())<a class="sd-more" href="{{ route('inventory.reports.index') }}">Reports <i class="bi bi-arrow-right"></i></a>@endif</div>
                    <div class="sd-card-b">
                    @forelse($activity->groupBy(fn ($tx) => $tx->created_at?->timezone('Asia/Kolkata')->toDateString()) as $txs)
                        @php $at = $txs->first()->created_at?->timezone('Asia/Kolkata'); @endphp
                        <div class="sd-day">{{ $at?->isToday() ? 'Today' : ($at?->isYesterday() ? 'Yesterday' : $at?->format('D, d M')) }}</div>
                        @foreach($txs as $tx)
                            @php $sq = $tx->signedQuantity(); $dir = $sq > 0 ? '--add' : ($sq < 0 ? '--sub' : '--neutral'); @endphp
                            <div class="sd-mv">
                                <span class="sd-ico {{ $dir }}"><i class="bi {{ match($tx->type) { 'purchase_receipt', 'purchase' => 'bi-truck', 'material_issue', 'usage' => 'bi-box-arrow-up-right', 'material_return' => 'bi-arrow-return-left', 'wastage' => 'bi-trash3', 'reversal' => 'bi-arrow-counterclockwise', default => 'bi-sliders' } }}"></i></span>
                                @php $ref = collect([$tx->typeLabel(), $tx->reference_label, $tx->creator?->name])->filter()->implode(' · '); @endphp
                                <span class="sd-mv-item"><b>{{ $tx->item?->name ?? 'Item' }}</b><span title="{{ $ref }}">{{ $ref }}</span></span>
                                <span class="sd-delta {{ $dir }}">{{ $sq > 0 ? '+' : ($sq < 0 ? '−' : '') }}{{ $q(abs($sq)) }} {{ $tx->item?->unit }}<small>{{ $tx->created_at?->timezone('Asia/Kolkata')->format('h:i A') }}</small></span>
                            </div>
                        @endforeach
                    @empty
                        <div class="sd-empty"><i class="bi bi-clock-history"></i> No stock movement recorded yet.</div>
                    @endforelse
                    </div>
                </section>
            @endif

            @if($snapshot)
                {{-- Running low --}}
                <section class="sd-card sd-low-c" aria-labelledby="sdLow">
                    <div class="sd-card-h"><h2 id="sdLow"><i class="bi bi-exclamation-triangle"></i> Running low</h2>
                        <a class="sd-more" href="{{ route('inventory.stock', ['show' => 'low']) }}">View all <i class="bi bi-arrow-right"></i></a></div>
                    <div class="sd-card-b">
                    @forelse($critical as $it)
                        @php
                            $out = $it->current_stock <= 0;
                            $pct = $it->minimum_stock > 0 ? max(0, min(100, round($it->current_stock / $it->minimum_stock * 100))) : 0;
                            $inc = $incomingFor[$it->id] ?? 0;
                        @endphp
                        <div class="sd-item {{ $out ? '--out' : '--low' }}" data-critical>
                            <div class="sd-item-b">
                                <a class="sd-item-t" href="{{ $u->isAdmin() ? route('admin.inventory.items.show', $it->id) : route('inventory.stock', ['q' => $it->name]) }}">{{ $it->name }}</a>
                                <span class="sd-item-s">{{ $out ? 'Out of stock' : 'Low' }} · min {{ $q($it->minimum_stock) }} {{ $it->unit }}@if($inc > 0) · <span class="--in"><i class="bi bi-truck"></i> {{ $q($inc) }} arriving</span>@endif</span>
                                <div class="sd-meter"><span style="width:{{ $pct }}%"></span></div>
                            </div>
                            <div class="sd-qty"><b>{{ $q($it->current_stock) }}</b><small>{{ $it->unit }}</small></div>
                        </div>
                    @empty
                        @if($snapshot['tracked'] === 0)
                            <div class="sd-empty"><i class="bi bi-sliders"></i><strong>No minimum levels set</strong> Low stock cannot be shown until items have a minimum.
                                @if($u->isAdmin())<br><a href="{{ route('admin.inventory.opening.index') }}">Set minimums</a>@endif</div>
                        @else
                            <div class="sd-empty"><i class="bi bi-check-circle" style="color:var(--ef-emerald)"></i><strong>Nothing is running low</strong> {{ $snapshot['tracked'] }} {{ Str::plural('item', $snapshot['tracked']) }} with a minimum level {{ $snapshot['tracked'] === 1 ? 'is' : 'are' }} above it.</div>
                        @endif
                    @endforelse
                    </div>
                </section>
            @endif

            {{-- Arriving purchases --}}
            @if($arriving->isNotEmpty())
                <section class="sd-card sd-arr-c" aria-labelledby="sdArr">
                    <div class="sd-card-h"><h2 id="sdArr"><i class="bi bi-truck"></i> Arriving</h2>
                        <a class="sd-more" href="{{ route('inventory.purchases.index', ['stage' => 'awaiting']) }}">All <i class="bi bi-arrow-right"></i></a></div>
                    <div class="sd-card-b">
                    @foreach($arriving as $p)
                        <a class="sd-row" href="{{ route('inventory.purchases.show', $p) }}">
                                                        <span class="sd-req-b"><span class="sd-req-t">{{ $p->supplierLabel() }}</span>
                                <span class="sd-req-s"><span class="sd-ref">{{ $p->reference() }}</span> · {{ $p->items_count }} item{{ $p->items_count === 1 ? '' : 's' }} · {{ $p->purchase_date?->format('d M') }}</span></span>
                            @include('inventory._status', ['label' => $p->statusLabel(), 'tone' => \App\Models\Purchase::statusTone($p->status)])
                        </a>
                    @endforeach
                    </div>
                </section>
            @endif

            {{-- Shortcuts (only pages this role can open) --}}
            @php $links = array_values(array_filter([
                $isStoreSide ? ['bi-boxes', 'Stock', route('inventory.stock')] : null,
                ['bi-list-check', 'Requests', route('inventory.material-requests.index')],
                ['bi-bag', 'Purchases', route('inventory.purchases.index')],
                $u->isAdmin() ? ['bi-upc-scan', 'Supplier bills', route('admin.inventory.bills.index')] : null,
                $u->isAdmin() ? ['bi-cart-check', 'Purchase plans', route('admin.purchase-plans.index')] : null,
                $u->isAdmin() ? ['bi-journal-text', 'Item catalogue', route('admin.inventory.items.index')] : null,
                $u->isAdmin() ? ['bi-clipboard-check', 'Opening stock', route('admin.inventory.opening.index')] : null,
                ($u->isAdmin() || $u->isManager()) ? ['bi-graph-up', 'Loss reports', route('inventory.reports.index')] : null,
            ])); @endphp
            <section class="sd-card sd-go-c" aria-labelledby="sdGo">
                <div class="sd-card-h"><h2 id="sdGo"><i class="bi bi-grid"></i> Go to</h2></div>
                <div class="sd-links">
                    @foreach($links as [$i, $l, $h])<a class="sd-link" href="{{ $h }}"><i class="bi {{ $i }}"></i><span>{{ $l }}</span></a>@endforeach
                </div>
            </section>
    </div>
</div>

@push('scripts')
<script>
(function () {
    // request tabs
    const all = document.getElementById('sdReqAll');
    document.querySelectorAll('.sd-tab').forEach(tab => tab.addEventListener('click', () => {
        document.querySelectorAll('.sd-tab').forEach(t => {
            const on = t === tab;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        if (all) all.href = tab.dataset.all;
    }));

    // find an item
    const out = document.getElementById('icFindResult');
    const admin = @json($u->isAdmin());
    const storeSide = @json($isStoreSide);
    const itemBase = @json(url('admin/inventory/items'));
    const stockUrl = @json(route('inventory.stock'));
    const reqUrl = @json(route('inventory.material-requests.create'));
    const btn = (href, icon, text, gold) => {
        const a = document.createElement('a');
        a.className = 'ic-btn ic-btn--sm' + (gold ? ' ic-btn--gold' : '');
        a.href = href; a.innerHTML = '<i class="bi ' + icon + '"></i> ';
        a.append(text);
        return a;
    };
    window.IcItemPicker.attach(document.getElementById('icFindItem'), {
        onPick(r) {
            out.textContent = '';
            const main = document.createElement('div'); main.className = 'sd-found-main';
            const s = document.createElement('strong'); s.textContent = r.name + (r.name_ta ? ' · ' + r.name_ta : '');
            const sub = document.createElement('span'); sub.textContent = (r.category ? r.category + ' · ' : '') + 'stock unit ' + r.unit;
            main.append(s, sub);
            const acts = document.createElement('div'); acts.className = 'sd-found-acts';
            if (storeSide) acts.append(btn(stockUrl + '?q=' + encodeURIComponent(r.name), 'bi-boxes', 'Stock'));
            if (admin) acts.append(btn(itemBase + '/' + r.id, 'bi-journal-text', 'Item'));
            acts.append(btn(reqUrl, 'bi-basket', 'Request', true));
            out.append(main, acts);
            out.classList.add('--on');
        },
        onClear() { out.classList.remove('--on'); out.textContent = ''; },
    });
})();
</script>
@endpush
</x-admin-layout>
