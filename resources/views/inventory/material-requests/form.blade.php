<x-admin-layout :title="$mr ? 'Edit ' . $mr->reference() : 'Request Materials'">
@include('inventory._styles')
@php
    $v = fn ($k, $d = null) => old($k, $prefill[$k] ?? $d);
    $source = $v('source', 'other');
    // Several preparations, each with its own head count (older requests: the single name / people pair).
    $preps = old('preparations') ?? ($prefill['preparations'] ?? null);
    if (! $preps) {
        $preps = [['name' => $v('preparation_name'), 'people' => $v('guest_count')]];
    }
    $preps = array_values(array_map(fn ($r) => ['name' => $r['name'] ?? '', 'people' => $r['people'] ?? ''], (array) $preps));
@endphp
@push('styles')
<style>
.mr-hero{display:flex;align-items:center;gap:14px;margin:6px 0 12px;padding:16px 18px;border-radius:16px;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 35%,var(--ef-ink)));color:#fff}
.mr-hero h1{margin:0;font-size:1.3rem;font-weight:800;color:#fff}
.mr-hero p{margin:3px 0 0;font-size:.82rem;color:rgba(255,255,255,.72)}
.mr-hero-ic{flex:0 0 auto;width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;background:color-mix(in srgb,var(--ef-gold) 22%,transparent);color:var(--ef-gold-hi)}
.mr-track{position:sticky;top:64px;z-index:15;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;margin-bottom:14px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.mr-tk{display:flex;align-items:center;gap:9px;padding:9px 12px;text-decoration:none;color:var(--ef-muted);border-right:1px solid var(--ef-border);min-width:0;position:relative}
.mr-tk:last-child{border-right:0}
.mr-tk:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.mr-tk>b{flex:0 0 auto;width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.78rem;border:1.5px solid color-mix(in srgb,var(--acc) 45%,transparent);color:var(--acc)}
.mr-tk>b .bi{display:none}
.mr-tk>span{display:flex;flex-direction:column;font-size:.8rem;font-weight:800;min-width:0}
.mr-tk small{font-weight:600;font-size:.7rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mr-tk.--done{color:var(--ef-ink)}
.mr-tk.--done>b{background:var(--acc);border-color:var(--acc);color:#fff}
.mr-tk.--done>b span{display:none}.mr-tk.--done>b .bi{display:block}
.mr-tk.--done::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:var(--acc)}
.mr-bar-sum{display:flex;flex-direction:column;margin-right:auto;min-width:0}
.mr-bar-sum b{font-size:1rem}
.mr-bar-sum small{font-size:.76rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:46vw}
.mr-step{scroll-margin-top:130px;transition:box-shadow .2s}
.mr-step:focus-within{box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 18%,transparent),var(--ef-shadow)}
@media (max-width:639.98px){.mr-bar-sum{flex-basis:100%;flex-direction:row;align-items:baseline;gap:8px}.mr-bar-sum small{max-width:none}form[data-ic-form] .ic-sticky .ic-btn{flex:1;justify-content:center;white-space:nowrap;padding-left:8px;padding-right:8px}.mr-hero{padding:14px}.mr-hero h1{font-size:1.1rem}.mr-hero p{display:none}.mr-track{top:56px}.mr-tk{padding:8px;gap:6px;flex-direction:column;text-align:center}.mr-tk>span{align-items:center;font-size:.72rem}.mr-tk small{display:none}}
.mr-step{position:relative;border-top:3px solid var(--acc);padding-top:14px}
.mr-sh{display:flex;align-items:center;gap:12px;margin:0 0 14px;padding-bottom:12px;border-bottom:1px dashed var(--ef-border)}
.mr-n{flex:0 0 auto;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.9rem;background:color-mix(in srgb,var(--acc) 14%,transparent);color:var(--acc);border:1.5px solid color-mix(in srgb,var(--acc) 40%,transparent)}
.mr-sh h2{margin:0;font-size:1.02rem;font-weight:800;display:flex;align-items:center;gap:7px}
.mr-sh h2 .bi{color:var(--acc)}
.mr-sh small{display:block;font-size:.78rem;color:var(--ef-muted);margin-top:1px}
.mr-step .ic-tabs .ic-tab.--on{border-color:var(--acc);background:color-mix(in srgb,var(--acc) 10%,transparent);color:var(--ef-ink)}
.mr-step .ic-tabs .ic-tab.--on .bi{color:var(--acc)}
.mr-step .ic-tabs[role=radiogroup]{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;overflow:visible;margin-bottom:12px;max-width:520px}
.mr-step .ic-tabs[role=radiogroup] .ic-tab{justify-content:center;margin:0}
@media (max-width:479.98px){.mr-step .ic-tabs[role=radiogroup] .ic-tab{flex-direction:column;gap:2px;font-size:.78rem;padding:6px 4px;min-height:56px !important;border-radius:14px;text-align:center;line-height:1.2}}
.mr-step .ic-fields{padding:12px;border-radius:12px;background:var(--ef-bg-subtle)}
.mrh-note{display:flex;flex-direction:column;gap:6px;margin:0 0 12px;padding:10px 12px;border:1px solid rgba(184,137,62,.35);background:rgba(184,137,62,.08);border-radius:12px;font-size:.86rem;line-height:1.4;color:var(--ef-ink)}
.mrh-note[hidden]{display:none}
.mrh-note .bi-magic{color:var(--ef-gold)}
.mrh-note .--warn{color:#7D5218}
.mrh-note a{font-weight:700}
.mrp-choices{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.mrp-choices span{flex:1 0 100%;font-weight:800}
.mrp-choices .ic-btn{min-height:44px;white-space:normal;text-align:left}
.mrp-list{display:grid;gap:8px;margin-bottom:12px}
.mrp-head,.mrp-row{display:grid;grid-template-columns:minmax(0,1fr) 116px 44px;gap:8px;align-items:start}
.mrp-head{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.03em;color:var(--ef-muted)}
.mrp-row .ic-input{font-size:16px}
.mrp-num{position:relative}
.mrp-num .ic-input{padding-right:34px;text-align:right}
.mrp-num i{position:absolute;right:11px;top:14px;color:var(--ef-faint);pointer-events:none}
.mrp-del{width:44px;height:46px;border-radius:10px;border:1.5px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-faint);font-size:1.05rem;cursor:pointer}
.mrp-del:hover{border-color:var(--ef-danger);color:var(--ef-danger)}
.mrp-err{grid-column:1 / -1;color:var(--ef-danger);font-size:.78rem;font-weight:600;margin-top:-2px}
.mrp-foot{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px}
.mrp-sum{font-size:.84rem;color:var(--ef-muted)}
@media (max-width:359.98px){.mrp-head,.mrp-row{grid-template-columns:minmax(0,1fr) 96px 44px}}
/* Phones (and phones held sideways): nothing floats over the form. Steps strip stays at the top of the page, buttons come after the last field. */
@media (max-width:767.98px),(max-height:520px){
.mr-track{position:static}
.mr-step{scroll-margin-top:72px}
form[data-ic-form] .ic-sticky{position:static;border:1px solid var(--ef-border);border-radius:14px;box-shadow:var(--ef-shadow);padding:14px}
}
@media (max-width:767.98px){.mr-step{scroll-margin-top:12px}.mr-step .ic-item-input{scroll-margin-top:34px}}
@media (max-width:639.98px){
form[data-ic-form] .ic-sticky .ic-btn{flex:1 1 100%;min-height:50px}
form[data-ic-form] .ic-sticky .ic-btn--gold{order:1}
form[data-ic-form] .ic-sticky .ic-btn:not(.ic-btn--gold){order:2}
}
</style>
@endpush
<div class="ic-wrap" style="max-width:960px">
    <a class="ic-back" href="{{ $mr ? route('inventory.material-requests.show', $mr) : route('inventory.home') }}"><i class="bi bi-arrow-left"></i> Back</a>
    <header class="mr-hero">
        <span class="mr-hero-ic"><i class="bi bi-basket2"></i></span>
        <div style="min-width:0">
            <h1>{{ $mr ? 'Edit ' . $mr->reference() : 'Request materials from store' }}</h1>
            <p>Fill the 3 steps and send — the store approves and hands the items over; record what was used after cooking.</p>
        </div>
    </header>
    <nav class="mr-track" aria-label="Progress">
        @foreach([1 => ['What is it for?', '--ef-info'], 2 => ['Details', '--ef-gold'], 3 => ['Materials', '--ef-emerald']] as $n => [$l, $acc])
            <a href="#mrStep{{ $n }}" class="mr-tk" data-tk="{{ $n }}" style="--acc:var({{ $acc }})"><b><span>{{ $n }}</span><i class="bi bi-check-lg"></i></b><span>{{ $l }}<small data-tk-s>—</small></span></a>
        @endforeach
    </nav>

    @if($errors->any())
        <div class="ic-err"><strong>Please fix:</strong><ul>@foreach(collect($errors->all())->unique()->take(12) as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" data-ic-form action="{{ $mr ? route('inventory.material-requests.update', $mr) : route('inventory.material-requests.store') }}">
        @csrf
        @if($mr) @method('PUT') @endif
        <input type="hidden" name="client_token" value="{{ old('client_token', $token) }}">
        @if(! empty($prefill['recipe_id']))<input type="hidden" name="recipe_id" value="{{ old('recipe_id', $prefill['recipe_id']) }}">@endif

        {{-- Step 1: what is it for --}}
        <div class="ic-card mr-step" id="mrStep1" style="--acc:var(--ef-info)">
            <div class="mr-sh"><span class="mr-n">1</span><div><h2><i class="bi bi-bullseye"></i> What is it for?</h2><small>Daily meal, hall order or something else</small></div></div>
            <div class="ic-tabs" role="radiogroup">
                @foreach(['meal' => ['bi-egg-fried', 'Daily meal'], 'hall' => ['bi-stars', 'Hall order'], 'other' => ['bi-box', 'Other']] as $k => [$icon, $label])
                    <label class="ic-tab {{ $source === $k ? '--on' : '' }}" style="cursor:pointer;min-height:44px;display:flex;align-items:center;gap:6px">
                        <input type="radio" name="source" value="{{ $k }}" @checked($source === $k) style="display:none" data-source> <i class="bi {{ $icon }}"></i> {{ $label }}
                    </label>
                @endforeach
            </div>
            <div class="ic-fields">
                <div data-for="meal">
                    <label class="ic-label" for="meal_entry_id">Meal register entry</label>
                    <select class="ic-select" id="meal_entry_id" name="meal_entry_id">
                        <option value="">Choose…</option>
                        @foreach($mealEntries as $e)
                            <option value="{{ $e->id }}" data-date="{{ $e->entry_date->toDateString() }}" data-counts='@json($e->items->mapWithKeys(fn ($it) => [$it->meal_type => (int) ($it->planned_count ?? $it->actual_count)]))' @selected((string) $v('meal_entry_id') === (string) $e->id)>{{ $e->entry_date->format('D d M') }} · {{ $e->client?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-for="meal">
                    <label class="ic-label" for="meal_type">Meal</label>
                    <select class="ic-select" id="meal_type" name="meal_type">
                        @foreach($mealTypes as $k => $m)
                            <option value="{{ $k }}" @selected($v('meal_type') === $k)>{{ $m['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-for="hall">
                    <label class="ic-label" for="hall_booking_id">Hall order</label>
                    <select class="ic-select" id="hall_booking_id" name="hall_booking_id">
                        <option value="">Choose…</option>
                        @foreach($bookings as $b)
                            <option value="{{ $b->id }}" data-date="{{ $b->booking_date->toDateString() }}" data-guests="{{ $b->number_of_people }}" @selected((string) $v('hall_booking_id') === (string) $b->id)>{{ $b->booking_date->format('D d M') }} · {{ $b->customer_name }} · {{ $b->number_of_people }} guests</option>
                        @endforeach
                    </select>
                </div>
                <div data-for="other">
                    <label class="ic-label" for="purpose">Purpose</label>
                    <input class="ic-input" id="purpose" name="purpose" value="{{ $v('purpose') }}" maxlength="200" placeholder="e.g. Staff tea, cleaning">
                </div>
            </div>
        </div>

        {{-- Step 2: details --}}
        <div class="ic-card mr-step" id="mrStep2" style="--acc:var(--ef-gold)">
            <div class="mr-sh"><span class="mr-n">2</span><div><h2><i class="bi bi-card-checklist"></i> Details</h2><small>Dishes, people and when it is needed</small></div></div>
            <div class="mrp-list" id="mrpList" aria-label="Preparations">
                <div class="mrp-head" aria-hidden="true"><span>Preparation</span><span>People</span><span></span></div>
                @foreach($preps as $i => $p)
                    <div class="mrp-row" data-prep>
                        <input class="ic-input" list="mrpRecipes" autocomplete="off" data-prep-name name="preparations[{{ $i }}][name]" value="{{ $p['name'] }}" maxlength="150"
                               placeholder="{{ $i === 0 ? 'e.g. Upma' : 'e.g. Coffee' }}" aria-label="Preparation {{ $i + 1 }}">
                        <div class="mrp-num">
                            <input class="ic-input" type="number" min="1" step="1" inputmode="numeric" data-prep-people
                                   name="preparations[{{ $i }}][people]" value="{{ $p['people'] }}" placeholder="0" aria-label="Number of people for preparation {{ $i + 1 }}">
                            <i class="bi bi-people" aria-hidden="true"></i>
                        </div>
                        <button type="button" class="mrp-del" data-prep-del aria-label="Remove preparation {{ $i + 1 }}" title="Remove"><i class="bi bi-x-lg"></i></button>
                        @foreach(['name', 'people'] as $f)
                            @error("preparations.$i.$f")<div class="mrp-err">{{ $message }}</div>@enderror
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="mrp-foot" style="margin-bottom:14px">
                <button type="button" class="ic-btn ic-btn--sm" id="mrpAdd"><i class="bi bi-plus-lg"></i> Add preparation</button>
                <span class="mrp-sum" id="mrpSum" aria-live="polite"></span>
            </div>
            <datalist id="mrpRecipes">@foreach($recipeNames as $rc)<option value="{{ $rc->name }}">{{ $rc->name_ta }}</option>@endforeach</datalist>
            <p class="ic-note" style="margin:-8px 0 12px"><i class="bi bi-magic"></i> Start typing a dish — pick a standard recipe and its materials load in step 3 for the people count.</p>
            <template id="mrpTpl">
                <div class="mrp-row" data-prep>
                    <input class="ic-input" list="mrpRecipes" autocomplete="off" data-prep-name name="preparations[__I__][name]" maxlength="150" placeholder="e.g. Coffee" aria-label="Preparation">
                    <div class="mrp-num">
                        <input class="ic-input" type="number" min="1" step="1" inputmode="numeric" data-prep-people name="preparations[__I__][people]" placeholder="0" aria-label="Number of people">
                        <i class="bi bi-people" aria-hidden="true"></i>
                    </div>
                    <button type="button" class="mrp-del" data-prep-del aria-label="Remove preparation" title="Remove"><i class="bi bi-x-lg"></i></button>
                </div>
            </template>
            <div class="ic-fields">
                <div>
                    <label class="ic-label" for="required_date">Needed on</label>
                    <input class="ic-input" type="date" id="required_date" name="required_date" value="{{ $v('required_date') }}" required>
                </div>
                <div>
                    <label class="ic-label" for="required_time">Time</label>
                    <input class="ic-input" type="time" id="required_time" name="required_time" value="{{ $v('required_time') ? substr($v('required_time'), 0, 5) : '' }}">
                </div>
                <div>
                    <label class="ic-label" for="department">Section</label>
                    <select class="ic-select" id="department" name="department">
                        @foreach(\App\Models\MaterialRequest::DEPARTMENTS as $k => $l)
                            <option value="{{ $k }}" @selected($v('department', 'kitchen') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if($recipes->isNotEmpty() && ! $mr)
                <div class="ic-note" style="margin-top:10px">
                    Have a standard recipe? <select class="ic-select" id="recipeSuggest" style="display:inline-block;width:auto;min-height:38px">
                        <option value="">Suggest quantities from…</option>
                        @foreach($recipes as $rc)<option value="{{ $rc->id }}" @selected(($prefill['recipe_id'] ?? null) == $rc->id)>{{ $rc->name }} (v{{ $rc->version }}){{ $rc->isVerified() ? ' ✓ Verified' : '' }}</option>@endforeach
                    </select>
                    <span>(you can still change every quantity)</span>
                </div>
            @endif
            @if($suggestion)
                <div class="ic-banner" style="margin-top:10px"><i class="bi bi-lightbulb"></i>
                    <span>Quantities suggested from <strong>{{ $suggestion['recipe'] }}</strong> v{{ $suggestion['version'] }} for {{ $suggestion['guests'] }} people. Check and change as needed.</span></div>
            @endif
        </div>

        {{-- Step 3: materials --}}
        <div class="ic-card mr-step" id="mrStep3" style="--acc:var(--ef-emerald)">
            <div class="mr-sh"><span class="mr-n">3</span><div><h2><i class="bi bi-basket"></i> Materials</h2><small>Items and quantities to take from the store</small></div></div>
            <div class="mrh-note" id="hallNote" hidden aria-live="polite"></div>
            @if(! empty($quickItems['recent']) || ! empty($quickItems['frequent']))
                <div style="margin-bottom:10px">
                    <span class="ic-label">Tap to add</span>
                    <div class="ic-tabs" style="flex-wrap:wrap">
                        @foreach(collect($quickItems['frequent'])->merge($quickItems['recent'])->unique('id')->take(12) as $q)
                            <button type="button" class="ic-tab" data-quick="{{ $q['id'] }}"><i class="bi bi-plus"></i> {{ $q['name'] }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            @include('inventory._grid', [
                'mode' => 'request', 'catalog' => $catalog, 'lines' => $lines,
                'storageKey' => $mr ? null : 'ic-request-draft-' . auth()->id(), 'vendorSelect' => null,
            ])
            <div style="margin-top:12px">
                <label class="ic-label" for="notes">Notes for the approver</label>
                <input class="ic-input" id="notes" name="notes" value="{{ $v('notes') }}" maxlength="1000">
            </div>
        </div>

        <div class="ic-sticky">
            <span class="mr-bar-sum"><b><span id="icRows">0</span> item(s)</b><small data-bar-for>Choose what it is for</small></span>
            <button type="submit" name="action" value="draft" class="ic-btn"><i class="bi bi-save"></i> Save draft</button>
            <button type="submit" name="action" value="submit" class="ic-btn ic-btn--gold"><i class="bi bi-send"></i> Send for approval</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(function () {
    const radios = document.querySelectorAll('[data-source]');
    function show() {
        const v = document.querySelector('[data-source]:checked')?.value || 'other';
        document.querySelectorAll('[data-for]').forEach(el => el.style.display = el.dataset.for === v ? '' : 'none');
        radios.forEach(r => r.closest('label').classList.toggle('--on', r.checked));
    }
    radios.forEach(r => r.addEventListener('change', show));
    show();
    const date = document.getElementById('required_date');

    /* ── Preparations: each with its own number of people ── */
    const list = document.getElementById('mrpList');
    let nextPrep = {{ count($preps) }};
    const rows = () => [...list.querySelectorAll('[data-prep]')];
    const maxPeople = () => Math.max(0, ...rows().map(r => parseInt(r.querySelector('[data-prep-people]').value, 10) || 0));
    function summarise() {
        const filled = rows().filter(r => r.querySelector('input').value.trim() || r.querySelector('[data-prep-people]').value);
        const m = maxPeople();
        document.getElementById('mrpSum').textContent = filled.length > 1
            ? filled.length + ' preparations' + (m ? ' · up to ' + m + ' people' : '') : '';
    }
    document.getElementById('mrpAdd').addEventListener('click', () => {
        const prev = rows().map(r => r.querySelector('[data-prep-people]')).filter(p => p.value).pop();
        list.insertAdjacentHTML('beforeend', document.getElementById('mrpTpl').innerHTML.replaceAll('__I__', String(nextPrep++)));
        // new preparation serves the same people: copy the last count (stays automatic if that one was)
        const np = list.lastElementChild.querySelector('[data-prep-people]');
        if (prev) { np.value = prev.value; if (prev.dataset.auto) np.dataset.auto = '1'; }
        list.lastElementChild.querySelector('input').focus();
        summarise();
    });
    list.addEventListener('click', e => {
        const b = e.target.closest('[data-prep-del]');
        if (!b) return;
        const row = b.closest('[data-prep]');
        if (rows().length > 1) row.remove();
        else row.querySelectorAll('input').forEach(i => i.value = '');   // keep one (empty) row
        summarise();
    });
    list.addEventListener('input', summarise);
    summarise();

    /* ── Hall order: pre-fill time, preparations (final menu) and materials (matching recipes) ── */
    const PREFILL_URL = @json(route('inventory.material-requests.hall-prefill', ['booking' => '__B__']));
    const note = document.getElementById('hallNote');
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const prepsEmpty = () => rows().every(r => !r.querySelector('input').value.trim());
    function setPreps(preps) {
        list.querySelectorAll('[data-prep]').forEach(r => r.remove());
        preps.forEach(p => {
            list.insertAdjacentHTML('beforeend', document.getElementById('mrpTpl').innerHTML.replaceAll('__I__', String(nextPrep++)));
            const r = list.lastElementChild;
            r.querySelector('input').value = p.name;
            r.querySelector('[data-prep-people]').value = p.people || '';
        });
        summarise();
    }
    function showNote(d, applied) {
        const parts = [];
        if (d.recipes.length) parts.push('<i class="bi bi-magic"></i> <b>' + (applied ? 'Filled from recipes' : 'Recipe quantities ready') + ':</b> ' +
            d.recipes.map(r => esc(r.menu) + (r.menu !== r.recipe ? ' → ' + esc(r.recipe) : '') + ' × ' + r.people).join(', ') + '. Check and edit as needed.');
        if (d.no_recipe.length) parts.push('<span class="--warn">No recipe yet: ' + esc(d.no_recipe.join(', ')) + ' — add their materials below.</span>');
        if (d.no_ingredients?.length) parts.push('<span class="--warn">Recipe has no ingredients yet: ' + esc(d.no_ingredients.join(', ')) + ' — add their materials below.</span>');
        if (d.unchecked?.length) parts.push('<span class="--warn">Not checked by the kitchen yet: ' + esc(d.unchecked.join(', ')) + '. Please check the quantities before sending.</span>');
        if (d.unlinked.length) parts.push('<span class="--warn">Pick by hand (not matched to a stock item): ' + esc(d.unlinked.join('; ')) + '</span>');
        if (!d.has_menu) parts.push('<span class="--warn">This order has no final menu yet. <a href="' + esc(d.menu_url) + '" target="_blank" rel="noopener">Add the menu</a> to get preparations and recipe quantities filled in.</span>');
        note.innerHTML = parts.map(p => '<div>' + p + '</div>').join('');
        note.hidden = !parts.length;
    }
    async function hallPrefill(id) {
        note.hidden = true;
        if (!id) return;
        let d;
        try {
            const r = await fetch(PREFILL_URL.replace('__B__', encodeURIComponent(id)), {headers: {Accept: 'application/json'}});
            if (!r.ok) return;
            d = await r.json();
        } catch (_) { return; }
        if (String(document.getElementById('hall_booking_id').value) !== String(d.booking_id)) return;   // changed meanwhile
        if (d.required_date) date.value = d.required_date;
        const time = document.getElementById('required_time');
        if (d.required_time && !time.value) time.value = d.required_time;
        if (d.preparations.length && prepsEmpty()) setPreps(d.preparations);
        else if (d.people) rows().forEach(r => { const p = r.querySelector('[data-prep-people]'); if (!p.value) p.value = d.people; });
        summarise();
        const grid = window.icGrids?.request;
        const lines = d.lines.map(l => ({...l, note: 'From recipe: ' + l.from.join(', ')}));
        if (lines.length && grid) {
            if (!grid.filledCount()) { grid.setLines(lines); showNote(d, true); return; }
            showNote(d, false);
            const b = document.createElement('div');
            b.innerHTML = '<button type="button" class="ic-btn ic-btn--sm ic-btn--gold"><i class="bi bi-arrow-repeat"></i> Replace materials with recipe quantities</button>';
            b.querySelector('button').onclick = () => { grid.setLines(lines); showNote(d, true); };
            note.appendChild(b);
            return;
        }
        showNote(d, false);
    }
    document.getElementById('hall_booking_id')?.addEventListener('change', e => hallPrefill(e.target.value));

    ['meal_entry_id', 'hall_booking_id'].forEach(id => document.getElementById(id)?.addEventListener('change', e => {
        const o = e.target.selectedOptions[0];
        if (o?.dataset.date) date.value = o.dataset.date;
        if (o?.dataset.guests) rows().forEach(r => { const p = r.querySelector('[data-prep-people]'); if (!p.value) p.value = o.dataset.guests; });
        summarise();
    }));
    /* ── People from the meal register entry (company + meal) ── */
    const entrySel = document.getElementById('meal_entry_id'), mealSel = document.getElementById('meal_type');
    function mealPeople() {
        const o = entrySel?.selectedOptions[0]; if (!o?.dataset.counts) return;
        let counts = {}; try { counts = JSON.parse(o.dataset.counts); } catch (_) {}
        if (!counts[mealSel.value]) { const k = Object.keys(counts).find(k => counts[k] > 0); if (k) mealSel.value = k; }
        const n = counts[mealSel.value]; if (!n) return;
        rows().forEach(r => { const p = r.querySelector('[data-prep-people]'); if (!p.value || p.dataset.auto) { p.value = n; p.dataset.auto = '1'; } });
        summarise(); loadRecipes();
    }
    entrySel?.addEventListener('change', mealPeople); mealSel?.addEventListener('change', mealPeople);
    list.addEventListener('input', e => { if (e.target.matches('[data-prep-people]')) delete e.target.dataset.auto; });

    /* ── Preparation = standard recipe → load its materials for the people count ── */
    const RECIPES = @json($recipeNames->mapWithKeys(fn ($r) => [mb_strtolower($r->name) => $r->id]));
    const LINES_URL = @json(route('inventory.material-requests.recipe-lines'));
    let autoGrid = false, seq = 0, tmr;
    document.querySelector('[data-ic-grid], .ic-grid')?.addEventListener('input', () => { autoGrid = false; });
    function loadRecipes() { clearTimeout(tmr); tmr = setTimeout(doLoad, 350); }
    const tell = html => { note.innerHTML = html; note.hidden = false; };
    const warn = t => '<div><span class="--warn">' + t + '</span></div>';
    async function doLoad() {
        const typed = rows().map(r => ({row: r, name: r.querySelector('[data-prep-name]').value.trim(), people: parseInt(r.querySelector('[data-prep-people]').value, 10) || 0})).filter(x => x.name);
        const want = typed.filter(x => x.people > 0);
        const noPeople = typed.filter(x => !x.people).map(x => x.name);
        const askPeople = noPeople.length ? warn('<i class="bi bi-people"></i> Enter the number of people for ' + esc(noPeople.join(', ')) + ' to list its materials.') : '';
        const my = ++seq;
        if (!want.length) { if (askPeople) tell(askPeople); return; }
        const res = await Promise.all(want.map(w => {
            const id = RECIPES[w.name.toLowerCase()];
            return fetch(LINES_URL + '?' + (id ? 'recipe_id=' + id : 'name=' + encodeURIComponent(w.name)) + '&guest_count=' + w.people, {headers: {Accept: 'application/json'}})
                .then(r => r.ok ? r.json() : {failed: true}).catch(() => ({failed: true}));
        }));
        if (my !== seq) return;
        const merged = new Map();
        res.forEach(d => (d.lines || []).forEach(l => {
            const k = l.inventory_item_id + '|' + l.unit, m = merged.get(k);
            if (m) { m.quantity = +(m.quantity + l.quantity).toFixed(3); m.from.push(d.recipe); }
            else merged.set(k, {...l, from: [d.recipe]});
        }));
        const lines = [...merged.values()].map(l => ({...l, note: 'From recipe: ' + [...new Set(l.from)].join(', ')}));
        const pick = f => want.filter((w, i) => f(res[i])).map(w => w.name);
        const failed = pick(d => d.failed), missing = pick(d => !d.failed && !d.recipe && !d.choices?.length), empty = pick(d => d.recipe && !d.lines.length);
        const unchecked = [...new Set(res.filter(d => d.recipe && d.lines.length && !d.checked).map(d => d.recipe))];
        const byHand = [...new Set(res.flatMap(d => d.unlinked || []))];
        const extra = askPeople
            + (unchecked.length ? warn('<i class="bi bi-exclamation-triangle"></i> Not checked by the kitchen yet: ' + esc(unchecked.join(', ')) + '. Please check the quantities before sending.') : '')
            + (byHand.length ? warn('Add by hand: ' + esc(byHand.join('; '))) : '')
            + (empty.length ? warn('The recipe has no quantities: ' + esc(empty.join(', ')) + '. Add its materials below.') : '')
            + (missing.length ? warn('No recipe found for ' + esc(missing.join(', ')) + '. Add its materials below.') : '')
            + (failed.length ? warn('Could not load the recipe for ' + esc(failed.join(', ')) + '. Check the internet and try again.') : '');
        // a name that fits several recipes: the user picks, we never guess
        const addChoices = () => want.forEach((w, i) => {
            if (!res[i].choices?.length) return;
            const box = document.createElement('div');
            box.className = 'mrp-choices';
            box.innerHTML = '<span>Which “' + esc(w.name) + '”?</span>' + res[i].choices.map(c => '<button type="button" class="ic-btn ic-btn--sm">' + esc(c) + '</button>').join('');
            box.querySelectorAll('button').forEach((b, n) => b.onclick = () => { w.row.querySelector('[data-prep-name]').value = res[i].choices[n]; summarise(); doLoad(); });
            note.prepend(box);
        });
        const grid = window.icGrids?.request; if (!grid) return;
        if (!lines.length) {
            if (autoGrid && !failed.length) grid.setLines([]);   // do not leave the previous recipe's materials under a new name
            tell(extra); addChoices(); return;
        }
        const say = applied => {
            tell('<div><i class="bi bi-magic"></i> <b>' + (applied ? 'Materials loaded from recipes' : 'Recipe quantities ready') + ':</b> '
                + want.filter((w, i) => res[i].lines?.length).map(w => esc(w.name) + ' × ' + w.people).join(', ') + '. Check and edit as needed.</div>' + extra);
            addChoices();
        };
        if (!grid.filledCount() || autoGrid) { grid.setLines(lines); autoGrid = true; say(true); return; }
        say(false);
        const b = document.createElement('div');
        b.innerHTML = '<button type="button" class="ic-btn ic-btn--sm ic-btn--gold"><i class="bi bi-arrow-repeat"></i> Replace materials with recipe quantities</button>';
        b.querySelector('button').onclick = () => { grid.setLines(lines); autoGrid = true; say(true); };
        note.appendChild(b);
    }
    list.addEventListener('change', e => { if (e.target.matches('[data-prep-name], [data-prep-people]')) loadRecipes(); });
    list.addEventListener('input', e => { if (e.target.matches('[data-prep-name]') && RECIPES[e.target.value.trim().toLowerCase()]) loadRecipes(); if (e.target.matches('[data-prep-people]')) loadRecipes(); });
    if (entrySel?.value) {   // count pre-filled from the meal entry stays "automatic" until the user types their own
        let c = {}; try { c = JSON.parse(entrySel.selectedOptions[0]?.dataset.counts || '{}'); } catch (_) {}
        rows().forEach(r => { const p = r.querySelector('[data-prep-people]'); if (!p.value || +p.value === +c[mealSel.value]) p.dataset.auto = '1'; });
        if (!rows().some(r => r.querySelector('[data-prep-people]').value)) mealPeople();
    }


    /* ── Progress tracker + bottom-bar summary ── */
    const tk = n => document.querySelector('[data-tk="' + n + '"]');
    function track() {
        const src = document.querySelector('[data-source]:checked')?.value;
        const pick = id => { const el = document.getElementById(id); return el?.value ? (el.selectedOptions?.[0]?.text || el.value) : ''; };
        const who = t => { const p = t.split(' · '); return (p[1] || p[0] || '').trim(); };   // "Sat 28 Nov · Client · 50 guests" → Client
        const forTxt = src === 'meal' ? who(pick('meal_entry_id')) : src === 'hall' ? who(pick('hall_booking_id')) : (document.getElementById('purpose')?.value || '');
        const d1 = !!forTxt.trim();
        const preps = rows().filter(r => r.querySelector('[data-prep-name]').value.trim()).length;
        const d2 = !!date.value && (src === 'other' || preps > 0);
        // only rows with an item count — the blank starter rows do not
        const items = [...document.querySelectorAll('form[data-ic-form] [data-f=inventory_item_id]')].filter(i => i.value || i.closest('.ic-row')?.querySelector('.ic-item-input')?.value.trim()).length;
        document.getElementById('icRows').textContent = items;
        [[1, d1, d1 ? forTxt : 'not chosen'], [2, d2, preps ? preps + ' dish' + (preps > 1 ? 'es' : '') + (maxPeople() ? ' · ' + maxPeople() + ' ppl' : '') : (date.value ? 'needed ' + date.value : '—')], [3, items > 0, items ? items + ' item' + (items > 1 ? 's' : '') : 'none yet']]
            .forEach(([n, done, sub]) => { const t = tk(n); t.classList.toggle('--done', done); t.querySelector('[data-tk-s]').textContent = sub; });
        const bf = document.querySelector('[data-bar-for]');
        if (bf) bf.textContent = d1 ? 'For ' + forTxt + (date.value ? ' · ' + new Date(date.value + 'T00:00').toLocaleDateString('en-IN', {day: 'numeric', month: 'short'}) : '') : 'Choose what it is for';
    }
    document.querySelector('form[data-ic-form]').addEventListener('input', track);
    document.querySelector('form[data-ic-form]').addEventListener('change', track);
    document.addEventListener('ic-grid-total', () => setTimeout(track, 0));
    // Phone: bring the item box to the top so its search list is visible above the keyboard
    document.getElementById('mrStep3').addEventListener('focusin', e => {
        if (!e.target.matches('.ic-item-input') || !window.matchMedia('(max-width:767.98px)').matches) return;
        setTimeout(() => { if (document.activeElement === e.target) e.target.scrollIntoView({block: 'start', behavior: 'smooth'}); }, 250);
    });
    track();
    document.querySelectorAll('[data-quick]').forEach(b => b.addEventListener('click', () => window.icGrids?.request?.addItem(b.dataset.quick)));
    document.getElementById('recipeSuggest')?.addEventListener('change', e => {
        if (!e.target.value) return;
        const u = new URL(window.location.href);
        u.searchParams.set('recipe_id', e.target.value);
        if (maxPeople()) u.searchParams.set('guest_count', maxPeople());
        window.location = u.toString();
    });
})();
</script>
@endpush
</x-admin-layout>
