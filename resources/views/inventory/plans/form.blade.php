<x-admin-layout :title="$plan ? 'Edit '.$plan->reference() : 'Create Purchase Plan'">
@push('styles')
<style>
.pp-picked{position:sticky;top:64px;z-index:3;margin:0 0 12px;padding:10px 12px;border:1px solid color-mix(in srgb,var(--ef-gold) 45%,transparent);border-radius:12px;background:color-mix(in srgb,var(--ef-gold) 7%,var(--ef-surface));box-shadow:var(--ef-shadow)}
.pp-picked-h{display:flex;align-items:center;gap:6px;font-size:.84rem;font-weight:800;margin-bottom:6px}
.pp-picked-h .bi{color:var(--ef-gold)}
.pp-picked-h b{background:var(--ef-ink);color:#fff;border-radius:999px;padding:0 8px;font-size:.74rem}
.pp-picked-h [data-pick-warn]{margin-left:auto;color:var(--ef-danger);font-size:.78rem}
.pp-chips{display:flex;gap:6px;flex-wrap:wrap;max-height:96px;overflow-y:auto}
.pp-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 4px 4px 10px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.8rem;font-weight:700;color:var(--ef-ink);cursor:pointer;max-width:100%}
.pp-chip small{font-weight:600;color:var(--ef-muted)}
.pp-chip.--bad{border-color:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 8%,var(--ef-surface));color:var(--ef-danger)}
.pp-chip.--bad small{color:var(--ef-danger)}
.pp-chip i{width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-style:normal;background:var(--ef-bg-subtle);color:var(--ef-muted)}
#ppRows tr.--on{background:color-mix(in srgb,var(--ef-gold) 6%,transparent)}
#ppRows tr.--on td:first-child{box-shadow:inset 3px 0 0 var(--ef-gold)}
#ppRows tr.--bad{background:color-mix(in srgb,var(--ef-danger) 6%,transparent)}
#ppRows tr.--bad td:first-child{box-shadow:inset 3px 0 0 var(--ef-danger)}
#ppRows input.--bad{border-color:var(--ef-danger);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-danger) 18%,transparent)}
.pp-qerr{display:block;color:var(--ef-danger);font-size:.74rem;font-weight:700;margin-top:3px}
@keyframes ppFlash{0%,100%{background:transparent}30%{background:color-mix(in srgb,var(--ef-gold) 25%,transparent)}}
#ppRows tr.--flash{animation:ppFlash 1.2s ease}
@media (max-width:719.98px){.pp-picked{top:56px}}
</style>
@endpush
@include('inventory._styles')
@include('inventory._item-picker')
{{-- One plan form for everyone: tick the suggested (low-stock) items, adjust them, add any other item, then save or send for approval. --}}
@php
    $isAdmin = auth()->user()->isAdmin();
    $suggested = collect($rows)->where('suggested', true)->count();
