<x-admin-layout title="Business insights">
@php
    $rs = fn ($v) => abs($v) >= 100000 ? '₹'.number_format($v / 100000, 2).'L' : '₹'.number_format($v, 0);
    $rsx = fn ($v) => '₹'.number_format($v, 0);
    $n = fn ($v) => number_format($v, 0);
    // % change vs previous period: [text, direction(up/down/flat), good?]
    $delta = function ($cur, $old, bool $upIsGood = true) {
        if ($old == 0 && $cur == 0) return null;
        if ($old == 0) return null;   // nothing to compare with
        $pct = ($cur - $old) / abs($old) * 100;
        if (abs($pct) < 1) return ['±0%', 'flat', true];
        return [($pct > 0 ? '+' : '−').number_format(abs($pct), 0).'%', $pct > 0 ? 'up' : 'down', ($pct > 0) === $upIsGood];
    };
    $collectRate = $now['revenue'] > 0 ? $now['collected'] / $now['revenue'] * 100 : null;
    // three plain-language findings, most important first
    $find = [];
    if ($position['receivable_past'] > 0) $find[] = ['bad', 'bi-cash-coin', $rs($position['receivable_past']).' is unpaid for events that already happened', 'Follow up the top balances below.'];
    if ($now['waste_pct'] !== null && $now['waste_pct'] > 5) $find[] = ['warn', 'bi-trash3', number_format($now['waste_pct'], 1).'% of issued food was wasted or unexplained', 'Target is under 5%. See the items driving it below.'];
    $dr = $delta($now['revenue'], $prev['revenue']);
    if ($dr && $dr[1] !== 'flat') $find[] = [$dr[2] ? 'ok' : 'warn', $dr[1] === 'up' ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow', 'Bookings worth '.$rs($now['revenue']).' — '.$dr[0].' vs the previous period', $now['events'].' '.Str::plural('event', $now['events']).', '.$n($now['guests']).' guests.'];
    if ($now['cost_per_plate'] !== null) $find[] = ['info', 'bi-egg-fried', 'Material cost ≈ ₹'.number_format($now['cost_per_plate'], 2).' per plate', $n($now['plates']).' plates served (hall '.$n($now['hall_plates']).' · meals '.$n($now['meal_plates']).').'];
    if (! $find) $find[] = ['info', 'bi-info-circle', 'Not enough activity in this period yet', 'Pick a longer period above.'];
    $find = array_slice($find, 0, 3);
    $maxBar = max(1, $trend->max('revenue'), $trend->max('spend'));
    $maxPl = max(1, $trend->max('plates'));
    $periods = ['month' => 'This month', 'last_month' => 'Last month', 'quarter' => '90 days', 'year' => 'This year'];
@endphp
@push('styles')
<style>
/* Business insights — period → findings → money → operations → trend → where money comes from / goes / leaks. --ef tokens only. */
.bi2{display:flex;flex-direction:column;gap:14px;--c-rev:#2F6FED;--c-spend:var(--ef-gold)}
.bi2-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 38%,var(--ef-ink)))}
.bi2-hero h1{margin:0;font-size:1.4rem;font-weight:800;color:#fff}
.bi2-hero p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.72)}
.bi2-per{margin-left:auto;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.bi2-per a{padding:7px 13px;border-radius:999px;font-size:.8rem;font-weight:750;text-decoration:none;color:rgba(255,255,255,.85);border:1px solid rgba(255,255,255,.2)}
.bi2-per a.--on{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.bi2-per form{display:flex;gap:4px;align-items:center}
.bi2-per input{min-height:34px;border-radius:9px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#fff;padding:2px 8px;font-size:.8rem;color-scheme:dark}
.bi2-per button{min-height:34px;padding:0 12px;border-radius:9px;border:0;background:rgba(255,255,255,.16);color:#fff;font-weight:750;font-size:.8rem}
@media (max-width:767.98px){.bi2-hero{padding:14px}.bi2-per{margin-left:0}}
.bi2-find{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.bi2-f{display:flex;gap:11px;padding:13px 14px;border-radius:14px;border:1px solid var(--ef-border);border-left:4px solid var(--t);background:color-mix(in srgb,var(--t) 6%,var(--ef-surface))}
.bi2-f[data-t=bad]{--t:var(--ef-danger)}.bi2-f[data-t=warn]{--t:color-mix(in srgb,var(--ef-amber) 85%,#000)}.bi2-f[data-t=ok]{--t:var(--ef-emerald)}.bi2-f[data-t=info]{--t:var(--ef-info)}
.bi2-f>.bi{font-size:1.25rem;color:var(--t)}
.bi2-f b{display:block;font-size:.9rem;line-height:1.3}
.bi2-f span{display:block;font-size:.78rem;color:var(--ef-muted);margin-top:2px}
@media (max-width:991.98px){.bi2-find{grid-template-columns:1fr}}
.bi2-sec{display:flex;align-items:baseline;gap:10px;margin:6px 0 -4px;font-size:.78rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.bi2-sec small{font-weight:600;letter-spacing:0;text-transform:none}
.bi2-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.bi2-k{background:var(--ef-surface);padding:14px 16px;display:flex;flex-direction:column;gap:3px;min-width:0}
.bi2-k small{display:flex;gap:6px;align-items:center;font-size:.7rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.bi2-k small .bi{color:var(--ef-gold)}
.bi2-k strong{font-size:1.55rem;font-weight:800;line-height:1.15;font-variant-numeric:tabular-nums;color:var(--ef-ink)}
.bi2-k span{font-size:.76rem;color:var(--ef-muted)}
.bi2-d{display:inline-flex;align-items:center;gap:3px;font-size:.74rem;font-weight:800;padding:1px 7px;border-radius:999px;margin-left:6px;vertical-align:3px}
.bi2-d.--good{background:color-mix(in srgb,var(--ef-emerald) 12%,transparent);color:var(--ef-emerald-dk)}
.bi2-d.--bad{background:color-mix(in srgb,var(--ef-danger) 11%,transparent);color:var(--ef-danger)}
.bi2-d.--flat{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.bi2-k.--neg strong{color:var(--ef-danger)}
.bi2-k.--pos strong{color:var(--ef-emerald-dk)}
@media (max-width:899.98px){.bi2-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.bi2-k strong{font-size:1.25rem}}
.bi2-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:14px}
.bi2-grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
@media (max-width:1199.98px){.bi2-grid,.bi2-grid3{grid-template-columns:1fr}}
.bi2-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);min-width:0;overflow:hidden}
.bi2-ch{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px;padding:12px 16px;border-bottom:1px solid var(--ef-border)}
.bi2-ch h2{margin:0;font-size:.95rem;font-weight:800;display:flex;gap:8px;align-items:center}
.bi2-ch h2 .bi{color:var(--ef-gold)}
.bi2-ch small{font-size:.76rem;color:var(--ef-muted)}
.bi2-leg{margin-left:auto;display:flex;gap:12px;font-size:.76rem;color:var(--ef-ink-2)}
.bi2-leg i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.bi2-chart{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:6px;align-items:end;height:220px;padding:16px 16px 0;background:linear-gradient(to top,var(--ef-border) 1px,transparent 1px) 0 0/100% 25%}
.bi2-mo{position:relative;display:flex;gap:2px;align-items:flex-end;justify-content:center;height:100%;cursor:default}
.bi2-mo i{display:block;width:min(14px,42%);border-radius:4px 4px 0 0;min-height:0}
.bi2-mo .--r{background:var(--c-rev)}.bi2-mo .--s{background:var(--c-spend)}
.bi2-mo:hover{background:color-mix(in srgb,var(--ef-ink) 4%,transparent);border-radius:6px}
.bi2-tip{display:none;position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);z-index:5;min-width:150px;padding:8px 10px;border-radius:9px;background:var(--ef-ink);color:#fff;font-size:.74rem;line-height:1.5;box-shadow:0 6px 18px rgba(0,0,0,.2);white-space:nowrap}
.bi2-mo:hover .bi2-tip,.bi2-mo:focus .bi2-tip{display:block}
.bi2-tip b{color:var(--ef-gold-hi)}
.bi2-x{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:6px;padding:6px 16px 12px;font-size:.7rem;color:var(--ef-muted);text-align:center}
.bi2-x .--cur{color:var(--ef-ink);font-weight:800}
.bi2-pl{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:6px;align-items:end;height:90px;padding:12px 16px 0}
.bi2-pl i{display:block;border-radius:4px 4px 0 0;background:var(--ef-teal);min-height:2px;position:relative}
.bi2-pl i:hover::after{content:attr(data-v);position:absolute;bottom:calc(100% + 4px);left:50%;transform:translateX(-50%);padding:3px 7px;border-radius:7px;background:var(--ef-ink);color:#fff;font-size:.7rem;white-space:nowrap;font-style:normal}
.bi2-list{display:flex;flex-direction:column}
.bi2-li{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;padding:9px 16px;border-top:1px solid var(--ef-border);font-size:.85rem;text-decoration:none;color:var(--ef-ink)}
.bi2-li:first-child{border-top:0}
a.bi2-li:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.bi2-li b{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:700}
.bi2-li em{font-style:normal;font-weight:800;font-variant-numeric:tabular-nums;text-align:right}
.bi2-li small{grid-column:1/-1;font-size:.72rem;color:var(--ef-muted)}
.bi2-li .bi2-bar{grid-column:1/-1;height:5px;border-radius:3px;background:var(--ef-bg-subtle);overflow:hidden}
.bi2-li .bi2-bar i{display:block;height:100%;width:var(--w);background:var(--bc,var(--ef-gold))}
.bi2-empty{padding:24px 16px;text-align:center;font-size:.84rem;color:var(--ef-muted)}
.bi2-pos{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;background:var(--ef-border)}
.bi2-pos div{background:var(--ef-surface);padding:12px 16px;display:flex;flex-direction:column;gap:2px}
.bi2-pos small{font-size:.7rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.bi2-pos strong{font-size:1.2rem;font-weight:800;font-variant-numeric:tabular-nums}
.bi2-pos span{font-size:.74rem;color:var(--ef-muted)}
.bi2-pos .--bad strong{color:var(--ef-danger)}
.bi2-note{font-size:.76rem;color:var(--ef-muted);padding:10px 16px;border-top:1px solid var(--ef-border)}
details.bi2-tbl summary{cursor:pointer;padding:10px 16px;font-size:.8rem;font-weight:750;color:var(--ef-muted);border-top:1px solid var(--ef-border)}
details.bi2-tbl table{width:100%;font-size:.8rem;border-collapse:collapse}
details.bi2-tbl th,details.bi2-tbl td{padding:6px 16px;border-top:1px solid var(--ef-border);text-align:right}
details.bi2-tbl th:first-child,details.bi2-tbl td:first-child{text-align:left}
</style>
@endpush

<div class="bi2">
    <section class="bi2-hero">
        <div style="flex:1 1 260px;min-width:0">
            <h1>Business insights</h1>
            <p>{{ $p['label'] }} · compared with {{ $prevLabel }}</p>
        </div>
        <nav class="bi2-per" aria-label="Period">
            @foreach($periods as $k => $l)<a href="{{ route('admin.analytics.index', ['period' => $k]) }}" class="{{ $p['key'] === $k ? '--on' : '' }}">{{ $l }}</a>@endforeach
            <form method="GET" action="{{ route('admin.analytics.index') }}"><input type="hidden" name="period" value="custom">
                <input type="date" name="from" value="{{ $p['from']->toDateString() }}" aria-label="From"><input type="date" name="to" value="{{ $p['to']->toDateString() }}" aria-label="To"><button>Go</button></form>
        </nav>
    </section>

    {{-- 1. What matters --}}
    <section class="bi2-find" aria-label="Key findings">
        @foreach($find as [$t, $i, $head, $sub])<div class="bi2-f" data-t="{{ $t }}"><i class="bi {{ $i }}"></i><div><b>{{ $head }}</b><span>{{ $sub }}</span></div></div>@endforeach
    </section>

    {{-- 2. Money --}}
    <div class="bi2-sec">Money <small>bookings by event date · payments & spend by the date they happened</small></div>
    <section class="bi2-kpis" aria-label="Money">
        @php $d1 = $delta($now['revenue'], $prev['revenue']); $d2 = $delta($now['collected'], $prev['collected']); $d3 = $delta($now['spend'], $prev['spend'], false); @endphp
        <div class="bi2-k"><small><i class="bi bi-calendar-event"></i>Bookings value</small><strong>{{ $rs($now['revenue']) }}@if($d1)<span class="bi2-d --{{ $d1[1] === 'flat' ? 'flat' : ($d1[2] ? 'good' : 'bad') }}">{{ $d1[0] }}</span>@endif</strong><span>{{ $now['events'] }} {{ Str::plural('event', $now['events']) }} · avg {{ $rs($now['avg_event']) }}</span></div>
        <div class="bi2-k"><small><i class="bi bi-cash-coin"></i>Collected</small><strong>{{ $rs($now['collected']) }}@if($d2)<span class="bi2-d --{{ $d2[1] === 'flat' ? 'flat' : ($d2[2] ? 'good' : 'bad') }}">{{ $d2[0] }}</span>@endif</strong><span>{{ $collectRate !== null ? number_format($collectRate, 0).'% of bookings value' : 'payments received' }}</span></div>
        <div class="bi2-k"><small><i class="bi bi-bag"></i>Spent</small><strong>{{ $rs($now['spend']) }}@if($d3)<span class="bi2-d --{{ $d3[1] === 'flat' ? 'flat' : ($d3[2] ? 'good' : 'bad') }}">{{ $d3[0] }}</span>@endif</strong><span>purchases {{ $rs($now['purchases']) }} · expenses {{ $rs($now['expenses']) }}</span></div>
        <div class="bi2-k {{ $now['net'] < 0 ? '--neg' : '--pos' }}"><small><i class="bi bi-arrow-left-right"></i>Cash in − out</small><strong>{{ $now['net'] < 0 ? '−' : '' }}{{ $rs(abs($now['net'])) }}</strong><span>collected minus spent (excl. salaries)</span></div>
    </section>

    {{-- 3. Kitchen --}}
    <div class="bi2-sec">Kitchen <small>plates = hall guests + meal-register counts</small></div>
    <section class="bi2-kpis" aria-label="Kitchen">
        @php $d4 = $delta($now['plates'], $prev['plates']); $d5 = $now['cost_per_plate'] !== null && $prev['cost_per_plate'] ? $delta($now['cost_per_plate'], $prev['cost_per_plate'], false) : null; $d6 = $delta($now['waste_total'], $prev['waste_total'], false); @endphp
        <div class="bi2-k"><small><i class="bi bi-people"></i>Plates served</small><strong>{{ $n($now['plates']) }}@if($d4)<span class="bi2-d --{{ $d4[1] === 'flat' ? 'flat' : ($d4[2] ? 'good' : 'bad') }}">{{ $d4[0] }}</span>@endif</strong><span>hall {{ $n($now['hall_plates']) }} · daily meals {{ $n($now['meal_plates']) }}</span></div>
        <div class="bi2-k"><small><i class="bi bi-egg-fried"></i>Material cost / plate</small><strong>{{ $now['cost_per_plate'] !== null ? '₹'.number_format($now['cost_per_plate'], 2) : '—' }}@if($d5)<span class="bi2-d --{{ $d5[1] === 'flat' ? 'flat' : ($d5[2] ? 'good' : 'bad') }}">{{ $d5[0] }}</span>@endif</strong><span>{{ $rs($now['food_cost']) }} issued from the store</span></div>
        <div class="bi2-k {{ ($now['waste_pct'] ?? 0) > 5 ? '--neg' : '' }}"><small><i class="bi bi-trash3"></i>Wastage &amp; loss</small><strong>{{ $rs($now['waste_total']) }}@if($d6)<span class="bi2-d --{{ $d6[1] === 'flat' ? 'flat' : ($d6[2] ? 'good' : 'bad') }}">{{ $d6[0] }}</span>@endif</strong><span>{{ $now['waste_pct'] !== null ? number_format($now['waste_pct'], 1).'% of issued' : 'nothing issued' }} · target &lt; 5%</span></div>
        <div class="bi2-k"><small><i class="bi bi-person-badge"></i>Revenue / guest</small><strong>{{ $now['per_guest'] > 0 ? '₹'.number_format($now['per_guest'], 0) : '—' }}</strong><span>{{ $n($now['guests']) }} guests at bookings</span></div>
    </section>

    {{-- 4. Trend --}}
    <div class="bi2-grid">
        <section class="bi2-card" aria-label="12-month trend">
            <div class="bi2-ch"><h2><i class="bi bi-bar-chart"></i> Last 12 months</h2><small>hover a month for numbers</small>
                <span class="bi2-leg"><span><i style="background:var(--c-rev)"></i>Bookings value</span><span><i style="background:var(--c-spend)"></i>Spent</span></span></div>
            <div class="bi2-chart" role="img" aria-label="Bookings value and spend per month">
                @foreach($trend as $m)
                    <div class="bi2-mo" tabindex="0">
                        <i class="--r" style="height:{{ round($m['revenue'] / $maxBar * 100, 1) }}%"></i><i class="--s" style="height:{{ round($m['spend'] / $maxBar * 100, 1) }}%"></i>
                        <span class="bi2-tip"><b>{{ $m['label'] }} {{ $m['year'] }}</b><br>Bookings {{ $rsx($m['revenue']) }}<br>Collected {{ $rsx($m['collected']) }}<br>Spent {{ $rsx($m['spend']) }}<br>Plates {{ $n($m['plates']) }}</span>
                    </div>
                @endforeach
            </div>
            <div class="bi2-x">@foreach($trend as $m)<span class="{{ $loop->last ? '--cur' : '' }}">{{ $m['label'] }}</span>@endforeach</div>
            <div class="bi2-ch" style="border-top:1px solid var(--ef-border)"><h2 style="font-size:.85rem"><i class="bi bi-people"></i> Plates served per month</h2></div>
            <div class="bi2-pl" role="img" aria-label="Plates served per month">@foreach($trend as $m)<i style="height:{{ max(2, round($m['plates'] / $maxPl * 100)) }}%" data-v="{{ $m['label'] }}: {{ $n($m['plates']) }}"></i>@endforeach</div>
            <div class="bi2-x">@foreach($trend as $m)<span>{{ $m['label'] }}</span>@endforeach</div>
            <details class="bi2-tbl"><summary>Show as table</summary>
                <table><thead><tr><th>Month</th><th>Bookings</th><th>Collected</th><th>Spent</th><th>Plates</th></tr></thead>
                    <tbody>@foreach($trend as $m)<tr><td>{{ $m['label'] }} {{ $m['year'] }}</td><td>{{ $rsx($m['revenue']) }}</td><td>{{ $rsx($m['collected']) }}</td><td>{{ $rsx($m['spend']) }}</td><td>{{ $n($m['plates']) }}</td></tr>@endforeach</tbody></table>
            </details>
        </section>

        {{-- 5. Position now --}}
        <section class="bi2-card" aria-label="Position today">
            <div class="bi2-ch"><h2><i class="bi bi-pin-map"></i> Where we stand today</h2></div>
            <div class="bi2-pos">
                <div class="{{ $position['receivable_past'] > 0 ? '--bad' : '' }}"><small>To collect</small><strong>{{ $rs($position['receivable']) }}</strong><span>{{ $rs($position['receivable_past']) }} from past events</span></div>
                <div><small>Stock value</small><strong>{{ $rs($position['stock_value']) }}</strong><span>in the store now</span></div>
                <div><small>Monthly salaries</small><strong>{{ $rs($position['payroll']) }}</strong><span>{{ $position['staff'] }} staff on payroll</span></div>
                <div><small>Advances out</small><strong>{{ $rs($position['advances']) }}</strong><span>to recover from salaries</span></div>
            </div>
            <div class="bi2-ch" style="border-top:1px solid var(--ef-border)"><h2 style="font-size:.85rem"><i class="bi bi-cash-coin"></i> Biggest unpaid bookings</h2></div>
            <div class="bi2-list">
                @forelse($position['top_due'] as $r)
                    <a class="bi2-li" href="{{ route('hall.bookings.show', $r['b']) }}"><b>{{ $r['b']->customer_name }}</b><em style="color:{{ $r['b']->booking_date->isPast() ? 'var(--ef-danger)' : 'var(--ef-ink)' }}">{{ $rsx($r['due']) }}</em><small>{{ $r['b']->booking_date->format('d M Y') }} · {{ ucwords(str_replace('_', ' ', (string) $r['b']->event_type)) }}{{ $r['b']->booking_date->isPast() ? ' · event done' : '' }}</small></a>
                @empty
                    <div class="bi2-empty">Every booking is fully paid.</div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- 6. Where money comes from / goes / leaks --}}
    <div class="bi2-sec">This period in detail</div>
    <div class="bi2-grid3">
        @php
            $lists = [
                ['Bookings by event type', 'bi-stars', $b['byEvent'], fn ($r) => $rs($r['amount']), fn ($r) => $r['count'].' '.Str::plural('event', $r['count']).' · '.number_format($r['guests']).' guests', 'var(--c-rev)', 'amount'],
                ['Top suppliers', 'bi-shop', $b['suppliers'], fn ($r) => $rs($r['amount']), fn ($r) => $r['count'].' '.Str::plural('purchase', $r['count']), 'var(--c-spend)', 'amount'],
                ['Most used items (₹)', 'bi-basket', $b['topItems'], fn ($r) => $rs($r['amount']), fn ($r) => number_format($r['qty'], 1).' '.$r['unit'].' issued', 'var(--ef-teal)', 'amount'],
                ['Spend by food category', 'bi-tags', $b['byCategory'], fn ($r) => $rs($r['amount']), fn ($r) => 'materials issued', 'var(--ef-teal)', 'amount'],
                ['Wastage & loss by item', 'bi-trash3', $b['waste'], fn ($r) => $rs($r['amount']), fn ($r) => number_format($r['qty'], 1).' '.$r['unit'].' wasted / unexplained', 'var(--ef-danger)', 'amount'],
                ['Daily meals by client', 'bi-building', $b['byClient'], fn ($r) => number_format($r['plates']).' plates', fn ($r) => 'meal register', 'var(--ef-teal)', 'plates'],
            ];
        @endphp
        @foreach($lists as [$title, $icon, $rows, $val, $sub, $color, $key])
            <section class="bi2-card">
                <div class="bi2-ch"><h2><i class="bi {{ $icon }}"></i> {{ $title }}</h2></div>
                <div class="bi2-list">
                    @php $mx = max(1, (float) collect($rows)->max($key)); @endphp
                    @forelse($rows as $r)
                        <div class="bi2-li"><b>{{ $r['label'] }}</b><em>{{ $val($r) }}</em><small>{{ $sub($r) }}</small><span class="bi2-bar"><i style="--w:{{ round($r[$key] / $mx * 100) }}%;--bc:{{ $color }}"></i></span></div>
                    @empty
                        <div class="bi2-empty">Nothing in this period.</div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
    <p class="bi2-note" style="border:0;padding:0">Material cost and wastage count only what went through the store (material requests). Salaries are not included in "Spent". <a href="{{ route('admin.analytics.inventory') }}">Inventory analytics →</a></p>
</div>
</x-admin-layout>
