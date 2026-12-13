<x-admin-layout title="Store Stock">
@include('inventory._styles')

@push('styles')
<style>
/* Store stock — same language as Purchases / Material requests: header, connected colour strip,
   one panel (search + category chips + table on desktop / cards on phones). Filtering is instant (JS).
   Uses the full screen width: insights sit in a row above the table on laptops, in a side rail from 1500px. */
.st-page{max-width:none;display:flex;flex-direction:column;gap:14px}
.st-head{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px 16px;padding-bottom:12px;border-bottom:1px solid var(--ef-border)}
.st-head h1{margin:0;font-size:1.45rem;font-weight:800;letter-spacing:-.02em;color:var(--ef-ink)}
.st-head p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted)}
.st-head p b{color:var(--ef-ink)}
.st-head-act{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.st-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 14px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap;box-shadow:0 1px 2px rgba(19,17,16,.05)}
.st-btn:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.st-btn .bi{color:var(--ef-gold)}
.st-btn.--main{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.st-btn.--main .bi{color:#f0c97a}
@media (max-width:1499.98px){.st-head p .--long{display:none}}
@media (max-width:639.98px){.st-head h1{font-size:1.25rem}.st-head-act{width:100%;display:grid;grid-template-columns:repeat(4,minmax(0,1fr))}.st-btn{padding:6px;flex-direction:column;gap:2px;font-size:.7rem;min-height:52px}}

/* status strip = filters */
.st-tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden;box-shadow:0 1px 2px rgba(19,17,16,.04)}
.st-tile{position:relative;display:flex;flex-direction:column;gap:2px;padding:11px 14px;color:var(--ef-ink);text-decoration:none;min-width:0;background:linear-gradient(var(--tint,transparent),var(--tint,transparent)),var(--ef-surface)}
.st-tile:hover{color:var(--ef-ink);filter:brightness(.98)}
.st-tile small{display:flex;align-items:center;gap:6px;font-size:.72rem;font-weight:700;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.st-tile small .bi{color:var(--acc)}
.st-tile strong{font-size:1.35rem;font-weight:800;font-variant-numeric:tabular-nums;line-height:1.15;color:var(--acc)}
.st-tile.--zero strong{color:var(--ef-faint)}
.st-tile.--on::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:var(--acc)}
.st-tile[data-k=all]{--acc:var(--ef-ink)}
.st-tile[data-k=in]{--acc:var(--ef-emerald);--tint:rgba(30,122,60,.05)}
.st-tile[data-k=low]{--acc:#9a6413;--tint:rgba(200,144,42,.08)}
.st-tile[data-k=out]{--acc:var(--ef-danger);--tint:rgba(192,57,43,.05)}
.st-tile[data-k=incoming]{--acc:#2c5784;--tint:rgba(59,110,165,.06)}
.st-tile span{font-size:.72rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media (max-width:991.98px){.st-tile span{display:none}}
.st-tile:focus-visible{outline:2px solid var(--ef-emerald);outline-offset:-2px}
@media (max-width:719.98px){.st-tiles{grid-template-columns:repeat(3,minmax(0,1fr))}.st-tile{padding:8px 10px}.st-tile strong{font-size:1.15rem}.st-tile[data-k=incoming]{grid-column:span 2}}

/* layout: table + insights */
.st-body{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}
.st-side{display:grid;gap:14px;min-width:0}
@media (min-width:992px){
  .st-side{order:-1;grid-template-columns:repeat(3,minmax(0,1fr));align-items:stretch}
  .st-side .st-card-b{max-height:212px;overflow-y:auto}
  .st-cats{display:none!important}
}
@media (min-width:1500px){
  .st-body{grid-template-columns:minmax(0,1fr) 340px}
  .st-side{order:0;grid-template-columns:minmax(0,1fr);position:sticky;top:76px;max-height:calc(100vh - 88px);overflow-y:auto;scrollbar-width:thin}
  .st-side .st-card-b{max-height:none;overflow:visible}
}
@media (min-width:1900px){.st-body{grid-template-columns:minmax(0,1fr) 380px}}
.st-card{border:1px solid var(--ef-border);border-top:3px solid var(--acc,var(--ef-gold));border-radius:14px;background:var(--ef-surface);box-shadow:0 1px 2px rgba(19,17,16,.04);min-width:0}
.st-card h2{display:flex;align-items:center;gap:7px;margin:0;padding:11px 14px 8px;font-size:.88rem;font-weight:800;color:var(--ef-ink)}
.st-card h2 .bi{color:var(--acc,var(--ef-gold))}
.st-card h2 small{margin-left:auto;font-size:.7rem;font-weight:600;color:var(--ef-muted)}
.st-card-b{padding:0 6px 8px;scrollbar-width:thin}
.st-at,.st-cr{display:grid;align-items:center;gap:2px 10px;padding:7px 8px;border-radius:9px;color:var(--ef-ink);text-decoration:none;font-size:.83rem}
.st-at{grid-template-columns:20px minmax(0,1fr) auto;min-height:40px}
.st-at:hover,.st-cr:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.st-at.--on,.st-cr.--on{background:rgba(200,144,42,.12);box-shadow:inset 3px 0 0 var(--ef-ink)}
.st-at:focus-visible,.st-cr:focus-visible{outline:2px solid var(--ef-emerald);outline-offset:-2px}
.st-at b{font-size:1rem;font-weight:800;font-variant-numeric:tabular-nums}
.st-at .bi{color:var(--tone,var(--ef-muted))}
.st-at.--zero{color:var(--ef-muted)}
.st-at.--zero b,.st-at.--zero .bi{color:var(--ef-faint);font-weight:600}
.st-note{margin:6px 8px 4px;padding:8px 10px;border-radius:9px;background:rgba(216,154,61,.12);color:#7D5218;font-size:.78rem;line-height:1.4}
.st-note a{color:inherit;font-weight:800}
.st-cr{grid-template-columns:minmax(0,1fr) auto;padding:5px 8px}
.st-cr span{font-weight:650;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.st-cr em{font-style:normal;font-size:.76rem;color:var(--ef-muted);font-variant-numeric:tabular-nums;white-space:nowrap}
.st-cr em b{color:var(--ef-ink)}
.st-cr i{grid-column:1/-1;display:block;height:5px;border-radius:99px;background:var(--ef-bg-subtle);overflow:hidden}
.st-cr:hover i,.st-cr.--on i{background:var(--ef-border)}
.st-cr i::before{content:"";display:block;height:100%;width:var(--w,0%);border-radius:inherit;background:var(--ef-emerald)}
.st-mv{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:0 10px;padding:6px 8px;font-size:.83rem}
.st-mv b{font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.st-mv strong{font-weight:800;font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap}
.st-mv small{grid-column:1/-1;font-size:.73rem;color:var(--ef-muted)}

/* panel */
.st-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:0 1px 2px rgba(19,17,16,.04);border-top:3px solid var(--ef-gold);min-width:0}
.st-panel{container-type:inline-size}
.st-stick{position:sticky;top:64px;z-index:5;background:var(--ef-surface);border-radius:11px 11px 0 0;border-bottom:1px solid var(--ef-border)}
.st-tools{padding:10px 12px 8px}
.st-search{position:relative}
.st-search .bi-search{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--ef-faint);pointer-events:none}
.st-search input{width:100%;min-height:44px;padding:8px 44px 8px 36px;font-size:16px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink)}
.st-search input:focus{outline:none;border-color:var(--ef-gold)}
.st-clear{position:absolute;right:2px;top:2px;width:40px;height:40px;border:0;background:none;color:var(--ef-faint);border-radius:10px;cursor:pointer}
.st-clear[hidden]{display:none}
.st-search input::-webkit-search-cancel-button{display:none}
.st-cats{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;margin-top:8px}
.st-cats::-webkit-scrollbar{display:none}
.st-cat{flex:0 0 auto;min-height:34px;padding:0 12px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink-2);font-weight:700;font-size:.8rem;white-space:nowrap;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.st-cat em{font-style:normal;font-size:.7rem;color:var(--ef-muted)}
.st-cat:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.st-cat.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.st-cat.--on em{color:#f0c97a}
.st-count{font-size:.78rem;color:var(--ef-muted);margin-top:8px}
.st-count a{margin-left:8px;font-weight:700;color:var(--ef-ink)}
.st-count a[hidden]{display:none}

/* rows: cards when the panel is narrow, a real table when it is wide (container width, not screen width) */
.st-head-row{display:none}
.st-item{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 12px;align-items:center;padding:11px 14px;border-top:1px solid var(--ef-border);border-left:3px solid var(--st-tone,transparent);color:var(--ef-ink)}
.st-list>.st-item:first-of-type{border-top:0}
.st-item[hidden]{display:none}
.st-item:hover{background:var(--ef-bg-subtle)}
.st-item[data-state=low]{--st-tone:#d89a3d}
.st-item[data-state=out]{--st-tone:var(--ef-danger)}
.st-item[data-state=out].--never{--st-tone:transparent}
.st-name{min-width:0;font-weight:750;font-size:.94rem;line-height:1.3;overflow-wrap:anywhere}
.st-name a{color:inherit;text-decoration:none}
.st-name a:hover{text-decoration:underline}
.st-ta{display:block;font-weight:500;font-size:.8rem;color:var(--ef-muted)}
.st-cat-l{display:block;margin-top:2px;font-size:.72rem;font-weight:600;color:var(--ef-muted)}
.st-qty{text-align:right;line-height:1.1;white-space:nowrap}
.st-qty strong{font-size:1.2rem;font-weight:800;font-variant-numeric:tabular-nums}
.st-qty span{font-size:.76rem;color:var(--ef-muted);font-weight:600;margin-left:3px}
.st-qty small{display:block;font-size:.68rem;color:var(--ef-muted);font-weight:600;margin-top:2px}
.st-item[data-state=out] .st-qty strong{color:var(--ef-danger)}
.st-item[data-state=out].--never .st-qty strong{color:var(--ef-faint)}
.st-item[data-state=low] .st-qty strong{color:#9a6413}
.st-bar{display:block;height:5px;margin-top:5px;border-radius:99px;background:var(--ef-border);overflow:hidden}
.st-bar i{display:block;height:100%;border-radius:inherit;background:var(--ef-emerald)}
.st-item[data-state=low] .st-bar i{background:#d89a3d}
.st-item[data-state=out] .st-bar i{background:var(--ef-danger)}
.st-meta{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:4px 6px}
.st-tag,.st-c{display:inline-flex;align-items:center;gap:5px;padding:2px 8px;border-radius:8px;font-size:.72rem;font-weight:700;background:var(--ef-bg-subtle);color:var(--ef-muted)}
.st-tag.--none{background:rgba(20,20,18,.06)}
.st-tag.--ok{background:rgba(30,122,60,.08);color:#0A5240}
.st-tag.--warn{background:rgba(216,154,61,.16);color:#7D5218}
.st-tag.--bad,.st-c.--bad{background:rgba(192,57,43,.1);color:var(--ef-danger)}
.st-c.--arr{background:rgba(59,110,165,.12);color:#2c5784}
.st-c.--val,.st-c.--mov,.st-c small{display:none}
@container (min-width:660px){
  .st-head-row,.st-item{display:grid;grid-template-columns:minmax(170px,1.6fr) minmax(116px,.8fr) repeat(4,minmax(72px,.7fr));gap:4px 14px}
  .st-item[hidden]{display:none}
  .st-head-row{padding:8px 14px 8px 17px;font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--ef-muted);border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle)}
  .st-head-row span:nth-child(n+3){text-align:right}
  .st-head-row .--val,.st-head-row .--mov{display:none}
  .st-item{padding:8px 14px}
  .st-item>*,.st-meta>*{grid-row:1}
  .st-meta{display:contents}
  .st-ta{display:inline;margin-left:6px}
  .st-cat-l{margin-top:0}
  .st-tag{grid-column:2;justify-self:start}
  .st-qty{grid-column:3}
  .st-c{display:block;padding:0;background:none!important;text-align:right;font-size:.88rem;color:var(--ef-ink);font-variant-numeric:tabular-nums}
  .st-c .bi,.st-c .--w{display:none}
  .st-c small{display:block;font-size:.68rem;font-weight:600;color:var(--ef-muted)}
  .st-c.--hand{grid-column:4}.st-c.--req{grid-column:5}.st-c.--arr{grid-column:6;color:#2c5784}
  .st-c.--bad{color:var(--ef-danger)}
}
@container (min-width:960px){
  .st-head-row,.st-item{grid-template-columns:minmax(200px,1.9fr) minmax(120px,.8fr) repeat(5,minmax(84px,.7fr))}
  .st-page.--cost .st-head-row,.st-page.--cost .st-item{grid-template-columns:minmax(200px,1.9fr) minmax(120px,.8fr) repeat(6,minmax(84px,.7fr))}
  .st-head-row .--val,.st-head-row .--mov,.st-c.--val,.st-c.--mov{display:block}
  .st-c.--mov{grid-column:7;font-weight:600;color:var(--ef-muted)}
  .st-page.--cost .st-c.--mov{grid-column:8}
  .st-c.--val{grid-column:7}
}
.st-empty{text-align:center;padding:36px 16px;color:var(--ef-muted)}
.st-empty[hidden]{display:none}
.st-empty .bi{font-size:1.8rem;color:var(--ef-faint)}
.st-help{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);padding:4px 14px;font-size:.85rem;color:var(--ef-muted);border-top:3px solid #2c5784}
.st-help summary{cursor:pointer;font-weight:800;color:var(--ef-ink);min-height:42px;display:flex;align-items:center;gap:6px}
.st-help dl{margin:4px 0 10px;display:grid;grid-template-columns:auto 1fr;gap:4px 12px}
.st-help dt{font-weight:700;color:var(--ef-ink)}
.st-help dd{margin:0}

/* Phones: nothing floats. Search sits under the title; while searching, shortcuts and tiles step aside so results follow the box.
   display:contents lifts the search block out of the panel so it can be ordered above the tiles. */
@media (max-width:767.98px),(max-height:520px){.st-stick{position:static}}
@media (max-width:767.98px){
  .st-page{gap:12px}
  .st-head,.st-body,.st-panel{display:contents}
  .st-page>*,.st-body>*,.st-panel>*{min-width:0}
  .st-head>div:first-child{order:-5;flex:none!important}
  .st-stick{order:-4;border:1px solid var(--ef-border);border-top:3px solid var(--ef-gold);border-radius:14px;box-shadow:0 1px 2px rgba(19,17,16,.04)}
  .st-head-act{order:-3;width:100%;margin:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
  .st-head-act .st-btn{flex-direction:row;gap:6px;min-height:44px;padding:5px 6px;font-size:.76rem;line-height:1.15;white-space:normal}
  .st-head-act .st-btn:nth-child(5){grid-column:span 2}
  .st-tiles{order:-2}
  .st-search input{min-height:48px}
  .st-clear{top:4px}
  .st-cat{min-height:40px}
  .st-list,.st-empty{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);overflow:hidden}
  .st-list:not(:has(>.st-item:not([hidden]))){display:none}
  .st-page:has([data-q]:not(:placeholder-shown)) :is(.st-head-act,.st-tiles){display:none}
}
@media (max-width:359.98px){.st-head-act .st-btn .bi{display:none}}
</style>
@endpush

@php
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $visible = $shown->count();
    $tiles = [
        '' => ['All items', 'bi-box-seam', $counts['all']],
        'in' => ['In stock', 'bi-check2-circle', $counts['in']],
        'low' => ['Low / out', 'bi-exclamation-triangle', $counts['low']],
        'out' => ['Out of stock', 'bi-x-octagon', $counts['out']],
        'incoming' => ['Arriving', 'bi-truck', $counts['incoming']],
    ];
    $catCounts = $items->countBy('inventory_category_id');
    $value = $isAdmin ? $items->sum('value') : 0;
    $never = $counts['out'] - $counts['ranout'];
    $sub = [
        '' => $categories->count().' categories',
        'in' => $counts['all'] ? round($counts['in'] / $counts['all'] * 100).'% of all items' : '',
        'low' => ($counts['low'] - $counts['out']).' low · '.$counts['out'].' out',
        'out' => $counts['ranout'].' ran out · '.$never.' never stocked',
        'incoming' => 'on approved purchases',
    ];
    $attention = [
        'short' => ['Requested more than available', 'bi-exclamation-octagon', 'var(--ef-danger)'],
        'ranout' => ['Ran out — had stock before', 'bi-x-octagon', 'var(--ef-danger)'],
        'handover' => ['Approved, waiting to hand over', 'bi-box-arrow-up', '#9a6413'],
    ];
    $catMax = max(0.001, (float) $byCategory->max('value'));
    $url = fn ($over) => route('inventory.stock', array_filter(array_merge(['q' => $search, 'show' => $show, 'cat' => $cat], $over)));
@endphp

<div class="st-page {{ $isAdmin ? '--cost' : '' }}" id="stPage" data-mode="{{ $paged ? 'server' : 'instant' }}">
    <header class="st-head">
        <div style="min-width:0;flex:1 1 260px">
            <h1>Store stock</h1>
            <p><b>{{ $counts['in'] }}</b> in stock · <b>{{ $counts['low'] }}</b> low or out @if($isAdmin && $value > 0) · worth <b>₹{{ number_format($value, 0) }}</b>@endif<span class="--long"> — what is on the shelf, what is low and what is on the way.</span></p>
        </div>
        <div class="st-head-act">
            <a class="st-btn" href="{{ route('inventory.reports.show', 'movements') }}" title="Every stock in / out"><i class="bi bi-arrow-left-right"></i> Movements</a>
            @if($isAdmin)
                <a class="st-btn" href="{{ route('admin.inventory.opening.index') }}" title="Enter stock in hand and limits for many items"><i class="bi bi-clipboard-check"></i> Opening stock</a>
                <a class="st-btn" href="{{ route('admin.inventory.alerts.index') }}" title="Low-stock alerts"><i class="bi bi-bell"></i> Alerts</a>
            @endif
            <a class="st-btn" href="{{ route('inventory.purchases.index') }}"><i class="bi bi-truck"></i> Purchases</a>
            <a class="st-btn --main" href="{{ route('inventory.material-requests.index') }}"><i class="bi bi-basket"></i> Requests</a>
        </div>
    </header>

    <div class="st-tiles" role="group" aria-label="Filter by stock status">
        @foreach($tiles as $k => [$label, $icon, $n])
            <a class="st-tile {{ $show === $k ? '--on' : '' }} {{ $n ? '' : '--zero' }}" data-k="{{ $k ?: 'all' }}" data-show="{{ $k }}" href="{{ $url(['show' => $k]) }}" @if($show === $k) aria-current="true" @endif>
                <small><i class="bi {{ $icon }}"></i>{{ $label }}</small><strong>{{ $n }}</strong><span>{{ $sub[$k] }}</span>
            </a>
        @endforeach
    </div>

    <div class="st-body">
    <section class="st-panel" aria-label="Items">
    <div class="st-stick">
    <form class="st-tools" method="GET" action="{{ route('inventory.stock') }}" role="search">
        <input type="hidden" name="show" value="{{ $show }}" data-show-in>
        <input type="hidden" name="cat" value="{{ $cat }}" data-cat-in>
        <div class="st-search">
            <i class="bi bi-search"></i>
            <input class="ic-input" type="search" name="q" value="{{ $search }}" placeholder="Search item — English / தமிழ்" aria-label="Search items" autocomplete="off" data-q>
            <button type="button" class="st-clear" aria-label="Clear search" data-clear @if($search === '') hidden @endif><i class="bi bi-x-lg"></i></button>
        </div>
        @if($categories->count() > 1)
            <div class="st-cats" role="group" aria-label="Category">
                <a class="st-cat {{ ! $cat ? '--on' : '' }}" data-cat="" href="{{ $url(['cat' => null]) }}">All <em>{{ $counts['all'] }}</em></a>
                @foreach($categories as $c)
                    <a class="st-cat {{ $cat === $c->id ? '--on' : '' }}" data-cat="{{ $c->id }}" href="{{ $url(['cat' => $c->id]) }}">{{ $c->name }} <em>{{ $catCounts[$c->id] ?? 0 }}</em></a>
                @endforeach
            </div>
        @endif
        <div class="st-count" aria-live="polite"><span data-count>{{ $visible }}</span> of {{ $counts['all'] }} items<a href="{{ route('inventory.stock') }}" data-reset data-reset-top @if($search === '' && $show === '' && ! $cat) hidden @endif>Show all</a></div>
    </form>

    <div class="st-head-row" aria-hidden="true"><span>Item</span><span>Status</span><span>Available</span><span>To hand over</span><span>Requested</span><span>Arriving</span>@if($isAdmin)<span class="--val">Value</span>@endif<span class="--mov">Last moved</span></div>
    </div>

    <div class="st-list" data-list>
        @foreach($paged ?? $items as $i)
            @php
                $ref = max((float) $i->maximum_stock, (float) $i->minimum_stock * 2, (float) $i->physical, 0.001);
                $pct = $i->state === 'out' ? 0 : max(4, min(100, round($i->current_stock / $ref * 100)));
            @endphp
            <div class="st-item {{ $i->state === 'out' && ! $i->last_moved ? '--never' : '' }}" data-item data-state="{{ $i->state }}" data-cat="{{ $i->inventory_category_id }}"
                 data-f="{{ implode(' ', $i->flags) }}" data-s="{{ $i->haystack }}" @unless($shown->has($i->id)) hidden @endunless>
                <div class="st-name">
                    @if($isAdmin)<a href="{{ route('admin.inventory.items.show', $i) }}">{{ $i->name }}</a>@else{{ $i->name }}@endif
                    @if($i->name_ta)<span class="st-ta">{{ $i->name_ta }}</span>@endif
                    <span class="st-cat-l">{{ $i->category?->name }}</span>
                </div>
                <div class="st-qty">
                    <strong>{{ $q($i->current_stock) }}</strong><span>{{ $i->unit }}</span>
                    @if((float) $i->minimum_stock > 0)<span class="st-bar" style="margin-left:0"><i style="width:{{ $pct }}%"></i></span><small>min {{ $q($i->minimum_stock) }}</small>@endif
                </div>
                <div class="st-meta">
                    @if($i->state === 'out' && ! $i->last_moved)<span class="st-tag --none">Never stocked</span>
                    @elseif($i->state === 'out')<span class="st-tag --bad"><i class="bi bi-x-octagon"></i>Out of stock</span>
                    @elseif($i->state === 'low')<span class="st-tag --warn"><i class="bi bi-exclamation-triangle"></i>Low</span>
                    @else<span class="st-tag --ok"><i class="bi bi-check2"></i>In stock</span>@endif
                    @if($i->awaiting > 0)<span class="st-c --hand"><i class="bi bi-box-arrow-up"></i>{{ $q($i->awaiting) }} {{ $i->unit }}<span class="--w">to hand over · {{ $q($i->physical) }} on shelf</span><small>{{ $q($i->physical) }} on shelf</small></span>@endif
                    @if($i->pending > 0)<span class="st-c --req {{ $i->pending > $i->current_stock ? '--bad' : '' }}"><i class="bi bi-hourglass-split"></i>{{ $q($i->pending) }} {{ $i->unit }}<span class="--w">requested</span>@if($i->pending > $i->current_stock)<small>{{ $q($i->pending - $i->current_stock) }} short</small>@endif</span>@endif
                    @if($i->incoming > 0)<span class="st-c --arr"><i class="bi bi-truck"></i>{{ $q($i->incoming) }} {{ $i->unit }}<span class="--w">arriving</span></span>@endif
                    @if($isAdmin && $i->value > 0)<span class="st-c --val">₹{{ number_format($i->value, 0) }}</span>@endif
                    @if($i->last_moved)<span class="st-c --mov" title="{{ $i->last_moved->format('d M Y, h:i A') }}">{{ $i->last_moved->format($i->last_moved->isCurrentYear() ? 'd M' : 'd M Y') }}</span>@endif
                </div>
            </div>
        @endforeach
    </div>
    @if($paged && $paged->hasPages())<div style="padding:10px 14px;border-top:1px solid var(--ef-border);overflow-x:auto">{{ $paged->onEachSide(1)->links() }}</div>@endif
    <div class="st-empty" data-empty @if($visible > 0) hidden @endif>
        <i class="bi bi-search"></i>
        <p style="margin:6px 0 12px">No items match.</p>
        <a class="st-btn" href="{{ route('inventory.stock') }}" data-reset>Show all items</a>
    </div>
    </section>

    <aside class="st-side" aria-label="Stock insights">
        <section class="st-card" style="--acc:var(--ef-danger)">
            <h2><i class="bi bi-flag"></i> Needs attention</h2>
            <div class="st-card-b">
                @foreach($attention as $k => [$label, $icon, $tone])
                    <a class="st-at {{ $show === $k ? '--on' : '' }} {{ $counts[$k] ? '' : '--zero' }}" style="--tone:{{ $tone }}" data-show="{{ $k }}" href="{{ $url(['show' => $k]) }}" @if($show === $k) aria-current="true" @endif>
                        <i class="bi {{ $icon }}"></i><span>{{ $label }}</span><b>{{ $counts[$k] }}</b>
                    </a>
                @endforeach
                @if($counts['nomin'] > 0)
                    <p class="st-note"><b>{{ $counts['nomin'] }} of {{ $counts['all'] }}</b> items have no minimum level, so they are never shown as low before they run out.
                        @if($isAdmin)<a href="{{ route('admin.inventory.opening.index') }}">Set minimums</a>@endif</p>
                @endif
            </div>
        </section>

        @if($byCategory->isNotEmpty())
        <section class="st-card" style="--acc:var(--ef-emerald)">
            <h2><i class="bi bi-bar-chart-steps"></i> Stock by category <small>{{ $isAdmin ? 'value · in stock' : 'items in stock' }}</small></h2>
            <div class="st-card-b">
                @foreach($byCategory as $c)
                    <a class="st-cr {{ $cat === $c->id ? '--on' : '' }}" data-cat="{{ $c->id }}" href="{{ $url(['cat' => $cat === $c->id ? null : $c->id]) }}"
                       title="{{ $c->name }}: {{ $c->in }} of {{ $c->total }} items in stock" style="--w:{{ round($isAdmin ? $c->value / $catMax * 100 : $c->in / $c->total * 100, 1) }}%">
                        <span>{{ $c->name }}</span><em>@if($isAdmin)<b>₹{{ number_format($c->value, 0) }}</b> · @endif{{ $c->in }}/{{ $c->total }}</em><i></i>
                    </a>
                @endforeach
            </div>
        </section>
        @endif

        <section class="st-card" style="--acc:#2c5784">
            <h2><i class="bi bi-arrow-left-right"></i> Latest movements</h2>
            <div class="st-card-b">
                @forelse($activity as $tx)
                    @php $sq = $tx->signedQuantity(); @endphp
                    <div class="st-mv"><b>{{ $tx->item?->name ?? 'Item' }}</b><strong>{{ $sq > 0 ? '+' : ($sq < 0 ? '−' : '') }}{{ $q(abs($sq)) }} {{ $tx->item?->unit }}</strong>
                        <small>{{ $tx->typeLabel() }} · {{ $tx->created_at?->timezone('Asia/Kolkata')->format('d M, h:i A') }}</small></div>
                @empty
                    <p class="st-note" style="background:none;color:var(--ef-muted)">No stock movement recorded yet.</p>
                @endforelse
            </div>
        </section>
    </aside>
    </div>

    <details class="st-help">
        <summary><i class="bi bi-info-circle"></i> What do these numbers mean?</summary>
        <dl>
            <dt>Available</dt><dd>Free to approve for new requests.</dd>
            <dt>On shelf</dt><dd>Physically in the store, incl. items approved but not yet collected.</dd>
            <dt>To hand over</dt><dd>Approved requests waiting to be collected (already deducted).</dd>
            <dt>Arriving</dt><dd>Approved purchases not yet received. Stock rises when goods are received.</dd>
            <dt>Never stocked</dt><dd>In the item list, but no stock has ever been recorded for it.</dd>
            <dt>Last moved</dt><dd>The last day stock came in, went out or was corrected.</dd>
            <dt>Requested</dt><dd>Requests waiting for approval. Red when more than available.</dd>
        </dl>
    </details>
</div>

@push('scripts')
<script>
(() => {
    const page = document.getElementById('stPage'); if (!page) return;
    if (page.dataset.mode === 'server') {
        // big catalogue: tiles / chips are plain links; search reloads (debounced) with the filters kept
        const f = page.querySelector('form.st-tools'), qi = f.querySelector('[data-q]'), cl = f.querySelector('[data-clear]');
        let tm; qi.addEventListener('input', () => { clearTimeout(tm); tm = setTimeout(() => f.submit(), 450); cl.hidden = !qi.value; });
        cl.addEventListener('click', () => { qi.value = ''; f.submit(); });
        if (qi.value) { qi.focus(); const v = qi.value; qi.value = ''; qi.value = v; }
        return;
    }
    const qIn = page.querySelector('[data-q]'), clear = page.querySelector('[data-clear]');
    const rows = [...page.querySelectorAll('[data-item]')];
    const st = { q: qIn.value.trim().toLowerCase(), show: page.querySelector('[data-show-in]').value, cat: page.querySelector('[data-cat-in]').value };
    const okShow = r => !st.show || r.dataset.f.split(' ').includes(st.show);

    function apply(push = true) {
        let n = 0;
        rows.forEach(r => {
            const v = (!st.q || r.dataset.s.includes(st.q)) && (!st.cat || r.dataset.cat === st.cat) && okShow(r);
            r.hidden = !v; if (v) n++;
        });
        page.querySelector('[data-count]').textContent = n;
        page.querySelector('[data-empty]').hidden = n > 0;
        clear.hidden = !qIn.value;
        page.querySelector('[data-reset-top]').hidden = !(st.q || st.show || st.cat);
        page.querySelectorAll('[data-show]').forEach(t => { const on = t.dataset.show === st.show; t.classList.toggle('--on', on); on ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current'); });
        page.querySelectorAll('[data-cat]:not([data-item])').forEach(c => c.classList.toggle('--on', c.dataset.cat === st.cat));
        page.querySelector('[data-show-in]').value = st.show; page.querySelector('[data-cat-in]').value = st.cat;
        if (push) {
            const u = new URL(location.href);
            [['q', qIn.value.trim()], ['show', st.show], ['cat', st.cat]].forEach(([k, v]) => v ? u.searchParams.set(k, v) : u.searchParams.delete(k));
            history.replaceState(null, '', u);
        }
    }
    let t; qIn.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { st.q = qIn.value.trim().toLowerCase(); apply(); }, 120); });
    qIn.closest('form').addEventListener('submit', e => { e.preventDefault(); qIn.blur(); });
    clear.addEventListener('click', () => { qIn.value = ''; st.q = ''; apply(); qIn.focus(); });
    page.addEventListener('click', e => {
        const tile = e.target.closest('[data-show]'), cat = e.target.closest('a[data-cat]'), reset = e.target.closest('[data-reset]');
        if (tile) { e.preventDefault(); st.show = tile.dataset.show === st.show && st.show ? '' : tile.dataset.show; apply(); }
        else if (cat) { e.preventDefault(); st.cat = cat.dataset.cat === st.cat ? '' : cat.dataset.cat; apply(); if (cat.matches('.st-cat')) cat.scrollIntoView({ inline: 'nearest', block: 'nearest' }); }
        else if (reset) { e.preventDefault(); qIn.value = ''; Object.assign(st, { q: '', show: '', cat: '' }); apply(); }
    });
})();
</script>
@endpush
</x-admin-layout>
