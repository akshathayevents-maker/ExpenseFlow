<x-admin-layout title="Inventory Items">
@php
    $search    = $filters['search'] ?? '';
    $catId     = $filters['category_id'] ?? '';
    $stockSt   = $filters['stock_status'] ?? '';
    $statusFil = $filters['status'] ?? '';
    $review    = ! empty($filters['review']);
    $q   = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $rs  = fn ($v) => $v >= 100000 ? '₹'.number_format($v / 100000, 1).'L' : '₹'.number_format($v, 0);
    $url = fn (array $p) => route('admin.inventory.items.index', array_filter(array_merge(request()->except('page', 'stock_status', 'review'), $p)));
    $tiles = [
        ''         => ['All items', $stats['total_active'], 'bi-boxes', 'var(--ef-ink)', 'active in the catalogue'],
        'ok'       => ['In stock', $stats['in_stock_ok'], 'bi-check2-circle', 'var(--ef-emerald)', 'above minimum'],
        'low'      => ['Low', $stats['low_stock'], 'bi-arrow-down-circle', 'color-mix(in srgb,var(--ef-amber) 80%,#000)', 'at or below minimum'],
        'out'      => ['Out of stock', $stats['out_of_stock'], 'bi-x-circle', 'var(--ef-danger)', 'zero left'],
        'nomin'    => ['No minimum set', $stats['no_minimum'], 'bi-sliders', 'color-mix(in srgb,var(--ef-gold) 75%,#000)', 'can\'t warn when low'],
    ];
