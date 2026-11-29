<x-admin-layout title="Purchase Suggestions">
@include('inventory._styles')
@php
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $toBuy = $suggestions->where('covered', false);
    $counts0 = null;
    $counts = [
        'all' => $toBuy->count(),
        'urgent' => $toBuy->where('priority', 'urgent')->count(),
        'high' => $toBuy->where('priority', 'high')->count(),
        'normal' => $toBuy->where('priority', 'normal')->count(),
        'empty' => $toBuy->where('priority', 'empty')->count(),
        'covered' => $suggestions->where('covered', true)->count(),
    ];
    $estimate = $toBuy->sum(fn ($i) => (float) ($i->average_cost ?? 0) * (float) $i->suggested_quantity);
    // lanes, most important first: what to buy now → running low → out but not used lately → already coming
    $empty = $toBuy->where('priority', 'empty');
    $lanes = [
        'now' => ['Buy now', 'Ran out and the kitchen is using it', 'bi-exclamation-octagon-fill', 'var(--ef-danger)', $toBuy->where('priority', 'urgent')],
        'low' => ['Running low', 'Below the minimum level', 'bi-arrow-down-circle-fill', 'color-mix(in srgb,var(--ef-amber) 80%,#000)', $toBuy->whereIn('priority', ['high', 'normal'])],
        'ranout' => ['Ran out', 'Had stock before, now empty — not used in '.\App\Services\PurchasePlanningService::USAGE_DAYS.' days', 'bi-box-seam', 'color-mix(in srgb,var(--ef-gold) 75%,#000)', $empty->where('never_stocked', false)],
        'never' => ['Never stocked', 'In the catalogue but never bought yet', 'bi-journal-plus', 'var(--ef-bluegray)', $empty->where('never_stocked', true)],
        'covered' => ['Already on order', 'Already bought or planned — no need to add them; tick only if you need extra', 'bi-truck', 'var(--ef-info)', $suggestions->where('covered', true)],
    ];
    $nNow = $lanes['now'][4]->count(); $nLow = $lanes['low'][4]->count(); $nRan = $lanes['ranout'][4]->count(); $nNever = $lanes['never'][4]->count(); $nIdle = $nRan + $nNever;
    $estNeeded = $lanes['now'][4]->concat($lanes['low'][4])->sum(fn ($i) => (float) ($i->average_cost ?? 0) * (float) $i->suggested_quantity);
    $verdict = match (true) {
        $nNow > 0 => ['bad', 'bi-exclamation-octagon-fill', $nNow.' '.Str::plural('item', $nNow).' to buy now'.($nLow ? ' · '.$nLow.' running low' : ''), 'They ran out while the kitchen is still using '.($nNow === 1 ? 'it' : 'them').'. Tick and create a plan today.'],
        $nLow > 0 => ['warn', 'bi-arrow-down-circle-fill', $nLow.' '.Str::plural('item', $nLow).' running low', 'Below their minimum level — plan the purchase before they run out.'],
        $trackedCount === 0 => ['setup', 'bi-sliders', 'Reorder levels are not set yet', 'No item has a minimum stock level, so the system cannot tell what is urgent. '.($nRan ? $nRan.' '.Str::plural('item', $nRan).' ran out' : 'Nothing has run out').($nNever ? ' and '.$nNever.' '.Str::plural('item', $nNever).($nNever === 1 ? ' was' : ' were').' never stocked' : '').'. Set a minimum on items you always keep — they will then show here as “running low” automatically.'],
        default => ['ok', 'bi-check-circle-fill', 'Nothing urgent to buy', 'Every item with a minimum level is above it.'.($nIdle ? ' Below are '.$nIdle.' items with no minimum that are empty — add them only if needed.' : '')],
    };
