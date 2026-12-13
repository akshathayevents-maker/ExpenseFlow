{{--
  Shared colour language: dark gold hero + tinted tiles. Used by reports, opening stock, purchase entry and the approval boards.
  Hero:  <section class="ac-hero"><span class="ac-ic"><i/></span><div class="ac-t"><h1/><p/></div><div class="ac-act">…</div><div class="ac-kpis"><div><small/><b/><em/></div>…</div></section>
  Tiles: <div class="ac-tiles"><a class="ac-tile --ok"><small><i/>Label</small><b>12</b><em>note</em></a>…</div>
  Tones: --ok --gold --warn --bad --info --teal --grey (set --acc; usable on any element).
--}}
@once
@push('styles')
<style>
.ac-page{display:flex;flex-direction:column;gap:14px;max-width:none}
.ac-page>*{margin-bottom:0}
.ac-hero,.ac-tile,.ac-sec{--acc:var(--ef-gold)}
[class*=ac-].--ok{--acc:var(--ef-emerald)}[class*=ac-].--gold{--acc:var(--ef-gold)}[class*=ac-].--warn{--acc:var(--ef-amber)}[class*=ac-].--bad{--acc:var(--ef-danger)}
[class*=ac-].--info{--acc:var(--ef-info)}[class*=ac-].--teal{--acc:var(--ef-teal)}[class*=ac-].--grey{--acc:var(--ef-bluegray)}
.ac-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 14px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--acc) 26%,var(--ef-ink)))}
.ac-ic{flex:0 0 46px;width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:1.35rem;background:rgba(255,255,255,.09);color:var(--ef-gold-hi)}
.ac-t{flex:1 1 240px;min-width:0}
.ac-t h1{margin:0;font-size:1.35rem;font-weight:800;color:#fff;line-height:1.2}
.ac-t p{margin:3px 0 0;font-size:.84rem;color:rgba(255,255,255,.75)}
.ac-back{font-size:.78rem;font-weight:700;color:var(--ef-gold-hi);text-decoration:none}.ac-back:hover{color:#fff}
.ac-act{display:flex;flex-wrap:wrap;gap:8px}
.ac-b{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 15px;border-radius:11px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.07);color:#fff;font-weight:750;font-size:.86rem;text-decoration:none;white-space:nowrap;cursor:pointer}
.ac-b:hover{background:rgba(255,255,255,.15);color:#fff}
.ac-b.--main{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}.ac-b.--main:hover{background:var(--ef-gold-hi)}
.ac-kpis{flex:1 0 100%;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.ac-kpis>div{padding:10px 14px;border-radius:12px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.09);min-width:0}
.ac-kpis small{display:block;font-size:.72rem;font-weight:700;color:rgba(255,255,255,.68)}
.ac-kpis b{display:block;font-size:1.3rem;font-weight:800;line-height:1.25;color:#fff;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.ac-kpis em{display:block;font-style:normal;font-size:.74rem;color:rgba(255,255,255,.62)}
.ac-kpis .ac-bar{margin:7px 0 4px;background:rgba(255,255,255,.16)}
.ac-kpis .--up{color:#ffb4ad}.ac-kpis .--down{color:#8fe0c4}
/* period pills */
.ac-per{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;align-items:center}.ac-per::-webkit-scrollbar{display:none}
.ac-per a{flex:0 0 auto;padding:7px 14px;border-radius:999px;border:1px solid var(--ef-border-strong);background:var(--ef-surface);font-size:.8rem;font-weight:750;color:var(--ef-ink-2);text-decoration:none}
.ac-per a:hover{border-color:var(--ef-gold)}
.ac-per a.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
/* connected, tinted tiles */
.ac-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden;box-shadow:var(--ef-shadow)}
.ac-tile{display:block;min-width:0;padding:12px 15px;background:linear-gradient(color-mix(in srgb,var(--acc) 8%,transparent),color-mix(in srgb,var(--acc) 8%,transparent)),var(--ef-surface);border-top:3px solid var(--acc);color:var(--ef-ink);text-decoration:none}
a.ac-tile:hover{background:linear-gradient(color-mix(in srgb,var(--acc) 15%,transparent),color-mix(in srgb,var(--acc) 15%,transparent)),var(--ef-surface);color:var(--ef-ink)}
.ac-tile small{display:flex;align-items:center;gap:6px;font-size:.76rem;font-weight:750;color:var(--ef-ink-2)}.ac-tile small .bi{color:var(--acc);font-size:.95rem}
.ac-tile b{display:block;margin-top:2px;font-size:1.4rem;font-weight:800;line-height:1.25;color:color-mix(in srgb,var(--acc) 72%,#000);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.ac-tile em{display:block;font-style:normal;font-size:.75rem;color:var(--ef-muted)}
.ac-tile.--on{background:linear-gradient(color-mix(in srgb,var(--acc) 20%,transparent),color-mix(in srgb,var(--acc) 20%,transparent)),var(--ef-surface);box-shadow:inset 0 -3px 0 var(--acc)}
.ac-bar{display:block;height:5px;margin-top:7px;border-radius:5px;background:color-mix(in srgb,var(--acc) 18%,var(--ef-surface));overflow:hidden}.ac-bar>i{display:block;height:100%;border-radius:inherit;background:var(--acc)}
/* panel with a coloured heading */
.ac-sec{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;min-width:0}
.ac-sh{display:flex;flex-wrap:wrap;align-items:center;gap:4px 9px;padding:11px 16px;border-bottom:1px solid var(--ef-border);background:color-mix(in srgb,var(--acc) 7%,var(--ef-surface));font-size:.95rem;font-weight:800;color:var(--ef-ink);margin:0}
.ac-sh>.bi{color:var(--acc);font-size:1.05rem}
.ac-sh small{margin-left:auto;font-size:.76rem;font-weight:650;color:var(--ef-muted)}
/* collapsed filters */
.ac-flt>summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:8px;padding:11px 16px;font-size:.86rem;font-weight:750;color:var(--ef-ink-2)}
.ac-flt>summary::-webkit-details-marker{display:none}.ac-flt>summary>.bi:first-child{color:var(--ef-gold)}
.ac-flt>summary>.bi:last-child{margin-left:auto;transition:transform .15s}.ac-flt[open]>summary>.bi:last-child{transform:rotate(180deg)}
.ac-n{padding:1px 8px;border-radius:999px;background:var(--ef-gold);color:var(--ef-ink);font-size:.72rem;font-weight:800}
@media (max-width:767.98px){
  .ac-hero{padding:14px}.ac-t h1{font-size:1.2rem}.ac-ic{flex-basis:40px;width:40px;height:40px;font-size:1.15rem}
  .ac-t{flex:1 1 0}.ac-act{flex:1 0 100%}.ac-act .ac-b{flex:1 1 auto}
  .ac-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ac-kpis b{font-size:1.1rem}
  .ac-tiles{grid-template-columns:repeat(2,minmax(0,1fr))}.ac-tile b{font-size:1.2rem}.ac-tiles>:last-child:nth-child(odd){grid-column:1/-1}
}
@media print{.ac-act,.ac-per,.ac-flt{display:none!important}}
</style>
@endpush
@endonce