@endphp
<div class="ic-wrap">
    <a class="ic-back" href="{{ $plan ? route('inventory.plans.show', $plan) : route('inventory.plans.index') }}"><i class="bi bi-arrow-left"></i> {{ $plan ? $plan->reference() : 'Purchase plans' }}</a>
    <div class="ic-head" style="margin-top:8px"><h1>{{ $plan ? 'Edit purchase plan' : 'New Purchase Plan' }}</h1></div>

    @if($plan?->status === 'rejected')<div class="ic-err"><strong>Sent back:</strong> {{ $plan->rejection_reason }}</div>@endif
    @if($errors->any())
        <div class="ic-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ $plan ? route('inventory.plans.update', $plan) : route('inventory.plans.store') }}" id="ppForm">
        @csrf @if($plan) @method('PUT') @endif
        <div class="ic-card">
            <h2>Plan details</h2>
            <div class="ic-fields">
                <div style="grid-column:1/-1">
                    <label class="ic-label" for="title">Plan title *</label>
                    <input type="text" id="title" name="title" class="ic-input" value="{{ old('title', $plan?->title ?? 'Purchase Plan — '.now()->format('d M Y')) }}" required maxlength="150">
                </div>
                <div>
                    <label class="ic-label" for="planned_date">Needed by *</label>
                    <input type="date" id="planned_date" name="planned_date" class="ic-input" value="{{ old('planned_date', $plan?->planned_date?->toDateString() ?? now()->addDay()->toDateString()) }}" required>
                </div>
                <div style="grid-column:1/-1">
                    <label class="ic-label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="ic-input" maxlength="1000" placeholder="Why / for which event — optional">{{ old('notes', $plan?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="ic-card">
            <h2 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">Items
                @if($suggested)<span class="ic-chip ic-chip--neutral">{{ $suggested }} suggested — low stock</span>@endif
                @if(count($rows))
                    <label class="ic-note" style="margin-left:auto;font-weight:600;display:flex;align-items:center;gap:6px">
                        <input type="checkbox" id="selectAll" style="width:20px;height:20px;accent-color:var(--ef-gold)"> Select all</label>
                @endif
            </h2>
            <p class="ic-note" style="margin:-4px 0 10px">Tick only what you want to buy and adjust the quantity (stock unit). Unticked rows are ignored.</p>
            @if(count($rows) > 8)
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px">
                    <input type="search" id="ppFilter" class="ic-input" style="flex:1 1 220px;min-width:0" placeholder="Find — English, தமிழ், Tanglish…" aria-label="Find in this list" autocomplete="off">
                    <label class="ic-note" style="display:flex;align-items:center;gap:6px;font-weight:600"><input type="checkbox" id="ppOnlyTicked" style="width:18px;height:18px;accent-color:var(--ef-gold)"> Show ticked only</label>
                </div>
            @endif
            {{-- Your list: every ticked item, always visible; red = quantity missing. Click to jump, × to remove. --}}
            <div class="pp-picked" id="ppPicked" aria-live="polite">
                <div class="pp-picked-h"><i class="bi bi-basket"></i> Your list <b data-pick-n>0</b><span data-pick-warn></span></div>
                <div class="pp-chips" data-chips><span class="ic-note">Nothing ticked yet — tick items below or add one.</span></div>
            </div>
            <table class="ic-table" id="ppRows">
                <thead><tr><th style="width:40px"></th><th>Item</th><th>Priority</th><th>Quantity</th><th>Unit cost (₹)</th><th>Notes</th></tr></thead>
                <tbody>
                @foreach(collect($rows)->sortByDesc(fn ($r) => (int) $r['selected'])->values() as $i => $r){{-- ticked items first --}}
                    <tr data-row>
                        <td data-l="Include">
                            <input type="hidden" name="items[{{ $i }}][inventory_item_id]" value="{{ $r['inventory_item_id'] }}">
                            <input type="checkbox" name="items[{{ $i }}][selected]" value="1" class="item-checkbox" @checked($r['selected']) aria-label="Include {{ $r['name'] }}" style="width:20px;height:20px;accent-color:var(--ef-gold)">
                        </td>
                        <td data-l="Item"><strong>{{ $r['name'] }}</strong>@if(! empty($r['name_ta'])) <span lang="ta" style="font-weight:600;color:var(--ef-ink-2)">{{ $r['name_ta'] }}</span>@endif
                            <div class="ic-note">Stock {{ rtrim(rtrim(number_format($r['stock'], 3, '.', ''), '0'), '.') ?: '0' }}@if($r['min'] > 0) / min {{ rtrim(rtrim(number_format($r['min'], 3, '.', ''), '0'), '.') }}@endif {{ $r['unit'] }}@if(! empty($r['why'])) · {{ $r['why'] }}@endif</div></td>
                        <td data-l="Priority">
                            <select name="items[{{ $i }}][priority]" class="ic-select" style="min-width:110px">
                                @foreach(['urgent', 'high', 'normal', 'low'] as $p)<option value="{{ $p }}" @selected(($r['priority'] ?? 'normal') === $p)>{{ ucfirst($p) }}</option>@endforeach
                            </select></td>
                        <td data-l="Quantity"><div style="display:flex;align-items:center;gap:6px">
                            <input type="number" name="items[{{ $i }}][quantity]" class="ic-input" style="min-width:100px" value="{{ $r['quantity'] }}" min="0" step="0.001" inputmode="decimal">
                            <span class="ic-note">{{ $r['unit'] }}</span></div></td>
                        <td data-l="Unit cost"><input type="number" name="items[{{ $i }}][unit_cost]" class="ic-input" style="min-width:100px" value="{{ $r['unit_cost'] }}" min="0" step="0.01" inputmode="decimal"></td>
                        <td data-l="Notes"><input type="text" name="items[{{ $i }}][notes]" class="ic-input" style="min-width:120px" maxlength="255" value="{{ $r['notes'] }}" placeholder="Optional"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if(! count($rows))<p class="ic-note" style="text-align:center;padding:10px;margin:0">All stock is adequate — add the items you need below.</p>@endif

            <div style="display:flex;gap:8px;align-items:flex-start;margin-top:12px;flex-wrap:wrap">
                <div style="flex:1 1 260px;min-width:0">
                    <label class="ic-label" for="ppAdd">Add another item</label>
                    <input type="text" id="ppAdd" class="ic-input" placeholder="Search item — English / தமிழ்" autocomplete="off">
                </div>
            </div>
        </div>

        <div class="ic-sticky">
            <span class="ic-note" style="margin-right:auto"><b data-count>0</b> ticked · estimate <b data-est>—</b></span>
            <a href="{{ $plan ? route('inventory.plans.show', $plan) : route('inventory.plans.index') }}" class="ic-btn">Cancel</a>
            <button type="submit" class="ic-btn" name="submit" value="0"><i class="bi bi-save"></i> Save draft</button>
            <button type="submit" class="ic-btn ic-btn--dark" name="submit" value="1"><i class="bi bi-send"></i> {{ $isAdmin ? 'Create & send for approval' : 'Send for approval' }}</button>
        </div>
    </form>