@endphp
@push('styles')
<style>
/* verdict + lanes */
.sg-verdict{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--v) 45%,var(--ef-ink)))}
.sg-verdict[data-v=setup]{--v:var(--ef-gold)}
.sg-verdict[data-v=bad]{--v:var(--ef-danger)}.sg-verdict[data-v=warn]{--v:var(--ef-amber)}.sg-verdict[data-v=ok]{--v:var(--ef-emerald)}
.sg-verdict>.bi{font-size:2rem;color:color-mix(in srgb,var(--v) 55%,#fff)}
.sg-verdict h1{margin:0;font-size:1.35rem;font-weight:800;color:#fff}
.sg-verdict p{margin:3px 0 0;font-size:.85rem;color:rgba(255,255,255,.78);max-width:760px}
.sg-verdict .sg-est{margin-left:auto;text-align:right;white-space:nowrap}
.sg-verdict .sg-est small{display:block;font-size:.7rem;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.6);font-weight:800}
.sg-verdict .sg-est b{font-size:1.4rem}
@media (max-width:639.98px){.sg-verdict{flex-wrap:wrap;padding:14px}.sg-verdict h1{font-size:1.1rem}.sg-verdict>.bi{font-size:1.5rem}.sg-verdict .sg-est{margin-left:0;text-align:left}}
.sg-lanes{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}
.sg-lane{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--ef-border);border-left:4px solid var(--acc);border-radius:12px;background:var(--ef-surface);cursor:pointer;text-align:left;font:inherit;color:var(--ef-ink);min-width:0}
.sg-lane strong{flex:0 0 auto;font-size:1.35rem;font-weight:800;color:var(--acc);font-variant-numeric:tabular-nums;min-width:28px}
.sg-lane span{display:flex;flex-direction:column;min-width:0;font-size:.82rem;font-weight:750}
.sg-lane small{font-size:.7rem;font-weight:600;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sg-lane-ic{flex:0 0 auto;width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--acc) 12%,transparent);color:var(--acc);font-size:1rem}
.sg-lane{flex-wrap:nowrap}
.sg-lane span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media (max-width:1599.98px){.sg-lane small{display:none}.sg-lane strong{font-size:1.2rem}.sg-lane-ic{display:none}.sg-lane{gap:8px;padding:10px}}.sg-lane:hover{border-color:var(--acc)}
.sg-lane.--zero{opacity:.55}.sg-lane.--zero strong{color:var(--ef-faint)}
.sg-lane.--on{background:color-mix(in srgb,var(--acc) 8%,var(--ef-surface));box-shadow:0 0 0 1.5px var(--acc) inset}
@media (max-width:1199.98px){.sg-lanes{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:899.98px){.sg-lanes{grid-template-columns:repeat(2,minmax(0,1fr))}.sg-lane:last-child{grid-column:1/-1}.sg-lane-ic{width:28px;height:28px}.sg-lane small{display:none}.sg-gh small{display:none}.sg-acts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));width:100%}.sg-acts .sg-btn{min-height:38px;font-size:.76rem;padding:6px 8px}}
.sg-gh{display:flex;align-items:center;gap:8px;padding:9px 14px;border-top:1px solid var(--ef-border);background:color-mix(in srgb,var(--acc) 7%,var(--ef-bg-subtle));font-size:.8rem;font-weight:800;color:var(--ef-ink);position:sticky;top:0;z-index:2}
.sg-gh .bi{color:var(--acc)}
.sg-gh small{font-weight:600;color:var(--ef-muted)}
.sg-gh b{background:var(--acc);color:#fff;border-radius:999px;padding:0 8px;font-size:.7rem}
.sg-gh button{margin-left:auto;border:1px solid var(--ef-border);background:var(--ef-surface);border-radius:999px;padding:3px 10px;font-size:.74rem;font-weight:750;color:var(--ef-ink);cursor:pointer;white-space:nowrap}
.sg-gh[hidden]{display:none}
.sg-meter{display:block;height:5px;border-radius:3px;background:var(--ef-bg-subtle);margin-top:4px;overflow:hidden;max-width:110px}
.sg-meter i{display:block;height:100%;width:var(--w);background:var(--mc,var(--ef-amber))}
.sg-row.--covered{background:color-mix(in srgb,var(--ef-info) 4%,var(--ef-surface));--tone:var(--ef-info)}
.sg-row.--covered .sg-n>b{color:var(--ef-ink-2)}
.sg-from{display:flex;flex-direction:column;gap:3px;margin-top:5px}
.sg-from a{display:inline-flex;align-items:center;gap:6px;align-self:flex-start;max-width:100%;padding:3px 9px;border-radius:8px;background:color-mix(in srgb,var(--ef-info) 9%,transparent);color:color-mix(in srgb,var(--ef-info) 80%,#000);font-size:.74rem;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sg-from a:hover{background:color-mix(in srgb,var(--ef-info) 16%,transparent)}
.sg-from em{font-style:normal;color:var(--ef-muted);margin-left:2px}
.sg-warn{display:none;margin-top:6px;padding:6px 10px;border-radius:8px;background:color-mix(in srgb,var(--ef-amber) 14%,transparent);color:color-mix(in srgb,var(--ef-amber) 62%,#000);font-size:.76rem;font-weight:650}
.sg-row.--sel .sg-warn{display:block}
.sg-n .sg-warn b,.sg-n .sg-from b{display:inline;font-size:inherit}
.sg-row.--covered.--sel{background:color-mix(in srgb,var(--ef-amber) 7%,var(--ef-surface));--tone:var(--ef-amber)}
.sg-sug .--cov{font-size:.82rem;color:color-mix(in srgb,var(--ef-info) 80%,#000);display:inline-flex;gap:4px;align-items:center}
.sg-sug .--you{font-size:.8rem;font-weight:750;color:var(--ef-bluegray)}
/* Purchase suggestions — list-page standard (sg-*): filter tiles, search + category chips, select → plan. */
.sg{display:flex;flex-direction:column;gap:14px;max-width:1500px;padding-bottom:84px}
.sg-head{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px 16px;padding-bottom:12px;border-bottom:1px solid var(--ef-border)}
.sg-head h1{margin:0;font-size:1.45rem;font-weight:800;letter-spacing:-.02em;color:var(--ef-ink)}
.sg-head p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted);max-width:780px}
.sg-head p b{color:var(--ef-ink)}
.sg-acts{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.sg-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 14px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap;cursor:pointer}
.sg-btn:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.sg-btn .bi{color:var(--ef-gold)}
.sg-btn.--main{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.sg-btn.--main .bi{color:var(--ef-gold-hi)}
.sg-btn:disabled{opacity:.45;cursor:not-allowed}
@media (max-width:639.98px){.sg-head h1{font-size:1.25rem}.sg-acts{width:100%}.sg-acts .sg-btn{flex:1}}
.sg-q{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.sg-qi{position:relative;display:flex;flex-direction:column;gap:2px;padding:11px 14px;color:var(--ef-ink);border:0;text-align:left;font:inherit;cursor:pointer;min-width:0;background:linear-gradient(var(--tint),var(--tint)),var(--ef-surface)}
.sg-qi small{display:flex;align-items:center;gap:6px;font-size:.72rem;font-weight:700;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sg-qi small .bi{color:var(--acc)}
.sg-qi strong{font-size:1.35rem;font-weight:800;color:var(--acc);line-height:1.15}
.sg-qi.--zero strong{color:var(--ef-faint)}
.sg-qi.--on::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:var(--acc)}
@media (max-width:899.98px){.sg-q{grid-template-columns:repeat(2,minmax(0,1fr))}.sg-qi[data-f=all],.sg-qi[data-f=covered]{grid-column:1/-1}.sg-qi strong{font-size:1.15rem}}
.sg-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);min-width:0;overflow:hidden;border-top:3px solid var(--ef-gold)}
.sg-bar{padding:10px 12px;border-bottom:1px solid var(--ef-border);display:flex;flex-direction:column;gap:8px}
.sg-search{position:relative;margin:0}
.sg-search .bi{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--ef-faint)}
.sg-search input{width:100%;min-height:42px;padding:6px 12px 6px 36px;border-radius:10px;border:1px solid var(--ef-border);font-size:16px;background:var(--ef-surface)}
.sg-cats{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none}
.sg-cats::-webkit-scrollbar{display:none}

.sg-cat{flex:0 0 auto;min-height:32px;padding:0 12px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.78rem;font-weight:700;color:var(--ef-ink-2);cursor:pointer}
.sg-cat.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.sg-th,.sg-row{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:6px 12px;align-items:center;padding:11px 14px}
.sg-th{display:none}
.sg-row{border-top:1px solid var(--ef-border);border-left:3px solid var(--tone,transparent);cursor:pointer}
.sg-row[hidden]{display:none}
.sg-row:hover{background:var(--ef-bg-subtle)}
.sg-row.--sel{background:color-mix(in srgb,var(--ef-gold) 7%,transparent)}
.sg-row[data-p=urgent]{--tone:var(--ef-danger)}
.sg-row[data-p=high]{--tone:var(--ef-amber)}
.sg-row[data-p=normal]{--tone:var(--ef-amber)}
.sg-row[data-p=empty]{--tone:var(--ef-border-strong)}
.sg-row[data-p=low]{--tone:var(--ef-info);opacity:.75}
.sg-row input[type=checkbox]{width:20px;height:20px;accent-color:var(--ef-gold)}
.sg-n b{display:block;font-size:.92rem;font-weight:750}
.sg-n b a{color:inherit;text-decoration:none}
.sg-n b a:hover{text-decoration:underline}
.sg-ta{font-weight:600;color:var(--ef-ink-2);font-size:.88rem;margin-left:4px}
.sg-n small{display:block;font-size:.74rem;color:var(--ef-muted)}
.sg-c{font-size:.82rem;white-space:nowrap;font-variant-numeric:tabular-nums}
.sg-c small{display:block;font-size:.7rem;color:var(--ef-muted)}
.sg-sug{text-align:right;white-space:nowrap}
.sg-sug b{font-size:1.05rem;font-weight:800;font-variant-numeric:tabular-nums}
.sg-sug small{display:block;font-size:.7rem;color:var(--ef-muted)}
.sg-chip{display:inline-block;padding:1px 7px;border-radius:7px;font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.03em}
.sg-chip.--urgent{background:color-mix(in srgb,var(--ef-danger) 10%,transparent);color:var(--ef-danger)}
.sg-chip.--high{background:color-mix(in srgb,var(--ef-amber) 12%,transparent);color:color-mix(in srgb,var(--ef-amber) 62%,#000)}
.sg-chip.--normal{background:color-mix(in srgb,var(--ef-gold) 15%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.sg-chip.--empty{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.sg-chip.--low{background:color-mix(in srgb,var(--ef-info) 12%,transparent);color:color-mix(in srgb,var(--ef-info) 75%,#000)}
.sg-m{grid-column:2/-1;display:flex;flex-wrap:wrap;gap:4px 12px;font-size:.74rem;color:var(--ef-muted)}
.sg-c-stock,.sg-c-use,.sg-c-coming,.sg-c-cost{display:none}
@media (min-width:1100px){
  .sg-th,.sg-row{grid-template-columns:30px minmax(200px,1fr) 120px 120px 130px 110px 120px;gap:12px}
  .sg-th{display:grid;padding:8px 14px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
  .sg-th .--r{text-align:right}
  .sg-c-stock,.sg-c-use,.sg-c-coming,.sg-c-cost{display:block}
  .sg-c-cost{text-align:right}
  .sg-m{display:none}
}
.sg-empty{padding:34px 16px;text-align:center;color:var(--ef-muted);font-size:.9rem}
.sg-empty .bi{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
.sg-note{border:1px dashed var(--ef-border-strong);border-radius:12px;padding:10px 14px;font-size:.82rem;color:var(--ef-muted);background:var(--ef-surface)}
.sg-note b{color:var(--ef-ink)}
.sg-go{position:fixed;left:0;right:0;bottom:0;z-index:60;display:flex;gap:10px;align-items:center;justify-content:flex-end;padding:10px 16px calc(10px + env(safe-area-inset-bottom,0px));background:var(--ef-surface);border-top:1px solid var(--ef-border);box-shadow:0 -6px 20px rgba(19,17,16,.08)}
@media (min-width:992px){.sg-go{left:var(--sb-width,280px)}}
.sg-go span{margin-right:auto;font-size:.84rem;color:var(--ef-muted)}
.sg-go span b{color:var(--ef-ink)}
</style>
@endpush

<form method="GET" action="{{ route('inventory.plans.create') }}" class="sg ic-wrap" id="sgPage">
    <header class="sg-verdict" data-v="{{ $verdict[0] }}">
        <i class="bi {{ $verdict[1] }}"></i>
        <div style="min-width:0"><h1>{{ $verdict[2] }}</h1><p>{{ $verdict[3] }}</p></div>
        @if($estNeeded > 0)<div class="sg-est"><small>Est. cost of needed</small><b>₹{{ number_format($estNeeded, 0) }}</b></div>@endif
    </header>
    <div class="sg-acts" style="margin-left:0;justify-content:flex-end;margin-top:-4px">
        <a href="{{ route('inventory.plans.index') }}" class="sg-btn"><i class="bi bi-cart3"></i> Purchase plans</a>
        @if(auth()->user()->isAdmin() || auth()->user()->isManager() || auth()->user()->isStorekeeper())<a href="{{ route('inventory.stock', ['show' => 'low']) }}" class="sg-btn"><i class="bi bi-boxes"></i> Stock</a>@endif
        @if(auth()->user()->isAdmin() && ($nIdle || $trackedCount === 0))<a href="{{ route('admin.inventory.items.index') }}" class="sg-btn {{ $trackedCount === 0 ? '--main' : '' }}"><i class="bi bi-sliders"></i> Set minimum levels</a>@endif
    </div>

    <nav class="sg-lanes" aria-label="Show">
        @foreach($lanes as $k => [$label, $sub, $icon, $acc, $items])
            <button type="button" class="sg-lane {{ $items->count() ? '' : '--zero' }}" data-f="{{ $k }}" style="--acc:{{ $acc }}" title="{{ $sub }}">
                <i class="bi {{ $icon }} sg-lane-ic"></i><strong>{{ $items->count() }}</strong><span>{{ $label }}<small>{{ $sub }}</small></span>
            </button>
        @endforeach
    </nav>

    <section class="sg-panel" aria-label="Suggested items">
        @if($suggestions->isNotEmpty())
            <div class="sg-bar">
                <label class="sg-search"><i class="bi bi-search"></i><input type="search" placeholder="Search — English, தமிழ், Tanglish (e.g. mundhiri, badam)" data-q aria-label="Search items" autocomplete="off"></label>
                @if($categories->count() > 1)
                    <div class="sg-cats" role="group" aria-label="Category">
                        <button type="button" class="sg-cat --on" data-cat="">All</button>
                        @foreach($categories as $c)<button type="button" class="sg-cat" data-cat="{{ $c->id }}">{{ $c->name }}</button>@endforeach
                    </div>
                @endif
            </div>
            <div class="sg-th" aria-hidden="true">
                <span><input type="checkbox" data-all aria-label="Select all shown" style="width:18px;height:18px;accent-color:var(--ef-gold)"></span>
                <span>Item</span><span>Stock</span><span>Used {{ \App\Services\PurchasePlanningService::USAGE_DAYS }}d</span><span>Coming</span><span class="--r">Suggested</span><span class="--r">Est. cost</span>
            </div>
        @endif
        @forelse($lanes as $lk => [$label, $sub, $icon, $acc, $laneItems])
            @continue($laneItems->isEmpty())
            @php $fold = $lk === 'never' || ($lk === 'covered' && ($nNow + $nLow + $nRan) > 0) || ($lk === 'ranout' && ($nNow + $nLow) > 0); @endphp
            <div class="sg-gh" data-gh="{{ $lk }}" style="--acc:{{ $acc }}" @if($fold) data-fold @endif>
                <i class="bi {{ $icon }}"></i> {{ $label }} <b>{{ $laneItems->count() }}</b> <small>{{ $sub }}</small>
                @if($fold)<button type="button" data-unfold="{{ $lk }}">Show</button>@endif
            </div>
            @foreach($laneItems as $item)
            @php $cost = (float) ($item->average_cost ?? 0) * (float) $item->suggested_quantity; @endphp
            <label class="sg-row" data-row data-id="{{ $item->id }}" data-p="{{ $item->priority }}" data-lane="{{ $lk }}" data-covered="{{ $item->covered ? 1 : 0 }}" @class(['--covered' => $item->covered]) data-cat="{{ $item->inventory_category_id }}"
                   data-s="{{ mb_strtolower($item->name.' '.$item->name_ta) }}" data-cost="{{ $cost }}">
                <input type="checkbox" name="pick[]" value="{{ $item->id }}" aria-label="Select {{ $item->name }}">
                <span class="sg-n">
                    <b>@if(auth()->user()->isAdmin())<a href="{{ route('admin.inventory.items.show', $item) }}" onclick="event.stopPropagation()">{{ $item->name }}</a>@else {{ $item->name }} @endif @if($item->name_ta) <span class="sg-ta" lang="ta">{{ $item->name_ta }}</span>@endif</b>
                    <small>@if($item->covered)<span class="sg-chip --low"><i class="bi bi-truck"></i> on order</span> Enough is coming — no need to add @elseif($lk === 'never')Never bought @elseif($lk === 'ranout')Empty since {{ $item->last_moved_at?->format('d M') }} @else<span class="sg-chip --{{ $item->priority }}">{{ $item->priority }}</span> {{ $item->reason }} @endif @if($item->category) · {{ $item->category->name }}@endif</small>
                    @if($item->coming_from)
                        <span class="sg-from">
                            @foreach($item->coming_from as $c)
                                <a href="{{ $c['url'] }}" onclick="event.stopPropagation()" title="Open {{ $c['ref'] }}"><i class="bi {{ $c['kind'] === 'purchase' ? 'bi-truck' : 'bi-cart3' }}"></i> <b>{{ $q($c['qty']) }} {{ $item->unit }}</b> on {{ $c['ref'] }} · {{ \Illuminate\Support\Str::limit($c['who'], 24) }} <em>{{ $c['status'] }}</em></a>
                            @endforeach
                        </span>
                    @endif
                    @if($item->covered)<span class="sg-warn"><i class="bi bi-exclamation-triangle-fill"></i> Already {{ $q($item->on_order + $item->in_plans) }} {{ $item->unit }} coming — ticking adds <b>more</b> on top. Only do this if you need extra.</span>@endif
                </span>
                <span class="sg-c sg-c-stock">{{ $q($item->current_stock) }} {{ $item->unit }}@if($item->tracked)@php $target = (float) ($item->maximum_stock > 0 ? $item->maximum_stock : $item->minimum_stock * 2); @endphp<span class="sg-meter" title="stock vs target"><i style="--w:{{ $target > 0 ? min(100, max(3, round($item->current_stock / $target * 100))) : 0 }}%;--mc:{{ $item->current_stock <= 0 ? 'var(--ef-danger)' : 'var(--ef-amber)' }}"></i></span><small>min {{ $q($item->minimum_stock) }}@if($item->maximum_stock > 0) · max {{ $q($item->maximum_stock) }}@endif</small>@else<small>no minimum set</small>@endif</span>
                <span class="sg-c sg-c-use">{{ $item->used_recent > 0 ? $q($item->used_recent).' '.$item->unit : '—' }}</span>
                <span class="sg-c sg-c-coming">@if($item->on_order > 0){{ $q($item->on_order) }} on order @endif @if($item->in_plans > 0)<small>{{ $q($item->in_plans) }} in plans</small>@endif @if(! $item->on_order && ! $item->in_plans)—@endif</span>
                <span class="sg-sug">@if($item->covered)<b class="--cov"><i class="bi bi-check2-circle"></i> covered</b><small>{{ $q($item->on_order + $item->in_plans) }} {{ $item->unit }} coming</small>@elseif($item->suggested_quantity === null)<b class="--you">set qty</b><small>{{ $item->unit }}</small>@else<b>{{ $q($item->suggested_quantity) }}</b><small>{{ $item->unit }}</small>@endif</span>
                <span class="sg-c sg-c-cost">{{ $cost > 0 ? '₹'.number_format($cost, 0) : '—' }}</span>
                <span class="sg-m">
                    <span>Stock {{ $q($item->current_stock) }} {{ $item->unit }}</span>
                    @if($item->used_recent > 0)<span>used {{ $q($item->used_recent) }}</span>@endif
                    @if($item->on_order > 0 || $item->in_plans > 0)<span>coming {{ $q($item->on_order + $item->in_plans) }}</span>@endif
                    @if($cost > 0)<span>≈ ₹{{ number_format($cost, 0) }}</span>@endif
                </span>
            </label>
            @endforeach
        @empty
            <div class="sg-empty"><i class="bi bi-check-circle" style="color:var(--ef-emerald)"></i>Nothing to buy right now — no item is below its minimum and nothing in use has run out.</div>
        @endforelse
        <div class="sg-empty" data-none hidden><i class="bi bi-search"></i>No items match.</div>
    </section>

    @if($suggestions->isNotEmpty())
        <div class="sg-go">
            <span><b data-sel>0</b> selected · est. <b data-est>₹0</b> · total to buy ≈ ₹{{ number_format($estimate, 0) }}</span>
            <button type="submit" class="sg-btn --main" data-go disabled><i class="bi bi-cart-plus"></i> Create plan with selected</button>
        </div>
    @endif
</form>

@push('scripts')
<script>
(() => {
    const page = document.getElementById('sgPage'); if (!page) return;
    const rows = [...page.querySelectorAll('[data-row]')], q = page.querySelector('[data-q]'), all = page.querySelector('[data-all]');
    let f = '', cat = '', smart = null, timer, seq = 0;
    const open = new Set([...page.querySelectorAll('[data-gh]:not([data-fold])')].map(h => h.dataset.gh));
    // Tamil / Tanglish / aliases / near-spellings: ask the shared item search (same engine as the item pickers)
    const searchUrl = @json(route('inventory.items.search'));
    function smartSearch(t) {
        clearTimeout(timer);
        if (t.length < 2) { smart = null; return apply(); }
        const my = ++seq;
        timer = setTimeout(async () => {
            try {
                const r = await fetch(searchUrl + '?limit=25&q=' + encodeURIComponent(t), { headers: { Accept: 'application/json' } });
                const d = r.ok ? await r.json() : { results: [] };
                if (my === seq) { smart = new Set((d.results || []).map(x => String(x.id))); apply(); }
            } catch (e) { /* offline: plain text match still works */ }
        }, 250);
    }
    const ok = (r, t) => f ? r.dataset.lane === f : (open.has(r.dataset.lane) || !!t || !!cat);   // folded lanes open on search / category / lane click
    function apply() {
        const t = (q?.value || '').trim().toLowerCase(); let n = 0;
        rows.forEach(r => { const v = ok(r, t) && (!cat || r.dataset.cat === cat) && (!t || r.dataset.s.includes(t) || (smart && smart.has(r.dataset.id))); r.hidden = !v; if (v) n++; });
        const none = page.querySelector('[data-none]'); if (none) none.hidden = n > 0 || !rows.length;
        page.querySelectorAll('[data-f]').forEach(b => b.classList.toggle('--on', b.dataset.f === f));
        page.querySelectorAll('[data-gh]').forEach(h => {
            const lane = h.dataset.gh, any = rows.some(r => r.dataset.lane === lane && !r.hidden), btn = h.querySelector('[data-unfold]');
            h.hidden = !any && !(btn && (!f || f === lane) && !t && !cat);
            if (btn) btn.textContent = any ? 'Hide' : 'Show ' + rows.filter(r => r.dataset.lane === lane).length;
        });
        page.querySelectorAll('[data-cat]').forEach(b => { if (b.classList.contains('sg-cat')) b.classList.toggle('--on', b.dataset.cat === cat); });
        sync();
    }
    function sync() {
        let c = 0, est = 0;
        rows.forEach(r => { const cb = r.querySelector('input'); r.classList.toggle('--sel', cb.checked); if (cb.checked) { c++; est += +r.dataset.cost || 0; } });
        page.querySelector('[data-sel]').textContent = c;
        page.querySelector('[data-est]').textContent = '₹' + Math.round(est).toLocaleString('en-IN');
        page.querySelector('[data-go]').disabled = c === 0;
        if (all) { const vis = rows.filter(r => !r.hidden && (r.dataset.covered === '0' || f === 'covered')); all.checked = vis.length > 0 && vis.every(r => r.querySelector('input').checked); }
    }
    page.querySelectorAll('[data-f]').forEach(b => b.addEventListener('click', () => { f = f === b.dataset.f ? '' : b.dataset.f; apply(); page.querySelector('.sg-panel').scrollIntoView({behavior: 'smooth', block: 'start'}); }));
    page.querySelectorAll('[data-unfold]').forEach(b => b.addEventListener('click', e => { e.preventDefault(); const l = b.dataset.unfold; open.has(l) ? open.delete(l) : open.add(l); apply(); }));
    page.querySelectorAll('.sg-cat').forEach(b => b.addEventListener('click', () => { cat = b.dataset.cat; apply(); }));
    q?.addEventListener('input', () => { apply(); smartSearch(q.value.trim()); });
    all?.addEventListener('change', () => { rows.forEach(r => { const cb = r.querySelector('input'); if (!r.hidden && (r.dataset.covered === '0' || f === 'covered')) cb.checked = all.checked; }); sync(); });   // on-order items only when that lane is shown
    page.addEventListener('change', e => { if (e.target.name === 'pick[]') sync(); });
    apply();
})();
</script>
@endpush
</x-admin-layout>
