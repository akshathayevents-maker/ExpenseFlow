<x-admin-layout title="Reports">
@php
    $rs = fn ($v) => abs($v) >= 100000 ? '₹'.number_format($v / 100000, 2).'L' : '₹'.number_format($v, 0);
    $lc = fn ($k) => route('inventory.reports.show', $k);
    // the report library, grouped by the question it answers
    $groups = [
        ['Overview', 'bi-speedometer2', 'var(--ef-ink)', [
            ['Business insights', 'Money in & out, cost per plate, wastage, unpaid bookings, 12-month trend', route('admin.analytics.index'), 'bi-graph-up-arrow', null],
            ['Inventory analytics', 'Most used and most wasted items over time', route('admin.analytics.inventory'), 'bi-pie-chart', null],
        ]],
        ['Hall & events', 'bi-stars', 'var(--ef-info)', [
            ['Hall reports', 'Bookings, revenue, payments and occupancy', route('hall.reports.index'), 'bi-building', null],
            ['Hall order profitability', 'Food cost against each hall order', $lc('hall-consumption'), 'bi-cash-stack', null],
            ['Food cost per guest', 'Material cost divided by guests served', $lc('cost-per-guest'), 'bi-person-badge', null],
        ]],
        ['Kitchen & meals', 'bi-egg-fried', 'var(--ef-teal)', [
            ['Meal register reports', 'Daily corporate meals by client and meal', route('meal-register.reports.index'), 'bi-journal-check', null],
            ['Meal-wise consumption', 'What each meal used from the store', $lc('meal-consumption'), 'bi-basket', null],
            ['Requested vs used', 'Where the kitchen asks for more than it uses', $lc('expected-vs-actual'), 'bi-arrow-left-right', null],
            ['Wastage', 'Wasted quantities, value and reasons', $lc('wastage'), 'bi-trash3', $month['waste_total'] > 0 ? $rs($month['waste_total']).' this month' : null],
            ['Usage not recorded', 'Materials handed over without a usage report', $lc('reconciliation'), 'bi-journal-x', null],
        ]],
        ['Store & purchases', 'bi-bag-check', 'var(--ef-gold)', [
            ['Daily purchases', 'Every purchase, day by day', $lc('daily-purchases'), 'bi-calendar-day', null],
            ['Monthly purchases', 'Purchase totals month by month', $lc('monthly-purchases'), 'bi-calendar3', null],
            ['Supplier-wise purchases', 'How much goes to each supplier', $lc('supplier-purchases'), 'bi-shop', null],
            ['Price history', 'How an item\'s purchase price has moved', $lc('price-history'), 'bi-graph-up', null],
            ['Stock movements', 'Every stock in and out, with who did it', $lc('movements'), 'bi-arrow-down-up', null],
            ['Material issues', 'What the store handed to the kitchen', $lc('material-issues'), 'bi-box-arrow-up', null],
            ['Adjustments & corrections', 'Manual stock changes to watch', $lc('adjustments'), 'bi-sliders', null],
            ['Employee-wise requests', 'Material requests by person', $lc('employee-requests'), 'bi-people', null],
        ]],
        ['Expenses & wallets', 'bi-wallet2', 'var(--ef-emerald)', [
            ['Reimbursements', 'Who is waiting to be paid back', route('admin.reports.reimbursement'), 'bi-arrow-return-left', $summary['pending_reimbursements'] > 0 ? $rs($summary['pending_reimbursements']).' pending' : null],
            ['Wallet ledger', 'Every wallet credit and debit', route('admin.reports.ledger'), 'bi-journal-text', null],
            ['Expenses by employee', 'Who spends how much', route('admin.reports.employee'), 'bi-person-lines-fill', null],
            ['Expenses by category', 'What the money is spent on', route('admin.reports.category'), 'bi-tags', null],
            ['Expenses by vendor', 'Spend grouped by supplier', route('admin.reports.vendor'), 'bi-shop-window', null],
            ['Daily expenses', 'Day-wise expense totals', route('admin.reports.daily'), 'bi-calendar-day', null],
            ['Monthly expenses', 'Month-over-month expense trend', route('admin.reports.monthly'), 'bi-calendar-range', null],
        ]],
    ];
    $todo = array_values(array_filter([
        $position['receivable_past'] > 0 ? ['bad', 'bi-cash-coin', $rs($position['receivable_past']).' unpaid from past events', route('admin.analytics.index'), 'See who owes'] : null,
        $summary['pending_approvals'] > 0 ? ['warn', 'bi-hourglass-split', $summary['pending_approvals'].' expense '.Str::plural('request', $summary['pending_approvals']).' waiting for approval', route('admin.reports.employee'), 'Review'] : null,
        $summary['pending_reimbursements'] > 0 ? ['warn', 'bi-arrow-return-left', $rs($summary['pending_reimbursements']).' to reimburse to staff', route('admin.reports.reimbursement'), 'Open'] : null,
        ($month['waste_pct'] ?? 0) > 5 ? ['warn', 'bi-trash3', number_format($month['waste_pct'], 1).'% of issued food wasted this month', $lc('wastage'), 'See items'] : null,
    ]));
