<x-admin-layout title="Loss Control">
@include('inventory._styles')
@php
    $rs = fn ($v) => '₹'.number_format((float) $v, 0);
    $tz = 'Asia/Kolkata';
    $from = $f['from'] ?? now($tz)->subDays(29)->toDateString();
    $to = $f['to'] ?? now($tz)->toDateString();
    $base = array_filter(\Illuminate\Support\Arr::except($f, ['from', 'to']));
    $today = now($tz)->toDateString();
    $periods = ['7 days' => [now($tz)->subDays(6)->toDateString(), $today], '30 days' => [now($tz)->subDays(29)->toDateString(), $today], 'This month' => [now($tz)->startOfMonth()->toDateString(), $today], '90 days' => [now($tz)->subDays(89)->toDateString(), $today]];
    $issued = (float) $totals['issued']; $wasted = (float) $totals['wasted']; $unexp = (float) $totals['unexplained'];
    $used = max(0, $issued - $wasted - $unexp);
    $lossPct = $issued > 0 ? ($wasted + $unexp) / $issued * 100 : null;
    $flagged = collect($signals)->where('count', '>', 0)->sortByDesc('count')->values();
    $clear = collect($signals)->where('count', 0)->values();
    // what each check means and what to do — one line each
    $why = [
        'employee-requests' => ['bi-person-exclamation', 'Someone asks for much more per person than others.', 'Compare with the recipe standard and talk to them.'],
        'meal-consumption' => ['bi-egg-fried', 'A meal used far more material per person than usual.', 'Check the head count and what was cooked.'],
        'price-history' => ['bi-currency-rupee', 'Bought at a price far from the usual.', 'Check the bill and the supplier.'],
        'material-issues' => ['bi-question-diamond', 'Stock went out without a meal or hall order.', 'Ask what it was used for.'],
        'adjustments' => ['bi-sliders', 'The same item was corrected again and again.', 'Recount it and find why counts drift.'],
        'wastage' => ['bi-trash3', 'The same item keeps getting wasted.', 'Fix storage, quantity or the recipe.'],
        'reconciliation' => ['bi-journal-x', 'Materials handed over but usage never recorded.', 'Get the cook to record used / wasted / returned.'],
        'expected-vs-actual' => ['bi-arrow-left-right', 'The kitchen used >15% more than it asked for.', 'Check portions and the recipe standard.'],
    ];
    $groups = \App\Services\Inventory\LossControlReportService::GROUPS;
    $q = fn ($k, $extra = []) => route('inventory.reports.show', [$k] + array_filter($f) + $extra);