</div>

<template id="ppRowTpl">
    <tr data-row>
        <td data-l="Include"><input type="hidden" data-f="inventory_item_id"><input type="checkbox" data-f="selected" value="1" class="item-checkbox" checked style="width:20px;height:20px;accent-color:var(--ef-gold)"></td>
        <td data-l="Item"><strong data-name></strong> <span lang="ta" data-name-ta style="font-weight:600;color:var(--ef-ink-2)"></span><div class="ic-note" data-stock></div></td>
        <td data-l="Priority"><select data-f="priority" class="ic-select" style="min-width:110px"><option value="urgent">Urgent</option><option value="high">High</option><option value="normal" selected>Normal</option><option value="low">Low</option></select></td>
        <td data-l="Quantity"><div style="display:flex;align-items:center;gap:6px"><input type="number" data-f="quantity" class="ic-input" style="min-width:100px" min="0" step="0.001" inputmode="decimal"><span class="ic-note" data-unit></span></div></td>
        <td data-l="Unit cost"><input type="number" data-f="unit_cost" class="ic-input" style="min-width:100px" min="0" step="0.01" inputmode="decimal"></td>
        <td data-l="Notes"><input type="text" data-f="notes" class="ic-input" style="min-width:120px" maxlength="255" placeholder="Optional"></td>
    </tr>
