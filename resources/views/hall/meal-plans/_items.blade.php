{{--
    Dishes in a meal plan: add / edit / remove / reorder. Typing suggests names from the menu catalogue,
    recipes and other plans. Pasting several lines adds one dish per line.
    $items: current dish names.
--}}
@php $items = array_values(old('items', $items ?? [])); @endphp
@push('styles')
<style>
.mpi-list{display:flex;flex-direction:column;gap:8px}
.mpi-row{display:grid;grid-template-columns:28px minmax(0,1fr) auto;gap:8px;align-items:center}
.mpi-num{font-size:.78rem;font-weight:700;color:var(--ef-faint);text-align:right;font-variant-numeric:tabular-nums}
.mpi-row .ef-mpf-input{min-height:46px;font-size:16px}
.mpi-acts{display:flex;gap:2px}
.mpi-btn{width:40px;height:44px;border:0;background:none;border-radius:10px;color:var(--ef-faint);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:1rem}
.mpi-btn:hover{background:rgba(20,20,18,.05);color:var(--ef-ink)}
.mpi-btn--del:hover{color:var(--ef-danger)}
.mpi-btn:disabled{opacity:.3;cursor:default;background:none}
@media (max-width:520px){.mpi-row{grid-template-columns:22px minmax(0,1fr) auto}.mpi-btn{width:34px}.mpi-up{display:none!important}}
.mpi-foot{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:10px}
.mpi-add{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:8px 14px;border:1.5px dashed var(--ef-border-strong);border-radius:11px;background:none;color:var(--ef-ink);font-weight:680;font-size:.86rem;cursor:pointer}
.mpi-add:hover{border-color:var(--ef-gold);color:var(--ef-gold)}
.mpi-count{margin-left:auto;font-size:.78rem;color:var(--ef-muted)}
.mpi-empty{font-size:.84rem;color:var(--ef-muted);padding:4px 0}
/* recipe state under each dish */
.mpi-st{grid-column:2/-1;display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;font-size:.8rem;color:var(--ef-muted);padding:0 2px 6px}
.mpi-st[hidden]{display:none}
.mpi-st b{font-weight:700;display:inline-flex;align-items:center;gap:5px}
.mpi-st.--ready b{color:var(--ef-emerald)}
.mpi-st.--unchecked b,.mpi-st.--empty b{color:#7D5218}
.mpi-st.--none b,.mpi-st.--err b{color:var(--ef-danger)}
.mpi-st a,.mpi-st button{display:inline-flex;align-items:center;gap:5px;min-height:36px;padding:4px 12px;border:1px solid var(--ef-border-strong);border-radius:10px;background:var(--ef-surface);color:var(--ef-ink);font:inherit;font-weight:680;text-decoration:none;cursor:pointer}
.mpi-st a:hover,.mpi-st button:hover{border-color:var(--ef-gold)}
.mpi-st button.--add{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.mpi-st button:disabled{opacity:.5;cursor:default}
@media (max-width:767.98px){.mpi-st a,.mpi-st button{min-height:44px}}
</style>
@endpush

<div class="ef-mpf-field">
    <label class="ef-mpf-label" id="mpiLabel">Dishes in this plan</label>
    <div class="mpi-list" id="mpiList" aria-labelledby="mpiLabel">
        @foreach($items as $n => $name)
            <div class="mpi-row" data-dish>
                <span class="mpi-num" data-n>{{ $n + 1 }}</span>
                <input class="ef-mpf-input" name="items[]" value="{{ $name }}" maxlength="150" list="mpiSuggest" autocomplete="off" aria-label="Dish {{ $n + 1 }}">
                <span class="mpi-acts">
                    <button type="button" class="mpi-btn mpi-up" data-up title="Move up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
                    <button type="button" class="mpi-btn mpi-btn--del" data-del title="Remove" aria-label="Remove dish"><i class="bi bi-trash3"></i></button>
                </span>
                <div class="mpi-st" data-st hidden aria-live="polite"></div>
            </div>
        @endforeach
    </div>
    <div class="mpi-empty" id="mpiEmpty" @if($items) hidden @endif>No dishes yet — add the first one.</div>
    <div class="mpi-foot">
        <button type="button" class="mpi-add" id="mpiAdd"><i class="bi bi-plus-lg"></i> Add dish</button>
        <span class="mpi-count" id="mpiCount"></span>
    </div>
    @error('items')<p class="ef-mpf-error">{{ $message }}</p>@enderror
    @foreach($errors->get('items.*') as $msgs)<p class="ef-mpf-error">{{ $msgs[0] }}</p>@endforeach
    <p class="ef-mpf-hint">Press Enter for the next dish. Paste a list (one dish per line) to add many at once. Used for the hall order's final menu and material requests. A dish with a recipe fills its materials by itself; without one they are added by hand.</p>
    <datalist id="mpiSuggest">
        @foreach($dishSuggestions as $d)<option value="{{ $d }}">@endforeach
    </datalist>
    <template id="mpiTpl">
        <div class="mpi-row" data-dish>
            <span class="mpi-num" data-n></span>
            <input class="ef-mpf-input" name="items[]" maxlength="150" list="mpiSuggest" autocomplete="off" aria-label="Dish">
            <span class="mpi-acts">
                <button type="button" class="mpi-btn mpi-up" data-up title="Move up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
                <button type="button" class="mpi-btn mpi-btn--del" data-del title="Remove" aria-label="Remove dish"><i class="bi bi-trash3"></i></button>
            </span>
            <div class="mpi-st" data-st hidden aria-live="polite"></div>
        </div>
    </template>
</div>

@push('scripts')
<script>
(() => {
    const list = document.getElementById('mpiList'); if (!list) return;
    const MAX = {{ \App\Models\MealPlan::MAX_ITEMS }};
    const rows = () => [...list.querySelectorAll('[data-dish]')];
    const nameOf = row => row.querySelector('input').value.trim().replace(/\s+/g, ' ');

    /* ── Which recipe will each dish use? (same matching as the material request) ── */
    const MATCH_URL = @json(route('hall.meal-plans.match-recipes')), ADD_URL = @json(route('kitchen.recipes.quick')), CSRF = @json(csrf_token());
    const known = new Map();   // dish name → answer
    let tmr;
    const post = (url, body) => fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF}, body: JSON.stringify(body)});
    const mk = (tag, text, props = {}) => Object.assign(document.createElement(tag), {textContent: text}, props);
    function paint(row) {
        const st = row.querySelector('[data-st]'), name = nameOf(row), m = known.get(name);
        if (!name || !m) { st.hidden = true; st.dataset.for = ''; return; }
        if (st.dataset.for === name + '|' + m.state) return;   // keep focus and messages while other rows change
        st.dataset.for = name + '|' + m.state;
        st.className = 'mpi-st --' + m.state; st.replaceChildren();
        const other = m.recipe && m.recipe.toLowerCase() !== name.toLowerCase() ? ' (' + m.recipe + ')' : '';
        const link = (t, href) => st.append(mk('a', t, {href, target: '_blank', rel: 'noopener'}));
        const head = t => st.append(mk('b', t));
        if (m.state === 'ready') head('✓ Recipe ready' + other);
        if (m.state === 'unchecked') { head('Recipe not checked yet' + other); link('Check recipe', m.show_url); }
        if (m.state === 'empty') { head('In recipes, no ingredients yet'); link('Add ingredients', m.edit_url); }
        if (m.state === 'none') {
            head('No recipe');
            const add = mk('button', '+ Add to recipes', {type: 'button', className: '--add'});
            add.onclick = () => addRecipe(row, name, add);
            st.append(add);
            if (m.similar.length) {
                st.append(mk('span', 'or use:'));
                m.similar.forEach(s => st.append(mk('button', s, {type: 'button', onclick: () => { row.querySelector('input').value = s; sync(); check(); }})));
            }
        }
        st.hidden = false;
    }
    async function check() {
        const ask = [...new Set(rows().map(nameOf).filter(n => n && !known.has(n)))];
        if (ask.length) {
            try {
                const r = await post(MATCH_URL, {names: ask});
                if (r.ok) (await r.json()).dishes.forEach(d => known.set(d.name, d));
            } catch (_) { /* offline: the plan can still be saved, only the hints are missing */ }
        }
        sync();
    }
    async function addRecipe(row, name, btn) {
        btn.disabled = true;
        let msg = 'Could not add it. Check the internet and try again.';
        try {
            const r = await post(ADD_URL, {name}), d = await r.json();
            if (r.ok) { known.delete(name); await check(); return; }
            msg = d.message || msg;
        } catch (_) { /* message below */ }
        btn.disabled = false;
        const st = row.querySelector('[data-st]');
        st.querySelector('[data-err]')?.remove();
        const e = mk('span', msg); e.dataset.err = ''; e.style.color = 'var(--ef-danger)'; st.append(e);
    }
    // back from the recipe tab: its state may have changed
    document.addEventListener('visibilitychange', () => { if (!document.hidden) { known.clear(); check(); } });
    function sync() {
        const r = rows();
        r.forEach((row, i) => {
            row.querySelector('[data-n]').textContent = i + 1;
            row.querySelector('input').setAttribute('aria-label', 'Dish ' + (i + 1));
            row.querySelector('[data-up]').disabled = i === 0;
            paint(row);
        });
        const filled = r.filter(x => x.querySelector('input').value.trim()).length;
        const none = r.filter(x => ['none', 'empty'].includes(known.get(nameOf(x))?.state)).length;
        document.getElementById('mpiCount').textContent = filled ? filled + (filled === 1 ? ' dish' : ' dishes') + (none ? ' · ' + none + ' without a full recipe' : '') : '';
        document.getElementById('mpiEmpty').hidden = r.length > 0;
        document.getElementById('mpiAdd').disabled = r.length >= MAX;
    }
    function add(value = '', after = null, focus = true) {
        if (rows().length >= MAX) return null;
        const row = document.getElementById('mpiTpl').content.firstElementChild.cloneNode(true);
        row.querySelector('input').value = value;
        after ? after.after(row) : list.appendChild(row);
        sync();
        if (focus) row.querySelector('input').focus();
        return row;
    }
    document.getElementById('mpiAdd').addEventListener('click', () => {
        const empty = rows().find(r => !r.querySelector('input').value.trim());
        empty ? empty.querySelector('input').focus() : add();
    });
    list.addEventListener('click', e => {
        const row = e.target.closest('[data-dish]'); if (!row) return;
        if (e.target.closest('[data-del]')) {
            const next = row.nextElementSibling || row.previousElementSibling;
            row.remove(); sync(); next?.querySelector('input').focus();
        } else if (e.target.closest('[data-up]') && row.previousElementSibling) {
            row.previousElementSibling.before(row); sync(); row.querySelector('[data-up]').focus();
        }
    });
    list.addEventListener('keydown', e => {
        if (e.key !== 'Enter' || !e.target.matches('input')) return;
        e.preventDefault();   // Enter = next dish, never submits the form
        const row = e.target.closest('[data-dish]');
        const next = row.nextElementSibling;
        if (next && !next.querySelector('input').value.trim()) next.querySelector('input').focus();
        else if (e.target.value.trim()) add('', row);
    });
    list.addEventListener('paste', e => {
        const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        const parts = text.split(/[\r\n]+/).map(s => s.replace(/^[\s\-\*•\d.)]+/, '').trim()).filter(Boolean);
        if (parts.length < 2 || !e.target.matches('input')) return;
        e.preventDefault();
        let row = e.target.closest('[data-dish]');
        const cur = e.target.value.trim();
        e.target.value = cur ? cur : parts.shift();
        parts.forEach(p => { row = add(p, row, false) || row; });
        check();
    });
    list.addEventListener('input', () => { sync(); clearTimeout(tmr); tmr = setTimeout(check, 500); });
    if (!rows().length) for (let i = 0; i < 3; i++) add('', null, false);
    sync(); check();
})();
</script>
@endpush