@endphp
@push('styles')
<style>
/* Loss control — period, where the money went (flow), checks that need a look, then report links. --ef tokens only. */
.lc{display:flex;flex-direction:column;gap:14px}
.ic-wrap.lc{max-width:none}
/* laptop: where the money went | what to check, side by side (checks go full width once there are many) */
.lc-two{display:grid;gap:14px}.lc-two>div{display:flex;flex-direction:column;gap:12px;min-width:0}
@media (min-width:1200px){.lc-two.--split{grid-template-columns:repeat(2,minmax(0,1fr))}.lc-two.--split .lc-flags{grid-template-columns:1fr}.lc-two.--split .lc-money{flex:1}}
.lc-money{container-type:inline-size;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;display:flex;flex-direction:column}
.lc-money .lc-flow{flex:1}
.lc-split{padding:12px 16px 14px;border-top:1px solid var(--ef-border);display:flex;flex-direction:column;gap:8px}
.lc-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--v) 42%,var(--ef-ink)))}
.lc-hero[data-v=bad]{--v:var(--ef-danger)}.lc-hero[data-v=warn]{--v:var(--ef-amber)}.lc-hero[data-v=ok]{--v:var(--ef-emerald)}
.lc-hero>.bi{font-size:2rem;color:color-mix(in srgb,var(--v) 55%,#fff)}
.lc-hero h1{margin:0;font-size:1.35rem;font-weight:800;color:#fff}
.lc-hero p{margin:3px 0 0;font-size:.85rem;color:rgba(255,255,255,.78)}
.lc-per{margin-left:auto;display:flex;flex-wrap:wrap;gap:6px}
.lc-per a{padding:7px 13px;border-radius:999px;font-size:.8rem;font-weight:750;text-decoration:none;color:rgba(255,255,255,.85);border:1px solid rgba(255,255,255,.2)}
.lc-per a.--on{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
@media (max-width:767.98px){.lc-hero{padding:14px}.lc-hero>.bi{display:none}.lc-per{margin-left:0}}
.lc-flt>summary{list-style:none;cursor:pointer;display:inline-flex;align-items:center;gap:7px;font-size:.84rem;font-weight:750;color:var(--ef-muted)}
.lc-flt>summary::-webkit-details-marker{display:none}
.lc-flt[open]>summary{margin-bottom:8px}
.lc-flow{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0}
.lc-st{justify-content:center;position:relative;padding:14px 16px 14px 18px;border-right:1px solid var(--ef-border);display:flex;flex-direction:column;gap:3px;min-width:0}
.lc-st:last-child{border-right:0}
.lc-st:not(:last-child)::after{content:"";position:absolute;right:-7px;top:50%;width:12px;height:12px;background:var(--ef-surface);border-top:1px solid var(--ef-border);border-right:1px solid var(--ef-border);transform:translateY(-50%) rotate(45deg);z-index:1}
.lc-st small{display:flex;gap:6px;align-items:center;font-size:.7rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.lc-st small .bi{color:var(--acc)}
.lc-st strong{font-size:1.45rem;font-weight:800;color:var(--acc);font-variant-numeric:tabular-nums;line-height:1.15}
.lc-st span{font-size:.75rem;color:var(--ef-muted)}
.lc-st.--zero strong{color:var(--ef-faint)}
@container (max-width:699.98px){.lc-flow{grid-template-columns:repeat(2,minmax(0,1fr))}.lc-st:nth-child(2){border-right:0}.lc-st:nth-child(-n+2){border-bottom:1px solid var(--ef-border)}.lc-st::after{display:none!important}}
@media (max-width:767.98px){.lc-st strong{font-size:1.2rem}.lc-flt .--long{display:none}}
.lc-bar{display:flex;height:12px;border-radius:7px;overflow:hidden;background:var(--ef-bg-subtle);margin:2px 0}
.lc-bar i{display:block;height:100%}
.lc-legend{display:flex;flex-wrap:wrap;gap:12px;font-size:.76rem;color:var(--ef-ink-2)}
.lc-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.lc-sec{display:flex;align-items:baseline;gap:10px;margin:4px 0 -4px;font-size:.78rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.lc-sec small{font-weight:600;letter-spacing:0;text-transform:none}
.lc-flags{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:10px}
.lc-fg{display:flex;gap:12px;padding:14px 16px;border-radius:14px;border:1px solid var(--ef-border);border-left:4px solid var(--ef-amber);background:color-mix(in srgb,var(--ef-amber) 6%,var(--ef-surface));text-decoration:none;color:var(--ef-ink)}
.lc-fg:hover{color:var(--ef-ink);border-color:var(--ef-amber)}
.lc-fg>.bi{font-size:1.3rem;color:color-mix(in srgb,var(--ef-amber) 75%,#000)}
.lc-fg b{display:block;font-size:.92rem}
.lc-fg span{display:block;font-size:.8rem;color:var(--ef-ink-2);margin-top:2px}
.lc-fg em{display:block;font-style:normal;font-size:.76rem;color:var(--ef-muted);margin-top:4px}
.lc-fg strong{margin-left:auto;align-self:flex-start;min-width:34px;height:34px;padding:0 8px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--ef-amber) 85%,#000);color:#fff;font-weight:800}
.lc-clear{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);padding:12px 16px 14px}
.lc-clear h3{display:flex;align-items:center;gap:8px;margin:0 0 10px;font-size:.88rem;font-weight:750;color:var(--ef-ink)}
.lc-clear h3 .bi{font-size:1.15rem;color:var(--ef-emerald)}
.lc-clear div{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:2px 16px}
.lc-clear a{display:flex;align-items:flex-start;gap:7px;padding:6px 0;font-size:.82rem;line-height:1.35;font-weight:600;color:var(--ef-ink-2);text-decoration:none}
.lc-clear a:hover{color:var(--ef-ink);text-decoration:underline}
.lc-clear a .bi{color:var(--ef-emerald)}
.lc-sm{display:none}@media (max-width:767.98px){.lc-sm{display:inline}}
.lc-reps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
@media (max-width:991.98px){.lc-reps{grid-template-columns:1fr}}
.lc-rg{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);overflow:hidden}
.lc-rg h3{margin:0;padding:11px 16px;font-size:.86rem;font-weight:800;border-bottom:1px solid var(--ef-border);background:var(--ef-bg-subtle)}
.lc-rg a{display:flex;align-items:center;gap:8px;padding:9px 16px;border-top:1px solid var(--ef-border);font-size:.84rem;font-weight:650;color:var(--ef-ink);text-decoration:none}
.lc-rg a:first-of-type{border-top:0}
.lc-rg a:hover{background:var(--ef-bg-subtle)}
.lc-rg a .bi{margin-left:auto;color:var(--ef-faint)}
</style>
@endpush

<div class="ic-wrap lc">
    <a class="ic-back" href="{{ route('inventory.home') }}"><i class="bi bi-arrow-left"></i> Store</a>
    @php
        $over = ($lossPct ?? 0) > 5;
        $v = $flagged->isNotEmpty() ? ($over ? 'bad' : 'warn') : ($over ? 'warn' : 'ok');
        $headline = $flagged->isNotEmpty() ? $flagged->count().' '.Str::plural('check', $flagged->count()).($flagged->count() === 1 ? ' needs' : ' need').' a look' : ($over ? 'wastage above target' : 'all checks clear');
    @endphp
    <section class="lc-hero" data-v="{{ $v }}">
        <i class="bi {{ $v === 'ok' ? 'bi-shield-check' : 'bi-shield-exclamation' }}"></i>
        <div style="flex:1 1 280px;min-width:0">
            <h1>Loss control · {{ $headline }}</h1>
            <p>{{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}@if($lossPct !== null) · {{ number_format($lossPct, 1) }}% of what the kitchen took was wasted or unexplained {{ $lossPct > 5 ? '(target under 5%)' : '— within target' }}@endif</p>
        </div>
        <nav class="lc-per" aria-label="Period">
            @foreach($periods as $l => [$a, $b])<a href="{{ route('inventory.reports.index', $base + ['from' => $a, 'to' => $b]) }}" class="{{ $from === $a && $to === $b ? '--on' : '' }}">{{ $l }}</a>@endforeach
        </nav>
    </section>
    <details class="lc-flt" @if($base) open @endif>
        <summary><i class="bi bi-funnel"></i> <span>Filter by item, employee<span class="--long">, meal, hall order, supplier or category</span><span class="lc-sm"> and more</span></span> @if($base)<span class="ic-chip ic-chip--warn">{{ count($base) }} active</span>@endif</summary>
        @include('inventory.reports._filters')
    </details>

    <div class="lc-two {{ $flagged->count() <= 2 ? '--split' : '' }}">
    <div>
    <div class="lc-sec">Where the money went</div>
    <section class="lc-money">
        <div class="lc-flow">
            <div class="lc-st {{ $totals['purchased'] > 0 ? '' : '--zero' }}" style="--acc:var(--ef-ink)"><small><i class="bi bi-cart"></i>Bought</small><strong>{{ $rs($totals['purchased']) }}</strong><span>purchases incl. tax</span></div>
            <div class="lc-st {{ $issued > 0 ? '' : '--zero' }}" style="--acc:var(--ef-info)"><small><i class="bi bi-box-arrow-up"></i>Given to kitchen</small><strong>{{ $rs($issued) }}</strong><span>net of returns</span></div>
            <div class="lc-st {{ $wasted > 0 ? '' : '--zero' }}" style="--acc:color-mix(in srgb,var(--ef-amber) 80%,#000)"><small><i class="bi bi-trash3"></i>Wasted</small><strong>{{ $rs($wasted) }}</strong><span>{{ $issued > 0 ? number_format($wasted / $issued * 100, 1).'% of given' : 'recorded by cooks' }}</span></div>
            <div class="lc-st {{ $unexp > 0 ? '' : '--zero' }}" style="--acc:var(--ef-danger)"><small><i class="bi bi-question-octagon"></i>Unexplained</small><strong>{{ $rs($unexp) }}</strong><span>{{ $issued > 0 ? number_format($unexp / $issued * 100, 1).'% of given' : 'not used, wasted or returned' }}</span></div>
        </div>
    @if($issued > 0)
        <div class="lc-split">
        <div class="lc-bar" role="img" aria-label="Of what the kitchen took: used, wasted, unexplained">
            <i style="width:{{ $used / $issued * 100 }}%;background:var(--ef-emerald)"></i><i style="width:{{ $wasted / $issued * 100 }}%;background:var(--ef-amber)"></i><i style="width:{{ $unexp / $issued * 100 }}%;background:var(--ef-danger)"></i>
        </div>
        <div class="lc-legend"><span><i style="background:var(--ef-emerald)"></i>Used {{ $rs($used) }}</span><span><i style="background:var(--ef-amber)"></i>Wasted {{ $rs($wasted) }}</span><span><i style="background:var(--ef-danger)"></i>Unexplained {{ $rs($unexp) }}</span></div>
        </div>
    @endif
    </section>
    </div>

    <div>
    <div class="lc-sec">Worth checking <small>patterns to look into, not conclusions</small></div>
    @if($flagged->isNotEmpty())
        <section class="lc-flags">
            @foreach($flagged as $s)
                @php [$icon, $means, $todo] = $why[$s['report']] ?? ['bi-search', '', '']; @endphp
                <a class="lc-fg" href="{{ $q($s['report']) }}"><i class="bi {{ $icon }}"></i><div style="min-width:0"><b>{{ $s['label'] }}</b><span>{{ $means }}</span><em><i class="bi bi-arrow-return-right"></i> {{ $todo }}</em></div><strong>{{ $s['count'] }}</strong></a>
            @endforeach
        </section>
    @endif
    @if($clear->isNotEmpty())
        <section class="lc-clear">
            <h3><i class="bi bi-check2-circle"></i> {{ $clear->count() }} {{ Str::plural('check', $clear->count()) }} clear in this period</h3>
            <div>@foreach($clear as $s)<a href="{{ $q($s['report']) }}"><i class="bi bi-check2"></i>{{ $s['label'] }}</a>@endforeach</div>
        </section>
    @endif
    </div>
    </div>

    <div class="lc-sec">Detailed reports <small>same filters apply · <a href="{{ route('admin.reports.index') }}" style="color:var(--ef-gold);font-weight:800">All reports →</a></small></div>
    <section class="lc-reps">
        @foreach($groups as $g => $keys)
            <div class="lc-rg"><h3>{{ $g }}</h3>
                @foreach($keys as $k)@if(isset($reports[$k]))<a href="{{ $q($k) }}">{{ $reports[$k] }}<i class="bi bi-chevron-right"></i></a>@endif @endforeach
            </div>
        @endforeach
    </section>
</div>
</x-admin-layout>
