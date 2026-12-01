<x-admin-layout title="Request Advance">

@php
    $eligibleAmount = (float) $eligibility['eligible_advance_amount'];
    $canRequest = $eligibility['salary_configured'] && $eligibleAmount > 0;
@endphp

@php
    $money = fn ($v) => '₹'.number_format((float) $v, 0);
    $earned = (float) ($eligibility['earned_salary'] ?? 0);
    $taken = (float) ($eligibility['previous_advances_amount'] ?? 0) + (float) ($eligibility['outstanding_amount'] ?? 0);
    $pctTaken = $earned > 0 ? min(100, round($taken / $earned * 100)) : 0;
    $pctFree = $earned > 0 ? min(100 - $pctTaken, round($eligibleAmount / $earned * 100)) : 0;
    $month = now('Asia/Kolkata')->format('F');
    $chips = [];
    // quick picks: 7.5 % steps up to 30 % of the eligible amount, rounded down to ₹10 (no "Max" shortcut)
    foreach ([0.075, 0.15, 0.225, 0.30] as $f) { $v = floor($eligibleAmount * $f / 10) * 10; if ($v >= 10 && ! in_array($v, array_column($chips, 0))) { $chips[] = [$v, rtrim(rtrim(number_format($f * 100, 1), '0'), '.').'%']; } }
@endphp