</template>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('ppForm'), body = document.querySelector('#ppRows tbody'), all = document.getElementById('selectAll');
    let n = {{ count($rows) }};
    function sum() {
        let c = 0, est = 0;
        body.querySelectorAll('[data-row]').forEach(r => {
            if (!r.querySelector('.item-checkbox').checked) return;
            c++; est += (parseFloat(r.querySelector('[name$="[quantity]"]').value) || 0) * (parseFloat(r.querySelector('[name$="[unit_cost]"]').value) || 0);
        });
        form.querySelector('[data-count]').textContent = c;
        form.querySelector('[data-est]').textContent = est ? '₹' + Math.round(est).toLocaleString('en-IN') : '—';
        if (all) { const boxes = body.querySelectorAll('[data-row]:not([hidden]) .item-checkbox'); all.checked = boxes.length > 0 && [...boxes].every(b => b.checked); }
    }
    // "Select all" acts on the rows currently shown (after filtering)
    all?.addEventListener('change', () => { body.querySelectorAll('[data-row]:not([hidden]) .item-checkbox').forEach(cb => cb.checked = all.checked); sum(); });
    const flt = document.getElementById('ppFilter'), only = document.getElementById('ppOnlyTicked');
    function filterRows() {
        const t = (flt?.value || '').trim().toLowerCase(), o = only?.checked;
        body.querySelectorAll('[data-row]').forEach(r => {
            const name = (r.querySelector('[data-l=Item]')?.textContent || '').toLowerCase();
            const id = r.querySelector('input[name$="[inventory_item_id]"]')?.value;
            r.hidden = (t && !name.includes(t) && !(smart && smart.has(String(id)))) || (o && !r.querySelector('.item-checkbox').checked);
        });
    }
    // Tamil / Tanglish / aliases via the shared item search
    let smart = null, tm, seq = 0;
    const searchUrl = @json(route('inventory.items.search'));
    flt?.addEventListener('input', () => {
        filterRows(); clearTimeout(tm);
        const t = flt.value.trim();
        if (t.length < 2) { smart = null; return filterRows(); }
        const my = ++seq;
        tm = setTimeout(async () => {
            try {
                const r = await fetch(searchUrl + '?limit=25&q=' + encodeURIComponent(t), { headers: { Accept: 'application/json' } });
                const d = r.ok ? await r.json() : { results: [] };
                if (my === seq) { smart = new Set((d.results || []).map(x => String(x.id))); filterRows(); }
            } catch (e) {}
        }, 250);
    });
    only?.addEventListener('change', filterRows);
    // ── Your list + missing-quantity highlighting ──
    const chips = document.querySelector('[data-chips]'), pickN = document.querySelector('[data-pick-n]'), warn = document.querySelector('[data-pick-warn]');
    let checked = @json($errors->any());   // after a failed save, show problems immediately
    const qtyOf = r => r.querySelector('[name$="[quantity]"]');
    const isBad = r => r.querySelector('.item-checkbox').checked && !(parseFloat(qtyOf(r).value) > 0);
    const esc = t => String(t).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    function paint() {
        const rows = [...body.querySelectorAll('[data-row]')], on = rows.filter(r => r.querySelector('.item-checkbox').checked);
        let bad = 0;
        rows.forEach(r => {
            const tick = r.querySelector('.item-checkbox').checked, b = checked && isBad(r), q = qtyOf(r);
            r.classList.toggle('--on', tick && !b); r.classList.toggle('--bad', b); q.classList.toggle('--bad', b);
            let m = q.closest('td').querySelector('.pp-qerr');
            if (b && !m) { m = document.createElement('span'); m.className = 'pp-qerr'; m.textContent = 'Enter quantity'; q.closest('td').appendChild(m); }
            if (!b && m) m.remove();
            if (b) bad++;
        });
        pickN.textContent = on.length;
        warn.textContent = bad ? `${bad} need a quantity` : '';
        chips.innerHTML = on.length ? on.map((r, k) => {
            const name = r.querySelector('[data-l=Item] strong')?.textContent || '', q = parseFloat(qtyOf(r).value), unit = r.querySelector('[data-l=Quantity] .ic-note')?.textContent || '';
            return `<span class="pp-chip ${checked && isBad(r) ? '--bad' : ''}" data-k="${rows.indexOf(r)}" title="Go to ${esc(name)}">${esc(name)} <small>${q > 0 ? esc(+q.toFixed(3) + ' ' + unit) : 'qty?'}</small><i data-x aria-label="Remove ${esc(name)}">×</i></span>`;
        }).join('') : '<span class="ic-note">Nothing ticked yet — tick items below or add one.</span>';
    }
    chips.addEventListener('click', e => {
        const c = e.target.closest('.pp-chip'); if (!c) return;
        const r = body.querySelectorAll('[data-row]')[+c.dataset.k];
        if (e.target.closest('[data-x]')) { r.querySelector('.item-checkbox').checked = false; sum(); paint(); return; }
        r.hidden = false; r.scrollIntoView({behavior: 'smooth', block: 'center'});
        r.classList.remove('--flash'); void r.offsetWidth; r.classList.add('--flash'); setTimeout(() => qtyOf(r).focus({preventScroll: true}), 350);
    });
    form.addEventListener('submit', e => {
        checked = true; paint();
        const first = [...body.querySelectorAll('[data-row]')].find(isBad);
        if (first) { e.preventDefault(); first.hidden = false; first.scrollIntoView({behavior: 'smooth', block: 'center'}); setTimeout(() => qtyOf(first).focus({preventScroll: true}), 350); return; }
        // Send only ticked rows: posting every suggestion (6 fields × hundreds of rows) exceeds PHP max_input_vars (1000)
        // and PHP silently drops the overflow — including late rows and the submit button value.
        body.querySelectorAll('[data-row]').forEach(r => { if (!r.querySelector('.item-checkbox').checked) r.querySelectorAll('input,select,textarea').forEach(el => el.disabled = true); });
    });
    // back/forward cache: re-enable if the page is shown again
    window.addEventListener('pageshow', () => body.querySelectorAll('[data-row] :disabled').forEach(el => el.disabled = false));
    form.addEventListener('input', () => { sum(); paint(); }); form.addEventListener('change', () => { sum(); paint(); });
    const addIn = document.getElementById('ppAdd');
    window.IcItemPicker.attach(addIn, {
        onPick(it) {
            const have = [...body.querySelectorAll('input[name$="[inventory_item_id]"]')].find(h => String(h.value) === String(it.id));
            if (have) {
                // already a row (often an unticked suggestion far down the list): tick it, bring it up with the ticked items, show it
                const row = have.closest('tr'), lastOn = [...body.querySelectorAll('[data-row]')].filter(r => r !== row && r.querySelector('.item-checkbox').checked).pop();
                row.querySelector('.item-checkbox').checked = true; row.hidden = false;
                lastOn ? lastOn.after(row) : body.prepend(row);
                setTimeout(() => { addIn.value = ''; addIn.dispatchEvent(new Event('input')); row.scrollIntoView({behavior: 'smooth', block: 'center'});
                    row.classList.remove('--flash'); void row.offsetWidth; row.classList.add('--flash'); qtyOf(row).focus({preventScroll: true}); }, 0);
                sum(); paint(); return;
            }
            const tr = document.getElementById('ppRowTpl').content.firstElementChild.cloneNode(true), i = n++;
            tr.querySelectorAll('[data-f]').forEach(f => f.name = `items[${i}][${f.dataset.f}]`);
            tr.querySelector('[data-f=inventory_item_id]').value = it.id;
            tr.querySelector('[data-name]').textContent = it.name;
            tr.querySelector('[data-name-ta]').textContent = it.name_ta || '';
            tr.querySelector('[data-unit]').textContent = it.unit;
            tr.querySelector('[data-stock]').textContent = 'Added by you';
            const lastOn = [...body.querySelectorAll('[data-row]')].filter(r => r.querySelector('.item-checkbox').checked).pop();
            lastOn ? lastOn.after(tr) : body.prepend(tr);
            document.querySelector('#ppRows').hidden = false;
            setTimeout(() => { addIn.value = ''; addIn.dispatchEvent(new Event('input')); tr.scrollIntoView({behavior: 'smooth', block: 'center'}); tr.querySelector('[data-f=quantity]').focus({preventScroll: true}); }, 0);
            sum(); paint();
        },
    });
    sum(); paint();
    if (checked) { const first = [...body.querySelectorAll('[data-row]')].find(isBad); if (first) setTimeout(() => first.scrollIntoView({block: 'center'}), 50); }
})();
</script>
@endpush
</x-admin-layout>
