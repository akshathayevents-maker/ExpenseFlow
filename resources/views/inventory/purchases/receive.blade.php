<x-admin-layout :title="'Receive ' . $purchase->reference()">
@include('inventory._styles')

@push('styles')
<style>
/* Receive goods — desktop: items ledger + sticky bill/summary panel; phone: compact rows + bottom bar. --ef tokens only. */
.gr-page{max-width:1280px}
.gr-hd{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px 16px;padding-bottom:12px;border-bottom:1px solid var(--ef-border);margin-bottom:12px}
.gr-hd h1{margin:0;font-size:1.4rem;font-weight:800;letter-spacing:-.02em}
.gr-hd p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted)}
.gr-steps{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto}
.gr-steps span{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;background:var(--ef-bg-subtle);font-size:.76rem;font-weight:700;color:var(--ef-muted)}
.gr-steps b{width:18px;height:18px;border-radius:50%;background:var(--ef-ink);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.66rem}
.gr-layout{display:grid;gap:14px}
@media (min-width:1100px){.gr-layout{grid-template-columns:minmax(0,1fr) 360px;align-items:start}.gr-side{position:sticky;top:76px}}
.gr-side{display:flex;flex-direction:column;gap:12px;min-width:0;order:1}
.gr-items{order:2}
@media (min-width:1100px){.gr-items{order:1}.gr-side{order:2}}
.gr-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);min-width:0}
.gr-ch{display:flex;align-items:center;gap:8px;padding:11px 14px;border-bottom:1px solid var(--ef-border);font-weight:800;font-size:.95rem}
.gr-ch .bi{color:var(--ef-gold)}
.gr-ch small{margin-left:auto;font-weight:600;font-size:.76rem;color:var(--ef-muted)}
.gr-cb{padding:12px 14px}
.gr-note{font-size:.8rem;color:var(--ef-muted);margin:0}
.gr-drop{position:relative;display:flex;align-items:center;gap:10px;border:1.5px dashed color-mix(in srgb,var(--ef-gold) 55%,var(--ef-border));background:color-mix(in srgb,var(--ef-gold) 5%,transparent);border-radius:12px;padding:12px;cursor:pointer;min-height:60px}
.gr-drop:hover{border-color:var(--ef-gold)}
.gr-drop.--err{border-color:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 6%,transparent)}
.gr-drop.--ok{border-style:solid;border-color:var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 6%,transparent)}
.gr-drop .bi{font-size:1.5rem;color:var(--ef-gold)}
.gr-drop b{display:block;font-size:.9rem}.gr-drop small{display:block;font-size:.74rem;color:var(--ef-muted)}
.gr-drop input{position:absolute;width:1px;height:1px;opacity:0}
.gr-drop span{min-width:0;overflow-wrap:anywhere}
.gr-two{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
.gr-f{display:flex;flex-direction:column;gap:4px;min-width:0;margin:0}
.gr-cap{font-size:.68rem;font-weight:800;color:var(--ef-muted);text-transform:uppercase;letter-spacing:.04em}
.gr-f .ic-input{min-height:44px;font-size:16px}
.gr-scan{margin:10px 0 0;border:1px solid color-mix(in srgb,var(--ef-gold) 40%,transparent);background:color-mix(in srgb,var(--ef-gold) 7%,transparent);border-radius:12px;padding:10px 12px;font-size:.82rem}
.gr-scan h3{margin:0 0 6px;font-size:.86rem;font-weight:800;display:flex;gap:6px;align-items:center}
.gr-scan ul{margin:4px 0 0;padding-left:18px}
.gr-scan .--bad{color:var(--ef-danger)}.gr-scan .--muted{color:var(--ef-muted)}
.gr-scan.--busy h3 .bi{animation:grSpin 1s linear infinite;display:inline-block}
@keyframes grSpin{to{transform:rotate(360deg)}}
.gr-filled{background:color-mix(in srgb,var(--ef-emerald) 9%,var(--ef-surface)) !important;border-color:var(--ef-emerald) !important}
.gr-filled.--check{background:color-mix(in srgb,var(--ef-amber) 10%,var(--ef-surface)) !important;border-color:var(--ef-amber) !important}
.gr-ferr{color:var(--ef-danger);font-size:.8rem;font-weight:600;margin-top:6px}
/* totals */
.gr-tot{display:flex;flex-direction:column;gap:6px;font-size:.86rem}
.gr-tot div{display:flex;justify-content:space-between;gap:10px}
.gr-tot span{color:var(--ef-muted)}
.gr-tot b{font-variant-numeric:tabular-nums}
.gr-tot .--big{padding-top:8px;border-top:1px solid var(--ef-border);font-size:1rem}
.gr-tot .--big b{font-size:1.25rem}
.gr-gap{border-radius:10px;padding:8px 10px;font-size:.8rem;font-weight:700;background:color-mix(in srgb,var(--ef-emerald) 8%,transparent);color:var(--ef-emerald-dk)}
.gr-gap.--warn{background:color-mix(in srgb,var(--ef-amber) 12%,transparent);color:color-mix(in srgb,var(--ef-amber) 62%,#000)}
.gr-side .ic-btn--gold{width:100%;justify-content:center;min-height:48px;font-size:.95rem}
/* item ledger */
.gr-lh,.gr-row{display:grid;grid-template-columns:minmax(0,1fr) 190px 150px 110px 34px;gap:12px;align-items:center}
.gr-lh{padding:8px 14px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.gr-lh .--r{text-align:right}
.gr-line{border-bottom:1px solid var(--ef-border);border-left:3px solid var(--gr-tone,transparent);padding:10px 14px 10px 11px}
.gr-line:last-child{border-bottom:0}
.gr-line[data-state=full]{--gr-tone:var(--ef-emerald)}
.gr-line[data-state=short]{--gr-tone:var(--ef-amber);background:color-mix(in srgb,var(--ef-amber) 4%,transparent)}
.gr-line[data-state=closed]{--gr-tone:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 4%,transparent)}
.gr-name{font-weight:750;font-size:.95rem;overflow-wrap:anywhere;min-width:0}
.gr-name small{font-weight:600;color:var(--ef-ink-2)}
.gr-sub{font-size:.76rem;color:var(--ef-muted);font-weight:500;margin-top:1px}
.gr-sub .ic-chip{font-size:.66rem;padding:1px 7px}
.gr-in{position:relative;display:flex;align-items:center;gap:4px;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-surface);min-height:44px;padding:0 4px 0 10px;min-width:0}
.gr-in:focus-within{border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.gr-in input{flex:1;min-width:0;border:0 !important;box-shadow:none !important;outline:0;background:transparent !important;font-size:16px;font-weight:750;text-align:right;color:var(--ef-ink);padding:0;min-height:0}
.gr-in em{font-style:normal;font-size:.74rem;font-weight:700;color:var(--ef-muted);padding-right:6px}
.gr-in .--pre{order:-1;padding:0}
.gr-in.--need{border-color:var(--ef-gold)}
.gr-in .gr-all{border:0;background:var(--ef-bg-subtle);border-radius:8px;font-size:.7rem;font-weight:800;padding:6px 8px;color:var(--ef-ink);cursor:pointer;white-space:nowrap}
.gr-in:has(input.gr-filled){border-color:var(--ef-emerald);background:color-mix(in srgb,var(--ef-emerald) 7%,var(--ef-surface))}
.gr-mcap{display:none}
.gr-amt{text-align:right;font-weight:800;font-variant-numeric:tabular-nums}
.gr-amt small{display:block;font-size:.68rem;font-weight:600;color:var(--ef-muted)}
.gr-more-b{width:34px;height:34px;border-radius:9px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-muted);cursor:pointer}
.gr-more-b[aria-expanded=true]{background:var(--ef-ink);color:#fff;border-color:var(--ef-ink)}
.gr-hint{font-size:.72rem;color:color-mix(in srgb,var(--ef-gold) 70%,#000);margin-top:3px;text-align:right}
.gr-diff{font-size:.78rem;margin-top:6px;color:color-mix(in srgb,var(--ef-amber) 62%,#000);font-weight:700}
.gr-diff[hidden],.gr-more[hidden]{display:none}
.gr-more{display:grid;grid-template-columns:160px minmax(0,1fr);gap:10px;align-items:end;margin-top:10px;padding:10px;border-radius:10px;background:var(--ef-bg-subtle)}
.gr-close{grid-column:1/-1;display:flex;align-items:center;gap:8px;font-size:.86rem;font-weight:650;cursor:pointer;margin:0}
.gr-close input{width:20px;height:20px;accent-color:var(--ef-amber)}
@media (max-width:719.98px){
 .gr-hd h1{font-size:1.2rem}.gr-steps{margin-left:0}
 .gr-lh{display:none}
 .gr-items .gr-ch small{display:none}
 .gr-row{grid-template-columns:minmax(0,1fr) minmax(0,1fr) 40px;grid-template-areas:"nm nm amt" "q r mb";gap:8px 8px}
 .gr-name{grid-area:nm}.gr-amt{grid-area:amt;align-self:start}.gr-qcell{grid-area:q}.gr-rcell{grid-area:r}.gr-mb{grid-area:mb;align-self:center}
 .gr-mcap{display:block;position:absolute;top:-7px;left:9px;padding:0 4px;background:var(--ef-surface);font-size:.6rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-muted)}
 .gr-more{grid-template-columns:1fr}
 .gr-side .gr-confirm{display:none}
 .gr-page{padding-bottom:76px}
}
@media (min-width:720px){.ic-sticky.gr-bar{display:none}}
.gr-sum{display:flex;flex-direction:column;gap:2px;min-width:0;flex:1}
.gr-sum strong{font-size:1rem}
.gr-sum small{font-size:.76rem;color:var(--ef-muted)}
.gr-sum .--warn{color:color-mix(in srgb,var(--ef-amber) 62%,#000);font-weight:700}
</style>
@endpush

@php
    $lines = $purchase->items->map(function ($i) {
        $factor = $i->quantity > 0 ? $i->base_quantity / $i->quantity : 1;
        return ['i' => $i, 'due' => round($i->pendingBaseQuantity() / $factor, 3)];
    })->filter(fn ($l) => $l['due'] > 0);
@endphp

<div class="ic-wrap gr-page">
    <a class="ic-back" href="{{ route('inventory.purchases.show', $purchase) }}"><i class="bi bi-arrow-left"></i> {{ $purchase->reference() }}</a>
    <header class="gr-hd">
        <div style="flex:1 1 280px;min-width:0">
            <h1>Receive goods</h1>
            <p>{{ $purchase->supplierLabel() }} · {{ $purchase->reference() }} · ordered {{ $purchase->purchase_date->format('d M Y') }} · {{ $lines->count() }} {{ Str::plural('item', $lines->count()) }} to receive</p>
        </div>
        <div class="gr-steps" aria-hidden="true"><span><b>1</b>Bill</span><span><b>2</b>Check qty &amp; rate</span><span><b>3</b>Confirm</span></div>
    </header>
    @if($errors->any())
        <div class="ic-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @php
        // Pre-fill as "received exactly as ordered": full due qty, ordered rate, bill = due × rate (+ tax). User only edits differences.
        // Unpriced line: suggest the item's average cost (only when units match) — shown as "check bill".
        $guess = fn ($i) => (float) $i->rate > 0 ? (float) $i->rate : ($i->unit === $i->item?->unit && (float) $i->item?->average_cost > 0 ? round((float) $i->item->average_cost, 2) : null);
        $billNeeded = ! $purchase->bill && ! $purchase->receipts()->whereNotNull('bill_path')->exists();
        $billDefault = collect($lines)->sum(fn ($l) => $l['due'] * (float) $guess($l['i']) * (1 + (float) $l['i']->tax_percent / 100));
    @endphp
    <form method="POST" data-ic-form enctype="multipart/form-data" action="{{ route('inventory.purchases.receive', $purchase) }}" id="grForm">
        @csrf
        <input type="hidden" name="client_token" value="{{ old('client_token', $token) }}">
        <div class="gr-layout">
            <section class="gr-card gr-items" aria-label="Items" style="overflow:hidden">
                <div class="gr-ch"><i class="bi bi-box-seam"></i> Items received <small>filled as ordered — change only what differs · ⋯ for rejected / short</small></div>
                <div class="gr-lh"><span>Item</span><span class="--r">Accepted into store</span><span class="--r">Rate on bill</span><span class="--r">Amount</span><span></span></div>
                @foreach($lines as $l)
                    @php
                        $i = $l['i']; $due = $l['due']; $k = "lines.{$i->id}";
                        $closeOld = old("$k.close");
                        $moreOpen = $closeOld || old("$k.rejected") || old("$k.remarks") || $errors->has($k) || $errors->has("$k.remarks");
                        $need = (float) $i->rate <= 0;
                    @endphp
                    <div class="gr-line" data-line data-line-id="{{ $i->id }}" data-due="{{ $due }}" data-rate="{{ $i->rate }}" data-tax="{{ $i->tax_percent }}" data-state="">
                        <div class="gr-row">
                            <div class="gr-name">{{ $i->item->name }}@if($i->item->name_ta) <small lang="ta">{{ $i->item->name_ta }}</small>@endif
                                <div class="gr-sub"><span class="ic-chip ic-chip--info">Due {{ $due + 0 }} {{ $i->unit }}</span> ordered {{ $i->quantity + 0 }} {{ $i->unit }}@if(! $need) @ ₹{{ number_format($i->rate, 2) }}@endif @if($i->tax_percent > 0) + {{ $i->tax_percent + 0 }}%@endif</div>
                            </div>
                            <div class="gr-qcell">
                                <label class="gr-in"><span class="gr-mcap">Accepted</span>
                                    <input type="number" step="0.001" min="0" max="{{ $due }}" name="lines[{{ $i->id }}][received]" value="{{ old("$k.received", $due + 0) }}" inputmode="decimal" data-recv aria-label="Received {{ $i->item->name }} ({{ $i->unit }})">
                                    <em>{{ $i->unit }}</em><button type="button" class="gr-all" data-all title="All {{ $due + 0 }}">All</button></label>
                            </div>
                            <div class="gr-rcell">
                                <label class="gr-in {{ $need ? '--need' : '' }}"><span class="gr-mcap">Rate{{ $need ? ' *' : '' }}</span><em class="--pre">₹</em>
                                    <input type="number" step="0.01" min="0" name="lines[{{ $i->id }}][rate]" value="{{ old("$k.rate", $guess($i) ? number_format($guess($i), 2, '.', '') : '') }}" placeholder="{{ $need ? 'required' : number_format($i->rate, 2, '.', '') }}" inputmode="decimal" data-rate-in aria-label="Rate on bill {{ $i->item->name }}"></label>
                                @if($need && $guess($i))<div class="gr-hint"><i class="bi bi-info-circle"></i> Last cost — check bill</div>@endif
                            </div>
                            <div class="gr-amt" data-amt>—</div>
                            <div class="gr-mb"><button type="button" class="gr-more-b" data-more aria-expanded="{{ $moreOpen ? 'true' : 'false' }}" title="Rejected / not coming / remarks"><i class="bi bi-three-dots"></i></button></div>
                        </div>
                        <div class="gr-diff" data-diff hidden></div>
                        <div class="gr-more" data-more-box @unless($moreOpen) hidden @endunless>
                            <label class="gr-f"><span class="gr-cap">Rejected / sent back ({{ $i->unit }}) — not added to stock</span>
                                <input class="ic-input" type="number" step="0.001" min="0" name="lines[{{ $i->id }}][rejected]" value="{{ old("$k.rejected") }}" inputmode="decimal" data-rej></label>
                            <label class="gr-f"><span class="gr-cap">Remarks <span data-rem-req hidden>(required)</span></span>
                                <input class="ic-input" name="lines[{{ $i->id }}][remarks]" value="{{ old("$k.remarks") }}" maxlength="300" placeholder="Why short / rejected / rate changed" data-rem></label>
                            <label class="gr-close">
                                <input type="hidden" name="lines[{{ $i->id }}][close]" value="0">
                                <input type="checkbox" name="lines[{{ $i->id }}][close]" value="1" @checked($closeOld) data-close>
                                Rest not coming — close this item
                            </label>
                        </div>
                        @error($k)<div class="gr-ferr">{{ $message }}</div>@enderror
                    </div>
                @endforeach
                <div class="gr-cb" style="border-top:1px solid var(--ef-border)">
                    <label class="gr-f"><span class="gr-cap">Notes (optional)</span><input class="ic-input" id="notes" name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="Anything about this delivery"></label>
                </div>
            </section>

            <aside class="gr-side">
                <section class="gr-card">
                    <div class="gr-ch"><i class="bi bi-receipt"></i> Supplier bill @if($billNeeded)<span class="ic-chip ic-chip--warn" style="font-size:.66rem">required</span>@endif <small>photo or PDF · 10 MB</small></div>
                    <div class="gr-cb">
                        <label class="gr-drop">
                            <i class="bi bi-camera"></i>
                            <span><b data-file-label>Take photo or choose file</b><small>We read the bill and fill the rates for you</small></span>
                            <input type="file" name="bill_file" accept="image/jpeg,image/png,application/pdf" capture="environment" data-file @if($billNeeded) data-required @endif>
                        </label>
                        <div class="gr-ferr" data-bill-err hidden><i class="bi bi-exclamation-circle"></i> Attach the supplier bill (photo or PDF) before confirming.</div>
                        <div class="gr-scan" data-scan hidden aria-live="polite"></div>
                        @error('bill_file')<div class="gr-ferr">{{ $message }}</div>@enderror
                        <div class="gr-two">
                            <label class="gr-f"><span class="gr-cap">Bill no.</span>
                                <input class="ic-input" name="bill_number" maxlength="100" value="{{ old('bill_number', $purchase->invoice_number) }}"></label>
                            <label class="gr-f"><span class="gr-cap">Bill amount ₹</span>
                                <input class="ic-input" type="number" step="0.01" min="0" name="bill_amount" value="{{ old('bill_amount', $billDefault > 0 ? number_format($billDefault, 2, '.', '') : '') }}" inputmode="decimal" data-bill-amt></label>
                        </div>
                    </div>
                </section>
                <section class="gr-card gr-confirm">
                    <div class="gr-ch"><i class="bi bi-calculator"></i> Summary</div>
                    <div class="gr-cb gr-tot">
                        <div><span>Items receiving</span><b data-t-items>0</b></div>
                        <div><span>Short / closed</span><b data-t-short>0</b></div>
                        <div class="--big"><span>Goods value</span><b>₹<span data-est>0.00</span></b></div>
                        <div class="gr-gap" data-est-note>Value of goods received</div>
                        <button class="ic-btn ic-btn--gold" type="submit"><i class="bi bi-box-arrow-in-down"></i> Confirm receipt</button>
                        <p class="gr-note" style="text-align:center">Stock goes up only after you confirm.</p>
                    </div>
                </section>
            </aside>
        </div>

        <div class="ic-sticky gr-bar">
            <div class="gr-sum">
                <strong>₹<span data-est-m>0.00</span></strong>
                <small data-est-note-m>Value of goods received</small>
            </div>
            <button class="ic-btn ic-btn--gold" type="submit"><i class="bi bi-box-arrow-in-down"></i> Confirm receipt</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('grForm');
    if (!form) return;
    const num = v => { const n = parseFloat(v); return isFinite(n) ? n : 0; };
    const fmt = n => n.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const file = form.querySelector('[data-file]');
    file?.addEventListener('change', () => {
        form.querySelector('[data-file-label]').textContent = file.files[0] ? file.files[0].name : 'Take photo or choose file';
        if (file.files[0]) scan(file.files[0]);
    });

    // Scan the bill and pre-fill matched lines (suggestion only — nothing is saved until Confirm receipt)
    const box = form.querySelector('[data-scan]');
    const esc = t => String(t ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    const put = (el, v, check) => { if (!el || v === null || v === undefined) return; el.value = v; el.classList.add('gr-filled'); el.classList.toggle('--check', !!check); };
    async function scan(f) {
        box.hidden = false; box.className = 'gr-scan --busy';
        box.innerHTML = '<h3><i class="bi bi-arrow-repeat"></i> Reading the bill…</h3><span class="--muted">This can take up to a minute.</span>';
        const fd = new FormData(); fd.append('bill_file', f); fd.append('_token', form.querySelector('[name=_token]').value);
        let d;
        try {
            const r = await fetch(@json(route('inventory.purchases.receive-scan', $purchase)), {method: 'POST', body: fd, headers: {Accept: 'application/json'}});
            if (!r.ok) throw new Error(r.status === 422 ? 'Use a JPG, PNG or PDF up to 10 MB.' : (r.status === 429 ? 'Too many scans — wait a minute.' : 'Scan failed.'));
            d = await r.json();
        } catch (e) { box.className = 'gr-scan'; box.innerHTML = `<h3 class="--bad"><i class="bi bi-exclamation-triangle"></i> ${esc(e.message)}</h3><span class="--muted">The bill is still attached — fill the figures by hand.</span>`; return; }
        box.className = 'gr-scan';
        if (!d.ok && !d.matches.length) { box.innerHTML = `<h3 class="--bad"><i class="bi bi-exclamation-triangle"></i> Couldn't read the bill</h3><span class="--muted">${esc(d.message || '')} The bill is still attached — the order figures stay pre-filled.</span>`; return; }
        if (d.bill_number) put(form.querySelector('[name=bill_number]'), d.bill_number);
        if (d.bill_total) put(form.querySelector('[data-bill-amt]'), d.bill_total.toFixed(2));
        const rows = d.matches.map(m => {
            const line = form.querySelector(`[data-line-id="${m.line_id}"]`); if (!line) return '';
            const chk = m.confidence !== 'high', due = parseFloat(line.dataset.due);
            if (m.quantity !== null) put(line.querySelector('[data-recv]'), Math.min(m.quantity, due), chk);
            if (m.rate !== null) put(line.querySelector('[data-rate-in]'), m.rate.toFixed(2), chk);
            const diff = (m.quantity !== null && Math.abs(m.quantity - due) > 0.0005) || (m.rate !== null && m.ordered_rate > 0 && Math.abs(m.rate - m.ordered_rate) >= 0.005);
            return `<li>${esc(m.item)} ← “${esc(m.bill_name)}” ${m.quantity ?? '?'} @ ₹${m.rate ?? '?'}${diff ? ' <b class="--bad">differs from order</b>' : ''}${chk ? ' <span class="--muted">(check)</span>' : ''}</li>`;
        }).join('');
        box.innerHTML = `<h3><i class="bi bi-magic" style="color:var(--ef-gold)"></i> Bill read — ${d.matches.length} of ${d.matches.length + d.not_on_bill.length} items matched &amp; filled</h3>`
            + (rows ? `<ul>${rows}</ul>` : '')
            + (d.not_on_bill.length ? `<div style="margin-top:6px"><b>Not found on bill:</b> ${d.not_on_bill.map(esc).join(', ')} <span class="--muted">— left as ordered, check if they came.</span></div>` : '')
            + (d.unmatched.length ? `<div style="margin-top:4px"><b>On bill but not ordered:</b> ${d.unmatched.map(u => esc(u.name)).join(', ')}</div>` : '')
            + '<div class="--muted" style="margin-top:6px">Green = filled from bill, amber = please check. Review before confirming.</div>';
        update();
    }

    function update() {
        let est = 0;
        form.querySelectorAll('[data-line]').forEach(line => {
            const due = num(line.dataset.due), recv = num(line.querySelector('[data-recv]').value);
            const rej = num(line.querySelector('[data-rej]').value), close = line.querySelector('[data-close]').checked;
            const rIn = line.querySelector('[data-rate-in]').value, rate = rIn === '' ? num(line.dataset.rate) : num(rIn);
            const amt = recv * rate * (1 + num(line.dataset.tax) / 100); est += amt;
            const ae = line.querySelector('[data-amt]');
            if (ae) ae.innerHTML = !recv ? '<small>not received</small>' : (rate ? '₹' + fmt(amt) : '<small>add rate</small>');
            if (rej > 0 || close) { const mb = line.querySelector('[data-more-box]'); if (mb && mb.hidden) { mb.hidden = false; line.querySelector('[data-more]').setAttribute('aria-expanded', 'true'); } }
            line.dataset.state = close ? 'closed' : (recv >= due - 0.0005 ? 'full' : (recv > 0 ? 'short' : ''));
            const diff = line.querySelector('[data-diff]'), msgs = [];
            if (rej > 0) msgs.push(`${+rej.toFixed(3)} rejected — not added to stock`);
            if (recv > 0 && recv < due - 0.0005) msgs.push(close ? `Short by ${+(due - recv).toFixed(3)} — will be closed` : `${+(due - recv).toFixed(3)} still due after this`);
            if (rIn !== '' && Math.abs(num(rIn) - num(line.dataset.rate)) >= 0.005) msgs.push(`Rate ₹${fmt(num(rIn))} vs approved ₹${fmt(num(line.dataset.rate))}`);
            diff.textContent = msgs.join(' · '); diff.hidden = !msgs.length;
            line.querySelector('[data-rem-req]').hidden = !(rej > 0 || close);
            line.querySelector('[data-rem]').required = rej > 0 || close;
        });
        form.querySelector('[data-est]').textContent = fmt(est);
        const m = form.querySelector('[data-est-m]'); if (m) m.textContent = fmt(est);
        const lines = [...form.querySelectorAll('[data-line]')];
        const ti = form.querySelector('[data-t-items]'); if (ti) ti.textContent = lines.filter(l => num(l.querySelector('[data-recv]').value) > 0).length + ' of ' + lines.length;
        const ts = form.querySelector('[data-t-short]'); if (ts) ts.textContent = lines.filter(l => l.dataset.state === 'short' || l.dataset.state === 'closed').length;
        const bill = form.querySelector('[data-bill-amt]').value, note = form.querySelector('[data-est-note]');
        const gap = bill === '' ? 0 : num(bill) - est;
        note.textContent = Math.abs(gap) >= 1 ? `Bill ₹${fmt(num(bill))} differs by ₹${fmt(Math.abs(gap))}` : 'Value of goods received';
        note.classList.toggle('--warn', Math.abs(gap) >= 1);
        const nm = form.querySelector('[data-est-note-m]'); if (nm) { nm.textContent = note.textContent; nm.classList.toggle('--warn', Math.abs(gap) >= 1); }
    }
    form.addEventListener('click', e => {
        const mo = e.target.closest('[data-more]');
        if (mo) { const box = mo.closest('[data-line]').querySelector('[data-more-box]'); box.hidden = !box.hidden; mo.setAttribute('aria-expanded', String(!box.hidden)); if (!box.hidden) box.querySelector('[data-rej]').focus(); return; }
        const b = e.target.closest('[data-all]'); if (!b) return;
        const line = b.closest('[data-line]'); line.querySelector('[data-recv]').value = line.dataset.due; update();
    });
    // "Accepted" = what goes into stock. Entering a rejected qty takes it off the accepted qty (unless the user typed accepted themselves).
    form.addEventListener('input', e => {
        const line = e.target.closest('[data-line]'); if (!line) return;
        const recv = line.querySelector('[data-recv]');
        if (e.target === recv) { recv.dataset.touched = '1'; return; }
        if (e.target.matches('[data-rej]') && !recv.dataset.touched) {
            recv.value = +Math.max(0, num(line.dataset.due) - num(e.target.value)).toFixed(3);
        }
    }, true);
    const fileIn = form.querySelector('[data-file]'), billErr = form.querySelector('[data-bill-err]'), drop = fileIn?.closest('.gr-drop');
    fileIn?.addEventListener('change', () => { drop.classList.toggle('--ok', !!fileIn.files[0]); drop.classList.remove('--err'); billErr.hidden = true; });
    form.addEventListener('submit', e => {
        if (fileIn?.hasAttribute('data-required') && !fileIn.files[0]) {
            e.preventDefault(); e.stopImmediatePropagation();
            drop.classList.add('--err'); billErr.hidden = false; drop.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    }, true);
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
</script>
@endpush
</x-admin-layout>
