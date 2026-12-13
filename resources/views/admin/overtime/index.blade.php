<x-admin-layout title="Overtime">
@php
    $tab = in_array(request('tab'), ['approved', 'all'], true) ? request('tab') : 'waiting';
    $pending = $records->where('request_status', 'pending')->sortBy('ot_date')->values();
    $approved = $records->where('request_status', 'approved');
    $monthStart = now()->startOfMonth();
    $thisMonth = $approved->filter(fn ($o) => $o->ot_date->gte($monthStart));
    $amt = fn ($o) => (float) ($o->approved_amount ?? $o->calculated_amount ?? 0);
    $unpaid = $approved->whereNull('paid_at');
    $shown = match ($tab) { 'approved' => $approved->sortByDesc('ot_date')->values(), 'all' => $records->sortByDesc('ot_date')->values(), default => $pending };
    $initials = fn ($n) => collect(explode(' ', trim((string) $n)))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $h = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $origin = fn ($o) => $o->origin === 'admin_recorded' ? 'Recorded by admin' : 'Asked by employee';
@endphp
@push('styles')
<style>
.ot{display:flex;flex-direction:column;gap:12px;max-width:none;container:ot / inline-size}
.ot-hero{border-radius:22px;padding:18px 20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:flex;flex-direction:column;gap:14px}
.ot-top{display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap}.ot-top>div{flex:1;min-width:0}
.ot-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.ot-hero h1{margin:2px 0 0;font-size:1.55rem;font-weight:850;color:#fff}
.ot-add{display:inline-flex;gap:7px;align-items:center;padding:9px 14px;border-radius:12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:#fff;font-weight:800;text-decoration:none;font-size:.84rem}
.ot-k{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.ot-k a,.ot-k div{padding:11px 13px;border-radius:14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#fff;text-decoration:none}
.ot-k strong{display:block;font-size:1.45rem;font-weight:850;line-height:1.1;font-variant-numeric:tabular-nums}.ot-k span{font-size:.74rem;color:rgba(255,255,255,.7)}
.ot-k .--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}.ot-k .--gold span{color:color-mix(in srgb,var(--ef-ink) 70%,transparent)}
.ot-tabs{display:flex;gap:4px;padding:4px;border-radius:12px;background:var(--ef-bg-subtle);border:1px solid var(--ef-border);align-self:flex-start}
.ot-tabs a{padding:7px 14px;border-radius:9px;font-weight:800;font-size:.82rem;color:var(--ef-muted);text-decoration:none}
.ot-tabs a.--on{background:var(--ef-surface);color:var(--ef-ink);box-shadow:var(--ef-shadow)}
.ot-tabs b{margin-left:4px;padding:0 6px;border-radius:999px;background:color-mix(in srgb,var(--ef-gold) 22%,transparent);font-size:.72rem;color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.ot-card{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;align-items:center;padding:12px 14px;border:1px solid var(--ef-border);border-left:4px solid var(--ef-gold);border-radius:16px;background:var(--ef-surface);box-shadow:var(--ef-shadow)}
.ot-mid2{min-width:0}
.ot-hrs{min-width:64px;padding:0 6px;height:64px;border-radius:16px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:var(--ef-ink);color:var(--ef-gold-hi)}
.ot-hrs strong{font-size:clamp(1rem,4vw,1.3rem);font-weight:850;line-height:1}.ot-hrs span{font-size:.62rem;font-weight:800;text-transform:uppercase;color:rgba(255,255,255,.6)}
.ot-mid{min-width:0}.ot-mid b{display:block;font-size:.98rem}
.ot-mid small{display:block;font-size:.78rem;color:var(--ef-muted)}
.ot-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:5px}
.ot-tag{font-size:.68rem;font-weight:800;padding:2px 8px;border-radius:999px;background:var(--ef-bg-subtle);color:var(--ef-ink-2)}
.ot-tag.--late{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.ot-tag.--big{background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.ot-why{margin:6px 0 0;font-size:.84rem;color:var(--ef-ink-2);font-style:italic;word-break:break-word}
.ot-go{display:inline-flex;gap:7px;align-items:center;padding:10px 16px;border-radius:12px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;text-decoration:none;white-space:nowrap}
.ot-list{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);overflow:hidden}
.ot-row{display:grid;grid-template-columns:36px minmax(0,1fr) 64px 100px 96px;gap:12px;align-items:center;padding:10px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.ot-row:first-child{border-top:0}.ot-row:hover{background:var(--ef-bg-subtle)}
.ot-av{width:36px;height:36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:.74rem;font-weight:850;background:var(--ef-ink);color:var(--ef-gold-hi)}
.ot-row b{font-size:.9rem}.ot-row small{display:block;font-size:.74rem;color:var(--ef-muted)}
.ot-r{text-align:right;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
.ot-chip{justify-self:end;font-size:.7rem;font-weight:800;padding:3px 9px;border-radius:999px;white-space:nowrap}
.ot-chip.--approved{background:color-mix(in srgb,var(--ef-emerald) 13%,transparent);color:var(--ef-emerald)}
.ot-chip.--paid{background:var(--ef-emerald);color:#fff}
.ot-chip.--pending{background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.ot-chip.--rejected{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.ot-chip.--cancelled{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.ot-empty{padding:30px 16px;text-align:center;border:1px dashed var(--ef-border);border-radius:16px;color:var(--ef-muted)}
.ot-empty .bi{display:block;font-size:1.8rem;color:var(--ef-emerald);margin-bottom:4px}
@media (max-width:639.98px){.ot-hero{padding:14px 16px}.ot-hero h1{font-size:1.25rem}.ot-add span{display:none}.ot-k strong{font-size:1.15rem}.ot-k span{font-size:.66rem}
  .ot-card{grid-template-columns:auto minmax(0,1fr);gap:8px 12px}.ot-mid2{grid-column:1/-1}.ot-mid2 .ot-tags{margin-top:0}.ot-go{grid-column:1/-1;justify-content:center}.ot-hrs{min-width:56px;height:56px}
  .ot-row{grid-template-columns:36px minmax(0,1fr) auto}.ot-row .ot-r.--h{display:none}.ot-row .ot-chip{grid-column:2/-1;justify-self:start}}
/* requests as one tight list; on laptop each one is a single line: hours · who and when · tags and reason · review */
.ot-cards{display:flex;flex-direction:column;gap:10px}
.ot-hrs{width:72px;min-width:72px;padding:0}.ot-hrs strong{font-size:1.15rem;font-variant-numeric:tabular-nums}
.ot-tag{border:1px solid var(--ef-border)}
@container ot (min-width:560px) and (max-width:819.98px){.ot-card{gap:4px 14px}.ot-hrs,.ot-go{grid-row:1/3}.ot-go{grid-column:3}.ot-mid2{grid-column:2;grid-row:2}}
@media (max-width:639.98px){.ot-hrs{width:60px;min-width:60px}.ot-hrs strong{font-size:1rem}.ot-go{padding:8px 14px}.ot-k span{line-height:1.3;display:block;margin-top:3px}}
@container ot (min-width:820px){
  .ot-cards{gap:0;border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
  .ot-card{grid-template-columns:auto minmax(190px,1fr) minmax(0,1.5fr) auto;gap:16px;padding:9px 14px;border:0;border-left:4px solid var(--ef-gold);border-radius:0;box-shadow:none}
  .ot-card+.ot-card{border-top:1px solid var(--ef-border)}
  .ot-card:hover{background:var(--ef-bg-subtle)}
  .ot-hrs{height:48px;border-radius:13px}
  .ot-tags{margin-top:0}.ot-why{margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .ot-go{padding:8px 14px;font-size:.86rem}
  .ot-hero{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:22px}
  .ot-top{display:contents}.ot-add{order:3}.ot-k{order:2}.ot-k a,.ot-k div{padding:9px 13px}
  .ot-row{grid-template-columns:36px minmax(180px,1fr) minmax(150px,1fr) 80px 130px 100px;padding:8px 14px}
  .ot-row .ot-sub{display:none}.ot-row .ot-org{display:block;font-size:.8rem;color:var(--ef-muted)}
}
.ot-org{display:none}
@container ot (min-width:820px){.ot-org{display:block}}
</style>
@endpush

<div class="ot">
    <section class="ot-hero">
        <div class="ot-top">
            <div><small>Approvals · Payroll</small><h1>Overtime</h1></div>
            <a href="{{ route('admin.overtime.create') }}" class="ot-add"><i class="bi bi-plus-lg"></i> <span>Record Historical Overtime</span></a>
        </div>
        <div class="ot-k">
            <a href="{{ route('admin.overtime.index') }}" class="{{ $pending->count() ? '--gold' : '' }}"><strong>{{ $pending->count() }}</strong><span>waiting · {{ $h($pending->sum('hours')) }} h</span></a>
            <div><strong>{{ $h($thisMonth->sum('hours')) }} h</strong><span>approved in {{ now()->format('F') }} · ₹{{ number_format($thisMonth->sum($amt), 0) }}</span></div>
            <a href="{{ route('admin.overtime.index', ['tab' => 'approved']) }}"><strong>₹{{ number_format($unpaid->sum($amt), 0) }}</strong><span>approved, not paid yet · {{ $unpaid->count() }}</span></a>
        </div>
    </section>

    <nav class="ot-tabs" aria-label="View">
        <a href="{{ route('admin.overtime.index') }}" class="{{ $tab === 'waiting' ? '--on' : '' }}">Waiting @if($pending->count())<b>{{ $pending->count() }}</b>@endif</a>
        <a href="{{ route('admin.overtime.index', ['tab' => 'approved']) }}" class="{{ $tab === 'approved' ? '--on' : '' }}">Approved</a>
        <a href="{{ route('admin.overtime.index', ['tab' => 'all']) }}" class="{{ $tab === 'all' ? '--on' : '' }}">All</a>
    </nav>

    @if($tab === 'waiting')
        @if($shown->isNotEmpty())<div class="ot-cards">@endif
        @forelse($shown as $o)
            @php $age = (int) $o->created_at->diffInDays(now()); @endphp
            <article class="ot-card">
                <span class="ot-hrs"><strong>{{ $h($o->hours) }}</strong><span>hours</span></span>
                <div class="ot-mid">
                    <b>{{ $o->user->name ?? 'Unknown' }}</b>
                    <small>{{ $o->ot_date->format('l, d M Y') }} · {{ ucfirst($o->category ?? 'weekday') }}</small>
                </div>
                <div class="ot-mid ot-mid2">
                    <div class="ot-tags">
                        <span class="ot-tag">{{ $origin($o) }}</span>
                        @if((float) $o->hours >= 8)<span class="ot-tag --big">Long shift</span>@endif
                        <span class="ot-tag {{ $age >= 3 ? '--late' : '' }}">{{ $age ? 'waiting '.$age.'d' : 'asked today' }}</span>
                    </div>
                    @if($o->reason)<p class="ot-why" title="{{ $o->reason }}">“{{ Str::limit($o->reason, 140) }}”</p>@endif
                </div>
                <a href="{{ route('admin.overtime.show', $o) }}" class="ot-go">Review &amp; set rate <i class="bi bi-arrow-right"></i></a>
            </article>
        @empty
            <div class="ot-empty"><i class="bi bi-check2-circle"></i>All caught up — no overtime waiting.</div>
        @endforelse
        @if($shown->isNotEmpty())</div>@endif
        @php $recent = $records->where('request_status', '!=', 'pending')->sortByDesc(fn ($o) => $o->reviewed_at ?? $o->updated_at)->take(8)->values(); @endphp
        @if($recent->isNotEmpty())
            <p style="margin:6px 0 -4px;font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)">Recently decided · <a href="{{ route('admin.overtime.index', ['tab' => 'all']) }}" style="color:inherit">see all</a></p>
        @endif
    @endif
    @if($tab !== 'waiting' || $recent->isNotEmpty())
        @php if ($tab === 'waiting') { $shown = $recent; } @endphp
        <div class="ot-list">
            @forelse($shown as $o)
                @php $st = $o->request_status === 'approved' && $o->paid_at ? 'paid' : $o->request_status; @endphp
                <a href="{{ route('admin.overtime.show', $o) }}" class="ot-row">
                    <span class="ot-av">{{ $initials($o->user->name ?? '?') }}</span>
                    <span><b>{{ $o->user->name ?? 'Unknown' }}</b><small>{{ $o->ot_date->format('D d M Y') }}<span class="ot-sub"> · {{ $origin($o) }}</span></small></span>
                    <span class="ot-org">{{ $origin($o) }}</span>
                    <span class="ot-r --h">{{ $h($o->hours) }} h</span>
                    <span class="ot-r">{{ $amt($o) > 0 ? '₹'.number_format($amt($o), 2) : '—' }}</span>
                    <span class="ot-chip --{{ $st }}">{{ $st === 'paid' ? 'Paid' : ucfirst($st) }}</span>
                </a>
            @empty
                <p class="ot-empty" style="border:0">No overtime records yet.</p>
            @endforelse
        </div>
    @endif
</div>
</x-admin-layout>
