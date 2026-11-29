<x-admin-layout :title="$data['title']">
@include('inventory._styles')
@php
    $tz = 'Asia/Kolkata';
    $rows = collect($data['rows'])->reverse()->values();   // newest first on screen; CSV stays chronological
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $rs = fn ($v) => '₹'.number_format((float) $v, 0);
    // group movement types into 4 buckets for the summary
    $bucket = fn ($t) => match ($t) {
        'purchase', 'purchase_receipt' => 'in',
        'usage', 'material_issue', 'transfer' => 'out',
        'material_return' => 'ret',
        'wastage' => 'waste',
        default => 'adj',
    };
    $meta = [
        'in' => ['Received', 'bi-box-arrow-in-down', 'var(--ef-emerald)'],
        'out' => ['Issued / used', 'bi-box-arrow-up', 'var(--ef-info)'],
        'ret' => ['Returned', 'bi-arrow-counterclockwise', 'var(--ef-teal)'],
        'waste' => ['Wastage', 'bi-trash3', 'var(--ef-danger)'],
        'adj' => ['Adjust / reversal', 'bi-sliders', 'var(--ef-bluegray)'],
    ];
    $sum = [];
    foreach ($meta as $k => $_) { $g = $rows->filter(fn ($r) => $bucket($r['_type']) === $k); $sum[$k] = ['n' => $g->count(), 'v' => $g->sum('_value')]; }
    $valIn = $rows->where('_signed', '>', 0)->sum('_value');
    $valOut = $rows->where('_signed', '<', 0)->sum('_value');
    $types = $rows->groupBy('_type')->map->count()->sortDesc();
    $days = $rows->groupBy(fn ($r) => $r['_at']->toDateString());
    $top = $rows->groupBy('_item_id')->map(fn ($g) => ['name' => $g->first()['item'], 'ta' => $g->first()['_item_ta'], 'n' => $g->count(), 'v' => $g->sum('_value'), 'id' => $g->first()['_item_id']])->sortByDesc('v')->take(6);
    $today = now($tz)->toDateString();
    $periods = ['Today' => [$today, $today], '7 days' => [now($tz)->subDays(6)->toDateString(), $today], '30 days' => [now($tz)->subDays(29)->toDateString(), $today], 'This month' => [now($tz)->startOfMonth()->toDateString(), $today]];
    $from = $f['from'] ?? now($tz)->subDays(29)->toDateString();
    $to = $f['to'] ?? $today;
    $base = array_filter(\Illuminate\Support\Arr::except($f, ['from', 'to']));
