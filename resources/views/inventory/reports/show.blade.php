<x-admin-layout :title="$data['title']">
@include('inventory._styles')
@include('partials._accent-styles')
@php
    $tz = 'Asia/Kolkata';
    $rows = collect($data['rows']);
    $cols = $data['columns'];
    $sums = collect($layout['sum'] ?? [])->mapWithKeys(fn ($k) => [$k => $rows->sum(fn ($r) => is_numeric($r[$k] ?? null) ? (float) $r[$k] : 0)]);
    $flagged = $rows->where('_flag', true)->count();
    $rs = fn ($v) => '₹'.number_format((float) $v, abs((float) $v - round((float) $v)) < 0.005 ? 0 : 2);
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.') ?: '0';
    $isMoney = fn ($k) => str_contains($cols[$k] ?? '', '₹');
    // a column is a number column when it is money or holds numbers: right-aligned, formatted
    $isNum = collect($cols)->map(fn ($l, $k) => $rows->contains(fn ($r) => is_int($r[$k] ?? null) || is_float($r[$k] ?? null)) || ($isMoney($k) && ! $rows->contains(fn ($r) => is_string($r[$k] ?? null) && ! in_array($r[$k], ['—', ''], true))));
    $label = function ($v) {
        if (! is_string($v)) { return $v; }
        if (preg_match('/^\d{4}-\d\d-\d\d$/', $v)) { return \Illuminate\Support\Carbon::parse($v)->format('D, d M Y'); }
        if (preg_match('/^\d{4}-\d\d$/', $v)) { return \Illuminate\Support\Carbon::parse($v.'-01')->format('F Y'); }
        if (preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d$/', $v)) { return \Illuminate\Support\Carbon::parse($v)->format('d M Y, h:i A'); }

        return $v;
    };
    $show = fn ($k, $v) => $v === null || $v === '' ? '—' : (is_numeric($v) && ! is_string($v) ? ($isMoney($k) ? $rs($v) : $num($v)) : $label($v));

    $from = $period[0]->toDateString(); $to = $period[1]->toDateString(); $today = now($tz)->toDateString();
    $base = array_filter(\Illuminate\Support\Arr::except($f, ['from', 'to']));
    $periods = ['7 days' => [now($tz)->subDays(6)->toDateString(), $today], '30 days' => [now($tz)->subDays(29)->toDateString(), $today], 'This month' => [now($tz)->startOfMonth()->toDateString(), $today],
        'Last month' => [now($tz)->startOfMonth()->subMonth()->toDateString(), now($tz)->startOfMonth()->subDay()->toDateString()], '90 days' => [now($tz)->subDays(89)->toDateString(), $today]];
    $group = collect(\App\Services\Inventory\LossControlReportService::GROUPS)->search(fn ($g) => in_array($report, $g, true)) ?: 'Reports';
    [$icon, $tone] = ['Purchases' => ['bi-bag-check', '--gold'], 'Kitchen use' => ['bi-fire', '--ok'], 'Stock & loss' => ['bi-shield-exclamation', '--bad']][$group] ?? ['bi-graph-up', '--gold'];

    // headline numbers
    $kpis = [];
    if ($context) {
        $spent = (float) $sums['amount']; $got = (float) $sums['received']; $bills = (int) $sums['bills'];
        $diff = $context['previous'] > 0 ? round(($spent - $context['previous']) / $context['previous'] * 100) : null;
        $best = $rows->sortByDesc('amount')->first();
        $kpis = [
            ['Spent', $rs(round($spent)), $diff === null ? 'nothing in the '.$context['days'].' days before' : ($diff > 0 ? '▲ ' : ($diff < 0 ? '▼ ' : '')).abs($diff).'% vs '.$context['days'].' days before', $diff > 0 ? '--up' : ($diff < 0 ? '--down' : ''), null],
            ['Goods received', $rs(round($got)), $spent > 0 ? ($spent - $got > 1 ? $rs(round($spent - $got)).' still to arrive' : 'everything has arrived') : 'no purchases', '', $spent > 0 ? min(100, round($got / $spent * 100)) : null],
            ['Purchases', $num($bills), $bills ? $rs(round($spent / $bills)).' on average' : 'none in this period', '', null],
            [['daily-purchases' => 'Biggest day', 'monthly-purchases' => 'Biggest month', 'supplier-purchases' => 'Biggest supplier'][$report], $best ? $rs(round($best['amount'])) : '—', $best ? ($report === 'daily-purchases' ? \Illuminate\Support\Carbon::parse($best['date'])->format('D, d M') : $label(reset($best))) : '', '', null],
        ];
    } else {
        foreach ($sums->take(4) as $k => $v) { $kpis[] = [trim(str_replace('₹', '', $cols[$k])), $isMoney($k) ? $rs(round($v)) : $num($v), '', '', null]; }
        if (count($kpis) < 4) { $kpis[] = ['Entries', $num($rows->count()), '', '', null]; }
        if ($rows->contains(fn ($r) => array_key_exists('_flag', $r))) { $kpis[] = ['Worth checking', $num($flagged), $flagged ? 'marked in the list' : 'nothing unusual', '', null]; }
    }

    // chart: one bar per day (empty days kept so gaps are honest), or per month
    $chart = collect();
    if (! empty($layout['chart']) && $rows->isNotEmpty()) {
        [$ck, $cv] = $layout['chart'];
        $values = $rows->pluck($cv, $ck)->map(fn ($v) => is_numeric($v) ? (float) $v : 0.0);
        $keys = $values->keys();
        if ($ck === 'date') {
            $a = \Illuminate\Support\Carbon::parse($from); $b = \Illuminate\Support\Carbon::parse($to);
            $keys = $a->diffInDays($b) <= 92 ? collect(\Carbon\CarbonPeriod::create($a, $b))->map(fn ($d) => $d->toDateString()) : $keys;
        }
        $chart = $keys->values()->map(fn ($k) => ['k' => $k, 'v' => $values[$k] ?? 0.0, 'bills' => $rows->firstWhere($ck, $k)['bills'] ?? null]);
        $peak = (float) $chart->max('v');
        $mag = $peak > 0 ? 10 ** floor(log10($peak)) : 1;
        $topTick = $peak > 0 ? collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($t) => $t >= $peak) : 1;
        $peakAt = $chart->search(fn ($c) => $c['v'] === $peak);
        $step = max(1, (int) ceil($chart->count() / 8));
    }
    $money = fn ($v) => $v >= 100000 ? '₹'.round($v / 100000, 1).'L' : ($v >= 1000 ? '₹'.round($v / 1000, 1).'k' : '₹'.round($v, 1));
    $list = $context ? ($report === 'supplier-purchases' ? $rows->sortByDesc('amount') : $rows->reverse())->values() : $rows;
    $open = $context && $sums['bills'] <= 30;
    $maxRow = max(0.01, (float) $rows->max('amount'));
    $stTone = fn ($s) => match ($s) { 'completed', 'received' => 'ok', 'partially_received' => 'info', default => 'warn' };
