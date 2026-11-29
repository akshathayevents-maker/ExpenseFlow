{{--
  Branded confirm dialog (replaces window.confirm). Any form opts in with:
    data-confirm-title="Cancel this plan?"  data-confirm-what="PP-00006 · 2 items"
    data-confirm-points='["It stops here…","Stock is not affected…"]'  (JSON list: what happens)
    data-confirm-ok="Yes, cancel plan"  data-confirm-tone="bad|warn|ok"
  Include once per page: @include('inventory._confirm')
--}}
@once
@push('styles')
<style>
.efc{border:0;padding:0;border-radius:18px;max-width:440px;width:calc(100% - 32px);background:var(--ef-surface);color:var(--ef-ink);box-shadow:0 24px 60px rgba(0,0,0,.28)}
.efc::backdrop{background:rgba(19,17,16,.55);backdrop-filter:blur(2px)}
.efc[open]{animation:efcIn .18s ease-out}
@keyframes efcIn{from{opacity:0;transform:translateY(10px) scale(.98)}to{opacity:1;transform:none}}
.efc-b{padding:22px 22px 6px;display:flex;gap:14px}
.efc-ic{flex:0 0 auto;width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;background:color-mix(in srgb,var(--t) 12%,transparent);color:var(--t)}
.efc[data-tone=bad]{--t:var(--ef-danger)}.efc[data-tone=warn]{--t:color-mix(in srgb,var(--ef-amber) 80%,#000)}.efc[data-tone=ok]{--t:var(--ef-emerald)}
.efc h2{margin:2px 0 2px;font-size:1.1rem;font-weight:800}
.efc-what{font-size:.82rem;color:var(--ef-muted);font-weight:650}
.efc ul{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:7px}
.efc li{display:flex;gap:8px;font-size:.86rem;line-height:1.4;color:var(--ef-ink-2)}
.efc li::before{content:"";flex:0 0 auto;width:6px;height:6px;border-radius:50%;margin-top:7px;background:var(--t)}
.efc-f{display:flex;gap:8px;justify-content:flex-end;padding:16px 22px 20px}
.efc-f button{min-height:44px;padding:8px 16px;border-radius:11px;font-weight:800;font-size:.88rem;cursor:pointer;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink)}
.efc-f .--go{border:0;background:var(--t);color:#fff}
@media (max-width:479.98px){.efc{margin:auto auto 12px}.efc-f{flex-direction:column-reverse}.efc-f button{width:100%}}
</style>
@endpush
<dialog class="efc" id="efConfirm" aria-labelledby="efcTitle">
    <div class="efc-b">
        <span class="efc-ic"><i class="bi bi-exclamation-triangle-fill" data-efc-icon></i></span>
        <div style="min-width:0"><h2 id="efcTitle" data-efc-title></h2><div class="efc-what" data-efc-what></div><ul data-efc-points></ul></div>
    </div>
    <div class="efc-f">
        <button type="button" data-efc-no autofocus>Keep it</button>
        <button type="button" class="--go" data-efc-ok></button>
    </div>
</dialog>
@push('scripts')
<script>
(() => {
    const dlg = document.getElementById('efConfirm'); if (!dlg) return;
    let pending = null;
    const icons = {bad: 'bi-exclamation-octagon-fill', warn: 'bi-exclamation-triangle-fill', ok: 'bi-check-circle-fill'};
    document.addEventListener('submit', e => {
        const f = e.target.closest('form[data-confirm-title]');
        if (!f || f.dataset.confirmed) return;
        e.preventDefault(); pending = f;
        const tone = f.dataset.confirmTone || 'bad';
        dlg.dataset.tone = tone;
        dlg.querySelector('[data-efc-icon]').className = 'bi ' + (icons[tone] || icons.bad);
        dlg.querySelector('[data-efc-title]').textContent = f.dataset.confirmTitle;
        dlg.querySelector('[data-efc-what]').textContent = f.dataset.confirmWhat || '';
        const ul = dlg.querySelector('[data-efc-points]'); ul.innerHTML = '';
        let pts = []; try { pts = JSON.parse(f.dataset.confirmPoints || '[]'); } catch (_) {}
        pts.forEach(t => { const li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
        dlg.querySelector('[data-efc-ok]').textContent = f.dataset.confirmOk || 'Confirm';
        dlg.showModal();
    }, true);
    dlg.querySelector('[data-efc-no]').addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });   // click outside = keep
    dlg.querySelector('[data-efc-ok]').addEventListener('click', () => {
        if (!pending) return;
        const f = pending; pending = null; f.dataset.confirmed = '1'; dlg.close();
        f.requestSubmit ? f.requestSubmit() : f.submit();
    });
})();
</script>
@endpush
@endonce
