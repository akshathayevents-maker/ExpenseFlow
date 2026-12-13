<x-admin-layout title="Opening stock & limits">
@include('partials._accent-styles')
@include('inventory._confirm')
@php
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $tones = ['--gold', '--ok', '--info', '--warn', '--teal', '--grey'];
    $done = $stats['all'] - $stats['todo'];
    $pct = $stats['all'] ? round($done / $stats['all'] * 100) : 0;
@endphp
@push('styles')
<style>
/* Opening stock: one row per item, blank = not touched. Wide = table, narrow = cards (by panel width). */
.os{padding-bottom:20px}
.os-steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin:0;padding:0;list-style:none;counter-reset:s}
.os-steps li{counter-increment:s;display:flex;gap:10px;padding:11px 14px;border-radius:12px;background:var(--ef-surface);border:1px solid var(--ef-border);font-size:.84rem;color:var(--ef-muted)}
.os-steps li::before{content:counter(s);flex:0 0 26px;height:26px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:800;background:var(--ef-gold);color:var(--ef-ink)}
.os-steps b{display:block;color:var(--ef-ink)}
.os-err{padding:12px 16px;border-radius:12px;border:1px solid color-mix(in srgb,var(--ef-danger) 35%,var(--ef-border));background:color-mix(in srgb,var(--ef-danger) 7%,var(--ef-surface));font-size:.88rem;color:color-mix(in srgb,var(--ef-danger) 80%,#000)}
.os-err ul{margin:4px 0 0;padding-left:18px}
.os-tools{position:sticky;top:64px;z-index:15;display:flex;flex-direction:column;gap:9px;padding:11px 14px;border-radius:14px;border:1px solid var(--ef-border);background:var(--ef-surface);box-shadow:var(--ef-shadow)}
.os-line{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.os-search{position:relative;flex:1 1 240px}.os-search .bi{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--ef-muted)}
.os-search input{width:100%;min-height:44px;padding:8px 12px 8px 38px;border-radius:11px;border:1.5px solid var(--ef-border-strong);background:var(--ef-surface);font-size:16px;color:var(--ef-ink)}
.os-search input:focus,.os-f input:focus,.os-auto input:focus{outline:0;border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 25%,transparent)}
.os-chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none}.os-chips::-webkit-scrollbar{display:none}
.os-chip{flex:0 0 auto;min-height:36px;padding:0 13px;border-radius:999px;border:1px solid var(--ef-border-strong);background:var(--ef-surface);font-size:.8rem;font-weight:750;color:var(--ef-ink-2)}
.os-chip em{font-style:normal;color:var(--ef-muted);font-weight:700;margin-left:3px}
.os-chip.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}.os-chip.--on em{color:var(--ef-gold-hi)}
.os-auto{display:flex;flex-wrap:wrap;align-items:center;gap:7px;font-size:.82rem;color:var(--ef-muted)}
.os-auto input{width:62px;min-height:36px;text-align:center;border:1.5px solid var(--ef-border-strong);border-radius:9px;background:var(--ef-surface);font-size:16px}
.os-auto button{min-height:36px;padding:0 13px;border-radius:9px;border:1px solid var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 9%,var(--ef-surface));color:var(--ef-emerald-dk);font-weight:800;font-size:.8rem}
.os-group{container:osg / inline-size}
.os-group[hidden],.os-row[hidden]{display:none}
.os-cols{display:none}
.os-row{position:relative;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 10px;padding:12px 14px;border-top:1px solid var(--ef-border);border-left:4px solid transparent}
.os-row.--dirty{border-left-color:var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 6%,var(--ef-surface))}
.os-row.--wrong{border-left-color:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 6%,var(--ef-surface))}
.os-name{grid-column:1/-1;min-width:0;font-weight:750;font-size:.94rem;line-height:1.3;overflow-wrap:anywhere;padding-right:96px}
.os-name span{font-weight:500;font-size:.8rem;color:var(--ef-muted);margin-left:5px}
.os-now{position:absolute;right:14px;top:12px;font-size:.74rem;font-weight:800;padding:2px 9px;border-radius:999px;background:color-mix(in srgb,var(--ef-emerald) 12%,transparent);color:var(--ef-emerald-dk);white-space:nowrap}
.os-now.--new{background:color-mix(in srgb,var(--ef-amber) 18%,transparent);color:#7D5218}
.os-f{display:block;min-width:0}
.os-f>small{display:block;font-size:.72rem;font-weight:750;color:var(--ef-muted);margin-bottom:2px}
.os-f>span{position:relative;display:block}
.os-f input{width:100%;min-height:44px;padding:6px 50px 6px 11px;border-radius:10px;border:1.5px solid var(--ef-border-strong);background:var(--ef-surface);font-size:16px;font-weight:700;color:var(--ef-ink);font-variant-numeric:tabular-nums}
.os-f input::placeholder{font-weight:500;color:var(--ef-faint)}
.os-f.--qty input{border-color:color-mix(in srgb,var(--ef-gold) 60%,var(--ef-border))}
.os-f i{position:absolute;right:11px;top:50%;transform:translateY(-50%);font-style:normal;font-size:.74rem;font-weight:650;color:var(--ef-muted);pointer-events:none}
.os-f.--none{display:flex;align-items:center;color:var(--ef-muted);font-size:.8rem}
.os-msg{grid-column:1/-1;font-size:.78rem;font-weight:700;color:var(--ef-danger)}.os-msg:empty{display:none}
@container osg (min-width:520px) and (max-width:759.98px){.os-row{grid-template-columns:repeat(4,minmax(0,1fr))}}
@container osg (min-width:760px){
  .os-cols,.os-row{display:grid;grid-template-columns:minmax(170px,1.7fr) 104px repeat(4,minmax(112px,1fr));gap:4px 12px;align-items:center}
  .os-cols{padding:8px 14px 8px 18px;font-size:.74rem;font-weight:800;color:var(--ef-muted);background:var(--ef-bg-subtle)}
  .os-row{padding:7px 14px}
  .os-name{grid-column:auto;padding-right:0}.os-now{position:static;justify-self:start}
  .os-f>small{display:none}.os-f input{min-height:40px;font-size:.95rem}
}
.os-save{position:sticky;bottom:0;z-index:16;display:flex;flex-wrap:wrap;gap:10px 14px;align-items:center;padding:12px 16px;border-radius:14px 14px 0 0;background:var(--ef-ink);color:#fff;box-shadow:0 -8px 24px rgba(0,0,0,.14)}
.os-save>div{flex:1 1 180px;min-width:0}.os-save b{display:block;font-size:1.05rem}.os-save small{color:rgba(255,255,255,.7);font-size:.78rem}
.os-none{padding:34px 16px;text-align:center;color:var(--ef-muted)}.os-none[hidden]{display:none}
@media (max-width:767.98px){.os-steps{display:none}.os-tools{position:static}.os-save form{flex:1 1 100%}.os-save .ac-b{width:100%}}
</style>
@endpush

<div class="ac-page os" id="os">
    <section class="ac-hero">
        <span class="ac-ic"><i class="bi bi-clipboard-check"></i></span>
        <div class="ac-t">
            <a class="ac-back" href="{{ route('inventory.stock') }}"><i class="bi bi-arrow-left"></i> Store stock</a>
            <h1>Opening stock &amp; limits</h1>
            <p>Enter what is on the shelf now, and the level at which you want a low-stock warning.</p>
        </div>
        <div class="ac-act">
            <a class="ac-b" href="{{ route('admin.inventory.opening.sheet') }}"><i class="bi bi-download"></i> Count sheet</a>
            <label class="ac-b" tabindex="0" role="button"><i class="bi bi-upload"></i> Fill from sheet<input type="file" accept=".csv,text/csv" id="osFile" hidden></label>
        </div>
        <div class="ac-kpis">
            <div><small>Items with a stock record</small><b>{{ $done }} / {{ $stats['all'] }}</b><span class="ac-bar --ok" style="--acc:#8fe0c4"><i style="width:{{ $pct }}%"></i></span></div>
            <div><small>In stock now</small><b>{{ $stats['stocked'] }}</b><em>{{ $stats['all'] - $stats['stocked'] }} at zero</em></div>
            <div><small>Without a minimum</small><b>{{ $stats['nomin'] }}</b><em>no low-stock warning</em></div>
            <div><small>Stock value</small><b>₹{{ number_format($stats['value']) }}</b><em>at average cost</em></div>
        </div>
    </section>

    @if($errors->any())
        <div class="os-err" role="alert"><b>Nothing was saved. Please fix:</b><ul>@foreach(collect($errors->all())->unique()->take(12) as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <ol class="os-steps">
        <li><span><b>Count</b>Count on this page, or download the sheet and fill it in Excel.</span></li>
        <li><span><b>Enter only what you know</b>Blank boxes are left alone. You can come back for the rest.</span></li>
        <li><span><b>Save</b>Each number is written to stock movements with your name.</span></li>
    </ol>

    <div class="os-tools">
        <div class="os-line">
            <div class="os-search"><i class="bi bi-search"></i><input type="search" id="osQ" placeholder="Search item — English / தமிழ்" aria-label="Search items" autocomplete="off"></div>
            <div class="os-chips" role="group" aria-label="Show">
                <button type="button" class="os-chip --on" data-show="">All <em>{{ $stats['all'] }}</em></button>
                <button type="button" class="os-chip" data-show="new">Not entered yet <em>{{ $stats['todo'] }}</em></button>
                <button type="button" class="os-chip" data-show="nomin">No minimum <em>{{ $stats['nomin'] }}</em></button>
                <button type="button" class="os-chip" data-show="dirty">Filled now <em data-dirty>0</em></button>
            </div>
        </div>
        <div class="os-chips" role="group" aria-label="Category">
            <button type="button" class="os-chip --on" data-cat="">All categories</button>
            @foreach($groups as $name => $g)<button type="button" class="os-chip" data-cat="{{ $loop->index }}">{{ $name }} <em>{{ $g->count() }}</em></button>@endforeach
        </div>
        <div class="os-auto"><label for="osPct">Set empty minimums to</label><input type="number" id="osPct" value="20" min="1" max="100" inputmode="numeric">% of the stock <button type="button" id="osAuto">Fill minimums</button></div>
    </div>

    @foreach($groups as $name => $g)
        <section class="ac-sec os-group {{ $tones[$loop->index % count($tones)] }}" data-cat="{{ $loop->index }}" aria-label="{{ $name }}">
            <h2 class="ac-sh"><i class="bi bi-box-seam"></i>{{ $name }}<small>{{ $g->count() }} {{ Str::plural('item', $g->count()) }}</small></h2>
            <div class="os-cols" aria-hidden="true"><span>Item</span><span>Stock now</span><span>Stock in hand</span><span>Minimum</span><span>Maximum</span><span>Rate ₹</span></div>
            @foreach($g as $i)
                <div class="os-row" data-id="{{ $i->id }}" data-name="{{ $i->name }}" data-seen="{{ $q($i->current_stock) }}" data-unit="{{ $i->unit }}" data-new="{{ $i->is_new ? 1 : 0 }}" data-cost0="{{ (float) $i->average_cost }}" data-s="{{ mb_strtolower($i->name.' '.$i->name_ta.' '.$i->sku) }}">
                    <div class="os-name">{{ $i->name }}@if($i->name_ta)<span>{{ $i->name_ta }}</span>@endif</div>
                    @if($i->is_new)<span class="os-now --new">Not entered</span>@else<span class="os-now">{{ $q($i->current_stock) }} {{ $i->unit }}</span>@endif
                    <label class="os-f --qty"><small>Stock in hand</small><span><input data-k="qty" type="number" min="0" step="any" inputmode="decimal" placeholder="{{ $i->is_new ? '0' : $q($i->current_stock) }}" aria-label="{{ $i->name }}: stock in hand"><i>{{ $i->unit }}</i></span></label>
                    <label class="os-f"><small>Minimum</small><span><input data-k="min" type="number" min="0" step="any" inputmode="decimal" value="{{ $i->minimum_stock > 0 ? $q($i->minimum_stock) : '' }}" placeholder="warn at" aria-label="{{ $i->name }}: minimum"><i>{{ $i->unit }}</i></span></label>
                    <label class="os-f"><small>Maximum (optional)</small><span><input data-k="max" type="number" min="0" step="any" inputmode="decimal" value="{{ $i->maximum_stock > 0 ? $q($i->maximum_stock) : '' }}" placeholder="optional" aria-label="{{ $i->name }}: maximum"><i>{{ $i->unit }}</i></span></label>
                    @if($i->is_new)
                        <label class="os-f"><small>Rate ₹ (optional)</small><span><input data-k="cost" type="number" min="0" step="any" inputmode="decimal" value="{{ $i->average_cost > 0 ? $q($i->average_cost) : '' }}" placeholder="optional" aria-label="{{ $i->name }}: rate per {{ $i->unit }}"><i>/{{ $i->unit }}</i></span></label>
                    @else
                        <div class="os-f --none" title="The rate of an item with movements comes from its purchases">{{ $i->average_cost > 0 ? '₹'.number_format($i->average_cost, 2).' average' : 'Rate comes from purchases' }}</div>
                    @endif
                    <div class="os-msg" role="alert"></div>
                </div>
            @endforeach
        </section>
    @endforeach
    <div class="ac-sec os-none" id="osNone" @if($stats['all']) hidden @endif>{{ $stats['all'] ? 'No items match.' : 'No items in the catalogue yet.' }}</div>

    <div class="os-save">
        <div aria-live="polite"><b id="osSum">Nothing filled yet</b><small id="osSub">Blank boxes are left alone.</small></div>
        <form method="POST" action="{{ route('admin.inventory.opening.store') }}" id="osForm" data-confirm-title="Save this stock?" data-confirm-tone="ok" data-confirm-ok="Yes, save">
            @csrf
            <input type="hidden" name="rows" id="osRows" value="{{ old('rows') }}">
            <button type="submit" class="ac-b --main" id="osBtn" data-loading-text="Saving…" disabled><i class="bi bi-check-lg"></i> Save stock</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const KEY = 'ef-opening-stock-{{ auth()->id() }}', SAVED = @json((bool) session('opening_saved'));
    const $ = id => document.getElementById(id);
    const rows = [...document.querySelectorAll('.os-row')], groups = [...document.querySelectorAll('.os-group')];
    const byId = new Map(rows.map(r => [r.dataset.id, r]));
    const form = $('osForm'), inp = (r, k) => r.querySelector(`[data-k="${k}"]`);
    let show = '', cat = '', sent = false;

    // only what differs from the saved value
    const read = r => {
        const o = {}; let bad = '';
        r.querySelectorAll('[data-k]').forEach(i => {
            if (i.validity.badInput || (i.value !== '' && +i.value < 0)) bad = 'Use a number, zero or more.';
            if (i.value !== i.defaultValue) o[i.dataset.k] = i.value === '' ? null : +i.value;
        });
        const min = +inp(r, 'min').value || 0, max = +inp(r, 'max').value || 0;
        if (max && max < min) bad = 'Maximum must be at least the minimum.';
        if (o.qty !== undefined) o.seen = +r.dataset.seen;
        if ('cost' in o && o.qty === undefined) { bad = bad || (o.cost ? 'Enter the stock in hand with the rate.' : ''); delete o.cost; }
        if (o.qty !== undefined && inp(r, 'cost')?.value) o.cost = +inp(r, 'cost').value;
        return {o, bad, dirty: Object.keys(o).length > 0};
    };
    const inr = n => '₹' + Math.round(n).toLocaleString('en-IN');

    function refresh(store = true) {
        const out = []; let open = 0, count = 0, lim = 0, val = 0, bad = 0;
        rows.forEach(r => {
            const {o, bad: b, dirty} = read(r);
            r.classList.toggle('--dirty', dirty && !b); r.classList.toggle('--wrong', !!b);
            r.querySelector('.os-msg').textContent = b;
            if (b) bad++;
            if (!dirty) return;
            out.push({id: +r.dataset.id, ...o});
            if (o.qty !== undefined) { if (r.dataset.new === '1') open += o.qty > 0; else count++; val += o.qty * (o.cost || +r.dataset.cost0 || 0); }
            if ('min' in o || 'max' in o) lim++;
        });
        document.querySelector('[data-dirty]').textContent = out.length;
        $('osSum').textContent = out.length ? `${out.length} item${out.length > 1 ? 's' : ''} filled` : 'Nothing filled yet';
        $('osSub').textContent = bad ? `${bad} row${bad > 1 ? 's need' : ' needs'} fixing (marked red)` : out.length ? `${open} opening · ${count} corrections · ${lim} limits` + (val ? ` · worth ${inr(val)}` : '') : 'Blank boxes are left alone.';
        $('osBtn').disabled = !out.length || bad > 0 || sent;
        $('osRows').value = out.length ? JSON.stringify(out) : '';
        form.dataset.confirmWhat = `${out.length} item${out.length > 1 ? 's' : ''}` + (val ? ` · worth ${inr(val)}` : '');
        form.dataset.confirmPoints = JSON.stringify([
            open && `${open} item${open > 1 ? 's get their' : ' gets its'} first stock`,
            count && `${count} item${count > 1 ? 's' : ''} already in stock will be corrected to your number`,
            lim && `${lim} limit${lim > 1 ? 's' : ''} will change`,
        ].filter(Boolean));
        if (store) try { out.length ? localStorage.setItem(KEY, JSON.stringify(out)) : localStorage.removeItem(KEY); } catch (e) {}
    }
    function filter() {
        const t = $('osQ').value.trim().toLowerCase(); let any = false;
        groups.forEach(g => {
            let n = 0;
            g.querySelectorAll('.os-row').forEach(r => {
                const ok = (!t || r.dataset.s.includes(t)) && (!show || (show === 'new' && r.dataset.new === '1') || (show === 'nomin' && !(+inp(r, 'min').defaultValue)) || (show === 'dirty' && r.matches('.--dirty,.--wrong')));
                r.hidden = !ok; n += ok;
            });
            g.hidden = !n || (cat !== '' && g.dataset.cat !== cat); any = any || !g.hidden;
        });
        $('osNone').hidden = any;
    }
    // put saved rows (draft, failed save, or sheet) back into the boxes
    function fill(list) {
        let n = 0;
        list.forEach(o => {
            const r = byId.get(String(o.id)); if (!r) return; let hit = false;
            ['qty', 'min', 'max', 'cost'].forEach(k => { const i = inp(r, k); if (i && k in o) { const v = o[k] === null ? '' : String(o[k]); if (i.value !== v) { i.value = v; hit = true; } } });
            n += hit;
        });
        return n;
    }
    const toast = m => { $('osSub').textContent = m; };

    let timer; $('os').addEventListener('input', e => {
        if (e.target.id === 'osQ') return filter();
        if (e.target.dataset.k) { clearTimeout(timer); timer = setTimeout(refresh, 120); }
    });
    // Enter moves down the same column, like a spreadsheet
    $('os').addEventListener('keydown', e => {
        if (e.key !== 'Enter' || !e.target.dataset.k) return;
        e.preventDefault();
        const list = rows.filter(r => r.offsetParent).map(r => inp(r, e.target.dataset.k)).filter(Boolean), n = list[list.indexOf(e.target) + (e.shiftKey ? -1 : 1)];
        if (n) { n.focus(); n.select(); }
    });
    // the mouse wheel must not change a typed number
    $('os').addEventListener('wheel', e => { if (e.target.dataset.k && e.target === document.activeElement) e.target.blur(); }, {passive: true});
    document.querySelectorAll('.os-chip').forEach(c => c.addEventListener('click', () => {
        const k = 'show' in c.dataset ? 'show' : 'cat';
        document.querySelectorAll(`.os-chip[data-${k}]`).forEach(x => x.classList.toggle('--on', x === c));
        if (k === 'show') show = c.dataset.show; else cat = c.dataset.cat;
        filter();
    }));
    $('osAuto').addEventListener('click', () => {
        const p = Math.min(100, Math.max(1, +$('osPct').value || 20)) / 100; let n = 0;
        rows.filter(r => r.offsetParent).forEach(r => {
            const m = inp(r, 'min'), q = inp(r, 'qty').value !== '' ? +inp(r, 'qty').value : +r.dataset.seen, max = +inp(r, 'max').value || 0;
            if (m.value !== '' || !(q > 0)) return;
            let v = q * p; v = q >= 10 ? Math.ceil(v) : Math.round(v * 100) / 100;
            if (max) v = Math.min(v, max);
            if (v > 0) { m.value = v; n++; }
        });
        refresh(); toast(n ? `${n} minimum${n > 1 ? 's' : ''} filled. Check them before saving.` : 'Enter the stock first — nothing to fill.');
    });

    // sheet (CSV) is read in the browser only; nothing is uploaded until Save
    const parse = t => {
        t = t.replace(/^﻿/, ''); const head = t.slice(0, t.search(/\r?\n|$/)); const sep = [',', ';', '\t'].sort((a, b) => head.split(b).length - head.split(a).length)[0];
        const out = []; let row = [], cell = '', q = false;
        for (let i = 0; i < t.length; i++) {
            const c = t[i];
            if (q) { if (c === '"') { if (t[i + 1] === '"') { cell += '"'; i++; } else q = false; } else cell += c; }
            else if (c === '"') q = true; else if (c === sep) { row.push(cell); cell = ''; }
            else if (c === '\n') { row.push(cell); out.push(row); row = []; cell = ''; } else if (c !== '\r') cell += c;
        }
        if (cell || row.length) { row.push(cell); out.push(row); }
        return out;
    };
    $('osFile').addEventListener('change', async e => {
        const f = e.target.files[0]; e.target.value = ''; if (!f) return;
        const data = parse(await f.text()), h = (data.shift() || []).map(x => x.trim().toLowerCase());
        const col = {id: h.indexOf('id'), qty: h.indexOf('stock in hand'), min: h.indexOf('minimum'), max: h.indexOf('maximum'), cost: h.indexOf('rate')};
        if (col.id < 0 || col.qty < 0) return toast('This is not the count sheet. Download it here, fill it and save it as CSV.');
        const list = []; let odd = 0;
        data.forEach(r => {
            const o = {id: (r[col.id] || '').trim()}; if (!o.id) return;
            if (!byId.has(o.id)) { odd++; return; }
            ['qty', 'min', 'max', 'cost'].forEach(k => { const v = (r[col[k]] || '').replace(/[,\s₹]/g, ''); if (v === '') return; if (isFinite(v) && +v >= 0) o[k] = +v; else odd++; });
            list.push(o);
        });
        const n = fill(list); refresh(); filter();
        toast(`${n} item${n === 1 ? '' : 's'} filled from the sheet` + (odd ? `, ${odd} value${odd > 1 ? 's' : ''} not understood` : '') + '. Check and save.');
    });
    document.querySelector('label.ac-b').addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('osFile').click(); } });

    form.addEventListener('submit', e => {   // runs after the confirm dialog
        if (e.defaultPrevented) return;
        if (sent) { e.preventDefault(); return; }
        sent = true;
    });

    let start = []; const failed = $('osRows').value;
    try { if (SAVED) localStorage.removeItem(KEY); start = JSON.parse(failed || localStorage.getItem(KEY) || '[]'); } catch (e) {}
    const back = Array.isArray(start) ? fill(start) : 0;
    refresh(false); filter();
    if (back && !failed) toast('Your unsaved numbers were put back.');
})();
</script>
@endpush
</x-admin-layout>
