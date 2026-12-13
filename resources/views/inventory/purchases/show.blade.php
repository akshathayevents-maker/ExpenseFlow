<x-admin-layout :title="$purchase->reference()">
@include('inventory._styles')
@php $u = auth()->user(); @endphp
@push('styles')
<style>
.pu{display:flex;flex-direction:column;gap:14px}
.ic-wrap.pu{max-width:none}
.pu-grid{display:grid;gap:14px;align-items:start}
.pu-main,.pu-side{display:flex;flex-direction:column;gap:14px;min-width:0}
@media (min-width:1200px){
  .pu-grid{grid-template-columns:minmax(0,1fr) 320px}
  .pu-side{position:sticky;top:76px}
  .pu-side .pu-k{grid-template-columns:repeat(2,minmax(0,1fr))}
  .pu-side .pu-k strong{font-size:1.02rem}
  .pu-side .pu-k>div{padding:9px 12px}
  .pu-side>.pu-send{display:block;margin:0}
  .pu-grid.--recv .pu-acts{order:5}   /* while receiving, "cancel" must not be the first button */
  .pu-side .pu-send-a{display:grid;grid-template-columns:1fr 1fr;margin-top:10px}
  .pu-side .pu-send-a .ic-btn{justify-content:center;min-height:40px;font-size:.86rem;padding:6px 10px}
  .pu-side .pu-send-r{grid-column:1/-1}
  /* who it is from | what it needs next, on one line */
  .pu>.pu-hero{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.45fr);align-items:center;gap:20px}
  .pu-hero .pu-head{flex-direction:column;gap:6px}
  .pu-hero .pu-next{padding:11px 14px}.pu-hero .pu-next-b small{display:none}
  .pu-hero .pu-next-b b{font-size:1.05rem}.pu-hero .pu-next-b span{font-size:.82rem}
  .pu-hero .pu-next-ico{width:42px;height:42px;font-size:1.2rem}.pu-hero .pu-next-btn{min-height:42px;padding:8px 16px;font-size:.9rem;white-space:nowrap}
}
.pu-acts-b{display:flex;flex-direction:column;gap:8px;padding:12px 14px}
.pu-acts-b form,.pu-acts-b>a{display:flex;gap:8px;flex-wrap:wrap}
.pu-acts-b .ic-btn{width:100%;justify-content:center;min-height:44px}
.pu-acts-b form .ic-input{flex:1 1 100%}
.pu-side .ic-note{margin:0}
.pu-head{display:flex;flex-wrap:wrap;align-items:flex-start;gap:8px 14px}
.pu-tt{flex:1;min-width:0}
.pu-tt h1{margin:0;font-size:1.45rem;font-weight:800;letter-spacing:-.02em;color:var(--ef-ink)}
.pu-tt p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted)}
.pu-tt p a{font-weight:700}
.pu-ref{font-family:ui-monospace,monospace;font-weight:700;color:var(--ef-ink-2)}
.pu-next{--c:var(--ef-info);display:flex;align-items:center;gap:14px;padding:14px 16px;border-radius:14px;border:1px solid color-mix(in srgb,var(--c) 35%,var(--ef-border));border-left:6px solid var(--c);background:linear-gradient(100deg,color-mix(in srgb,var(--c) 11%,var(--ef-surface)),var(--ef-surface) 70%);box-shadow:0 6px 20px color-mix(in srgb,var(--c) 14%,transparent)}
.pu-next[data-tone=bad]{--c:var(--ef-danger)}
.pu-next[data-tone=warn]{--c:var(--ef-amber)}
.pu-next[data-tone=ok]{--c:var(--ef-emerald);box-shadow:none}
.pu-next[data-tone=neutral]{--c:var(--ef-bluegray);box-shadow:none}
.pu-next-ico{flex:0 0 auto;width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;background:var(--c);color:#fff}
.pu-next-b{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}
.pu-next-b small{font-size:.74rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:var(--ef-muted)}
.pu-next-b b{font-size:1.2rem;font-weight:900;color:color-mix(in srgb,var(--c) 80%,#000)}
.pu-next-b span{font-size:.88rem;color:var(--ef-ink-2)}
.pu-next-b em{font-style:normal;font-weight:800;color:var(--ef-ink);margin-left:4px}
.pu-next-b em.--pay{display:inline-block;padding:1px 8px;border-radius:7px;background:color-mix(in srgb,var(--ef-amber) 16%,transparent);color:color-mix(in srgb,var(--ef-amber) 60%,#000)}
.pu-next-btn{flex:0 0 auto;display:inline-flex;align-items:center;gap:8px;min-height:46px;padding:10px 20px;border-radius:12px;background:var(--c);color:#fff;font-weight:800;text-decoration:none}
.pu-next-btn:hover{color:#fff;filter:brightness(1.06)}
@media (max-width:639.98px){.pu-next{flex-wrap:wrap}.pu-next-b{flex:1 1 calc(100% - 62px)}.pu-next-btn{width:100%;justify-content:center}.pu-tt h1{font-size:1.25rem}}
#act-submit:target,#act-approve:target,#act-close:target,#act-receive:target .qr,#missing-prices:target{outline:3px solid var(--ef-gold);outline-offset:3px;border-radius:14px}
#act-receive,#act-close,#act-approve,#missing-prices{scroll-margin-top:80px}
.pu-k{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.pu-k>div{padding:11px 14px;background:var(--ef-surface);min-width:0;--c:var(--ef-ink)}
.pu-k>div[data-k=due]{--c:color-mix(in srgb,var(--ef-amber) 70%,#000);background:color-mix(in srgb,var(--ef-amber) 7%,var(--ef-surface))}
.pu-k>div[data-k=miss]{--c:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 5%,var(--ef-surface))}
.pu-k>div[data-k=ok],.pu-k>div[data-k=paid]{--c:var(--ef-emerald)}
.pu-k small{display:block;font-size:.7rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.pu-k strong{display:block;font-size:1.2rem;font-weight:800;color:var(--c);font-variant-numeric:tabular-nums}
.pu-k span{display:block;font-size:.74rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media (max-width:719.98px){.pu-k{grid-template-columns:repeat(2,minmax(0,1fr))}}
.pu-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);overflow:hidden}
.pu-ph{display:flex;align-items:center;gap:8px;padding:11px 14px;border-bottom:1px solid var(--ef-border);background:var(--ef-bg-subtle)}
.pu-ph h2{margin:0;font-size:.98rem;font-weight:800;display:flex;align-items:center;gap:8px}
.pu-ph h2 .bi{color:var(--ef-gold)}
.pu-ph span{margin-left:auto;font-size:.8rem;color:var(--ef-muted)}
.pu-tr{position:relative;display:grid;grid-template-columns:minmax(0,1fr) 78px 84px 100px 112px;gap:10px;align-items:center;padding:8px 14px;border-top:1px solid var(--ef-border);border-left:4px solid var(--tone,transparent)}
.pu-th{border-top:0;padding-top:7px;padding-bottom:7px;font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted);background:var(--ef-surface);border-left-color:transparent}
.pu-tr .r{text-align:right;font-variant-numeric:tabular-nums;font-size:.88rem;white-space:nowrap}
.pu-th .r,.pu-th span{font-size:.64rem}
.pu-tr small{display:block;font-size:.72rem;color:var(--ef-muted)}
.pu-tr[data-state=done]{--tone:var(--ef-emerald)}
.pu-tr[data-state=part]{--tone:var(--ef-info)}
.pu-tr[data-state=due]{--tone:var(--ef-amber)}
.pu-tr[data-state=short]{--tone:var(--ef-bluegray)}
.pu-n{min-width:0}
.pu-n b{font-size:.94rem;font-weight:750}
.pu-n b{display:block;line-height:1.3}
.pu-n span[lang=ta]{font-size:.8rem;font-weight:600;color:var(--ef-muted)}
.pu-added{font-size:.72rem;font-weight:750;color:color-mix(in srgb,var(--ef-amber) 60%,#000);white-space:nowrap}
.pu-miss{font-style:normal;font-weight:800;color:var(--ef-danger)}
.pu-rcv{display:flex;flex-direction:column;align-items:flex-end;gap:2px}
.pu-chip{display:inline-block;padding:2px 8px;border-radius:7px;font-size:.74rem;font-weight:800;background:color-mix(in srgb,var(--tone) 14%,transparent);color:color-mix(in srgb,var(--tone) 70%,#000)}
.pu-short{color:color-mix(in srgb,var(--ef-amber) 60%,#000)!important;font-weight:700}
.pu-bar{position:absolute;left:0;right:0;bottom:0;height:2px;background:linear-gradient(90deg,var(--tone) var(--p),transparent var(--p))}
.pu-tr[data-state=done] .pu-bar{display:none}
.pu-rl{margin:4px 0 0;padding-left:18px}
@media (min-width:900px){.pu-rl.--many{columns:2;column-gap:28px}.pu-rl li{break-inside:avoid}}
.pu-tot{display:flex;flex-wrap:wrap;gap:6px 18px;justify-content:flex-end;align-items:center;padding:11px 14px;border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle);font-size:.84rem;color:var(--ef-muted)}
.pu-tot b{font-size:1.05rem;color:var(--ef-ink)}
@media (max-width:759.98px){.pu-th{display:none}}
.pu-rb{padding:4px 14px 8px}
.pu-undone{margin-top:8px;padding-top:8px;border-top:1px dashed var(--ef-border)}
.pu-undone>summary{list-style:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:6px 14px;border:1px solid var(--ef-border-strong);border-radius:999px;background:var(--ef-surface);font-size:.84rem;font-weight:700;color:var(--ef-ink-2)}
.pu-undone>summary::-webkit-details-marker{display:none}
.pu-undone>summary:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.pu-undone>summary small{font-weight:500;color:var(--ef-muted)}
.pu-undone .pu-chev{transition:transform .15s}
.pu-undone[open] .pu-chev{transform:rotate(180deg)}
.pu-undone .--open,.pu-undone[open] .--closed{display:none}
.pu-undone[open] .--open{display:inline}
.pu-undone[open]>summary{margin-bottom:6px;background:var(--ef-bg-subtle)}

/* phone and tablet: one column — facts, send, items, then notes and actions (when receiving: send, receive, facts) */
@media (max-width:1199.98px){
  .pu-grid{display:flex;flex-direction:column;align-items:stretch}
  .pu-side{display:contents}
  .pu-side>*{order:4}
  .pu-side>.pu-k{order:1}.pu-side>.pu-send{order:2;margin:0}.pu-main{order:3}
  .pu-grid.--recv>.pu-main{order:1}.pu-grid.--recv>.pu-side>.pu-k{order:2}.pu-grid.--recv>.pu-side>.pu-send{order:0}
}
/* ── phones: compact, facts first, two-line items ── */
.pu-mline,.pu-mb{display:none}
@media (max-width:759.98px){
  .pu-dk{display:none}
  .pu-mb{display:inline;font-size:.7rem}
  .pu-tt h1{font-size:1.2rem}
  .pu-tt p{font-size:.78rem}
  .pu-next{padding:12px;gap:10px;align-items:flex-start}
  .pu-next-ico{width:34px;height:34px;font-size:1rem;border-radius:10px}
  .pu-next-b small{display:none}
  .pu-next-b b{font-size:1rem;line-height:1.25}
  .pu-next-b span{font-size:.8rem}
  .pu-next-btn{min-height:42px;padding:8px 14px;font-size:.9rem}
  .pu-th{display:none!important}
  .pu-undone>summary small{display:none}
  .pu-tt{flex:1 1 100%}
  .pu-k>div{padding:8px 12px}
  .pu-k strong{font-size:1rem}
  .pu-k span{font-size:.7rem}
  .pu-ph{padding:9px 12px}
  .pu-tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;padding:9px 12px;border-left-width:3px}
  .pu-tr>.r{display:none}
  .pu-tr>.r[data-l=Amount]{display:block;grid-column:2;grid-row:1;text-align:right}
  .pu-tr>.r[data-l=Amount]::before{display:none}
  .pu-n{grid-column:1;grid-row:1}
  .pu-n b{font-size:.9rem}
  .pu-n span[lang=ta]{font-size:.8rem}
  .pu-mline{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;grid-column:1/-1;font-size:.78rem;color:var(--ef-muted)}
  .pu-mline .pu-chip{font-size:.66rem;text-transform:none;letter-spacing:0}
  .pu-tot{padding:9px 12px;gap:2px 12px;font-size:.74rem}
  .pu-tot b{width:100%;text-align:right;font-size:1rem}
}

.pu-send{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:12px 14px;border:1px solid color-mix(in srgb,var(--ef-emerald) 30%,var(--ef-border));border-radius:14px;background:color-mix(in srgb,var(--ef-emerald) 5%,var(--ef-surface));margin-bottom:12px}
.pu-send-t{display:flex;gap:10px;align-items:center;flex:1 1 260px;min-width:0}
.pu-send-t>.bi{font-size:1.35rem;color:var(--ef-emerald)}
.pu-send-t b{display:block;font-size:.95rem}.pu-send-t small{display:block;font-size:.78rem;color:var(--ef-muted)}
.pu-send-a{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.pu-wa .bi{color:#1f9d55}
.pu-send-r{display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:600;color:var(--ef-muted);margin:0}
.pu-send-r input{width:18px;height:18px;accent-color:var(--ef-gold)}
.pu-send-msg{flex-basis:100%;font-size:.78rem;color:var(--ef-muted)}
@media (max-width:639.98px){.pu-send-a{width:100%;display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.pu-send-a .ic-btn{justify-content:center;min-height:44px;padding-left:8px;padding-right:8px}.pu-send-r{grid-column:1/-1}}

.pu-send.--past{background:var(--ef-surface);border-color:var(--ef-border)}.pu-send.--past .ic-btn--dark{background:var(--ef-surface);color:var(--ef-ink);border-color:var(--ef-border)}
/* ── redesign: brand gold for "awaiting", hero header, receive-first ── */
.pu-next[data-tone=info]{--c:var(--ef-gold)}
.pu-hero{display:flex;flex-direction:column;gap:12px}
.pu-hero.--recv{padding:18px 20px;border-radius:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)))}
.pu-hero.--recv h1{color:#fff}
.pu-hero.--recv .pu-head p,.pu-hero.--recv .pu-head p a{color:rgba(255,255,255,.7)}
.pu-hero.--recv .pu-ref{color:#fff}
.pu-hero.--recv .pu-next{background:rgba(255,255,255,.07);border-color:color-mix(in srgb,var(--ef-gold) 45%,transparent);border-left-color:var(--ef-gold);box-shadow:none}
.pu-hero.--recv .pu-next-b small,.pu-hero.--recv .pu-next-b span{color:rgba(255,255,255,.7)}
.pu-hero.--recv .pu-next-b b{color:var(--ef-gold-hi)}
.pu-hero.--recv .pu-next-ico{color:var(--ef-ink)}
#act-receive>.qr{margin-bottom:0}
#act-receive>*{border:3px solid var(--ef-gold)!important;border-radius:18px!important;box-shadow:0 10px 28px color-mix(in srgb,var(--ef-gold) 18%,transparent)}
.pu-send{padding:10px 14px!important;gap:10px!important}
.pu-send-t small{font-size:.72rem}
.pu-fold{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-bg-subtle)}
.pu-fold>summary{display:flex;align-items:center;gap:8px;padding:12px 16px;cursor:pointer;list-style:none;font-weight:800;font-size:.88rem;color:var(--ef-ink-2)}
.pu-fold>summary::-webkit-details-marker{display:none}
.pu-fold>summary span{flex:1;font-weight:600;font-size:.78rem;color:var(--ef-muted)}
.pu-fold[open]>summary .bi-chevron-down{transform:rotate(180deg)}
.pu-fold>.pu-panel{margin:0 10px 10px}
.pu-k [data-k=none] strong{color:var(--ef-muted)}
@media (max-width:639.98px){.pu-hero.--recv{padding:14px}.pu-hero.--recv .pu-next-b span{display:none}}
.pu-hero.--recv .pu-next-btn{background:var(--ef-gold);color:var(--ef-ink);border-color:var(--ef-gold)}
.pu-hero.--recv .ic-chip{background:rgba(255,255,255,.92);border-color:transparent}
</style>
@endpush

<div class="ic-wrap pu">
@php
    $items = $purchase->items;
    $lineState = function ($i) {
        $f = $i->quantity > 0 ? $i->base_quantity / $i->quantity : 1;
        $got = round($i->received_base_quantity / $f, 3);
        $closed = round($i->closed_base_quantity / $f, 3);
        $state = match (true) {
            $got + 0.0005 >= $i->quantity => 'done',
            $got > 0 && $closed > 0 => 'short',
            $got <= 0 && $closed > 0 => 'short',
            $got > 0 => 'part',
            default => 'due',
        };
        return ['got' => $got, 'closed' => $closed, 'state' => $state, 'pct' => $i->quantity > 0 ? min(100, round($got / $i->quantity * 100)) : 0];
    };
    $states = $items->map(fn ($i) => $lineState($i)['state']);
    $nDone = $states->filter(fn ($x) => in_array($x, ['done', 'short'], true))->count();
    $nDue = $states->filter(fn ($x) => in_array($x, ['due', 'part'], true))->count();
    $missingPrice = $items->contains(fn ($i) => (float) $i->rate <= 0 && (float) $i->received_base_quantity > 0);
    $due = max(0, (float) $purchase->grand_total - (float) $purchase->amount_paid);
    $liveReceipts = $purchase->receipts->filter(fn ($r) => ! $r->isReversed());
    $hasBill = $purchase->bill || $liveReceipts->whereNotNull('bill_path')->isNotEmpty();
    $plan = $purchase->purchase_plan_id ? \App\Models\PurchasePlan::find($purchase->purchase_plan_id, ['id', 'title']) : null;
    $st = $purchase->status;
    $next = match (true) {
        $st === 'draft' => ['neutral', 'bi-pencil-square', 'Draft — not sent for approval', 'Nothing is ordered until an admin approves it.', $u->can('submit', $purchase) ? ['Submit for approval', '#act-submit'] : null, $purchase->creator?->name],
        $st === 'submitted' => ['warn', 'bi-hourglass-split', 'Waiting for approval', 'An admin checks the supplier and amounts before goods are bought.', $u->can('approve', $purchase) ? ['Review & approve', '#act-approve'] : null, 'Admin'],
        in_array($st, ['approved', 'partially_received'], true) => ['info', 'bi-truck', $st === 'approved' ? 'Awaiting goods' : 'Partly received · '.$nDue.' '.Str::plural('item', $nDue).' still due',
            'When the goods arrive, check them against this list and record what came — stock goes up then.', $u->can('receive', $purchase) ? ['Receive goods', '#act-receive'] : null, 'Storekeeper'],
        $missingPrice => ['bad', 'bi-currency-rupee', 'Prices missing', 'Goods came in without a rate, so the total and stock value are wrong.', $u->can('price', $purchase) ? ['Enter prices', '#missing-prices'] : null, 'Admin or storekeeper'],
        $st === 'received' => ['warn', 'bi-flag', 'Goods received — close the purchase', 'Check the bill against what came in, then close it.', $u->can('complete', $purchase) ? ['Close purchase', '#act-close'] : null, 'Admin'],
        $st === 'completed' => ['ok', 'bi-check2-circle', 'Completed', 'Goods received and purchase closed.', null, null],
        $st === 'rejected' => ['neutral', 'bi-x-circle', 'Rejected', $purchase->rejection_reason ?: 'Not approved.', null, null],
        default => ['neutral', 'bi-slash-circle', ucfirst($st), '', null, null],
    };
    [$nTone, $nIcon, $nStage, $nSay, $nBtn, $nWho] = $next;
    $recvMode = $u->can('receive', $purchase) && in_array($st, ['approved', 'partially_received'], true);
    $lineTxt = ['done' => 'Received', 'part' => 'Partly', 'due' => 'Due', 'short' => 'Short — closed'];
@endphp
    <a class="ic-back" href="{{ route('inventory.purchases.index') }}"><i class="bi bi-arrow-left"></i> Purchases</a>
    <div class="pu-hero {{ $recvMode ? '--recv' : '' }}">
    <header class="pu-head">
        <div class="pu-tt">
            <h1>{{ $purchase->supplierLabel() }}</h1>
            <p><span class="pu-ref">{{ $purchase->reference() }}</span> · {{ $purchase->purchase_date->format('D d M Y') }}<span class="pu-dk"> · entered by {{ $purchase->creator?->name }}@if($purchase->approver) · approved by {{ $purchase->approver->name }}@endif</span>
                @if($plan) · <a href="{{ route('inventory.plans.show', $plan) }}"><span class="pu-dk">from plan </span>{{ $plan->title }} <i class="bi bi-box-arrow-up-right pu-mb"></i></a>@endif</p>
        </div>
        @include('inventory._status', ['label' => $purchase->statusLabel(), 'tone' => \App\Models\Purchase::statusTone($purchase->status)])
    </header>

    {{-- what this purchase needs next --}}
    <section class="pu-next" data-tone="{{ $nTone }}" data-next>
        <span class="pu-next-ico"><i class="bi {{ $nIcon }}"></i></span>
        <div class="pu-next-b">
            <small>{{ $items->count() }} {{ Str::plural('item', $items->count()) }} · ₹{{ number_format((float) $purchase->grand_total, 0) }} · {{ $purchase->supplierLabel() }}</small>
            <b>{{ $nStage }}</b>
            <span>{{ $nSay }}@if($nWho && ! $nBtn) <em>Waiting on: {{ $nWho }}</em>@endif @if($due > 0 && in_array($st, ['received', 'completed', 'partially_received'], true) && ! $missingPrice) <em class="--pay">₹{{ number_format($due, 0) }} still to pay</em>@endif</span>
        </div>
        @if($nBtn)<a class="pu-next-btn" href="{{ $nBtn[1] }}">{{ $nBtn[0] }} <i class="bi bi-arrow-down"></i></a>@endif
    </section>
    </div>
    @if($u->can('price', $purchase) && $missingPrice && $nStage !== 'Prices missing')
        <a class="ic-banner" href="#missing-prices" style="text-decoration:none;color:inherit;border-color:var(--ef-gold)"><i class="bi bi-exclamation-triangle-fill" style="color:var(--ef-gold)"></i>
            <span><b>Prices missing</b> — goods were received without a rate, so the total shows ₹0. Tap to enter them.</span></a>
    @endif

    <div class="pu-grid {{ $recvMode ? '--recv' : '' }}">
    <div class="pu-main">
    @can('receive', $purchase)
        <div id="act-receive">@include('inventory.purchases._quick-receive')</div>
    @elseif(in_array($purchase->status, ['approved', 'partially_received'], true))
        <div class="ic-card"><p class="ic-note" style="margin:0"><i class="bi bi-hourglass-split"></i> Waiting for the storekeeper to receive the goods. Stock and the final amount are updated when they do.</p></div>
    @endcan

    @if($recvMode)<details class="pu-fold"><summary><i class="bi bi-basket"></i> Order details <span>{{ $items->count() }} {{ Str::plural('item', $items->count()) }} · {{ $nDone }} received</span><i class="bi bi-chevron-down"></i></summary>@endif
    {{-- items with their receiving status --}}
    <section class="pu-panel">
        <div class="pu-ph"><h2><i class="bi bi-basket"></i> Items</h2><span>{{ $nDone }} of {{ $items->count() }} received</span></div>
        <div class="pu-tr pu-th" aria-hidden="true"><span>Item</span><span class="r">Qty</span><span class="r">Rate</span><span class="r">Amount</span><span class="r">Received</span></div>
        @foreach($items as $i)
            @php $ls = $lineState($i); @endphp
            <div class="pu-tr" data-state="{{ $ls['state'] }}">
                <div class="pu-n"><b>{{ $i->item->name }}</b>@if($i->item->name_ta) <span lang="ta">{{ $i->item->name_ta }}</span>@endif
                    @if($i->description === \App\Services\Inventory\GoodsReceiptService::ADDED_ON_RECEIPT) <span class="pu-added"><i class="bi bi-plus-circle"></i> Added on receipt</span>@endif
                    @if($i->description && strcasecmp($i->description, $i->item->name) && $i->description !== \App\Services\Inventory\GoodsReceiptService::ADDED_ON_RECEIPT)<small>Bill: {{ $i->description }}</small>@endif</div>
                <span class="r" data-l="Qty">{{ $i->quantity + 0 }} {{ $i->unit }}@if($i->unit !== $i->item->unit)<small>= {{ $i->base_quantity + 0 }} {{ $i->item->unit }}</small>@endif</span>
                <span class="r" data-l="Rate">@if((float) $i->rate > 0)₹{{ number_format($i->rate, 2) }}@else<em class="pu-miss">no price</em>@endif @if($i->tax_percent > 0)<small>+{{ $i->tax_percent + 0 }}% tax</small>@endif</span>
                <span class="r" data-l="Amount"><b>₹{{ number_format($i->amount, 2) }}</b></span>
                <span class="r pu-rcv" data-l="Received"><span class="pu-chip" data-state="{{ $ls['state'] }}">@if($ls['state'] === 'done')✓ @else{{ $lineTxt[$ls['state']] }} @endif{{ $ls['got'] + 0 }}/{{ $i->quantity + 0 }} {{ $i->unit }}</span>
                    @if($ls['closed'] > 0)<small class="pu-short">{{ $ls['closed'] + 0 }} not coming</small>@endif</span>
                <span class="pu-mline">{{ $i->quantity + 0 }} {{ $i->unit }} × @if((float) $i->rate > 0)₹{{ number_format($i->rate, 2) }}@else<em class="pu-miss">no price</em>@endif
                    <span class="pu-chip" data-state="{{ $ls['state'] }}">@if($ls['state'] === 'done')✓ @endif{{ $ls['got'] + 0 }}/{{ $i->quantity + 0 }} {{ $i->unit }}</span>
                    @if($ls['closed'] > 0)<small class="pu-short">{{ $ls['closed'] + 0 }} not coming</small>@endif</span>
                <i class="pu-bar" style="--p:{{ $ls['pct'] }}%" aria-hidden="true"></i>
            </div>
        @endforeach
        <div class="pu-tot"><span>Items ₹{{ number_format((float) $purchase->subtotal, 2) }}</span><span>Tax ₹{{ number_format((float) $purchase->tax_amount, 2) }}</span><span>Discount ₹{{ number_format((float) $purchase->discount_amount, 2) }}</span><b>Grand total ₹{{ number_format((float) $purchase->grand_total, 2) }}</b></div>
    </section>
    @if($recvMode)</details>@endif

    @if($purchase->receipts->isNotEmpty())
        <section class="pu-panel pu-receipts">
            <div class="pu-ph"><h2><i class="bi bi-box-arrow-in-down"></i> Goods receipts</h2><span>{{ $liveReceipts->count() }} {{ Str::plural('receipt', $liveReceipts->count()) }}</span></div>
            <div class="pu-rb">
            @php $undone = $purchase->receipts->filter(fn ($r) => $r->isReversed()); @endphp
            @foreach($liveReceipts->concat($undone) as $r)
                @if($r->isReversed() && $loop->index === $liveReceipts->count())
                    <details class="pu-undone"><summary><i class="bi bi-clock-history"></i><span class="--closed">Show</span><span class="--open">Hide</span> {{ $undone->count() }} undone {{ Str::plural('receipt', $undone->count()) }} <small>· history, stock was reversed</small><i class="bi bi-chevron-down pu-chev"></i></summary>
                @endif
                @php
                    $value = $r->items->sum(function ($ri) {
                        $pi = $ri->purchaseItem; $f = $pi->quantity > 0 ? $pi->base_quantity / $pi->quantity : 1;
                        return ($ri->received_base_quantity / $f) * ($ri->actual_rate ?? $pi->rate) * (1 + $pi->tax_percent / 100);
                    });
                @endphp
                <div style="padding:10px 0;border-bottom:1px solid var(--ef-border){{ $r->isReversed() ? ';opacity:.6' : '' }}" data-receipt="{{ $r->id }}">
                    <div style="display:flex;flex-wrap:wrap;gap:6px 12px;align-items:center">
                        <strong @if($r->isReversed()) style="text-decoration:line-through" @endif>{{ $r->received_at->format('d M Y, h:i A') }}</strong>
                        @if($r->isReversed())<span class="ic-chip ic-chip--bad" style="white-space:normal;overflow-wrap:anywhere;min-width:0">Undone {{ $r->reversed_at->format('d M') }} by {{ $r->reverser?->name }}: {{ $r->reversal_reason }}</span>@endif
                        <span class="ic-note" style="margin:0">received by {{ $r->receiver?->name }}</span>
                        @if($r->bill_path)
                            <a class="ic-btn ic-btn--sm" style="margin-left:auto" target="_blank" rel="noopener" href="{{ route('inventory.purchases.receipt-bill', [$purchase, $r]) }}">
                                <i class="bi {{ $r->billIsPdf() ? 'bi-file-earmark-pdf' : 'bi-image' }}"></i> View bill</a>
                        @endif
                    </div>
                    @if($r->bill_number || $r->bill_amount !== null)
                        <div class="ic-note">Bill {{ $r->bill_number ?: '—' }}@if($r->bill_amount !== null) · ₹{{ number_format($r->bill_amount, 2) }}@if(abs($r->bill_amount - $value) >= 1) <span style="color:#7D5218;font-weight:700">(goods ₹{{ number_format($value, 2) }})</span>@endif @endif</div>
                    @endif
                    <ul class="ic-note pu-rl {{ $r->items->count() > 5 ? '--many' : '' }}">
                        @foreach($r->items as $ri)
                            @php $pi = $ri->purchaseItem; @endphp
                            <li>{{ $pi->item->name }}: +{{ $ri->received_base_quantity + 0 }} {{ $pi->item->unit }}
                                @if($ri->actual_rate !== null && abs($ri->actual_rate - $pi->rate) >= 0.005) · rate ₹{{ number_format($ri->actual_rate, 2) }} (approved ₹{{ number_format($pi->rate, 2) }})@endif
                                @if($ri->rejected_base_quantity > 0) · rejected {{ $ri->rejected_base_quantity + 0 }}@endif
                                @if($ri->closed_base_quantity > 0) · {{ $ri->closed_base_quantity + 0 }} {{ $pi->item->unit }} not coming @endif
                                @if($ri->remarks) — {{ $ri->remarks }}@endif</li>
                                    @endforeach
                    </ul>
                    @if($r->notes)<div class="ic-note">{{ $r->notes }}</div>@endif
                </div>
            @if(! $r->isReversed() && $u->isAdmin())
                    <details style="margin:-4px 0 8px">
                        <summary class="ic-note" style="cursor:pointer;font-weight:700;color:var(--ef-danger);min-height:36px;display:flex;align-items:center;gap:6px"><i class="bi bi-arrow-counterclockwise"></i> Undo this receipt</summary>
                        <form method="POST" data-ic-form action="{{ route('inventory.purchases.receipts.undo', [$purchase, $r]) }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">@csrf
                            <input class="ic-input" name="reason" required minlength="3" maxlength="500" placeholder="Why? e.g. received without prices" style="flex:1 1 220px">
                            <button class="ic-btn ic-btn--danger" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Undo receipt</button>
                        </form>
                        <p class="ic-note" style="margin:6px 0 0">Takes the received quantity back out of stock and reopens the purchase so it can be received again.</p>
                    </details>
                @endif
                @if($r->isReversed() && $loop->last)</details>@endif
            @endforeach
            @if($liveReceipts->isEmpty() && $undone->isEmpty())<p class="ic-note">No goods received yet.</p>@endif
            </div>
        </section>
    @endif

    @php
        $unpriced = $purchase->items->filter(fn ($i) => (float) $i->rate <= 0 && $i->pendingBaseQuantity() > 0);
        $u = auth()->user();
        $hasActions = $u->can('update', $purchase) || $u->can('submit', $purchase) || $u->can('approve', $purchase) || $u->can('complete', $purchase) || $u->can('cancel', $purchase);
    @endphp
    @if($unpriced->isNotEmpty() && in_array($purchase->status, ['approved', 'partially_received'], true))
        <div class="ic-banner" data-unpriced><i class="bi bi-info-circle"></i>
            <span><b>Prices not entered yet</b> for {{ $unpriced->count() }} {{ Str::plural('item', $unpriced->count()) }} ({{ $unpriced->map(fn ($i) => $i->item?->name)->filter()->join(', ') }}).
            The storekeeper types the billed rate when receiving the goods — the total updates then.</span></div>
    @endif

    @php $receivedFree = $purchase->items->filter(fn ($i) => (float) $i->rate <= 0 && (float) $i->received_base_quantity > 0); @endphp
    @if($receivedFree->isNotEmpty() && $u->can('price', $purchase))
        <form method="POST" class="ic-card" id="missing-prices" data-ic-form action="{{ route('inventory.purchases.prices', $purchase) }}" style="border-left:3px solid var(--ef-gold)" data-missing-prices>
            @csrf
            <h2 style="margin:0 0 4px"><i class="bi bi-currency-rupee"></i> Enter missing prices</h2>
            <p class="ic-note" style="margin:0 0 10px">These items were received without a price, so the purchase total is ₹0. Type the rate from the bill (per unit, before tax).</p>
            @error('rates')<div class="ic-err">{{ $message }}</div>@enderror
            <div style="display:grid;gap:8px">
                @foreach($receivedFree as $i)
                    <label style="display:grid;grid-template-columns:minmax(0,1fr) 140px;gap:10px;align-items:center;font-weight:650">
                        <span>{{ $i->item?->name }}<small class="ic-note" style="display:block;font-weight:500">{{ $i->quantity + 0 }} {{ $i->unit }} received · rate per {{ $i->unit }}</small></span>
                        <input class="ic-input" type="number" step="0.01" min="0.01" inputmode="decimal" name="rates[{{ $i->id }}]" required value="{{ old('rates.'.$i->id) }}" placeholder="₹">
                    </label>
                    @error('rates.'.$i->id)<div class="ic-err">{{ $message }}</div>@enderror
                @endforeach
            </div>
            <button class="ic-btn ic-btn--gold" style="margin-top:10px"><i class="bi bi-save"></i> Save prices</button>
        </form>
    @endif


    </div>{{-- /pu-main --}}
    <aside class="pu-side">
@php $hasActions = $u->can('update', $purchase) || $u->can('submit', $purchase) || $u->can('approve', $purchase) || $u->can('complete', $purchase) || $u->can('cancel', $purchase); @endphp
    @if($hasActions)
    <section class="pu-panel pu-acts"><div class="pu-ph"><h2><i class="bi bi-lightning-charge"></i> Actions</h2></div><div class="pu-acts-b">
        @can('update', $purchase)
            <a class="ic-btn" href="{{ route('inventory.purchases.edit', $purchase) }}"><i class="bi bi-pencil"></i> Edit</a>
        @endcan
        @can('submit', $purchase)
            <form method="POST" data-ic-form id="act-submit" action="{{ route('inventory.purchases.submit', $purchase) }}">@csrf
                <button class="ic-btn ic-btn--gold" type="submit"><i class="bi bi-send"></i> Submit for approval</button></form>
        @endcan
        @can('approve', $purchase)
            <form method="POST" data-ic-form id="act-approve" action="{{ route('inventory.purchases.approve', $purchase) }}">@csrf
                <button class="ic-btn ic-btn--gold" type="submit"><i class="bi bi-check2-circle"></i> Approve</button></form>
            <form method="POST" data-ic-form action="{{ route('inventory.purchases.reject', $purchase) }}" style="display:flex;gap:8px;flex-wrap:wrap;flex:1;min-width:260px">@csrf
                <input class="ic-input" name="reason" placeholder="Reason for rejecting" required minlength="3" maxlength="500" style="flex:1">
                <button class="ic-btn ic-btn--danger" type="submit">Reject</button></form>
        @endcan
        @can('complete', $purchase)
            <form method="POST" data-ic-form id="act-close" action="{{ route('inventory.purchases.complete', $purchase) }}">@csrf
                <button class="ic-btn" type="submit"><i class="bi bi-flag"></i> Close purchase</button></form>
        @endcan
        @can('cancel', $purchase)
            <form method="POST" data-ic-form action="{{ route('inventory.purchases.cancel', $purchase) }}">@csrf
                <button class="ic-btn ic-btn--danger" type="submit"><i class="bi bi-x-circle"></i> Cancel purchase</button></form>
        @endcan
    </div></section>
    @endif
    {{-- key facts --}}
    <div class="pu-k">
        <div><small>Total</small><strong>₹{{ number_format((float) $purchase->grand_total, 2) }}</strong><span>items ₹{{ number_format((float) $purchase->subtotal, 0) }}@if((float) $purchase->tax_amount) · tax ₹{{ number_format((float) $purchase->tax_amount, 0) }}@endif @if((float) $purchase->discount_amount) · −₹{{ number_format((float) $purchase->discount_amount, 0) }}@endif</span></div>
        <div data-k="{{ $due > 0 ? 'due' : ((float) $purchase->grand_total > 0 ? 'paid' : 'none') }}"><small>Payment</small><strong>{{ $due > 0 ? '₹'.number_format($due, 0).' due' : ((float) $purchase->grand_total > 0 ? 'Paid' : 'Not billed') }}</strong><span>{{ \App\Models\Purchase::PAYMENT_MODES[$purchase->payment_mode] ?? 'mode not set' }} · paid ₹{{ number_format((float) $purchase->amount_paid, 0) }}</span></div>
        <div data-k="{{ $nDue ? 'due' : 'ok' }}"><small>Received</small><strong>{{ $nDone }} / {{ $items->count() }} items</strong><span>{{ $nDue ? $nDue.' still due' : 'all in' }}</span></div>
        <div data-k="{{ $hasBill ? 'ok' : 'miss' }}"><small>Bill</small><strong>{{ $hasBill ? 'Attached' : 'Not attached' }}</strong><span>{{ $purchase->invoice_number ? 'No. '.$purchase->invoice_number : ($liveReceipts->pluck('bill_number')->filter()->first() ? 'No. '.$liveReceipts->pluck('bill_number')->filter()->first() : 'no bill number') }}</span></div>
    </div>
    {{-- Send the order to the shop: PDF (share sheet → WhatsApp etc.), WhatsApp text, download --}}
    @if(! in_array($purchase->status, ['cancelled', 'rejected'], true))
        @php
            $waPhone = preg_replace('/\D+/', '', (string) $purchase->vendor?->phone);
            if (strlen($waPhone) === 10) { $waPhone = '91'.$waPhone; }
            $waText = "Order {$purchase->reference()} – Akshathay Catering\nDate: {$purchase->purchase_date->format('d M Y')}\n\n"
                .$purchase->items->sortBy('sort_order')->values()->map(fn ($i, $k) => ($k + 1).'. '.($i->item?->name ?? $i->description).($i->item?->name_ta ? ' ('.$i->item->name_ta.')' : '').' – '.rtrim(rtrim(number_format((float) $i->quantity, 3, '.', ''), '0'), '.').' '.$i->unit)->join("\n")
                ."\n\nPlease send the bill with rates. Thank you.";
        @endphp
        <section class="pu-send {{ in_array($st, ['received', 'completed'], true) ? '--past' : '' }}" data-send data-pdf="{{ route('inventory.purchases.order-pdf', $purchase) }}" data-name="Order-{{ $purchase->reference() }}.pdf">
            <div class="pu-send-t"><i class="bi bi-send-check"></i><div><b>Send this order to the shop</b><small>English + Tamil list</small></div></div>
            <div class="pu-send-a">
                <button type="button" class="ic-btn ic-btn--dark" data-share><i class="bi bi-share"></i> Share PDF</button>
                <a class="ic-btn pu-wa" target="_blank" rel="noopener" href="https://wa.me/{{ $waPhone }}?text={{ rawurlencode($waText) }}"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                <a class="ic-btn" data-dl href="{{ route('inventory.purchases.order-pdf', [$purchase, 'download' => 1]) }}"><i class="bi bi-download"></i> PDF</a>
                <a class="ic-btn" data-view target="_blank" href="{{ route('inventory.purchases.order-pdf', $purchase) }}"><i class="bi bi-eye"></i> View</a>
                <label class="pu-send-r"><input type="checkbox" data-rates> Show our expected rates</label>
            </div>
            <small class="pu-send-msg" data-send-msg hidden></small>
        </section>
    @endif
    @if($purchase->rejection_reason)<div class="ic-err">Rejected by {{ $purchase->rejecter?->name }}: {{ $purchase->rejection_reason }}</div>@endif
    @if($purchase->bill)
        <p class="ic-note" style="margin:0"><i class="bi bi-file-earmark-text"></i> Supported by uploaded bill
            @if($u->isAdmin())<a href="{{ route('admin.inventory.bills.show', $purchase->bill) }}">{{ $purchase->bill->original_filename }}</a>@else{{ $purchase->bill->original_filename }}@endif</p>
    @endif
    @if($purchase->notes)<p class="ic-note" style="margin:0"><i class="bi bi-sticky"></i> {{ $purchase->notes }}</p>@endif

    </aside>
    </div>{{-- /pu-grid --}}
</div>
@push('scripts')
<script>
(() => {
    const box = document.querySelector('[data-send]'); if (!box) return;
    const rates = box.querySelector('[data-rates]'), msg = box.querySelector('[data-send-msg]');
    const url = extra => { const u = new URL(box.dataset.pdf, location.href); if (rates.checked) u.searchParams.set('rates', 1); Object.entries(extra || {}).forEach(([k, v]) => u.searchParams.set(k, v)); return u.toString(); };
    const sync = () => { box.querySelector('[data-dl]').href = url({download: 1}); box.querySelector('[data-view]').href = url(); };
    rates.addEventListener('change', sync); sync();
    box.querySelector('[data-share]').addEventListener('click', async () => {
        const btn = box.querySelector('[data-share]'); btn.disabled = true; msg.hidden = false; msg.textContent = 'Preparing PDF…';
        try {
            const r = await fetch(url()); if (!r.ok) throw new Error('PDF failed');
            const file = new File([await r.blob()], box.dataset.name, {type: 'application/pdf'});
            if (navigator.canShare && navigator.canShare({files: [file]})) {
                await navigator.share({files: [file], title: box.dataset.name, text: 'Purchase order ' + box.dataset.name.replace(/^Order-|\.pdf$/g, '')});
                msg.textContent = 'Shared.';
            } else {   // desktop browsers without file sharing: download it, then attach in WhatsApp Web / email
                const a = document.createElement('a'); a.href = URL.createObjectURL(file); a.download = box.dataset.name; a.click();
                msg.textContent = 'Downloaded — attach it in WhatsApp Web or email. On a phone, Share opens WhatsApp directly.';
            }
        } catch (e) { if (e.name !== 'AbortError') msg.textContent = 'Could not prepare the PDF — use the PDF button.'; else msg.hidden = true; }
        btn.disabled = false;
    });
})();
</script>
@endpush
</x-admin-layout>