@endphp
@push('styles')
<style>
/* Item catalogue — banner, insight tiles (= filters), toolbar, dense rows. --ef tokens only. */
.ic2{display:flex;flex-direction:column;gap:14px}
.ic2-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 38%,var(--ef-ink)))}
.ic2-hero-ic{flex:0 0 auto;width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;background:color-mix(in srgb,var(--ef-gold) 22%,transparent);color:var(--ef-gold-hi)}
.ic2-hero h1{margin:0;font-size:1.35rem;font-weight:800;color:#fff}
.ic2-hero p{margin:2px 0 0;font-size:.85rem;color:rgba(255,255,255,.75)}
.ic2-hero p b{color:#fff}
.ic2-acts{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.ic2-hb{display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:7px 13px;border-radius:10px;font-weight:750;font-size:.84rem;text-decoration:none;white-space:nowrap;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;cursor:pointer}
.ic2-hb:hover{color:#fff;background:rgba(255,255,255,.15)}
.ic2-hb.--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.ic2-hb.--gold:hover{color:var(--ef-ink);filter:brightness(1.06)}
.ic2-hb.--alert .bi{color:#ffb4a8}
@media (max-width:767.98px){.ic2-hero{padding:14px}.ic2-hero h1{font-size:1.15rem}.ic2-hero-ic{display:none}.ic2-acts{margin-left:0;width:100%;display:grid;grid-template-columns:1fr 1fr}.ic2-hb{justify-content:center}.ic2-hb.--gold{grid-column:1/-1}}
.ic2-tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr)) minmax(0,1.2fr);gap:8px}
.ic2-t{display:flex;flex-direction:column;gap:2px;padding:11px 13px;border:1px solid var(--ef-border);border-radius:12px;background:var(--ef-surface);text-decoration:none;color:var(--ef-ink);min-width:0;position:relative}
.ic2-t:hover{border-color:var(--acc);color:var(--ef-ink)}
.ic2-t small{display:flex;gap:6px;align-items:center;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ic2-t small .bi{color:var(--acc)}
.ic2-t strong{font-size:1.35rem;font-weight:800;color:var(--acc);line-height:1.15}
.ic2-t span{font-size:.72rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ic2-t.--zero strong{color:var(--ef-faint)}
.ic2-t.--on{background:color-mix(in srgb,var(--acc) 8%,var(--ef-surface));box-shadow:inset 0 -3px 0 var(--acc);border-color:var(--acc)}
.ic2-t.--hot{background:color-mix(in srgb,var(--acc) 7%,var(--ef-surface))}
.ic2-money{display:flex;flex-direction:column;justify-content:center;gap:4px;padding:11px 13px;border-radius:12px;background:var(--ef-bg-subtle);border:1px solid var(--ef-border)}
.ic2-money div{display:flex;justify-content:space-between;gap:8px;font-size:.78rem;color:var(--ef-muted)}
.ic2-money b{color:var(--ef-ink);font-size:.95rem}
@media (max-width:1199.98px){.ic2-tiles{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:639.98px){.ic2-tiles{grid-template-columns:repeat(2,minmax(0,1fr))}.ic2-money{grid-column:1/-1}.ic2-t span{display:none}}
.ic2-review{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 14px;border-radius:12px;border:1px solid color-mix(in srgb,var(--ef-amber) 45%,transparent);background:color-mix(in srgb,var(--ef-amber) 9%,transparent);font-size:.88rem;color:color-mix(in srgb,var(--ef-amber) 60%,#000)}
.ic2-review a{font-weight:800}
.ic2-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.ic2-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--ef-border)}
.ic2-search{position:relative;flex:1 1 260px;min-width:0}
.ic2-search .bi{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--ef-faint)}
.ic2-search input{width:100%;min-height:42px;padding:6px 12px 6px 36px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:16px;color:var(--ef-ink)}
.ic2-bar select{min-height:42px;padding:6px 10px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.88rem;color:var(--ef-ink);max-width:220px}
.ic2-btn{display:inline-flex;align-items:center;gap:6px;min-height:42px;padding:6px 14px;border-radius:10px;border:1px solid var(--ef-ink);background:var(--ef-ink);color:#fff;font-weight:750;font-size:.86rem;text-decoration:none;cursor:pointer}
.ic2-btn.--ghost{background:var(--ef-surface);color:var(--ef-ink);border-color:var(--ef-border)}
.ic2-count{margin-left:auto;font-size:.78rem;color:var(--ef-muted)}
.ic2-count b{color:var(--ef-ink)}
@media (max-width:639.98px){.ic2-bar select{flex:1 1 40%;max-width:none}.ic2-count{width:100%;margin:0}}
.ic2-th,.ic2-row{display:grid;grid-template-columns:minmax(0,1.6fr) 150px 170px 90px 90px 110px 150px;gap:14px;align-items:center;padding:11px 16px}
.ic2-th{background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.ic2-th .--r{text-align:right}
.ic2-row{border-top:1px solid var(--ef-border);border-left:3px solid var(--tone,transparent);color:var(--ef-ink)}
.ic2-row:first-of-type{border-top:0}
.ic2-row:hover{background:var(--ef-bg-subtle)}
.ic2-row[data-st=out]{--tone:var(--ef-danger)}.ic2-row[data-st=low]{--tone:var(--ef-amber)}.ic2-row[data-st=ok]{--tone:var(--ef-emerald)}
.ic2-row.--off{opacity:.55}
.ic2-name{min-width:0;text-decoration:none;color:var(--ef-ink)}
.ic2-name b{display:block;font-size:.93rem;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ic2-name b span{font-weight:600;color:var(--ef-ink-2);font-size:.86rem;margin-left:4px}
.ic2-name small{display:block;font-size:.74rem;color:var(--ef-faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ic2-name:hover b{text-decoration:underline}
.ic2-cat{font-size:.78rem;color:var(--ef-ink-2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ic2-stock b{font-size:.92rem;font-variant-numeric:tabular-nums}
.ic2-stock b small{font-size:.72rem;font-weight:600;color:var(--ef-muted)}
.ic2-meter{display:block;height:5px;border-radius:3px;background:var(--ef-bg-subtle);margin:4px 0 2px;overflow:hidden;max-width:140px}
.ic2-meter i{display:block;height:100%;width:var(--w);background:var(--mc)}
.ic2-stock small.--min{display:block;font-size:.7rem;color:var(--ef-muted)}
.ic2-stock small.--nomin{display:inline-flex;gap:4px;align-items:center;font-size:.7rem;font-weight:750;color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.ic2-num{text-align:right;font-variant-numeric:tabular-nums;font-size:.86rem}
.ic2-num small{display:block;font-size:.7rem;color:var(--ef-faint)}
.ic2-chip{justify-self:start;display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:999px;font-size:.7rem;font-weight:800;white-space:nowrap}
.ic2-chip[data-st=out]{background:color-mix(in srgb,var(--ef-danger) 11%,transparent);color:var(--ef-danger)}
.ic2-chip[data-st=low]{background:color-mix(in srgb,var(--ef-amber) 14%,transparent);color:color-mix(in srgb,var(--ef-amber) 65%,#000)}
.ic2-chip[data-st=ok]{background:color-mix(in srgb,var(--ef-emerald) 11%,transparent);color:var(--ef-emerald-dk)}
.ic2-chip[data-st=off]{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.ic2-act{display:flex;gap:6px;justify-content:flex-end;align-items:center}
.ic2-a{white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:34px;padding:4px 10px;border-radius:9px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-size:.78rem;font-weight:750;text-decoration:none}
.ic2-a:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.ic2-a.--icon{width:34px;padding:0}
.ic2-mm{display:none}
@media (max-width:1099.98px){
 .ic2-th{display:none}
 .ic2-row{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"n act" "mm mm";gap:6px 10px;padding:11px 12px}
 .ic2-name{grid-area:n}.ic2-act{grid-area:act}
 .ic2-cat,.ic2-stock,.ic2-cost,.ic2-val,.ic2-chip{display:none}
 .ic2-mm{grid-area:mm;display:flex;flex-wrap:wrap;gap:4px 12px;font-size:.76rem;color:var(--ef-muted);align-items:center}
 .ic2-mm .ic2-chip{display:inline-flex}
 .ic2-mm b{color:var(--ef-ink)}
}
.ic2-name{display:flex;align-items:center;gap:11px}
.ic2-nb{min-width:0}
.ic2-av{flex:0 0 auto;width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.95rem;background:hsl(var(--h) 45% 92%);color:hsl(var(--h) 40% 32%)}
.ic2-th{position:sticky;top:64px;z-index:3}
.ic2-a.--set{border-color:color-mix(in srgb,var(--ef-gold) 60%,var(--ef-border));background:color-mix(in srgb,var(--ef-gold) 10%,var(--ef-surface));color:color-mix(in srgb,var(--ef-gold) 65%,#000)}
button.ic2-a{cursor:pointer;font:inherit;font-size:.78rem;font-weight:750}
.ic2-lv{grid-column:1/-1;display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px 14px;margin:6px 0 2px;padding:12px 14px;border-radius:12px;background:color-mix(in srgb,var(--ef-gold) 7%,var(--ef-bg-subtle));border:1px solid color-mix(in srgb,var(--ef-gold) 30%,var(--ef-border))}
.ic2-lv[hidden]{display:none}
.ic2-lv-t{flex-basis:100%;font-weight:800;font-size:.86rem;display:flex;gap:6px;align-items:baseline;flex-wrap:wrap}
.ic2-lv-t .bi{color:var(--ef-gold)}
.ic2-lv-t small{font-weight:600;color:var(--ef-muted);font-size:.76rem}
.ic2-lv label{display:flex;flex-direction:column;gap:4px;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-muted);margin:0}
.ic2-lv label span{display:flex;align-items:center;gap:6px;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-surface);padding:0 10px;min-height:42px}
.ic2-lv label span:focus-within{border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.ic2-lv input{width:110px;border:0;outline:0;background:transparent;font-size:16px;font-weight:750;text-align:right;color:var(--ef-ink)}
.ic2-lv em{font-style:normal;font-size:.76rem;color:var(--ef-muted);text-transform:none;letter-spacing:0}
.ic2-lv-b{display:flex;gap:6px}
.ic2-lv-msg{font-size:.8rem;font-weight:700}
.ic2-lv-msg.--bad{color:var(--ef-danger)}
.ic2-row.--saved{animation:ic2Saved 1.4s ease}
@keyframes ic2Saved{0%{background:color-mix(in srgb,var(--ef-emerald) 18%,transparent)}100%{background:transparent}}
@media (max-width:1099.98px){.ic2-lv{grid-area:auto}.ic2-row{grid-template-areas:"n act" "mm mm" "lv lv"}.ic2-lv{grid-area:lv}.ic2-th{position:static}}
@media (max-width:479.98px){.ic2-lv label{flex:1 1 40%}.ic2-lv input{width:100%}.ic2-lv-b{width:100%}.ic2-lv-b .ic2-btn{flex:1;justify-content:center}}
.ic2-empty{padding:42px 16px;text-align:center;color:var(--ef-muted)}
.ic2-empty .bi{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
.ic2-foot{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;border-top:1px solid var(--ef-border);font-size:.8rem;color:var(--ef-muted)}
</style>
@endpush

<div class="ic2">
    <section class="ic2-hero">
        <span class="ic2-hero-ic"><i class="bi bi-journal-bookmark"></i></span>
        <div style="flex:1 1 260px;min-width:0">
            <h1>Item catalogue</h1>
            <p><b>{{ number_format($stats['total_active']) }}</b> active items · <b>{{ $rs($stats['inventory_value']) }}</b> in stock now @if($stats['no_minimum']) · <b>{{ $stats['no_minimum'] }}</b> without a minimum level @endif</p>
        </div>
        <div class="ic2-acts">
            @php $alertCount = $stats['low_stock'] + $stats['out_of_stock']; @endphp
            @if($alertCount > 0)<a href="{{ route('admin.inventory.alerts.index') }}" class="ic2-hb --alert"><i class="bi bi-bell-fill"></i> {{ $alertCount }} {{ Str::plural('alert', $alertCount) }}</a>@endif
            <button type="button" class="ic2-hb" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-upload"></i> Upload bill</button>
            <a href="{{ route('admin.inventory.bills.index') }}" class="ic2-hb"><i class="bi bi-clock-history"></i> Bills</a>
            <a href="{{ route('admin.inventory.opening.index') }}" class="ic2-hb"><i class="bi bi-clipboard-check"></i> Opening stock</a>
            <a href="{{ route('admin.inventory.items.duplicates') }}" class="ic2-hb"><i class="bi bi-files"></i> Duplicates</a>
            <a href="{{ route('admin.inventory.items.create') }}" class="ic2-hb --gold"><i class="bi bi-plus-lg"></i> Add item</a>
        </div>
    </section>
    @include('admin.inventory.bills._upload-modal')

    <nav class="ic2-tiles" aria-label="Filter by stock">
        @foreach($tiles as $k => [$l, $n, $i, $acc, $sub])
            <a href="{{ $url(['stock_status' => $k]) }}" class="ic2-t {{ $stockSt === $k && ! $review ? '--on' : '' }} {{ $n ? '' : '--zero' }} {{ $k === 'nomin' && $n ? '--hot' : '' }}" style="--acc:{{ $acc }}">
                <small><i class="bi {{ $i }}"></i>{{ $l }}</small><strong>{{ number_format($n) }}</strong><span>{{ $sub }}</span></a>
        @endforeach
        <div class="ic2-money">
            <div><span>Stock value</span><b>{{ $rs($stats['inventory_value']) }}</b></div>
            <div><span>Bought this month</span><b>{{ $rs($stats['monthly_spend']) }}</b></div>
        </div>
    </nav>

    @if($stats['needs_review'] > 0)
        <div class="ic2-review"><i class="bi bi-person-plus"></i>
            <span style="flex:1;min-width:200px"><b>{{ $stats['needs_review'] }} {{ Str::plural('item', $stats['needs_review']) }}</b> added by staff from forms — check name, category and unit.</span>
            @if($review)<a href="{{ route('admin.inventory.items.index') }}">Show all items</a>@else<a href="{{ route('admin.inventory.items.index', ['review' => 1]) }}">Review now →</a>@endif
        </div>
    @endif
    @if($stockSt === 'nomin' && $stats['no_minimum'])
        <div class="ic2-review" style="border-color:color-mix(in srgb,var(--ef-gold) 45%,transparent);background:color-mix(in srgb,var(--ef-gold) 9%,transparent);color:color-mix(in srgb,var(--ef-gold) 65%,#000)">
            <i class="bi bi-lightbulb"></i><span>Set a <b>minimum</b> (and maximum) on items you always keep. Then the app warns you when they run low and suggests how much to buy.</span>
        </div>
    @endif

    <section class="ic2-panel">
        <form method="GET" action="{{ route('admin.inventory.items.index') }}" class="ic2-bar" role="search">
            @if($stockSt)<input type="hidden" name="stock_status" value="{{ $stockSt }}">@endif
            @if($review)<input type="hidden" name="review" value="1">@endif
            <label class="ic2-search"><i class="bi bi-search"></i><input type="search" name="search" value="{{ $search }}" placeholder="Search English, தமிழ், Tanglish or SKU…" aria-label="Search items"></label>
            <select name="category_id" aria-label="Category" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected($catId == $cat->id)>{{ $cat->name }}</option>@endforeach
            </select>
            <select name="status" aria-label="Status" onchange="this.form.submit()">
                <option value="">Active &amp; inactive</option>
                <option value="active" @selected($statusFil === 'active')>Active only</option>
                <option value="inactive" @selected($statusFil === 'inactive')>Inactive only</option>
            </select>
            <select name="sort" aria-label="Sort" onchange="this.form.submit()">
                @foreach(['' => 'Sort: name A–Z', 'stock' => 'Sort: lowest stock', 'value' => 'Sort: highest value', 'recent' => 'Sort: recently added'] as $k => $l)<option value="{{ $k }}" @selected(($filters['sort'] ?? '') === $k)>{{ $l }}</option>@endforeach
            </select>
            <button class="ic2-btn" type="submit">Search</button>
            @if($search || $catId || $statusFil || $stockSt || $review)<a href="{{ route('admin.inventory.items.index') }}" class="ic2-btn --ghost"><i class="bi bi-x-lg"></i> Clear</a>@endif
            <span class="ic2-count"><b>{{ number_format($items->total()) }}</b> {{ Str::plural('item', $items->total()) }}</span>
        </form>

        @if($items->isEmpty())
            <div class="ic2-empty"><i class="bi bi-boxes"></i>No items found.
                @if($search || $stockSt || $catId || $statusFil) <a href="{{ route('admin.inventory.items.index') }}">Clear all filters</a>@else <a href="{{ route('admin.inventory.items.create') }}">Add the first item</a>@endif</div>
        @else
            <div class="ic2-th" aria-hidden="true"><span>Item</span><span>Category</span><span>Stock · minimum</span><span class="--r">Avg cost</span><span class="--r">Value</span><span>Status</span><span class="--r">Actions</span></div>
            @foreach($items as $item)
                @php
                    $min = (float) $item->minimum_stock; $cur = (float) $item->current_stock; $max = (float) $item->maximum_stock;
                    $st = $item->status !== 'active' ? 'off' : ($cur <= 0 ? 'out' : ($min > 0 && $cur <= $min ? 'low' : 'ok'));
                    $stLabel = ['off' => 'Inactive', 'out' => 'Out of stock', 'low' => 'Low', 'ok' => 'In stock'][$st];
                    $target = $max > 0 ? $max : $min * 2;
                    $value = $cur * (float) $item->average_cost;
                @endphp
                <div class="ic2-row {{ $st === 'off' ? '--off' : '' }}" data-st="{{ $st }}" data-item="{{ $item->id }}" data-unit="{{ $item->unit }}" data-cur="{{ $cur }}">
                    @php $hue = ($item->inventory_category_id * 47) % 360; @endphp
                    <a class="ic2-name" href="{{ route('admin.inventory.items.show', $item) }}">
                        <span class="ic2-av" style="--h:{{ $hue }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</span><span class="ic2-nb"><b>{{ $item->name }}@if($item->name_ta)<span lang="ta">{{ $item->name_ta }}</span>@endif</b>
                        <small>{{ $item->sku ?: 'No SKU' }} · {{ $item->unit }}@if($item->needs_review) · <span style="color:color-mix(in srgb,var(--ef-amber) 65%,#000);font-weight:750">needs review</span>@endif</small></span>
                    </a>
                    <span class="ic2-cat">{{ $item->category?->name ?? '—' }}</span>
                    <span class="ic2-stock">
                        <b class="{{ $st === 'out' ? 'text-danger' : '' }}">{{ $q($cur) }} <small>{{ $item->unit }}</small></b>
                        @if($min > 0)
                            <span class="ic2-meter"><i style="--w:{{ $target > 0 ? min(100, max(3, round($cur / $target * 100))) : 0 }}%;--mc:{{ $st === 'out' ? 'var(--ef-danger)' : ($st === 'low' ? 'var(--ef-amber)' : 'var(--ef-emerald)') }}"></i></span>
                            <small class="--min">min {{ $q($min) }}@if($max > 0) · max {{ $q($max) }}@endif</small>
                        @else
                            <small class="--nomin"><i class="bi bi-sliders"></i> no minimum</small>
                        @endif
                    </span>
                    <span class="ic2-num ic2-cost">{{ (float) $item->average_cost > 0 ? '₹'.number_format($item->average_cost, 2) : '—' }}<small>per {{ $item->unit }}</small></span>
                    <span class="ic2-num ic2-val">{{ $value > 0 ? '₹'.number_format($value, 0) : '—' }}</span>
                    <span class="ic2-chip" data-st="{{ $st }}">{{ $stLabel }}</span>
                    <span class="ic2-mm">
                        <span class="ic2-chip" data-st="{{ $st }}">{{ $stLabel }}</span>
                        <span><b>{{ $q($cur) }}</b> {{ $item->unit }}@if($min > 0) / min {{ $q($min) }}@else · <span style="color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:700">no minimum</span>@endif</span>
                        @if($item->category)<span>{{ $item->category->name }}</span>@endif
                        @if($value > 0)<span>{{ '₹'.number_format($value, 0) }}</span>@endif
                    </span>
                    <span class="ic2-act">
                        <button type="button" class="ic2-a {{ $min > 0 ? '' : '--set' }}" data-lv-open title="Set minimum / maximum for {{ $item->name }}"><i class="bi bi-sliders"></i> {{ $min > 0 ? 'Levels' : 'Set min' }}</button>
                        <div class="dropdown">
                            <button class="ic2-a --icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More for {{ $item->name }}"><i class="bi bi-three-dots-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:.84rem;border-color:var(--ef-border);border-radius:10px;min-width:190px">
                                <li><a class="dropdown-item" href="{{ route('admin.inventory.items.show', $item) }}"><i class="bi bi-clock-history me-2"></i>Details &amp; history</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.inventory.items.edit', $item) }}"><i class="bi bi-pencil me-2"></i>Edit item</a></li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li><form method="POST" action="{{ route('admin.inventory.items.toggle-status', $item) }}">@csrf @method('PATCH')
                                    <button type="submit" class="dropdown-item">@if($item->status === 'active')<i class="bi bi-pause-circle me-2"></i>Deactivate @else<i class="bi bi-play-circle me-2"></i>Activate @endif</button></form></li>
                            </ul>
                        </div>
                    </span>
                    <form class="ic2-lv" method="POST" action="{{ route('admin.inventory.items.levels', $item) }}" data-lv hidden>
                        @csrf @method('PATCH')
                        <span class="ic2-lv-t"><i class="bi bi-sliders"></i> Reorder levels <small>warn when stock falls to the minimum; refill up to the maximum</small></span>
                        <label>Minimum<span><input type="number" name="minimum_stock" step="0.001" min="0" inputmode="decimal" required value="{{ $min > 0 ? $q($min) : '' }}" placeholder="e.g. 5"><em>{{ $item->unit }}</em></span></label>
                        <label>Maximum<span><input type="number" name="maximum_stock" step="0.001" min="0" inputmode="decimal" value="{{ $max > 0 ? $q($max) : '' }}" placeholder="optional"><em>{{ $item->unit }}</em></span></label>
                        <span class="ic2-lv-b"><button type="submit" class="ic2-btn">Save</button><button type="button" class="ic2-btn --ghost" data-lv-close>Cancel</button></span>
                        <span class="ic2-lv-msg" data-lv-msg></span>
                    </form>
                </div>
            @endforeach
            <div class="ic2-foot">
                <span>Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ number_format($items->total()) }}</span>
                @if($items->hasPages()){{ $items->links() }}@endif
            </div>
        @endif
    </section>
</div>
@push('scripts')
<script>
(() => {
    // inline reorder levels: open under the row, save with fetch (form still works without JS)
    const fmt = n => (+n).toLocaleString('en-IN', {maximumFractionDigits: 3});
    document.addEventListener('click', e => {
        const open = e.target.closest('[data-lv-open]'), close = e.target.closest('[data-lv-close]');
        if (open) {
            const row = open.closest('[data-item]'), f = row.querySelector('[data-lv]');
            document.querySelectorAll('[data-lv]:not([hidden])').forEach(x => { if (x !== f) x.hidden = true; });
            f.hidden = !f.hidden; if (!f.hidden) f.querySelector('input').focus();
        }
        if (close) close.closest('[data-lv]').hidden = true;
    });
    document.addEventListener('submit', async e => {
        const f = e.target.closest('[data-lv]'); if (!f) return;
        e.preventDefault();
        const msg = f.querySelector('[data-lv-msg]'), btn = f.querySelector('[type=submit]'); btn.disabled = true; msg.className = 'ic2-lv-msg'; msg.textContent = 'Saving…';
        try {
            const r = await fetch(f.action, {method: 'POST', body: new FormData(f), headers: {Accept: 'application/json'}});
            const d = await r.json();
            if (!r.ok) throw new Error(Object.values(d.errors || {})[0]?.[0] || 'Could not save.');
            const row = f.closest('[data-item]'), unit = row.dataset.unit, cur = +row.dataset.cur, min = d.minimum_stock, max = d.maximum_stock || 0;
            const st = row.dataset.st === 'off' ? 'off' : (cur <= 0 ? 'out' : (min > 0 && cur <= min ? 'low' : 'ok'));
            const target = max > 0 ? max : min * 2, w = target > 0 ? Math.min(100, Math.max(3, Math.round(cur / target * 100))) : 0;
            const color = st === 'out' ? 'var(--ef-danger)' : st === 'low' ? 'var(--ef-amber)' : 'var(--ef-emerald)';
            const stock = row.querySelector('.ic2-stock');
            stock.innerHTML = '<b>' + fmt(cur) + ' <small>' + unit + '</small></b>' + (min > 0
                ? '<span class="ic2-meter"><i style="--w:' + w + '%;--mc:' + color + '"></i></span><small class="--min">min ' + fmt(min) + (max > 0 ? ' · max ' + fmt(max) : '') + '</small>'
                : '<small class="--nomin"><i class="bi bi-sliders"></i> no minimum</small>');
            const label = {off: 'Inactive', out: 'Out of stock', low: 'Low', ok: 'In stock'}[st];
            row.dataset.st = st; row.querySelectorAll('.ic2-chip').forEach(c => { c.dataset.st = st; c.textContent = label; });
            const ob = row.querySelector('[data-lv-open]'); ob.classList.toggle('--set', !(min > 0)); ob.innerHTML = '<i class="bi bi-sliders"></i> ' + (min > 0 ? 'Levels' : 'Set min');
            f.hidden = true; row.classList.remove('--saved'); void row.offsetWidth; row.classList.add('--saved');
        } catch (err) { msg.className = 'ic2-lv-msg --bad'; msg.textContent = err.message; }
        btn.disabled = false;
    });
})();
</script>
@endpush
</x-admin-layout>