@endphp
@push('styles')
<style>
/* Reports centre — this month at a glance, things to act on, every report grouped by area with search. --ef tokens only. */
.rc{display:flex;flex-direction:column;gap:14px}
.rc-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 38%,var(--ef-ink)))}
.rc-hero h1{margin:0;font-size:1.4rem;font-weight:800;color:#fff}
.rc-hero p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.72)}
.rc-search{position:relative;margin-left:auto;flex:0 1 360px;min-width:220px}
.rc-search .bi{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:rgba(255,255,255,.6)}
.rc-search input{width:100%;min-height:44px;padding:8px 14px 8px 38px;border-radius:12px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;font-size:16px}
.rc-search input::placeholder{color:rgba(255,255,255,.55)}
@media (max-width:767.98px){.rc-hero{padding:14px}.rc-search{margin-left:0;flex-basis:100%}}
.rc-sec{display:flex;align-items:baseline;gap:10px;margin:4px 0 -4px;font-size:.78rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.rc-sec small{font-weight:600;letter-spacing:0;text-transform:none}
.rc-sec a{margin-left:auto;font-size:.78rem;font-weight:800;letter-spacing:0;text-transform:none;color:var(--ef-gold);text-decoration:none}
.rc-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.rc-k{background:var(--ef-surface);padding:13px 15px;display:flex;flex-direction:column;gap:2px;min-width:0}
.rc-k small{display:flex;gap:6px;align-items:center;font-size:.68rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rc-k small .bi{color:var(--ef-gold)}
.rc-k strong{font-size:1.35rem;font-weight:800;line-height:1.15;font-variant-numeric:tabular-nums}
.rc-k span{font-size:.74rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rc-k.--bad strong{color:var(--ef-danger)}
@media (max-width:1199.98px){.rc-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:639.98px){.rc-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.rc-k strong{font-size:1.15rem}}
.rc-todo{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px}
.rc-t{display:flex;align-items:center;gap:11px;padding:12px 14px;border-radius:13px;border:1px solid var(--ef-border);border-left:4px solid var(--t);background:color-mix(in srgb,var(--t) 6%,var(--ef-surface));text-decoration:none;color:var(--ef-ink)}
.rc-t[data-t=bad]{--t:var(--ef-danger)}.rc-t[data-t=warn]{--t:color-mix(in srgb,var(--ef-amber) 85%,#000)}
.rc-t>.bi{font-size:1.2rem;color:var(--t)}
.rc-t b{flex:1;font-size:.88rem}
.rc-t em{font-style:normal;font-size:.78rem;font-weight:800;color:var(--t);white-space:nowrap}
.rc-t:hover{color:var(--ef-ink);border-color:var(--t)}
.rc-ok{display:flex;gap:10px;align-items:center;padding:12px 14px;border-radius:13px;border:1px solid var(--ef-border);background:color-mix(in srgb,var(--ef-emerald) 5%,var(--ef-surface));font-size:.86rem;color:var(--ef-muted)}
.rc-ok .bi{font-size:1.2rem;color:var(--ef-emerald)}
.rc-groups{columns:2;column-gap:14px}
.rc-groups .rc-g{break-inside:avoid;margin-bottom:14px;display:block}
.rc-groups .rc-g[hidden]{display:none}
@media (max-width:991.98px){.rc-groups{columns:1}}
.rc-g{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;border-top:3px solid var(--acc)}
.rc-g[hidden]{display:none}
.rc-gh{display:flex;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid var(--ef-border);background:color-mix(in srgb,var(--acc) 5%,var(--ef-surface))}
.rc-gh .rc-gi{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--acc) 14%,transparent);color:var(--acc)}
.rc-gh h2{margin:0;font-size:.95rem;font-weight:800}
.rc-gh small{margin-left:auto;font-size:.74rem;color:var(--ef-muted)}
.rc-r{display:grid;grid-template-columns:30px minmax(0,1fr) auto 16px;gap:10px;align-items:center;padding:10px 16px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.rc-r:first-of-type{border-top:0}
.rc-r[hidden]{display:none}
.rc-r:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.rc-r>.bi:first-child{font-size:1.05rem;color:var(--acc);text-align:center}
.rc-r b{display:block;font-size:.88rem;font-weight:750}
.rc-r small{display:block;font-size:.76rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rc-r em{font-style:normal;font-size:.72rem;font-weight:800;padding:2px 8px;border-radius:999px;background:color-mix(in srgb,var(--ef-amber) 14%,transparent);color:color-mix(in srgb,var(--ef-amber) 65%,#000);white-space:nowrap}
.rc-r>.bi:last-child{color:var(--ef-faint);font-size:.8rem}
.rc-none{padding:30px;text-align:center;color:var(--ef-muted)}
</style>
@endpush

<div class="rc">
    <section class="rc-hero">
        <div style="flex:1 1 260px;min-width:0">
            <h1>Reports</h1>
            <p>Every report in one place — hall, kitchen, store and expenses.</p>
        </div>
        <label class="rc-search"><i class="bi bi-search"></i><input type="search" placeholder="Find a report — e.g. wastage, supplier, wallet" data-rc-q aria-label="Find a report" autocomplete="off"></label>
    </section>

    <div class="rc-sec">{{ $p['label'] }} <small>at a glance</small><a href="{{ route('admin.analytics.index') }}">Full insights →</a></div>
    <section class="rc-kpis" aria-label="This month">
        <div class="rc-k"><small><i class="bi bi-calendar-event"></i>Bookings value</small><strong>{{ $rs($month['revenue']) }}</strong><span>{{ $month['events'] }} {{ Str::plural('event', $month['events']) }}</span></div>
        <div class="rc-k"><small><i class="bi bi-cash-coin"></i>Collected</small><strong>{{ $rs($month['collected']) }}</strong><span>payments received</span></div>
        <div class="rc-k"><small><i class="bi bi-bag"></i>Spent</small><strong>{{ $rs($month['spend']) }}</strong><span>purchases {{ $rs($month['purchases']) }} · expenses {{ $rs($month['expenses']) }}</span></div>
        <div class="rc-k"><small><i class="bi bi-people"></i>Plates served</small><strong>{{ number_format($month['plates']) }}</strong><span>hall + daily meals</span></div>
        <div class="rc-k {{ ($month['waste_pct'] ?? 0) > 5 ? '--bad' : '' }}"><small><i class="bi bi-trash3"></i>Wastage</small><strong>{{ $rs($month['waste_total']) }}</strong><span>{{ $month['waste_pct'] !== null ? number_format($month['waste_pct'], 1).'% of issued' : 'nothing issued' }}</span></div>
        <div class="rc-k"><small><i class="bi bi-wallet2"></i>Staff wallets</small><strong>{{ $rs($summary['total_wallet_balance']) }}</strong><span>balance across employees</span></div>
    </section>

    <div class="rc-sec">Needs attention</div>
    @if($todo)
        <section class="rc-todo">
            @foreach($todo as [$t, $i, $text, $url, $cta])<a class="rc-t" data-t="{{ $t }}" href="{{ $url }}"><i class="bi {{ $i }}"></i><b>{{ $text }}</b><em>{{ $cta }} →</em></a>@endforeach
        </section>
    @else
        <div class="rc-ok"><i class="bi bi-check2-circle"></i> Nothing pending — no unpaid past events, approvals or reimbursements waiting.</div>
    @endif

    <div class="rc-sec">All reports <small>grouped by area</small></div>
    <div class="rc-groups" data-rc-groups>
        @foreach($groups as [$gTitle, $gIcon, $acc, $rows])
            <section class="rc-g" style="--acc:{{ $acc }}" data-rc-g>
                <div class="rc-gh"><span class="rc-gi"><i class="bi {{ $gIcon }}"></i></span><h2>{{ $gTitle }}</h2><small>{{ count($rows) }} {{ Str::plural('report', count($rows)) }}</small></div>
                @foreach($rows as [$title, $sub, $url, $icon, $badge])
                    <a class="rc-r" href="{{ $url }}" data-rc-s="{{ mb_strtolower($title.' '.$sub.' '.$gTitle) }}"><i class="bi {{ $icon }}"></i><span style="min-width:0"><b>{{ $title }}</b><small>{{ $sub }}</small></span>@if($badge)<em>{{ $badge }}</em>@else<span></span>@endif<i class="bi bi-chevron-right"></i></a>
                @endforeach
            </section>
        @endforeach
    </div>
    <div class="rc-none" data-rc-none hidden><i class="bi bi-search"></i> No report matches. Try “purchase”, “meal” or “wallet”.</div>
</div>

@push('scripts')
<script>
(() => {
    const q = document.querySelector('[data-rc-q]'), none = document.querySelector('[data-rc-none]');
    q?.addEventListener('input', () => {
        const t = q.value.trim().toLowerCase(); let any = 0;
        document.querySelectorAll('[data-rc-g]').forEach(g => {
            let n = 0; g.querySelectorAll('[data-rc-s]').forEach(r => { const v = !t || r.dataset.rcS.includes(t); r.hidden = !v; if (v) n++; });
            g.hidden = !n; any += n;
        });
        none.hidden = any > 0;
    });
})();
</script>
@endpush
</x-admin-layout>