@push('styles')
<style>
/* Request advance — hero "you can take", big amount with quick picks, reasons, clear deduction note. --ef tokens only. */
.av{max-width:640px;margin:0 auto}
.av-head{display:flex;align-items:center;gap:12px;margin-bottom:14px}
.av-head h1{margin:0;font-size:1.4rem;font-weight:800;letter-spacing:-.02em}
.av-head p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted)}
.av-grid{display:grid;gap:14px}
/* one column on every screen: eligibility first, then the form (same as mobile) */
.av-side{order:-1}
.av-card{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;min-width:0}
.av-hero{padding:18px 20px;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 40%,var(--ef-ink)));color:#fff}
.av-hero small{display:block;font-size:.7rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--ef-gold-hi)}
.av-hero strong{display:block;font-size:2.2rem;font-weight:800;letter-spacing:-.02em;line-height:1.15;margin-top:4px}
.av-hero span{font-size:.82rem;color:rgba(255,255,255,.72)}
.av-bar{display:flex;height:10px;border-radius:999px;overflow:hidden;background:rgba(255,255,255,.14);margin:14px 0 8px}
.av-bar i{display:block;height:100%}
.av-bar .--taken{background:var(--ef-amber)}.av-bar .--free{background:var(--ef-gold-hi)}
.av-leg{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:.74rem;color:rgba(255,255,255,.78)}
.av-leg b{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px;vertical-align:0}
.av-how{padding:4px 0}
.av-how summary{list-style:none;cursor:pointer;padding:11px 16px;font-size:.84rem;font-weight:750;display:flex;align-items:center;gap:8px}
.av-how summary::-webkit-details-marker{display:none}
.av-how summary .bi-chevron-down{margin-left:auto;transition:transform .2s}
.av-how[open] summary .bi-chevron-down{transform:rotate(180deg)}
.av-how summary>.bi:first-child{color:var(--ef-gold)}
.av-rows{padding:0 16px 12px}
.av-row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;font-size:.86rem;border-bottom:1px dashed var(--ef-border)}
.av-row span{color:var(--ef-muted)}.av-row b{font-variant-numeric:tabular-nums}
.av-row.--minus b{color:var(--ef-danger)}
.av-row.--total{border-bottom:0;padding-top:9px;font-size:.95rem}.av-row.--total span{color:var(--ef-ink);font-weight:800}.av-row.--total b{color:var(--ef-emerald-dk);font-size:1.05rem}
.av-info{display:flex;gap:8px;padding:10px 16px;font-size:.8rem;color:var(--ef-muted);border-top:1px solid var(--ef-border)}
.av-info .bi{color:var(--ef-info)}
.av-empty{padding:22px 18px;text-align:center}
.av-empty .bi{font-size:2rem;color:var(--ef-faint)}
.av-empty b{display:block;margin:6px 0 4px;font-size:1rem}
.av-empty p{margin:0;color:var(--ef-muted);font-size:.86rem}
.av-body{padding:18px 20px}
.av-lbl{display:block;font-size:.72rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted);margin-bottom:6px}
.av-amt{display:flex;align-items:center;gap:6px;border:2px solid var(--ef-border);border-radius:14px;padding:6px 14px;background:var(--ef-surface)}
.av-amt:focus-within{border-color:var(--ef-gold);box-shadow:0 0 0 4px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.av-amt.--bad{border-color:var(--ef-danger)}
.av-amt>span{font-size:1.8rem;font-weight:800;color:var(--ef-muted)}
.av-amt input{flex:1;min-width:0;border:0 !important;outline:0 !important;box-shadow:none !important;background:transparent !important;-moz-appearance:textfield;font-size:2rem;font-weight:800;letter-spacing:-.02em;color:var(--ef-ink);padding:4px 0}
.av-amt input::-webkit-outer-spin-button,.av-amt input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.av-amt input::placeholder{color:var(--ef-faint)}
.av-picks{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.av-pick{min-height:38px;padding:6px 14px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.84rem;font-weight:750;color:var(--ef-ink);cursor:pointer}
.av-pick small{color:var(--ef-muted);font-weight:600;margin-left:4px}
.av-pick:hover,.av-pick.--on{border-color:var(--ef-ink);background:var(--ef-ink);color:#fff}
.av-pick.--on small,.av-pick:hover small{color:rgba(255,255,255,.7)}
.av-live{margin-top:12px;padding:10px 12px;border-radius:12px;font-size:.84rem;background:var(--ef-bg-subtle);color:var(--ef-muted)}
.av-live b{color:var(--ef-ink)}
.av-live.--bad{background:color-mix(in srgb,var(--ef-danger) 8%,transparent);color:var(--ef-danger)}
.av-live.--bad b{color:var(--ef-danger)}
.av-reasons{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}
.av-reason{padding:5px 11px;border-radius:999px;border:1px dashed var(--ef-border);background:transparent;font-size:.8rem;font-weight:700;color:var(--ef-muted);cursor:pointer}
.av-reason:hover,.av-reason.--on{border-style:solid;border-color:var(--ef-gold);color:var(--ef-ink);background:color-mix(in srgb,var(--ef-gold) 10%,transparent)}
.av-note{width:100%;min-height:80px;border:1px solid var(--ef-border);border-radius:12px;padding:10px 12px;font-size:16px;background:var(--ef-surface);color:var(--ef-ink)}
.av-note:focus{outline:0;border-color:var(--ef-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ef-gold) 15%,transparent)}
.av-foot{display:flex;align-items:center;gap:10px;padding:14px 20px;border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle)}
.av-foot p{margin:0 auto 0 0;font-size:.78rem;color:var(--ef-muted)}
.av-btn{white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:48px;padding:10px 22px;border-radius:12px;border:0;background:var(--ef-emerald);color:#fff;font-weight:800;font-size:.95rem;cursor:pointer}
.av-btn:disabled{background:var(--ef-faint);cursor:not-allowed}
.av-ferr{color:var(--ef-danger);font-size:.8rem;font-weight:600;margin-top:6px}
@media (max-width:639.98px){
 .av-hero strong{font-size:1.8rem}.av-amt input{font-size:1.7rem}
 .av-picks{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}.av-pick{padding:6px 4px;display:flex;flex-direction:column;align-items:center;line-height:1.15}.av-pick small{margin:0}
 .av-foot{position:sticky;bottom:0;z-index:5;padding:12px 16px calc(12px + env(safe-area-inset-bottom));box-shadow:0 -6px 16px rgba(0,0,0,.06)}
 .av-foot p{display:none}.av-btn{flex:1}
}
@media (min-width:1100px){
 .ef-form-page.av{max-width:none;width:100%;margin:0}
 .av .av-grid{grid-template-columns:minmax(0,1.4fr) minmax(360px,1fr);align-items:start}
 .av .av-side{order:0;position:sticky;top:80px}
 .av .av-amt input{font-size:2.2rem}
}
.av .av-hero{background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)))!important}
.av-step{display:flex;align-items:center;gap:8px;font-size:.8rem!important}
.av-step>i{font-style:normal;width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--ef-ink);color:var(--ef-gold-hi);font-size:.76rem;letter-spacing:0}
.av-picks{align-items:center}.av-pk-l{font-size:.8rem;color:var(--ef-muted);font-weight:700;margin-right:2px}
.av-pick.--max{border-color:var(--ef-gold);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.av-foot p b{display:inline-flex;width:20px;height:20px;border-radius:50%;align-items:center;justify-content:center;background:var(--ef-ink);color:var(--ef-gold-hi);font-size:.7rem}
.av-imp{padding:18px;display:flex;flex-direction:column;gap:6px}
.av-imp small{font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted);margin-bottom:4px}
.av-imp-row{display:flex;justify-content:space-between;font-size:.9rem;padding:4px 0}.av-imp-row b{font-variant-numeric:tabular-nums}
.av-imp-row.--minus{color:var(--ef-danger)}
.av-imp-row.--tot{border-top:1px solid var(--ef-border);padding-top:8px;font-weight:800}.av-imp-row.--tot b{color:var(--ef-emerald);font-size:1.1rem}
.av-imp-bar{height:10px;border-radius:5px;background:color-mix(in srgb,var(--ef-emerald) 22%,transparent);overflow:hidden;margin-top:4px}
.av-imp-bar i{display:block;height:100%;background:var(--ef-gold);transition:width .2s}.av-imp-bar i.--hi{background:var(--ef-danger)}
.av-imp-msg{margin:4px 0 0;font-size:.8rem;color:var(--ef-muted)}
.av-tips{padding:14px 18px;border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle);font-size:.84rem}
.av-tips ul{margin:6px 0 0;padding-left:18px;color:var(--ef-ink-2)}.av-tips .bi{color:var(--ef-gold)}
.av-live.--warn{color:color-mix(in srgb,var(--ef-danger) 85%,#000);font-weight:700}
/* v3: premium salary card, form first on phones */
.av .av-side{order:2}
.av .av-imp{background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));color:#fff}
.av .av-imp small{color:var(--ef-gold-hi)}
.av .av-imp-row{color:rgba(255,255,255,.8)}.av .av-imp-row b{color:#fff}
.av .av-imp-row.--minus,.av .av-imp-row.--minus b{color:color-mix(in srgb,var(--ef-danger) 55%,#fff)}
.av .av-imp-row.--tot{border-color:rgba(255,255,255,.15);color:#fff}.av .av-imp-row.--tot b{color:var(--ef-gold-hi);font-size:1.5rem}
.av .av-imp-bar{background:rgba(255,255,255,.12)}
.av .av-imp-msg{color:rgba(255,255,255,.7)}
.av .av-picks{display:flex;flex-wrap:wrap;gap:8px}
.av .av-pk-l{flex:0 0 100%;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em}
.av .av-pick{flex:1 1 0;min-width:0;min-height:46px;border-radius:12px;font-size:1rem}
.av .av-tips ul{list-style:none;padding:0}.av .av-tips li{position:relative;padding-left:16px;margin-top:4px}
.av .av-tips li::before{content:"";position:absolute;left:2px;top:.55em;width:6px;height:6px;border-radius:50%;background:var(--ef-gold)}
@media (max-width:1099.98px){.av .av-tips{display:none}}
</style>
@endpush

<div class="ef-form-page av">
    <header class="av-head">
        <a href="{{ route('employee.advances.index') }}" class="ef-back" title="Back to Advances"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1>Request an advance</h1>
            <p>A small help from salary you've already earned. Whatever you take now is cut from your {{ $month }} salary — so keep it small.</p>
        </div>
    </header>

    <div class="av-grid">
        {{-- Form --}}
        <form method="POST" action="{{ route('employee.advances.store') }}" id="advRequestForm" class="av-card">
            @csrf
            <div class="av-body">
                <label class="av-lbl av-step" for="requested_amount"><i>1</i> Type the amount you need</label>
                <div class="av-amt @error('requested_amount') --bad @enderror" id="advAmtBox">
                    <span>₹</span>
                    <input type="number" step="0.01" min="0.01" inputmode="decimal" placeholder="0"
                           @if($canRequest) max="{{ $eligibleAmount }}" @endif
                           id="requested_amount" name="requested_amount" value="{{ old('requested_amount') }}"
                           {{ $canRequest ? 'required autofocus' : 'disabled' }} aria-describedby="advLive">
                </div>
                @error('requested_amount') <div class="av-ferr">{{ $message }}</div> @enderror
                @if($canRequest)
                    <div class="av-picks" role="group" aria-label="Quick amounts">
                        <span class="av-pk-l">Most people take:</span>@foreach($chips as [$v, $l])<button type="button" class="av-pick" data-amt="{{ $v }}">{{ $money($v) }}</button>@endforeach
                    </div>
                    <div class="av-live" id="advLive" aria-live="polite">Take only what you need — it comes out of this month's salary.</div>
                    <div class="adv-live-error" id="advLiveError" hidden>Maximum eligible advance is ₹{{ number_format($eligibleAmount, 2) }}.</div>
                @endif

                <label class="av-lbl av-step" for="notes" style="margin-top:22px"><i>2</i> Why do you need it? <span style="text-transform:none;letter-spacing:0;font-weight:600;color:var(--ef-muted)">(optional)</span></label>
                @if($canRequest)
                    <div class="av-reasons" role="group" aria-label="Common reasons">
                        @foreach(['Medical', 'Family function', 'School fees', 'Rent', 'Travel', 'Emergency'] as $r)<button type="button" class="av-reason" data-reason="{{ $r }}">{{ $r }}</button>@endforeach
                    </div>
                @endif
                <textarea id="notes" name="notes" rows="3" class="av-note @error('notes') --error @enderror" placeholder="A short note helps the approver decide faster" {{ $canRequest ? '' : 'disabled' }}>{{ old('notes') }}</textarea>
                @error('notes') <div class="av-ferr">{{ $message }}</div> @enderror
            </div>
            <div class="av-foot">
                <p><i class="bi bi-shield-check"></i> <b>3</b> Send — your manager approves, then it is paid and cut from your {{ $month }} salary.</p>
                <a href="{{ route('employee.advances.index') }}" class="ef-btn">Cancel</a>
                <button type="submit" class="av-btn" id="advSubmitBtn" {{ $canRequest ? '' : 'disabled' }}><i class="bi bi-send"></i> Request advance</button>
            </div>
        </form>

        {{-- Eligibility --}}
        <aside class="av-side av-card" aria-label="What this means for your salary">
            @if(! $eligibility['salary_configured'] || $eligibility['unavailable_reason'])
                <div class="av-empty"><i class="bi bi-lock"></i><b>Advance not available right now</b><p>{{ $eligibility['unavailable_reason'] }}</p></div>
            @else
                @php $monthly = (float) ($eligibility['monthly_salary'] ?? 0); @endphp
                <div class="av-imp">
                    <small>Your {{ $month }} salary</small>
                    <div class="av-imp-row"><span>Normal salary</span><b>{{ $money($monthly) }}</b></div>
                    <div class="av-imp-row --minus"><span>− This advance</span><b id="impAdv">₹0</b></div>
                    @if($taken > 0)<div class="av-imp-row --minus"><span>− Advances already taken</span><b>{{ $money($taken) }}</b></div>@endif
                    <div class="av-imp-row --tot"><span>You will get about</span><b id="impLeft">{{ $money($monthly - $taken) }}</b></div>
                    <div class="av-imp-bar"><i id="impBar" style="width:{{ $monthly > 0 ? min(100, round($taken / $monthly * 100)) : 0 }}%"></i></div>
                    <p class="av-imp-msg" id="impMsg">Pick an amount to see what is left for the month.</p>
                </div>
                <div class="av-tips">
                    <b><i class="bi bi-lightbulb"></i> Before you ask</b>
                    <ul><li>Rent, fees and bills still need money at month end.</li><li>Taking a big advance now means a small salary later.</li><li>Your manager may approve a smaller amount.</li></ul>
                </div>
                @if($eligibility['salary_change_during_period'] ?? false)
                    <div class="av-info"><i class="bi bi-info-circle"></i><span>Salary changed during this pay period.</span></div>
                @endif
            @endif
        </aside>
    </div>
</div>

@if($canRequest)
@push('scripts')
<script>
(() => {
    const input = document.getElementById('requested_amount'), box = document.getElementById('advAmtBox'), live = document.getElementById('advLive'), submit = document.getElementById('advSubmitBtn');
    const max = {{ $eligibleAmount }}, monthly = {{ (float) ($eligibility['monthly_salary'] ?? 0) }}, taken = {{ $taken }}, fmt = n => '₹' + Math.round(n).toLocaleString('en-IN');
    function check() {
        const v = parseFloat(input.value), bad = !isNaN(v) && v > max, ok = !isNaN(v) && v > 0 && !bad;
        box.classList.toggle('--bad', bad); live.classList.toggle('--bad', bad);
        const share = monthly > 0 && ok ? v / monthly : 0;
        live.innerHTML = bad ? 'That is more than allowed right now. Please ask for a smaller amount.'
            : ok ? (share > 0.3 ? '⚠ That is a big part of your salary — your month-end pay will be low.' : '<b>' + fmt(v) + '</b> cut from {{ $month }} salary → you get about <b>' + fmt(Math.max(0, monthly - taken - v)) + '</b>.')
            : 'Take only what you need — it comes out of this month\'s salary.';
        live.classList.toggle('--warn', share > 0.3 && !bad);
        const ia = document.getElementById('impAdv'), il = document.getElementById('impLeft'), ib = document.getElementById('impBar'), im = document.getElementById('impMsg');
        if (ia) { const vv = ok ? v : 0, left = monthly - taken - vv, pct = monthly > 0 ? Math.min(100, (taken + vv) / monthly * 100) : 0;
            ia.textContent = fmt(vv); il.textContent = fmt(Math.max(0, left)); ib.style.width = pct + '%'; ib.classList.toggle('--hi', pct > 30);
            im.textContent = !ok ? 'Pick an amount to see what is left for the month.' : (pct > 30 ? 'You will have much less salary this month. Are you sure?' : 'Comfortable — most of your salary stays with you.'); }
        document.querySelectorAll('.av-pick').forEach(p => p.classList.toggle('--on', +p.dataset.amt === v));
        submit.disabled = !ok;   // server validation (StoreAdvanceRequest) stays the source of truth
    }
    document.querySelectorAll('.av-pick').forEach(p => p.addEventListener('click', () => { input.value = p.dataset.amt; check(); }));
    const notes = document.getElementById('notes');
    document.querySelectorAll('.av-reason').forEach(r => r.addEventListener('click', () => {
        const t = r.dataset.reason, cur = notes.value.trim();
        if (!cur.toLowerCase().includes(t.toLowerCase())) notes.value = cur ? cur + ' — ' + t : t;
        r.classList.add('--on'); notes.focus();
    }));
    input.addEventListener('input', check); check();
    input.addEventListener('focus', () => { if (matchMedia('(max-width:767.98px)').matches && input.getBoundingClientRect().top < 72) input.scrollIntoView({block: 'center', behavior: 'smooth'}); });
})();
</script>
@endpush
@endif

<script>if (matchMedia("(min-width:1100px)").matches) document.querySelectorAll("[data-open-wide]").forEach(d => d.open = true);</script>
</x-admin-layout>