@endphp
@push('styles')
<style>
.mv{max-width:1500px}
.mv-per{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.mv-per a{padding:6px 12px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.8rem;font-weight:700;color:var(--ef-ink);text-decoration:none}
.mv-per a.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.mv-per span{font-size:.78rem;color:var(--ef-muted);margin-left:auto}
.mv-k{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.mv-ki{display:flex;flex-direction:column;gap:2px;padding:12px 14px;background:linear-gradient(color-mix(in srgb,var(--acc) 6%,transparent),color-mix(in srgb,var(--acc) 6%,transparent)),var(--ef-surface);border:0;text-align:left;cursor:pointer;color:var(--ef-ink);min-width:0}
.mv-ki small{display:flex;gap:6px;align-items:center;font-size:.72rem;font-weight:700;color:var(--ef-muted);white-space:nowrap}
.mv-ki small .bi{color:var(--acc)}
.mv-ki strong{font-size:1.3rem;font-weight:800;color:var(--acc);line-height:1.15}
.mv-ki em{font-style:normal;font-size:.74rem;color:var(--ef-muted)}
.mv-ki.--on{box-shadow:inset 0 -3px 0 var(--acc)}
.mv-ki.--net{--acc:var(--ef-ink);cursor:default}
@media (max-width:899.98px){.mv-k{grid-template-columns:repeat(2,minmax(0,1fr))}.mv-ki strong{font-size:1.1rem}}
.mv-grid{display:grid;gap:14px}
@media (min-width:1200px){.mv-grid{grid-template-columns:minmax(0,1fr) 320px;align-items:start}.mv-side{position:sticky;top:76px}}
.mv-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:10px 12px;border-bottom:1px solid var(--ef-border)}
.mv-bar input{flex:1 1 200px;min-height:40px;padding:6px 10px;border:1px solid var(--ef-border);border-radius:9px;font-size:16px;background:var(--ef-surface);color:var(--ef-ink)}
.mv-chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none}
.mv-chip{flex:0 0 auto;padding:4px 10px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.76rem;font-weight:700;color:var(--ef-muted);cursor:pointer}
.mv-chip.--on{background:var(--ef-ink);color:#fff;border-color:var(--ef-ink)}
.mv-day{display:flex;gap:10px;align-items:center;padding:8px 14px;background:var(--ef-bg-subtle);border-top:1px solid var(--ef-border);font-size:.8rem;font-weight:800;position:sticky;top:60px;z-index:1}
.mv-day span{margin-left:auto;font-weight:700;color:var(--ef-muted);display:flex;gap:10px}
.mv-day .--p{color:var(--ef-emerald-dk)}.mv-day .--m{color:var(--ef-danger)}
.mv-r{display:grid;grid-template-columns:48px 34px minmax(0,1.3fr) 90px 76px 76px minmax(0,1.3fr) 24px;gap:10px;align-items:center;padding:9px 14px;border-top:1px solid var(--ef-border);font-size:.84rem;border-left:3px solid var(--acc)}
.mv-r:hover{background:color-mix(in srgb,var(--acc) 4%,transparent)}
.mv-tm{color:var(--ef-muted);font-variant-numeric:tabular-nums;font-size:.78rem}
.mv-ic{width:30px;height:30px;border-radius:9px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--acc) 12%,transparent);color:var(--acc)}
.mv-it b{display:block;font-weight:750;overflow-wrap:anywhere}
.mv-it small{display:block;color:var(--ef-muted);font-size:.74rem}
.mv-q{font-weight:800;text-align:right;font-variant-numeric:tabular-nums}
.mv-q.--p{color:var(--ef-emerald-dk)}.mv-q.--m{color:var(--ef-danger)}
.mv-bal,.mv-v{text-align:right;font-variant-numeric:tabular-nums;color:var(--ef-muted);font-size:.8rem}
.mv-bal b{color:var(--ef-ink)}
.mv-ref{font-size:.76rem;color:var(--ef-muted);overflow-wrap:anywhere}
.mv-ref b{color:var(--ef-ink);font-weight:700}
.mv-h{display:grid;grid-template-columns:48px 34px minmax(0,1.3fr) 90px 76px 76px minmax(0,1.3fr) 24px;gap:10px;padding:8px 14px 8px 17px;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-faint)}
.mv-h .--r{text-align:right}
@media (max-width:899.98px){
 .mv-h{display:none}
 .mv-r{grid-template-columns:34px minmax(0,1fr) auto;grid-template-areas:"ic it q" "ic ref v";gap:2px 10px}
 .mv-ic{grid-area:ic}.mv-it{grid-area:it}.mv-q{grid-area:q}.mv-ref{grid-area:ref}.mv-v{grid-area:v}
 .mv-tm,.mv-bal,.mv-go{display:none}
 .mv-day{top:56px}
}
.mv-top{display:flex;flex-direction:column}
.mv-top a{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;padding:9px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink);font-size:.84rem}
.mv-top a:first-child{border-top:0}
.mv-top small{color:var(--ef-muted);font-size:.74rem}
.mv-top i{grid-column:1/-1;height:4px;border-radius:4px;background:var(--ef-bg-subtle);overflow:hidden}
.mv-top i::before{content:"";display:block;height:100%;width:var(--w);background:var(--ef-gold)}
.mv-r[hidden],.mv-day[hidden],.mv-empty[hidden]{display:none}
.mv-empty{padding:34px 16px;text-align:center;color:var(--ef-muted)}
.mv-empty .bi{display:block;font-size:2rem;color:var(--ef-faint)}
</style>
@endpush
<div class="ic-wrap mv">
    <div class="ic-head">
        <a class="ic-back" href="{{ route('inventory.reports.index', array_filter($f)) }}"><i class="bi bi-arrow-left"></i> Loss control</a>
        <h1>Stock movements</h1>
        <a class="ic-btn ic-btn--sm" href="{{ route('inventory.reports.show', [$report] + array_filter($f) + ['format' => 'csv']) }}"><i class="bi bi-download"></i> CSV</a>
    </div>
    <p class="ic-note" style="margin-top:-6px">Every change to stock — what came in, what went out, who did it and the stock left after.</p>
    <div class="ic-tabs">
        @foreach($reports as $k => $l)<a class="ic-tab {{ $k === $report ? '--on' : '' }}" href="{{ route('inventory.reports.show', [$k] + array_filter($f)) }}">{{ $l }}</a>@endforeach
    </div>

    <nav class="mv-per" aria-label="Period">
        @foreach($periods as $l => [$a, $b])
            <a href="{{ route('inventory.reports.show', [$report] + $base + ['from' => $a, 'to' => $b]) }}" class="{{ $from === $a && $to === $b ? '--on' : '' }}">{{ $l }}</a>
        @endforeach
        <span>{{ \Carbon\Carbon::parse($from)->format('d M') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
    </nav>
    <details class="ic-card" style="padding:0" @if(array_filter($base)) open @endif>
        <summary style="padding:10px 14px;cursor:pointer;font-weight:700;font-size:.86rem"><i class="bi bi-funnel"></i> Filters @if($base)<span class="ic-note">({{ count($base) }} active)</span>@endif</summary>
        <div style="padding:0 6px 6px">@include('inventory.reports._filters')</div>
    </details>

    <section class="mv-k" aria-label="Summary">
        @foreach($meta as $k => [$l, $i, $acc])
            <button type="button" class="mv-ki" data-b="{{ $k }}" style="--acc:{{ $acc }}">
                <small><i class="bi {{ $i }}"></i>{{ $l }}</small>
                <strong>{{ $rs($sum[$k]['v']) }}</strong>
                <em>{{ $sum[$k]['n'] }} {{ Str::plural('entry', $sum[$k]['n']) }}</em>
            </button>
        @endforeach
        <div class="mv-ki --net">
            <small><i class="bi bi-arrow-down-up"></i>Net stock value</small>
            <strong style="color:{{ $valIn - $valOut >= 0 ? 'var(--ef-emerald-dk)' : 'var(--ef-danger)' }}">{{ $valIn - $valOut >= 0 ? '+' : '−' }}{{ $rs(abs($valIn - $valOut)) }}</strong>
            <em>{{ $rows->count() }} movements · {{ $rows->pluck('_item_id')->unique()->count() }} items</em>
        </div>
    </section>

    <div class="mv-grid">
        <section class="ic-card" style="padding:0;overflow:hidden" aria-label="Ledger">
            <div class="mv-bar">
                <input type="search" id="mvSearch" placeholder="Search item, reference, person…" aria-label="Search movements">
                <div class="mv-chips" role="group" aria-label="Type">
                    <button type="button" class="mv-chip --on" data-t="">All {{ $rows->count() }}</button>
                    @foreach($types as $t => $n)<button type="button" class="mv-chip" data-t="{{ $t }}">{{ \App\Models\InventoryTransaction::typeLabels()[$t] ?? $t }} {{ $n }}</button>@endforeach
                </div>
            </div>
            @if($rows->isEmpty())
                <div class="mv-empty"><i class="bi bi-inbox"></i>No stock movements in this period. Try a longer period.</div>
            @else
                <div class="mv-h"><span>Time</span><span></span><span>Item · type</span><span class="--r">Qty</span><span class="--r">Stock after</span><span class="--r">Value</span><span>Reference · by</span><span></span></div>
                @foreach($days as $d => $g)
                    @php $dIn = $g->where('_signed', '>', 0)->sum('_value'); $dOut = $g->where('_signed', '<', 0)->sum('_value'); $dt = \Carbon\Carbon::parse($d); @endphp
                    <div class="mv-day" data-day>
                        <i class="bi bi-calendar3"></i>{{ $d === $today ? 'Today' : ($d === now($tz)->subDay()->toDateString() ? 'Yesterday' : $dt->format('D, d M')) }}
                        <span><em class="--n">{{ $g->count() }}</em>@if($dIn)<b class="--p">+{{ $rs($dIn) }}</b>@endif @if($dOut)<b class="--m">−{{ $rs($dOut) }}</b>@endif</span>
                    </div>
                    @foreach($g as $r)
                        @php [$bl, $bi, $acc] = $meta[$bucket($r['_type'])]; $s = $r['_signed']; @endphp
                        <div class="mv-r" data-t="{{ $r['_type'] }}" data-b="{{ $bucket($r['_type']) }}" data-s="{{ Str::lower($r['item'].' '.$r['_item_ta'].' '.$r['reference'].' '.$r['by'].' '.$r['notes']) }}" style="--acc:{{ $acc }}">
                            <span class="mv-tm">{{ $r['_at']->format('H:i') }}</span>
                            <span class="mv-ic" title="{{ $r['type'] }}"><i class="bi {{ $bi }}"></i></span>
                            <span class="mv-it"><b>{{ $r['item'] }}@if($r['_item_ta']) <small style="display:inline;font-weight:600">· {{ $r['_item_ta'] }}</small>@endif</b><small>{{ $r['type'] }}@if($r['_cat']) · {{ $r['_cat'] }}@endif</small></span>
                            <span class="mv-q {{ $s > 0 ? '--p' : ($s < 0 ? '--m' : '') }}">{{ $s > 0 ? '+' : ($s < 0 ? '−' : '') }}{{ $q(abs($s)) }} <small style="font-weight:600">{{ $r['_unit'] }}</small></span>
                            <span class="mv-bal">@if($r['balance'] !== null && $r['balance'] !== '')<b>{{ $q($r['balance']) }}</b>@else — @endif</span>
                            <span class="mv-v">{{ $r['_value'] ? $rs($r['_value']) : '—' }}</span>
                            <span class="mv-ref">@if($r['reference'])<b>{{ $r['reference'] }}</b> · @endif{{ $r['by'] }} <span class="d-md-none">· {{ $r['_at']->format('H:i') }}</span>@if($r['notes'])<br>{{ Str::limit($r['notes'], 80) }}@endif</span>
                            <span class="mv-go">@if($r['_link'])<a href="{{ $r['_link'] }}" aria-label="Open source"><i class="bi bi-box-arrow-up-right"></i></a>@endif</span>
                        </div>
                    @endforeach
                @endforeach
                <div class="mv-empty" id="mvNone" hidden><i class="bi bi-search"></i>No movements match.</div>
            @endif
        </section>

        <aside class="mv-side ic-card" style="padding:0;overflow:hidden" aria-label="Most moved items">
            <div style="padding:11px 14px;border-bottom:1px solid var(--ef-border);font-weight:800;font-size:.92rem"><i class="bi bi-bar-chart" style="color:var(--ef-gold)"></i> Most moved items <small class="ic-note">by value</small></div>
            <div class="mv-top">
                @php $mx = max(1, (float) $top->max('v')); @endphp
                @forelse($top as $t)
                    <a href="{{ route('inventory.reports.show', [$report] + array_filter($f) + ['item_id' => $t['id']]) }}" style="--w:{{ round($t['v'] / $mx * 100) }}%">
                        <span><b>{{ $t['name'] }}</b>@if($t['ta']) <small>{{ $t['ta'] }}</small>@endif</span>
                        <span style="text-align:right"><b>{{ $rs($t['v']) }}</b><br><small>{{ $t['n'] }} moves</small></span>
                        <i></i>
                    </a>
                @empty
                    <p class="ic-note" style="padding:14px">Nothing yet.</p>
                @endforelse
            </div>
        </aside>
    </div>
    @if(count($data['rows']) >= 5000)<p class="ic-note"><i class="bi bi-info-circle"></i> Showing the first 5,000 movements of this period — narrow the period or use CSV for everything.</p>@endif
</div>
@push('scripts')
<script>
(() => {
    const rows = [...document.querySelectorAll('.mv-r')], days = [...document.querySelectorAll('[data-day]')];
    const s = document.getElementById('mvSearch'), none = document.getElementById('mvNone');
    let type = '', bucket = '';
    const apply = () => {
        const t = (s?.value || '').trim().toLowerCase(); let shown = 0;
        rows.forEach(r => { const ok = (!type || r.dataset.t === type) && (!bucket || r.dataset.b === bucket) && (!t || r.dataset.s.includes(t)); r.hidden = !ok; if (ok) shown++; });
        days.forEach(d => { let n = d.nextElementSibling, any = false; while (n && n.classList.contains('mv-r')) { if (!n.hidden) any = true; n = n.nextElementSibling; } d.hidden = !any; });
        if (none) none.hidden = shown > 0;
    };
    s?.addEventListener('input', apply);
    document.querySelectorAll('.mv-chip').forEach(c => c.addEventListener('click', () => {
        document.querySelectorAll('.mv-chip').forEach(x => x.classList.toggle('--on', x === c)); type = c.dataset.t; apply();
    }));
    document.querySelectorAll('.mv-ki[data-b]').forEach(k => k.addEventListener('click', () => {
        bucket = bucket === k.dataset.b ? '' : k.dataset.b;
        document.querySelectorAll('.mv-ki[data-b]').forEach(x => x.classList.toggle('--on', x.dataset.b === bucket)); apply();
    }));
})();
</script>
@endpush
</x-admin-layout>
