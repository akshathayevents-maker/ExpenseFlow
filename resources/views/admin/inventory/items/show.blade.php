<x-admin-layout title="{{ $item->name }}">
@php
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $cur = (float) $item->current_stock; $min = (float) $item->minimum_stock; $max = (float) $item->maximum_stock;
    $st = $item->status !== 'active' ? 'off' : ($cur <= 0 ? 'out' : ($min > 0 && $cur <= $min ? 'low' : 'ok'));
    $stLabel = ['off' => 'Inactive', 'out' => 'Out of stock', 'low' => 'Running low', 'ok' => 'In stock'][$st];
    $target = $max > 0 ? $max : $min * 2;
    $pct = $target > 0 ? min(100, max(2, round($cur / $target * 100))) : 0;
    $minPct = $target > 0 && $min > 0 ? min(100, round($min / $target * 100)) : null;
    $value = $cur * (float) $item->average_cost;
    $daysLeft = $insight['used_30'] > 0 ? floor($cur / ($insight['used_30'] / 30)) : null;
    // open the Details tab when coming back from a failed save / duplicate warning
    $openTab = ($errors->any() && ! $errors->hasAny(['alias', 'unit', 'factor', 'quantity', 'notes', 'type'])) || session('duplicates') ? 'details'
        : ($errors->hasAny(['quantity', 'notes', 'type']) ? 'count' : ($errors->hasAny(['alias', 'unit', 'factor']) ? 'names' : null));