@endphp
@push('styles')
<style>
/* Report screen (generic). Purchase reports list the bills behind each row; the rest are a formatted table. */
.rs-top{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.rs-top .ac-per{flex:1 1 300px;min-width:0}
.rs-pick{flex:0 1 330px;position:relative;min-width:0}.rs-pick .bi{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--ef-gold);pointer-events:none}.rs-pick select{width:100%;padding-right:34px!important;appearance:none;min-height:42px;padding:6px 12px;border-radius:11px;border:1.5px solid var(--ef-border-strong);background:var(--ef-surface);font-weight:750;font-size:16px;color:var(--ef-ink)}
.rs-flt .ic-card{border:0;box-shadow:none;margin:0;border-top:1px solid var(--ef-border);border-radius:0}
.rs-flt details summary{min-height:0}
.rs-grid{display:grid;gap:14px;align-items:start}.rs-main,.rs-side{display:flex;flex-direction:column;gap:14px;min-width:0}
@media (min-width:1200px){.rs-grid.--two{grid-template-columns:minmax(0,1fr) minmax(290px,24%)}}
@media (min-width:600px) and (max-width:1199.98px){.rs-side{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}}
/* chart */
.rs-chart{position:relative;padding:26px 16px 12px 58px}
.rs-plot{position:relative;height:190px;display:flex;align-items:flex-end;gap:2px;border-bottom:1px solid var(--ef-border-strong)}
.rs-g{position:absolute;left:0;right:0;border-top:1px solid var(--ef-border);pointer-events:none}.rs-g span{position:absolute;right:100%;margin-right:8px;top:-.7em;font-size:.72rem;color:var(--ef-muted);white-space:nowrap}
.rs-col{position:relative;flex:1 1 0;min-width:0;height:100%;display:flex;align-items:flex-end;justify-content:center;border:0;padding:0;background:none;cursor:default}
.rs-col>i{display:block;width:100%;max-width:24px;height:var(--h);min-height:3px;border-radius:4px 4px 0 0;background:var(--ef-gold)}
.rs-col.--0>i{display:none}
.rs-col:hover,.rs-col:focus-visible{background:color-mix(in srgb,var(--ef-gold) 10%,transparent);outline:0}.rs-col:hover>i,.rs-col:focus-visible>i{background:color-mix(in srgb,var(--ef-gold) 80%,#000)}
.rs-peak{position:absolute;left:50%;bottom:calc(var(--h) + 4px);transform:translateX(-50%);font-size:.74rem;font-weight:800;white-space:nowrap;color:var(--ef-ink)}
.rs-col.--l .rs-peak{left:0;transform:none}.rs-col.--r .rs-peak{left:auto;right:0;transform:none}
.rs-x{position:relative;display:flex;gap:2px;height:20px;margin-top:5px}.rs-x span{flex:1 1 0;min-width:0;display:flex;justify-content:center;font-size:.72rem;color:var(--ef-muted);white-space:nowrap}
.rs-tip{position:absolute;z-index:5;pointer-events:none;padding:8px 11px;border-radius:9px;background:var(--ef-ink);color:#fff;font-size:.78rem;line-height:1.4;white-space:nowrap;box-shadow:0 8px 22px rgba(0,0,0,.2)}.rs-tip[hidden]{display:none}.rs-tip b{display:block;font-size:.92rem}
/* rows with the bills behind them */
.rs-d{container:rsd / inline-size;border-top:1px solid var(--ef-border)}.ac-sh+.rs-d{border-top:0}
.rs-d>summary{list-style:none;cursor:pointer;display:grid;grid-template-columns:minmax(0,1fr) auto 16px;gap:2px 12px;align-items:center;padding:11px 16px;background:color-mix(in srgb,var(--ef-gold) 5%,var(--ef-surface))}
.rs-d>summary::-webkit-details-marker{display:none}.rs-d>summary:hover{background:color-mix(in srgb,var(--ef-gold) 11%,var(--ef-surface))}
.rs-d>summary>.bi{color:var(--ef-muted);transition:transform .15s;grid-row:1;grid-column:3}.rs-d[open]>summary>.bi{transform:rotate(180deg)}
.rs-when{min-width:0;overflow-wrap:anywhere}.rs-when b{display:block;font-size:.96rem;font-weight:800}.rs-when small{color:var(--ef-muted);font-size:.78rem}
.rs-sh{display:none;height:8px;border-radius:5px;background:var(--ef-bg-subtle);overflow:hidden}.rs-sh i{display:block;height:100%;border-radius:inherit;background:var(--ef-gold)}
.rs-amt{text-align:right;white-space:nowrap}.rs-amt b{display:block;font-size:1.05rem;font-weight:800;font-variant-numeric:tabular-nums}.rs-amt small{font-size:.75rem;color:var(--ef-emerald-dk);font-weight:700}.rs-amt small.--part{color:#7D5218}
.rs-bill{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 12px;align-items:center;padding:10px 16px 10px 20px;border-top:1px solid var(--ef-border);border-left:4px solid var(--t);text-decoration:none;color:var(--ef-ink)}
.rs-bill:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.rs-bill.--ok{--t:var(--ef-emerald)}.rs-bill.--info{--t:var(--ef-info)}.rs-bill.--warn{--t:var(--ef-amber)}
.rs-bill b{font-weight:750}.rs-bill small{color:var(--ef-muted);font-size:.78rem}
.rs-what{grid-column:1/-1;font-size:.82rem;color:var(--ef-muted);overflow-wrap:anywhere}
.rs-ba{text-align:right;font-weight:800;font-variant-numeric:tabular-nums}
.rs-bill .ic-chip{justify-self:start}
@container rsd (min-width:640px){
  .rs-d>summary{grid-template-columns:minmax(150px,1fr) minmax(80px,1.4fr) 170px 16px}.rs-d>summary>.bi{grid-column:4}.rs-sh{display:block}
  .rs-bill{grid-template-columns:minmax(150px,1fr) minmax(0,1.4fr) 170px 100px;padding:9px 48px 9px 20px;gap:12px}.rs-what{grid-column:auto;grid-row:1;grid-column:2}.rs-bill .ic-chip{grid-column:3;grid-row:1;justify-self:end}.rs-ba{grid-column:4;grid-row:1}
}
.rs-sum{display:flex;flex-wrap:wrap;gap:4px 18px;align-items:baseline;padding:13px 16px;border-top:2px solid var(--ef-border-strong);background:var(--ef-bg-subtle);font-size:.86rem;color:var(--ef-muted)}.rs-sum b{color:var(--ef-ink)}.rs-sum .--t{margin-left:auto;font-size:1.1rem;font-weight:800;color:var(--ef-ink)}
/* where the money went */
.rs-li{padding:9px 16px;border-top:1px solid var(--ef-border);font-size:.86rem}.ac-sh+.rs-li{border-top:0}
.rs-li>div{display:flex;gap:10px;justify-content:space-between}.rs-li span{min-width:0;overflow-wrap:anywhere;font-weight:650}.rs-li b{font-variant-numeric:tabular-nums;white-space:nowrap}
/* plain table */
.rs-t{overflow-x:auto}.rs-t .ic-table th{font-size:.76rem;text-transform:none;letter-spacing:0;color:var(--ef-muted);background:var(--ef-bg-subtle);padding:10px 14px;white-space:nowrap;border-bottom:1px solid var(--ef-border)}
.rs-t .ic-table td{padding:10px 14px;font-variant-numeric:tabular-nums}.rs-t .ic-table tbody tr:hover{background:var(--ef-bg-subtle)}
.rs-t .ic-table tbody td:first-child{font-weight:700;border-left:4px solid transparent}
.rs-t tr.--flag{background:color-mix(in srgb,var(--ef-amber) 10%,var(--ef-surface))}.rs-t .ic-table tr.--flag td:first-child{border-left-color:var(--ef-amber)}
.rs-t tfoot td{font-weight:800;background:var(--ef-bg-subtle);border-top:2px solid var(--ef-border-strong);border-bottom:0}
.rs-t th.r{text-align:right}
.rs-go{color:var(--ef-gold)}
.rs-empty{padding:44px 16px;text-align:center;color:var(--ef-muted)}.rs-empty .bi{display:block;font-size:2.1rem;color:var(--ef-gold);margin-bottom:6px}.rs-empty b{display:block;color:var(--ef-ink);font-size:1.05rem}
.rs-note{margin:0;padding:10px 14px;border-radius:12px;border-left:4px solid var(--ef-amber);background:color-mix(in srgb,var(--ef-amber) 9%,var(--ef-surface));font-size:.84rem;color:var(--ef-ink-2)}
@media (max-width:760px){.rs-t{padding:10px 10px 0}.rs-t .ic-table tr{overflow:hidden}.rs-t .ic-table td{padding:5px 12px;text-align:right}.rs-t .ic-table td[data-l]::before{text-transform:none;font-size:.78rem;color:var(--ef-muted);text-align:left;white-space:nowrap}.rs-t tr.--flag{border-color:var(--ef-amber)!important}.rs-t .ic-table tbody td:first-child{border-left:0;background:var(--ef-bg-subtle);padding:8px 12px}.rs-t tfoot td:empty{display:none}.rs-chart{padding-left:50px;padding-right:10px}.rs-plot{height:150px}.rs-x span:not(.--s){visibility:hidden}.rs-pick{flex:1 1 100%}}
</style>
@endpush

<div class="ac-page">
    <section class="ac-hero {{ $tone }}">
        <span class="ac-ic"><i class="bi {{ $icon }}"></i></span>
        <div class="ac-t">
            <a class="ac-back" href="{{ route('inventory.reports.index', array_filter($f)) }}"><i class="bi bi-arrow-left"></i> Loss control</a>
            <h1>{{ $data['title'] }}</h1>
            <p>{{ $period[0]->format('d M') }} – {{ $period[1]->format('d M Y') }}</p>
        </div>
        <div class="ac-act"><a class="ac-b --main" href="{{ route('inventory.reports.show', [$report] + array_filter($f) + ['format' => 'csv']) }}"><i class="bi bi-download"></i> Download CSV</a></div>
        <div class="ac-kpis">
            @foreach($kpis as [$l, $v, $n, $c, $bar])
                <div><small>{{ $l }}</small><b>{{ $v }}</b>@if($bar !== null)<span class="ac-bar" style="--acc:#8fe0c4"><i style="width:{{ $bar }}%"></i></span>@endif @if($n)<em class="{{ $c }}">{{ $n }}</em>@endif</div>
            @endforeach
        </div>
    </section>

    <div class="rs-top">
        <nav class="ac-per" aria-label="Period">
            @foreach($periods as $l => [$a, $b])<a href="{{ route('inventory.reports.show', [$report] + $base + ['from' => $a, 'to' => $b]) }}" class="{{ $from === $a && $to === $b ? '--on' : '' }}">{{ $l }}</a>@endforeach
        </nav>
        <div class="rs-pick"><select aria-label="Open another report" onchange="location.href=this.value">
            @foreach(\App\Services\Inventory\LossControlReportService::GROUPS as $g => $keys)<optgroup label="{{ $g }}">@foreach($keys as $k)<option value="{{ route('inventory.reports.show', [$k] + array_filter($f)) }}" @selected($k === $report)>{{ $reports[$k] }}</option>@endforeach</optgroup>@endforeach
        </select><i class="bi bi-chevron-expand" aria-hidden="true"></i></div>
    </div>
    <details class="ac-sec ac-flt rs-flt" @if($base) open @endif>
        <summary><i class="bi bi-funnel-fill"></i> Filters @if($base)<span class="ac-n">{{ count($base) }} on</span>@endif<i class="bi bi-chevron-down"></i></summary>
        @include('inventory.reports._filters')
    </details>
    @if($data['note'])<p class="rs-note"><i class="bi bi-info-circle"></i> {{ $data['note'] }}</p>@endif

    @if($rows->isEmpty())
        <section class="ac-sec rs-empty"><i class="bi bi-inbox"></i><b>Nothing in this period</b>Pick a longer period{{ $base ? ' or clear the filters' : '' }}.</section>
    @else
    <div class="rs-grid {{ $context ? '--two' : '' }}">
        <div class="rs-main">
            @if($chart->count() > 1)
                <section class="ac-sec" aria-label="Chart">
                    <h2 class="ac-sh"><i class="bi bi-bar-chart-fill"></i>{{ $cv === 'amount' ? 'Amount spent' : $cols[$cv] }} {{ $ck === 'month' ? 'each month' : 'each day' }}</h2>
                    <div class="rs-chart">
                        <div class="rs-plot" id="rsPlot">
                            @foreach([1, .5] as $t)<div class="rs-g" style="bottom:{{ $t * 100 }}%"><span>{{ $money($topTick * $t) }}</span></div>@endforeach
                            @foreach($chart as $n => $c)
                                @php $h = round($c['v'] / $topTick * 100, 2); $nice = $ck === 'month' ? \Illuminate\Support\Carbon::parse($c['k'].'-01')->format('M Y') : \Illuminate\Support\Carbon::parse($c['k'])->format('D, d M'); @endphp
                                <button type="button" class="rs-col {{ $c['v'] > 0 ? '' : '--0' }} {{ $n < 2 ? '--l' : ($n > $chart->count() - 3 ? '--r' : '') }}" style="--h:{{ $h }}%" data-k="{{ $c['k'] }}" data-d="{{ $nice }}" data-v="{{ $c['v'] > 0 ? $rs($c['v']) : 'Nothing' }}" data-n="{{ $c['bills'] ? $c['bills'].' '.Str::plural('purchase', $c['bills']) : '' }}" aria-label="{{ $nice }}: {{ $c['v'] > 0 ? $rs($c['v']) : 'nothing' }}" @if(! $c['v']) tabindex="-1" @endif><i></i>@if($n === $peakAt)<span class="rs-peak">{{ $money($c['v']) }}</span>@endif</button>
                            @endforeach
                        </div>
                        <div class="rs-x" aria-hidden="true">@foreach($chart as $n => $c)<span class="{{ $n % ($step * 2) === 0 ? '--s' : '' }}">{{ $n % $step === 0 ? ($ck === 'month' ? \Illuminate\Support\Carbon::parse($c['k'].'-01')->format('M y') : \Illuminate\Support\Carbon::parse($c['k'])->format('d M')) : '' }}</span>@endforeach</div>
                        <div class="rs-tip" id="rsTip" hidden></div>
                    </div>
                </section>
            @endif

            @if($context)
                <section class="ac-sec" aria-label="{{ $data['title'] }}">
                    <h2 class="ac-sh"><i class="bi bi-receipt"></i>{{ ['daily-purchases' => 'Day by day', 'monthly-purchases' => 'Month by month', 'supplier-purchases' => 'Supplier by supplier'][$report] }}<small>{{ $report === 'supplier-purchases' ? 'highest first' : 'newest first' }}</small></h2>
                    @foreach($list as $r)
                        @php $key = reset($r); $left = $r['amount'] - $r['received']; @endphp
                        <details class="rs-d" id="r-{{ Str::slug($key) }}" @if($open) open @endif>
                            <summary>
                                <span class="rs-when"><b>{{ $label($key) }}</b><small>{{ $r['bills'] }} {{ Str::plural('purchase', $r['bills']) }} · {{ $r['lines'] }} {{ Str::plural('item', $r['lines']) }}</small></span>
                                <span class="rs-sh" aria-hidden="true"><i style="width:{{ round($r['amount'] / $maxRow * 100, 1) }}%"></i></span>
                                <span class="rs-amt"><b>{{ $rs($r['amount']) }}</b>@if($left > 1)<small class="--part">{{ $rs(round($left)) }} still to arrive</small>@else<small><i class="bi bi-check2"></i> all received</small>@endif</span>
                                <i class="bi bi-chevron-down"></i>
                            </summary>
                            @foreach($r['_bills'] as $b)
                                @php $st = $stTone($b['status']); @endphp
                                <a class="rs-bill --{{ $st }}" href="{{ $b['link'] }}">
                                    <span><b>{{ $report === 'supplier-purchases' ? \Illuminate\Support\Carbon::parse($b['date'])->format('d M Y') : $b['supplier'] }}</b><br><small>{{ $b['ref'] }}@if($report === 'monthly-purchases') · {{ \Illuminate\Support\Carbon::parse($b['date'])->format('d M') }}@endif</small></span>
                                    <span class="rs-ba">{{ $rs($b['amount']) }}</span>
                                    <span class="rs-what">{{ implode(', ', array_slice($b['items'], 0, 5)) }}{{ count($b['items']) > 5 ? ' +'.(count($b['items']) - 5).' more' : '' }}</span>
                                    <span class="ic-chip ic-chip--{{ $st }}">{{ \App\Models\Purchase::STATUSES[$b['status']] ?? $b['status'] }}</span>
                                </a>
                            @endforeach
                        </details>
                    @endforeach
                    <div class="rs-sum"><b>Total</b><span>{{ $num($sums['bills']) }} {{ Str::plural('purchase', (int) $sums['bills']) }} · {{ $num($sums['lines']) }} {{ Str::plural('item', (int) $sums['lines']) }}</span><span>{{ $rs($sums['received']) }} received</span><span class="--t">{{ $rs($sums['amount']) }}</span></div>
                </section>
            @else
                <section class="ac-sec {{ $tone }}" aria-label="{{ $data['title'] }}">
                    <h2 class="ac-sh"><i class="bi bi-table"></i>{{ $num($rows->count()) }} {{ Str::plural('entry', $rows->count()) }}@if($flagged)<small><i class="bi bi-flag-fill" style="color:var(--ef-amber)"></i> {{ $flagged }} worth checking</small>@endif</h2>
                    <div class="rs-t"><table class="ic-table">
                        <thead><tr>@foreach($cols as $k => $l)<th class="{{ $isNum[$k] ? 'r' : '' }}">{{ $l }}</th>@endforeach<th><span class="visually-hidden">Open</span></th></tr></thead>
                        <tbody>
                        @foreach($rows as $row)
                            <tr class="{{ ! empty($row['_flag']) ? '--flag' : '' }}">
                                @foreach($cols as $k => $l)<td data-l="{{ $l }}" class="{{ $isNum[$k] ? 'r' : '' }}">{{ $show($k, $row[$k] ?? null) }}</td>@endforeach
                                <td>@if(! empty($row['_link']))<a class="rs-go" href="{{ $row['_link'] }}" aria-label="Open"><i class="bi bi-box-arrow-up-right"></i></a>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                        @if($sums->isNotEmpty() && $rows->count() > 1)
                            <tfoot><tr>@foreach($cols as $k => $l)<td class="{{ $isNum[$k] ? 'r' : '' }}" @if($sums->has($k) || $loop->first) data-l="{{ $loop->first ? '' : $l }}" @endif>{{ $loop->first ? 'Total' : ($sums->has($k) ? ($isMoney($k) ? $rs($sums[$k]) : $num($sums[$k])) : '') }}</td>@endforeach<td></td></tr></tfoot>
                        @endif
                    </table></div>
                </section>
            @endif
        </div>

        @if($context)
            <aside class="rs-side" aria-label="Where the money went">
                @foreach(array_filter(['suppliers' => $report === 'supplier-purchases' ? null : ['Suppliers', 'bi-shop', '--info'], 'items' => ['Most spent on', 'bi-basket', '--ok'], 'categories' => ['Categories', 'bi-tags', '--teal']]) as $k => [$t, $i, $c])
                    @php $mx = max(0.01, $context[$k][0]['amount'] ?? 0); @endphp
                    <section class="ac-sec {{ $c }}">
                        <h2 class="ac-sh"><i class="bi {{ $i }}"></i>{{ $t }}</h2>
                        @foreach($context[$k] as $x)<div class="rs-li"><div><span>{{ $x['name'] }}</span><b>{{ $rs(round($x['amount'])) }}</b></div><span class="ac-bar"><i style="width:{{ round($x['amount'] / $mx * 100, 1) }}%"></i></span></div>@endforeach
                    </section>
                @endforeach
            </aside>
        @endif
    </div>
    @endif
</div>
@push('scripts')
<script>
(() => {
    const plot = document.getElementById('rsPlot'), tip = document.getElementById('rsTip'); if (!plot) return;
    const show = c => {
        tip.innerHTML = '<b></b><span></span>'; tip.firstChild.textContent = c.dataset.v; tip.lastChild.textContent = c.dataset.d + (c.dataset.n ? ' · ' + c.dataset.n : '');
        tip.hidden = false;
        const box = tip.parentElement.getBoundingClientRect(), r = c.getBoundingClientRect();
        tip.style.left = Math.max(4, Math.min(box.width - tip.offsetWidth - 4, r.left - box.left + r.width / 2 - tip.offsetWidth / 2)) + 'px';
        tip.style.top = Math.max(2, r.bottom - box.top - r.height * parseFloat(c.style.getPropertyValue('--h')) / 100 - tip.offsetHeight - 8) + 'px';
    };
    const of = e => e.target.closest('.rs-col');
    plot.addEventListener('pointerover', e => { const c = of(e); if (c) show(c); });
    plot.addEventListener('pointerleave', () => { tip.hidden = true; });
    plot.addEventListener('focusin', e => { const c = of(e); if (c) show(c); });
    plot.addEventListener('focusout', () => { tip.hidden = true; });
    // a bar opens its day / month in the list
    plot.addEventListener('click', e => { const c = of(e), d = c && document.getElementById('r-' + c.dataset.k); if (d) { d.open = true; d.scrollIntoView({behavior: 'smooth', block: 'center'}); } });
})();
</script>
@endpush
</x-admin-layout>