@endphp
@push('styles')
<style>
/* Item page — view + edit in one: header, stock card, insight tiles, tabs (History · Details · Names & units · Count). --ef tokens only. */
.it{display:flex;flex-direction:column;gap:14px}
.it-back{display:inline-flex;align-items:center;gap:6px;font-size:.82rem;font-weight:700;color:var(--ef-gold);text-decoration:none}
.it-hero{display:flex;flex-wrap:wrap;align-items:center;gap:14px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--sc) 40%,var(--ef-ink)))}
.it-hero[data-st=out]{--sc:var(--ef-danger)}.it-hero[data-st=low]{--sc:var(--ef-amber)}.it-hero[data-st=ok]{--sc:var(--ef-emerald)}.it-hero[data-st=off]{--sc:var(--ef-bluegray)}
.it-av{flex:0 0 auto;width:54px;height:54px;border-radius:15px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800;background:color-mix(in srgb,var(--ef-gold) 22%,transparent);color:var(--ef-gold-hi)}
.it-hero h1{margin:0;font-size:1.45rem;font-weight:800;color:#fff;display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 10px}
.it-hero h1 span{font-size:1.05rem;font-weight:600;color:rgba(255,255,255,.75)}
.it-hero p{margin:4px 0 0;font-size:.84rem;color:rgba(255,255,255,.72);display:flex;flex-wrap:wrap;gap:4px 12px}
.it-hero p .bi{color:var(--ef-gold-hi);margin-right:3px}
.it-chip{display:inline-flex;align-items:center;gap:5px;padding:4px 11px;border-radius:999px;font-size:.76rem;font-weight:800;background:color-mix(in srgb,var(--sc) 30%,transparent);border:1px solid color-mix(in srgb,var(--sc) 60%,transparent);color:#fff}
.it-ha{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.it-hb{display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:7px 13px;border-radius:10px;font-weight:750;font-size:.84rem;text-decoration:none;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;cursor:pointer}
.it-hb:hover{color:#fff;background:rgba(255,255,255,.15)}
.it-hb.--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
@media (max-width:767.98px){.it-hero{padding:14px}.it-av{display:none}.it-hero h1{font-size:1.2rem}.it-ha{margin-left:0;width:100%}.it-hb{flex:1;justify-content:center}}
.it-review{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 14px;border-radius:12px;border:1px solid color-mix(in srgb,var(--ef-amber) 45%,transparent);background:color-mix(in srgb,var(--ef-amber) 9%,transparent);font-size:.88rem;color:color-mix(in srgb,var(--ef-amber) 60%,#000)}
.it-review button{min-height:38px;padding:6px 14px;border-radius:9px;border:0;background:var(--ef-ink);color:#fff;font-weight:800;cursor:pointer}
.it-top{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,2fr);gap:14px}
@media (max-width:991.98px){.it-top{grid-template-columns:1fr}}
.it-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);min-width:0;overflow:hidden}
.it-stock{padding:16px 18px;display:flex;flex-direction:column;gap:10px}
.it-stock small.k{font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.it-big{display:flex;align-items:baseline;gap:8px}
.it-big strong{font-size:2.4rem;font-weight:800;line-height:1;color:var(--sc);font-variant-numeric:tabular-nums}
.it-big span{font-size:1rem;color:var(--ef-muted);font-weight:700}
.it-stock[data-st=out]{--sc:var(--ef-danger)}.it-stock[data-st=low]{--sc:color-mix(in srgb,var(--ef-amber) 80%,#000)}.it-stock[data-st=ok]{--sc:var(--ef-emerald)}.it-stock[data-st=off]{--sc:var(--ef-bluegray)}
.it-bar{position:relative;height:10px;border-radius:6px;background:var(--ef-bg-subtle);overflow:visible}
.it-bar i{display:block;height:100%;border-radius:6px;width:var(--w);background:var(--sc)}
.it-bar b{position:absolute;top:-4px;bottom:-4px;width:2px;background:var(--ef-ink);left:var(--m)}
.it-scale{display:flex;justify-content:space-between;font-size:.72rem;color:var(--ef-muted)}
.it-levels{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 12px;border-radius:10px;background:var(--ef-bg-subtle);font-size:.84rem}
.it-levels b{font-variant-numeric:tabular-nums}
.it-levels.--none{background:color-mix(in srgb,var(--ef-gold) 10%,transparent);color:color-mix(in srgb,var(--ef-gold) 65%,#000)}
.it-levels a,.it-levels button{margin-left:auto;font-weight:800;font-size:.8rem;color:inherit;background:none;border:0;cursor:pointer;text-decoration:underline}
.it-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1px;background:var(--ef-border)}
.it-k{background:var(--ef-surface);padding:13px 15px;display:flex;flex-direction:column;gap:2px;min-width:0}
.it-k small{font-size:.68rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted);display:flex;gap:6px;align-items:center}
.it-k small .bi{color:var(--ef-gold)}
.it-k strong{font-size:1.25rem;font-weight:800;line-height:1.2;font-variant-numeric:tabular-nums}
.it-k span{font-size:.74rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.it-k.--warn strong{color:var(--ef-danger)}
.it-alerts{grid-column:1/-1;padding:10px 15px;background:color-mix(in srgb,var(--ef-amber) 9%,var(--ef-surface));font-size:.82rem;color:color-mix(in srgb,var(--ef-amber) 62%,#000);display:flex;gap:8px;flex-wrap:wrap}
@media (max-width:639.98px){.it-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.it-big strong{font-size:2rem}}
.it-tabs{display:flex;gap:4px;padding:6px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);overflow-x:auto;scrollbar-width:none}
.it-tabs::-webkit-scrollbar{display:none}
.it-tab{flex:0 0 auto;display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:6px 14px;border-radius:10px;border:0;background:transparent;font-weight:750;font-size:.86rem;color:var(--ef-muted);cursor:pointer}
.it-tab:hover{color:var(--ef-ink);background:var(--ef-bg-subtle)}
.it-tab.--on{background:var(--ef-ink);color:#fff}
.it-tab.--on .bi{color:var(--ef-gold-hi)}
.it-tab em{font-style:normal;font-size:.7rem;padding:0 6px;border-radius:8px;background:var(--ef-bg-subtle);color:var(--ef-muted)}
.it-tab.--on em{background:rgba(255,255,255,.18);color:#fff}
.it-pane[hidden]{display:none}
.it-ph{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:12px 16px;border-bottom:1px solid var(--ef-border)}
.it-ph h2{margin:0;font-size:.98rem;font-weight:800;display:flex;gap:8px;align-items:center}
.it-ph h2 .bi{color:var(--ef-gold)}
.it-ph p{margin:0;font-size:.8rem;color:var(--ef-muted);flex-basis:100%}
.it-ph form{margin-left:auto;display:flex;gap:6px}
.it-ph select{min-height:36px;padding:4px 10px;border-radius:9px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.84rem}
.it-tx{display:grid;grid-template-columns:120px 150px minmax(0,1fr) 90px 110px 120px;gap:12px;align-items:center;padding:10px 16px;border-top:1px solid var(--ef-border);font-size:.84rem;border-left:3px solid var(--tc,transparent)}
.it-tx:first-of-type{border-top:0}
.it-tx.--in{--tc:var(--ef-emerald)}.it-tx.--out{--tc:var(--ef-danger)}
.it-txh{display:grid;grid-template-columns:120px 150px minmax(0,1fr) 90px 110px 120px;gap:12px;padding:8px 16px 8px 19px;background:var(--ef-bg-subtle);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.it-txh .--r,.it-tx .--r{text-align:right}
.it-tx small{display:block;font-size:.72rem;color:var(--ef-faint)}
.it-tt{display:inline-block;padding:2px 9px;border-radius:7px;font-size:.7rem;font-weight:800;background:color-mix(in srgb,var(--tc,var(--ef-bluegray)) 11%,transparent);color:color-mix(in srgb,var(--tc,var(--ef-bluegray)) 85%,#000);white-space:nowrap}
.it-q{font-weight:800;font-variant-numeric:tabular-nums}
.it-q.--in{color:var(--ef-emerald)}.it-q.--out{color:var(--ef-danger)}
.it-note{color:var(--ef-muted);overflow-wrap:anywhere}
.it-note b{color:var(--ef-ink)}
@media (max-width:899.98px){.it-txh{display:none}.it-tx{grid-template-columns:minmax(0,1fr) auto;gap:4px 10px}.it-tx .--d{grid-column:1}.it-tx .--t{grid-column:1;grid-row:2}.it-tx .it-note{grid-column:1/-1}.it-tx .--qty{grid-column:2;grid-row:1}.it-tx .--after{grid-column:2;grid-row:2}.it-tx .--by{display:none}}
.it-empty{padding:36px 16px;text-align:center;color:var(--ef-muted)}
.it-empty .bi{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
.it-form{padding:16px}
.it-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.it-grid .--wide{grid-column:1/-1}
.it-sec{grid-column:1/-1;display:flex;align-items:center;gap:8px;margin-top:6px;padding-top:12px;border-top:1px dashed var(--ef-border);font-size:.78rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.it-sec:first-child{margin-top:0;padding-top:0;border-top:0}
.it-sec .bi{color:var(--ef-gold)}
.it-grid .ef-input,.it-grid .ef-select{min-height:44px;font-size:16px}
.it-hint{font-size:.74rem;color:var(--ef-muted);margin-top:4px}
.it-save{display:flex;gap:8px;justify-content:flex-end;align-items:center;padding:12px 16px;border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle)}
.it-save span{margin-right:auto;font-size:.8rem;color:var(--ef-muted)}
@media (max-width:639.98px){.it-grid{grid-template-columns:1fr}.it-save{position:sticky;bottom:0;z-index:5}.it-save span{display:none}.it-save .ef-btn{flex:1;justify-content:center}}
.it-types{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.it-type{position:relative;display:flex;flex-direction:column;gap:3px;padding:12px;border:1.5px solid var(--ef-border);border-radius:12px;cursor:pointer;background:var(--ef-surface)}
.it-type input{position:absolute;opacity:0}
.it-type b{font-size:.88rem;display:flex;gap:6px;align-items:center}
.it-type b .bi{color:var(--ef-gold)}
.it-type small{font-size:.74rem;color:var(--ef-muted)}
.it-type:has(input:checked){border-color:var(--ef-ink);background:color-mix(in srgb,var(--ef-gold) 7%,var(--ef-surface))}
@media (max-width:639.98px){.it-types{grid-template-columns:1fr}}
/* Details tab: cards per topic, two columns on desktop */
.dt-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:14px;align-items:start}
.dt-col{display:flex;flex-direction:column;gap:14px;min-width:0}
@media (max-width:1099.98px){.dt-grid{grid-template-columns:1fr}.dt-col:last-child{order:-1}}
.dt-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;border-top:3px solid var(--acc)}
.dt-card.--key{box-shadow:0 0 0 1px color-mix(in srgb,var(--acc) 35%,transparent),var(--ef-shadow)}
.dt-card header{display:flex;gap:11px;align-items:center;padding:12px 16px;border-bottom:1px solid var(--ef-border);background:color-mix(in srgb,var(--acc) 5%,var(--ef-surface))}
.dt-ic{flex:0 0 auto;width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--acc) 14%,transparent);color:var(--acc);font-size:1rem}
.dt-card h3{margin:0;font-size:.95rem;font-weight:800}
.dt-card header p{margin:1px 0 0;font-size:.76rem;color:var(--ef-muted)}
.dt-body{padding:14px 16px;display:flex;flex-direction:column;gap:12px}
.dt-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}
@media (max-width:559.98px){.dt-2{grid-template-columns:1fr}}
.dt-names{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}
.dt-names>div:nth-of-type(2),.dt-names>div:nth-of-type(3){grid-column:auto !important}
@media (max-width:559.98px){.dt-names{grid-template-columns:1fr}}
.dt-names .ef-input{min-height:44px;font-size:16px}
.dt-f{display:flex;flex-direction:column;gap:5px;margin:0;min-width:0}
.dt-f>span:first-child{font-size:.72rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:var(--ef-muted)}
.dt-f>span em{color:var(--ef-danger);font-style:normal}
.dt-f>span i{font-style:normal;font-weight:600;text-transform:none;letter-spacing:0;color:var(--ef-faint)}
.dt-f select,.dt-f>input,.dt textarea{min-height:44px;width:100%;padding:8px 12px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:16px;color:var(--ef-ink)}
.dt textarea{min-height:80px;resize:vertical}
.dt-f select:focus,.dt-f>input:focus,.dt textarea:focus{outline:0;border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.dt-f small{font-size:.74rem;color:var(--ef-muted)}
.dt-f small.--err{color:var(--ef-danger);font-weight:700}
.dt-seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;border-radius:12px;background:var(--ef-bg-subtle)}
.dt-seg label{margin:0;cursor:pointer}
.dt-seg input{position:absolute;opacity:0}
.dt-seg span{display:flex;align-items:center;justify-content:center;gap:6px;min-height:38px;border-radius:9px;font-size:.84rem;font-weight:750;color:var(--ef-muted)}
.dt-seg input:checked+span{background:var(--ef-surface);color:var(--ef-ink);box-shadow:0 1px 3px rgba(0,0,0,.1)}
.dt-seg input[value=active]:checked+span .bi{color:var(--ef-emerald)}
.dt-seg input[value=inactive]:checked+span .bi{color:var(--ef-bluegray)}
.dt-step{display:flex;align-items:stretch;border:1px solid var(--ef-border);border-radius:12px;background:var(--ef-surface);overflow:hidden;min-height:48px}
.dt-step:focus-within{border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.dt-step button{flex:0 0 44px;border:0;background:var(--ef-bg-subtle);font-size:1.2rem;font-weight:800;color:var(--ef-ink);cursor:pointer}
.dt-step button:hover{background:color-mix(in srgb,var(--ef-gold) 15%,var(--ef-bg-subtle))}
.dt-step input{flex:1;min-width:0;border:0 !important;outline:0;box-shadow:none !important;background:transparent;text-align:right;font-size:1.15rem;font-weight:800;padding:0 6px;color:var(--ef-ink);-moz-appearance:textfield}
.dt-step input::-webkit-outer-spin-button,.dt-step input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.dt-step b{display:flex;align-items:center;padding:0 10px 0 2px;font-size:.8rem;color:var(--ef-muted)}
.dt-step.--money b{padding:0 0 0 12px;font-size:1rem;color:var(--ef-muted)}
.dt-step.--money input{text-align:left;padding-left:6px}
.dt-sug{display:flex;flex-wrap:wrap;gap:5px}
.dt-sug button{border:1px dashed color-mix(in srgb,var(--ef-gold) 60%,var(--ef-border));background:color-mix(in srgb,var(--ef-gold) 7%,transparent);border-radius:999px;padding:3px 10px;font-size:.74rem;font-weight:750;color:color-mix(in srgb,var(--ef-gold) 65%,#000);cursor:pointer}
.dt-sug button:hover{border-style:solid}
.dt-tip{margin:0;font-size:.8rem;color:var(--ef-muted);padding:9px 11px;border-radius:10px;background:var(--ef-bg-subtle)}
.dt-tip .bi{color:var(--ef-gold)}
.dt-prev{display:flex;flex-direction:column;gap:6px;padding:12px;border-radius:12px;border:1px dashed var(--ef-border)}
.dt-prev-bar{position:relative;height:12px;border-radius:7px;background:var(--ef-bg-subtle)}
.dt-prev-bar i{display:block;height:100%;border-radius:7px;width:0;background:var(--pc,var(--ef-emerald));transition:width .25s}
.dt-prev-bar b{position:absolute;top:-4px;bottom:-4px;width:2px;background:var(--ef-ink);left:0;transition:left .25s}
.dt-prev-t{font-size:.82rem;color:var(--ef-ink-2)}
.dt-prev-t b{color:var(--ef-ink)}
.dt-prev-t .--warn{color:var(--ef-danger);font-weight:800}
.dt-save{position:sticky;bottom:0;z-index:6;display:flex;align-items:center;gap:8px;margin-top:14px;padding:12px 16px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:0 -6px 18px rgba(0,0,0,.06)}
.dt-state{margin-right:auto;display:inline-flex;align-items:center;gap:6px;font-size:.82rem;font-weight:700;color:var(--ef-muted)}
.dt-state.--dirty{color:color-mix(in srgb,var(--ef-amber) 70%,#000)}
.dt-state.--dirty::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--ef-amber)}
@media (max-width:639.98px){.dt-save .ef-btn{flex:1;justify-content:center}.dt-state{flex-basis:100%}.dt-save{flex-wrap:wrap}}
</style>
@endpush

<div class="it">
    <a href="{{ route('admin.inventory.items.index') }}" class="it-back"><i class="bi bi-arrow-left"></i> Item catalogue</a>

    @if($item->needs_review)
        <div class="it-review"><i class="bi bi-person-plus"></i>
            <span style="flex:1;min-width:200px">Added from a form by <b>{{ \App\Models\User::find($item->created_by)?->name ?? 'staff' }}</b> on {{ $item->created_at->format('d M Y') }}. Check name, category and unit — fix them in <b>Details</b>, or confirm.</span>
            <form method="POST" action="{{ route('admin.inventory.items.reviewed', $item) }}" style="margin:0">@csrf @method('PATCH')<button type="submit"><i class="bi bi-check2"></i> Looks good</button></form>
        </div>
    @endif

    <section class="it-hero" data-st="{{ $st }}">
        <span class="it-av">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</span>
        <div style="flex:1 1 300px;min-width:0">
            <h1>{{ $item->name }}@if($item->name_ta)<span lang="ta">{{ $item->name_ta }}</span>@endif</h1>
            <p><span><i class="bi bi-tag"></i>{{ $item->category?->name ?? 'No category' }}</span><span><i class="bi bi-rulers"></i>{{ $item->unit }}</span>@if($item->sku)<span><i class="bi bi-upc"></i>{{ $item->sku }}</span>@endif <span class="it-chip">{{ $stLabel }}</span></p>
        </div>
        <div class="it-ha">
            <button type="button" class="it-hb" data-go="count"><i class="bi bi-clipboard-check"></i> Count stock</button>
            <button type="button" class="it-hb --gold" data-go="details"><i class="bi bi-pencil"></i> Edit details</button>
        </div>
    </section>
    @if(session('success'))<div class="alert alert-success mb-0">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger mb-0">{{ session('error') }}</div>@endif

    <div class="it-top">
        <section class="it-card it-stock" data-st="{{ $st }}" aria-label="Stock">
            <small class="k">Stock now</small>
            <div class="it-big"><strong>{{ $q($cur) }}</strong><span>{{ $item->unit }}</span></div>
            @if($min > 0)
                <div class="it-bar" style="--w:{{ $pct }}%;{{ $minPct !== null ? '--m:'.$minPct.'%' : '' }}" title="Stock vs maximum; the line marks the minimum"><i></i>@if($minPct !== null)<b></b>@endif</div>
                <div class="it-scale"><span>0</span><span>min {{ $q($min) }}</span><span>{{ $max > 0 ? 'max '.$q($max) : 'target '.$q($target) }}</span></div>
                <div class="it-levels"><i class="bi bi-sliders"></i> Warn at <b>{{ $q($min) }} {{ $item->unit }}</b>@if($max > 0) · refill to <b>{{ $q($max) }}</b>@endif <button type="button" data-go="details" data-focus="minimum_stock">Change</button></div>
            @else
                <div class="it-levels --none"><i class="bi bi-exclamation-triangle-fill"></i> <span>No minimum set — the app can't warn you when this runs low.</span> <button type="button" data-go="details" data-focus="minimum_stock">Set minimum</button></div>
            @endif
        </section>
        <section class="it-card" aria-label="Insights">
            <div class="it-kpis">
                <div class="it-k"><small><i class="bi bi-currency-rupee"></i>Avg cost</small><strong>{{ (float) $item->average_cost > 0 ? '₹'.number_format($item->average_cost, 2) : '—' }}</strong><span>per {{ $item->unit }}</span></div>
                <div class="it-k"><small><i class="bi bi-wallet2"></i>Stock value</small><strong>{{ $value > 0 ? '₹'.number_format($value, 0) : '—' }}</strong><span>{{ $q($cur) }} × avg cost</span></div>
                <div class="it-k {{ $daysLeft !== null && $daysLeft <= 3 ? '--warn' : '' }}"><small><i class="bi bi-hourglass-split"></i>Lasts about</small><strong>{{ $daysLeft === null ? '—' : $daysLeft.' '.Str::plural('day', $daysLeft) }}</strong><span>{{ $daysLeft === null ? 'no usage in 30 days' : 'at the last 30 days\' pace' }}</span></div>
                <div class="it-k"><small><i class="bi bi-box-arrow-up"></i>Used · 30 days</small><strong>{{ $q($insight['used_30']) }}</strong><span>{{ $item->unit }} issued to the kitchen</span></div>
                <div class="it-k"><small><i class="bi bi-box-arrow-in-down"></i>Bought · 30 days</small><strong>{{ $q($insight['bought_30']) }}</strong><span>{{ $item->unit }} received</span></div>
                <div class="it-k"><small><i class="bi bi-clock-history"></i>Last movement</small><strong style="font-size:1rem">{{ $insight['last_move'] ? $insight['last_move']->created_at->diffForHumans() : 'Never' }}</strong><span>{{ $insight['last_move'] ? $insight['last_move']->typeLabel() : 'never stocked' }}</span></div>
                @if($activeAlerts->isNotEmpty())
                    <div class="it-alerts"><i class="bi bi-bell-fill"></i> <b>{{ $activeAlerts->count() }} active {{ Str::plural('alert', $activeAlerts->count()) }}:</b>
                        @foreach($activeAlerts as $alert){{ ucwords(str_replace('_', ' ', $alert->alert_type)) }} · {{ $alert->created_at->diffForHumans() }}@if(! $loop->last), @endif @endforeach</div>
                @endif
            </div>
        </section>
    </div>

    <nav class="it-tabs" role="tablist" aria-label="Item sections">
        <button type="button" class="it-tab" data-tab="history" role="tab"><i class="bi bi-clock-history"></i> Stock history <em>{{ $insight['moves'] }}</em></button>
        <button type="button" class="it-tab" data-tab="details" role="tab"><i class="bi bi-pencil-square"></i> Details</button>
        <button type="button" class="it-tab" data-tab="names" role="tab"><i class="bi bi-translate"></i> Names &amp; units <em>{{ $item->aliases->count() + $item->unitConversions->count() }}</em></button>
        <button type="button" class="it-tab" data-tab="count" role="tab"><i class="bi bi-clipboard-check"></i> Count / correct</button>
    </nav>

    {{-- History --}}
    <section class="it-card it-pane" data-pane="history" role="tabpanel">
        <div class="it-ph"><h2><i class="bi bi-clock-history"></i> Stock history</h2>
            <form method="GET"><select name="type" onchange="this.form.submit()" aria-label="Type"><option value="">All movements</option>@foreach(\App\Models\InventoryTransaction::typeLabels() as $t => $tLabel)<option value="{{ $t }}" @selected(request('type') === $t)>{{ $tLabel }}</option>@endforeach</select></form>
        </div>
        @if($transactions->count())
            <div class="it-txh" aria-hidden="true"><span>When</span><span>Type</span><span>Reference · note</span><span class="--r">Qty</span><span class="--r">Stock after</span><span>By</span></div>
            @foreach($transactions as $txn)
                @php $in = $txn->isAddition(); @endphp
                <div class="it-tx {{ $in ? '--in' : '--out' }}">
                    <span class="--d">{{ $txn->created_at->format('d M Y') }}<small>{{ $txn->created_at->format('h:i A') }}</small></span>
                    <span class="--t"><span class="it-tt">{{ $txn->typeLabel() }}</span></span>
                    <span class="it-note">@if($txn->reference_label)<b>{{ $txn->reference_label }}</b> @endif{{ $txn->notes ?? '' }}@if(! $txn->reference_label && ! $txn->notes)—@endif</span>
                    <span class="--r --qty it-q {{ $in ? '--in' : '--out' }}">{{ $in ? '+' : '−' }}{{ $q($txn->quantity) }}</span>
                    <span class="--r --after"><b>{{ $q($txn->balance_after) }}</b><small>was {{ $q($txn->balance_before) }}</small></span>
                    <span class="--by">{{ $txn->creator?->name ?? '—' }}</span>
                </div>
            @endforeach
            @if($transactions->hasPages())<div style="padding:10px 16px;border-top:1px solid var(--ef-border)">{{ $transactions->links() }}</div>@endif
        @else
            <div class="it-empty"><i class="bi bi-inbox"></i>No stock movements yet — stock comes in through <a href="{{ route('inventory.purchases.index') }}">purchases</a> and goes out through <a href="{{ route('inventory.material-requests.index') }}">material requests</a>.</div>
        @endif
    </section>

    {{-- Details (edit) --}}
    @php
        $perDay = $insight['used_30'] > 0 ? $insight['used_30'] / 30 : 0;
        $sugg = $perDay > 0 ? ['min' => [['3 days', $perDay * 3], ['1 week', $perDay * 7]], 'max' => [['2 weeks', $perDay * 14], ['1 month', $perDay * 30]]] : null;
        $rq = fn ($v) => $v >= 10 ? round($v) : round($v, 1);
    @endphp
    <section class="it-pane" data-pane="details" role="tabpanel" id="details">
        <form method="POST" action="{{ route('admin.inventory.items.update', $item) }}" class="dt" data-dirty-form>
            @csrf @method('PUT')
            <div class="dt-grid">
                <div class="dt-col">
                    <section class="dt-card" style="--acc:var(--ef-info)">
                        <header><span class="dt-ic"><i class="bi bi-translate"></i></span><div><h3>Name</h3><p>How staff find it — English and Tamil.</p></div></header>
                        <div class="dt-body dt-names">@include('admin.inventory.items._names', ['item' => $item])</div>
                    </section>
                    <section class="dt-card" style="--acc:var(--ef-teal)">
                        <header><span class="dt-ic"><i class="bi bi-tags"></i></span><div><h3>Classification</h3><p>Where it belongs and how it's counted.</p></div></header>
                        <div class="dt-body dt-2">
                            <label class="dt-f"><span>Category <em>*</em></span>
                                <select name="inventory_category_id" class="@error('inventory_category_id') --error @enderror" required>
                                    @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(old('inventory_category_id', $item->inventory_category_id) == $cat->id)>{{ $cat->name }}</option>@endforeach
                                </select>@error('inventory_category_id')<small class="--err">{{ $message }}</small>@enderror</label>
                            <label class="dt-f"><span>Stock unit <em>*</em></span>
                                <select name="unit" class="@error('unit') --error @enderror" required data-unit-select>
                                    @foreach(\App\Models\InventoryItem::units() as $val => $label)<option value="{{ $val }}" @selected(old('unit', $item->unit) === $val)>{{ $label }}</option>@endforeach
                                </select><small>Stock, minimum and maximum are counted in this unit.</small>@error('unit')<small class="--err">{{ $message }}</small>@enderror</label>
                            <label class="dt-f"><span>SKU / code <i>optional</i></span><input type="text" name="sku" value="{{ old('sku', $item->sku) }}" style="font-family:ui-monospace,monospace" placeholder="e.g. SP-AJW-01"></label>
                            <div class="dt-f"><span>Status</span>
                                <div class="dt-seg" role="radiogroup" aria-label="Status">
                                    <label><input type="radio" name="status" value="active" @checked(old('status', $item->status) === 'active')><span><i class="bi bi-check-circle"></i> Active</span></label>
                                    <label><input type="radio" name="status" value="inactive" @checked(old('status', $item->status) === 'inactive')><span><i class="bi bi-pause-circle"></i> Inactive</span></label>
                                </div><small>Inactive items are hidden from pickers.</small></div>
                        </div>
                    </section>
                    <section class="dt-card" style="--acc:var(--ef-bluegray)">
                        <header><span class="dt-ic"><i class="bi bi-journal-text"></i></span><div><h3>Notes</h3><p>Brand, pack size, storage — anything useful.</p></div></header>
                        <div class="dt-body"><textarea name="description" rows="3" placeholder="e.g. Buy Aachi brand, 500 g packets. Keep in airtight jar.">{{ old('description', $item->description) }}</textarea></div>
                    </section>
                </div>

                <div class="dt-col">
                    <section class="dt-card --key" style="--acc:var(--ef-gold)" data-levels data-cur="{{ $cur }}" data-unit="{{ $item->unit }}">
                        <header><span class="dt-ic"><i class="bi bi-sliders"></i></span><div><h3>Reorder levels</h3><p>When to warn, and how much to buy.</p></div></header>
                        <div class="dt-body">
                            <div class="dt-2">
                                <div class="dt-f"><span>Minimum <em>*</em></span>
                                    <div class="dt-step"><button type="button" data-step="-1" data-for="minimum_stock" aria-label="Less">−</button><input type="number" id="minimum_stock" name="minimum_stock" class="@error('minimum_stock') --error @enderror" value="{{ old('minimum_stock', $min > 0 ? $q($min) : 0) }}" min="0" step="0.001" required inputmode="decimal"><b data-u>{{ $item->unit }}</b><button type="button" data-step="1" data-for="minimum_stock" aria-label="More">+</button></div>
                                    <small>Warn when stock falls to this.</small>@error('minimum_stock')<small class="--err">{{ $message }}</small>@enderror
                                    @if($sugg)<span class="dt-sug">@foreach($sugg['min'] as [$l, $v])<button type="button" data-set="minimum_stock" data-v="{{ $rq($v) }}">{{ $l }} · {{ $rq($v) }}</button>@endforeach</span>@endif</div>
                                <div class="dt-f"><span>Maximum <i>optional</i></span>
                                    <div class="dt-step"><button type="button" data-step="-1" data-for="maximum_stock" aria-label="Less">−</button><input type="number" id="maximum_stock" name="maximum_stock" value="{{ old('maximum_stock', $max > 0 ? $q($max) : '') }}" min="0" step="0.001" inputmode="decimal" placeholder="—"><b data-u>{{ $item->unit }}</b><button type="button" data-step="1" data-for="maximum_stock" aria-label="More">+</button></div>
                                    <small>Buy up to this (else 2 × minimum).</small>
                                    @if($sugg)<span class="dt-sug">@foreach($sugg['max'] as [$l, $v])<button type="button" data-set="maximum_stock" data-v="{{ $rq($v) }}">{{ $l }} · {{ $rq($v) }}</button>@endforeach</span>@endif</div>
                            </div>
                            @if($sugg)
                                <p class="dt-tip"><i class="bi bi-lightbulb"></i> The kitchen used <b>{{ $q($insight['used_30']) }} {{ $item->unit }}</b> in the last 30 days (≈ {{ $rq($perDay) }} a day). Tap a suggestion to fill it in.</p>
                            @else
                                <p class="dt-tip"><i class="bi bi-info-circle"></i> No usage in the last 30 days, so there are no suggestions yet — set what you'd want to keep in hand.</p>
                            @endif
                            <div class="dt-prev" aria-live="polite">
                                <div class="dt-prev-bar"><i data-pv-fill></i><b data-pv-min></b></div>
                                <div class="dt-prev-t" data-pv-text></div>
                            </div>
                        </div>
                    </section>
                    <section class="dt-card" style="--acc:var(--ef-emerald)">
                        <header><span class="dt-ic"><i class="bi bi-currency-rupee"></i></span><div><h3>Cost</h3><p>Used for stock value and plan estimates.</p></div></header>
                        <div class="dt-body">
                            <label class="dt-f"><span>Average cost per <b data-u>{{ $item->unit }}</b></span>
                                <div class="dt-step --money"><b>₹</b><input type="number" name="average_cost" value="{{ old('average_cost', (float) $item->average_cost > 0 ? $item->average_cost : '') }}" min="0" step="0.01" inputmode="decimal" placeholder="0.00"></div>
                                <small>Updated automatically from goods receipts — change only to correct it.</small></label>
                        </div>
                    </section>
                </div>
            </div>
            <div class="dt-save">
                <span class="dt-state" data-state><i class="bi bi-check2-circle"></i> No changes</span>
                <button type="button" class="ef-btn" data-go="history">Cancel</button>
                <button type="submit" class="ef-btn ef-btn-dark"><i class="bi bi-floppy"></i> Save changes</button>
            </div>
        </form>
    </section>

    {{-- Names & units --}}
    <section class="it-pane" data-pane="names" role="tabpanel">
        @include('admin.inventory.items._catalogue')
    </section>

    {{-- Count / correct --}}
    <section class="it-card it-pane" data-pane="count" role="tabpanel">
        <div class="it-ph"><h2><i class="bi bi-clipboard-check"></i> Count or correct the stock</h2>
            <p>Only for physical counts, mistakes and store wastage. Purchases add stock through <a href="{{ route('inventory.purchases.index') }}">goods receipt</a>; the kitchen takes stock through <a href="{{ route('inventory.material-requests.index') }}">material requests</a>.</p></div>
        <form method="POST" action="{{ route('admin.inventory.items.transact', $item) }}" class="it-form" style="display:flex;flex-direction:column;gap:14px">
            @csrf
            <div class="it-types" role="radiogroup" aria-label="What happened">
                <label class="it-type"><input type="radio" name="type" value="adjustment" required @checked(old('type') === 'adjustment')><b><i class="bi bi-123"></i> Physical count</b><small>Type what you counted — stock is set to it</small></label>
                <label class="it-type"><input type="radio" name="type" value="correction" @checked(old('type') === 'correction')><b><i class="bi bi-plus-slash-minus"></i> Correction</b><small>Add or remove a wrong entry</small></label>
                <label class="it-type"><input type="radio" name="type" value="wastage" @checked(old('type') === 'wastage')><b><i class="bi bi-trash3"></i> Store wastage</b><small>Spoiled / damaged in the store</small></label>
            </div>
            <div class="it-grid">
                <div>
                    <label class="ef-label" for="txQty" data-qty-label>Quantity ({{ $item->unit }}) <span style="color:var(--ef-danger)">*</span></label>
                    <input type="number" id="txQty" name="quantity" class="ef-input" min="0" step="0.001" required inputmode="decimal" value="{{ old('quantity') }}">
                    <div class="it-hint" data-qty-hint>Now {{ $q($cur) }} {{ $item->unit }}.</div>
                </div>
                <div data-dir hidden>
                    <label class="ef-label" for="txDir">Direction</label>
                    <select id="txDir" name="direction" class="ef-select"><option value="in" @selected(old('direction') === 'in')>Add (+)</option><option value="out" @selected(old('direction', 'out') === 'out')>Remove (−)</option></select>
                </div>
                <div class="--wide">
                    <label class="ef-label" for="txNotes">Reason <span style="color:var(--ef-danger)">*</span></label>
                    <textarea id="txNotes" name="notes" class="ef-textarea" rows="2" required minlength="3" placeholder="e.g. monthly count · rats got into the bag">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end"><button type="submit" class="ef-btn ef-btn-dark"><i class="bi bi-check2"></i> Record</button></div>
        </form>
    </section>
</div>

@push('scripts')
<script>
(() => {
    const tabs = [...document.querySelectorAll('[data-tab]')], panes = [...document.querySelectorAll('[data-pane]')];
    function show(name, focus) {
        if (!panes.some(p => p.dataset.pane === name)) name = 'history';
        tabs.forEach(t => { const on = t.dataset.tab === name; t.classList.toggle('--on', on); t.setAttribute('aria-selected', on); });
        panes.forEach(p => p.hidden = p.dataset.pane !== name);
        if (location.hash.slice(1) !== name) history.replaceState(null, '', '#' + name);
        if (focus) setTimeout(() => { const el = document.getElementById(focus); el?.focus(); el?.select?.(); }, 50);
    }
    tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));
    document.querySelectorAll('[data-go]').forEach(b => b.addEventListener('click', () => {
        show(b.dataset.go, b.dataset.focus);
        document.querySelector('.it-tabs').scrollIntoView({behavior: 'smooth', block: 'start'});
    }));
    show(@json($openTab) || location.hash.slice(1) || 'history');
    // Details: steppers, suggestions, live preview, unsaved-changes state
    const dform = document.querySelector('[data-dirty-form]');
    if (dform) {
        const lv = dform.querySelector('[data-levels]'), cur = +lv.dataset.cur, fmt = v => (+v).toLocaleString('en-IN', {maximumFractionDigits: 3});
        const inp = id => dform.querySelector('#' + id);
        const unit = () => dform.querySelector('[data-unit-select]')?.value || lv.dataset.unit;
        function preview() {
            const mn = parseFloat(inp('minimum_stock').value) || 0, mx = parseFloat(inp('maximum_stock').value) || 0, u = unit();
            dform.querySelectorAll('[data-u]').forEach(e => e.textContent = u);
            const target = mx > 0 ? mx : mn * 2, fill = lv.querySelector('[data-pv-fill]'), mk = lv.querySelector('[data-pv-min]'), t = lv.querySelector('[data-pv-text]');
            if (!mn) { fill.style.width = '0'; mk.style.display = 'none'; t.innerHTML = '<span class="--warn">No minimum</span> — the app will not warn when this runs low.'; return; }
            const low = cur <= mn;
            fill.style.width = Math.min(100, Math.max(2, cur / target * 100)) + '%'; fill.style.setProperty('--pc', cur <= 0 ? 'var(--ef-danger)' : low ? 'var(--ef-amber)' : 'var(--ef-emerald)');
            mk.style.display = ''; mk.style.left = Math.min(100, mn / target * 100) + '%';
            t.innerHTML = 'Stock now <b>' + fmt(cur) + ' ' + u + '</b> · warn at <b>' + fmt(mn) + '</b> · buy up to <b>' + fmt(target) + '</b>'
                + (low ? ' — <span class="--warn">it would show as ' + (cur <= 0 ? 'out of stock' : 'running low') + ' now</span>' : '');
        }
        dform.addEventListener('click', e => {
            const st = e.target.closest('[data-step]'), sg = e.target.closest('[data-set]');
            if (st) { const i = inp(st.dataset.for), v = parseFloat(i.value) || 0, step = v >= 20 ? 5 : v >= 5 ? 1 : 0.5;
                i.value = Math.max(0, +(v + step * st.dataset.step).toFixed(3)); i.dispatchEvent(new Event('input', {bubbles: true})); }
            if (sg) { const i = inp(sg.dataset.set); i.value = sg.dataset.v; i.dispatchEvent(new Event('input', {bubbles: true})); }
        });
        const start = new FormData(dform), state = dform.querySelector('[data-state]');
        const dirty = () => { const now = new FormData(dform); for (const [k, v] of now) if (start.get(k) !== v) return true; return false; };
        dform.addEventListener('input', () => { preview(); const d = dirty(); state.classList.toggle('--dirty', d); state.innerHTML = d ? 'Unsaved changes' : '<i class="bi bi-check2-circle"></i> No changes'; });
        dform.addEventListener('change', () => dform.dispatchEvent(new Event('input')));
        preview();
    }
    // count form: direction only for corrections; label changes for a physical count
    const form = document.querySelector('[data-pane=count] form'), dir = form.querySelector('[data-dir]'), lab = form.querySelector('[data-qty-label]');
    const sync = () => { const t = form.querySelector('[name=type]:checked')?.value; dir.hidden = t !== 'correction';
        lab.firstChild.textContent = (t === 'adjustment' ? 'Counted quantity' : 'Quantity') + ' ({{ $item->unit }}) '; };
    form.addEventListener('change', sync); sync();
})();
</script>
@endpush
</x-admin-layout>
