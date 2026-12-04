<x-admin-layout title="{{ $client->name }}">
@php
    $canManage = in_array(auth()->user()->role, ['admin', 'manager'], true);
    $today = today();
    $todayEntry = $client->entries->first(fn ($e) => $e->meal_date->isSameDay($today));
    $monthEntries = $client->entries->filter(fn ($e) => $e->meal_date->isSameMonth($today));
    $monthServed = (int) $monthEntries->sum(fn ($e) => $e->items->sum(fn ($i) => $i->actual_count ?? $i->planned_count ?? 0));
    $lastEntry = $client->entries->sortByDesc('meal_date')->first();
    $diff = $totalActual - $totalPlanned;
    $mi = ['breakfast' => ['Breakfast', 'bi-cup-hot', 'bf'], 'lunch' => ['Lunch', 'bi-brightness-high', 'ln'], 'dinner' => ['Dinner', 'bi-moon-stars', 'dn']];
    $meal = fn ($t) => $mi[$t] ?? [ucfirst((string) $t), 'bi-egg-fried', 'mp'];
    $tel = $client->mobile ? preg_replace('/[^0-9+]/', '', $client->mobile) : null;
@endphp
@push('styles')
<style>
.mc{display:grid;gap:14px;grid-template-columns:minmax(0,1fr);width:100%}
.mc-main,.mc-side{display:flex;flex-direction:column;gap:14px;min-width:0}
.mc-back{display:inline-flex;align-items:center;gap:6px;font-size:.84rem;font-weight:700;color:var(--ef-muted);text-decoration:none;width:max-content}
.mc-back:hover{color:var(--ef-ink)}
.mc-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}
.mc-id{display:flex;align-items:center;gap:14px;min-width:0}
.mc-av{flex:0 0 auto;width:56px;height:56px;border-radius:16px;background:var(--ef-gold);color:var(--ef-ink);display:flex;align-items:center;justify-content:center;font-size:1.4rem}
.mc-id h1{margin:0;font-size:1.5rem;font-weight:850;line-height:1.15;overflow-wrap:anywhere}
.mc-id small{display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center;margin-top:4px;font-size:.82rem;color:rgba(255,255,255,.7)}
.mc-on{font-size:.7rem;font-weight:800;padding:2px 9px;border-radius:999px;background:color-mix(in srgb,var(--ef-emerald) 30%,transparent);color:#bff0cf}
.mc-on.--off{background:rgba(255,255,255,.12);color:rgba(255,255,255,.7)}
.mc-k{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.mc-kt{padding:10px 12px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);min-width:0}
.mc-kt small{display:block;font-size:.7rem;color:rgba(255,255,255,.62)}.mc-kt strong{display:block;font-size:1.35rem;font-weight:850;line-height:1.2}
.mc-kt span{display:block;font-size:.72rem;color:rgba(255,255,255,.6);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mc-today{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;text-decoration:none;min-width:0}
.mc-today>.bi:first-child{font-size:1.3rem}
.mc-today span{flex:1;min-width:0;font-size:.82rem}.mc-today b{display:block;font-size:.98rem}
.mc-today.--due{background:color-mix(in srgb,var(--ef-danger) 22%,transparent);border:1px solid color-mix(in srgb,var(--ef-danger) 55%,transparent);color:#fff}
.mc-today.--due>.bi:first-child{color:#ffb4a8}
.mc-today.--done{background:color-mix(in srgb,var(--ef-emerald) 20%,transparent);border:1px solid color-mix(in srgb,var(--ef-emerald) 50%,transparent);color:#fff}
.mc-today.--done>.bi:first-child{color:#9fe3b6}
.mc-today em{font-style:normal;font-weight:850;font-size:.82rem;padding:8px 12px;border-radius:10px;white-space:nowrap;background:var(--ef-gold);color:var(--ef-ink)}
.mc-today.--done em{background:rgba(255,255,255,.14);color:#fff}
.mc-acts{display:flex;gap:8px;flex-wrap:wrap}
.mc-act{flex:1 1 0;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:0 14px;border-radius:12px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);color:#fff;font-weight:750;font-size:.84rem;text-decoration:none;white-space:nowrap;cursor:pointer}
.mc-act:hover{color:#fff;background:rgba(255,255,255,.14)}
.mc-act .bi{color:var(--ef-gold-hi)}
.mc-act.--warn{color:#ffc9c0}.mc-act.--warn .bi{color:#ffc9c0}
.mc-acts form{display:contents}
.mc-h{margin:4px 0 -4px;font-size:.72rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted);display:flex;align-items:center;gap:8px}
.mc-h a{margin-left:auto;text-transform:none;letter-spacing:0;font-size:.8rem;color:var(--ef-gold);text-decoration:none}
.mc-card{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.mc-row{display:grid;grid-template-columns:52px minmax(0,1fr) auto;gap:12px;align-items:center;padding:11px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.mc-row:first-child{border-top:0}.mc-row:hover{background:var(--ef-bg-subtle)}
.mc-date{width:52px;height:52px;border-radius:14px;background:var(--ef-bg-subtle);display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1.05}
.mc-date b{font-size:1.2rem}.mc-date small{font-size:.62rem;font-weight:800;text-transform:uppercase;color:var(--ef-muted)}
.mc-row.--today .mc-date{background:var(--ef-ink);color:var(--ef-gold-hi)}.mc-row.--today .mc-date small{color:rgba(255,255,255,.6)}
.mc-row>span:nth-child(2){min-width:0}
.mc-row .t{display:block;font-weight:750;font-size:.92rem}
.mc-chips{display:flex;flex-wrap:wrap;gap:5px;margin-top:4px}
.mc-chip{display:inline-flex;align-items:center;gap:4px;font-size:.74rem;font-weight:750;padding:2px 8px;border-radius:8px;background:var(--ef-bg-subtle);color:var(--ef-ink)}
.mc-chip .bi{color:var(--ef-gold)}
.mc-tot{text-align:right;font-variant-numeric:tabular-nums}
.mc-tot b{display:block;font-size:1.15rem;font-weight:850}.mc-tot small{font-size:.7rem;font-weight:700}
.mc-tot .--up{color:var(--ef-emerald)}.mc-tot .--dn{color:var(--ef-danger)}.mc-tot .--eq{color:var(--ef-muted)}
.mc-meals{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
.mc-meal{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);padding:12px 14px;display:flex;flex-direction:column;gap:6px}
.mc-meal-t{display:flex;align-items:center;gap:6px;font-size:.8rem;font-weight:800;color:var(--ef-muted)}.mc-meal-t .bi{color:var(--ef-gold)}
.mc-meal strong{font-size:1.5rem;font-weight:850;line-height:1;font-variant-numeric:tabular-nums}
.mc-meal span{font-size:.74rem;color:var(--ef-muted)}
.mc-bar{height:7px;border-radius:4px;background:var(--ef-bg-subtle);overflow:hidden}.mc-bar i{display:block;height:100%;background:var(--ef-emerald)}
.mc-info{padding:4px 16px}
.mc-li{display:flex;gap:12px;align-items:flex-start;padding:11px 0;border-top:1px solid var(--ef-border);font-size:.88rem}
.mc-li:first-child{border-top:0}
.mc-li>.bi{color:var(--ef-gold);font-size:1rem;margin-top:1px}
.mc-li small{display:block;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--ef-muted)}
.mc-li span{min-width:0;overflow-wrap:anywhere}
.mc-li a{color:var(--ef-ink);font-weight:700}
.mc-empty{padding:30px 16px;text-align:center;color:var(--ef-muted)}
.mc-empty .bi{display:block;font-size:1.6rem;color:var(--ef-gold);margin-bottom:6px}
@media (min-width:1100px){
 .mc{grid-template-columns:minmax(0,1.6fr) minmax(320px,1fr);align-items:start}
 .mc-back,.mc-hero,.mc>.alert{grid-column:1/-1}
 .mc-hero{grid-template-columns:minmax(0,1fr) minmax(0,1.1fr) minmax(320px,1fr);align-items:center;gap:22px}
 .mc-side{position:sticky;top:80px}
 .mc-right{display:flex;flex-direction:column;gap:8px}
}
@media (max-width:639.98px){.mc-hero{padding:16px;border-radius:18px}.mc-id h1{font-size:1.25rem}.mc-av{width:46px;height:46px;font-size:1.15rem}.mc-kt strong{font-size:1.15rem}.mc-row{grid-template-columns:46px minmax(0,1fr) auto;gap:10px}.mc-date{width:46px;height:46px}}
</style>
@endpush

<div class="mc">
    <a href="{{ route('meal-register.clients.index') }}" class="mc-back"><i class="bi bi-arrow-left"></i> All clients</a>

    @if(session('success'))
        <div class="alert alert-success mb-0"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
    @endif

    <section class="mc-hero">
        <div class="mc-id">
            <span class="mc-av"><i class="bi bi-building"></i></span>
            <div style="min-width:0">
                <h1>{{ $client->name }}</h1>
                <small>
                    <span class="mc-on {{ $client->active ? '' : '--off' }}">{{ $client->active ? 'Active' : 'Stopped' }}</span>
                    @if($client->contact_person)<span><i class="bi bi-person"></i> {{ $client->contact_person }}</span>@endif
                </small>
            </div>
        </div>
        <div class="mc-k">
            <div class="mc-kt"><small>This month</small><strong>{{ number_format($monthServed) }}</strong><span>meals</span></div>
            <div class="mc-kt"><small>Days this month</small><strong>{{ $monthEntries->count() }}</strong><span>entered</span></div>
            <div class="mc-kt"><small>Last entry</small><strong style="font-size:1.05rem">{{ $lastEntry ? ($lastEntry->meal_date->isToday() ? 'Today' : $lastEntry->meal_date->format('d M')) : '—' }}</strong><span>{{ $lastEntry ? $lastEntry->meal_date->diffForHumans() : 'no entries' }}</span></div>
        </div>
        <div class="mc-right">
            @if($client->active)
                @if($todayEntry)
                    <a href="{{ route('meal-register.entries.show', $todayEntry) }}" class="mc-today --done"><i class="bi bi-check-circle-fill"></i><span><b>Today entered</b>{{ number_format($todayEntry->items->sum('planned_count')) }} meals planned</span><em>Open</em></a>
                @elseif($canManage)
                    <a href="{{ route('meal-register.entries.create') }}?client_id={{ $client->id }}" class="mc-today --due"><i class="bi bi-exclamation-triangle-fill"></i><span><b>Today not entered</b>Kitchen needs count</span><em>Enter now</em></a>
                @endif
            @endif
            <div class="mc-acts">
                @if($tel)<a href="tel:{{ $tel }}" class="mc-act"><i class="bi bi-telephone"></i> Call</a>@endif
                @if($canManage)
                    <a href="{{ route('meal-register.clients.edit', $client) }}" class="mc-act"><i class="bi bi-pencil"></i> Edit</a>
                    <form method="POST" action="{{ route('meal-register.clients.toggle', $client) }}" onsubmit="return confirm('{{ $client->active ? 'Stop meals for this client?' : 'Start meals for this client again?' }}')">
                        @csrf @method('PATCH')
                        <button type="submit" class="mc-act {{ $client->active ? '--warn' : '' }}"><i class="bi {{ $client->active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i> {{ $client->active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <div class="mc-main">
        <p class="mc-h">Recent days <a href="{{ route('meal-register.entries.index') }}?client_id={{ $client->id }}">See all <i class="bi bi-arrow-right"></i></a></p>
        <div class="mc-card">
            @forelse($recentEntries as $entry)
                @php
                    $p = (int) $entry->items->sum('planned_count');
                    $hasActual = $entry->items->contains(fn ($i) => $i->actual_count !== null);
                    $a = (int) $entry->items->sum(fn ($i) => $i->actual_count ?? 0);
                    $d = $a - $p;
                @endphp
                <a href="{{ route('meal-register.entries.show', $entry) }}" class="mc-row {{ $entry->meal_date->isToday() ? '--today' : '' }}">
                    <span class="mc-date"><b>{{ $entry->meal_date->format('d') }}</b><small>{{ $entry->meal_date->format('M') }}</small></span>
                    <span>
                        <span class="t">{{ $entry->meal_date->isToday() ? 'Today' : ($entry->meal_date->isYesterday() ? 'Yesterday' : $entry->meal_date->format('l')) }}</span>
                        <span class="mc-chips">
                            @foreach($entry->items as $item)
                                @php [$ml, $mic] = $meal($item->meal_type); @endphp
                                <span class="mc-chip"><i class="bi {{ $mic }}"></i>{{ $ml }} {{ number_format($item->actual_count ?? $item->planned_count) }}</span>
                            @endforeach
                        </span>
                    </span>
                    <span class="mc-tot">
                        <b>{{ number_format($hasActual ? $a : $p) }}</b>
                        @if($hasActual)
                            <small class="{{ $d > 0 ? '--up' : ($d < 0 ? '--dn' : '--eq') }}">{{ $d === 0 ? 'as planned' : ($d > 0 ? '+'.$d.' more' : $d.' less') }}</small>
                        @else
                            <small class="--eq">planned</small>
                        @endif
                    </span>
                </a>
            @empty
                <div class="mc-empty"><i class="bi bi-calendar-plus"></i>No meals entered yet.</div>
            @endforelse
        </div>

        @if(! empty($typeSummary))
            <p class="mc-h">All time by meal</p>
            <div class="mc-meals">
                @foreach($mealTypes as $key => $meta)
                    @continue(! isset($typeSummary[$key]))
                    @php [$ml, $mic] = $meal($key); $s = $typeSummary[$key]; $pct = $s['planned'] > 0 ? min(100, round($s['actual'] / $s['planned'] * 100)) : 0; @endphp
                    <div class="mc-meal">
                        <span class="mc-meal-t"><i class="bi {{ $mic }}"></i>{{ $meta['label'] ?? $ml }}</span>
                        @if($s['actual'] > 0)
                            <strong>{{ number_format($s['actual']) }}</strong>
                            <div class="mc-bar"><i style="width:{{ $pct }}%"></i></div>
                            <span>served of {{ number_format($s['planned']) }} planned</span>
                        @else
                            <strong>{{ number_format($s['planned']) }}</strong>
                            <span>planned · served not recorded</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <aside class="mc-side">
        <p class="mc-h">Contact &amp; details</p>
        <div class="mc-card mc-info">
            <div class="mc-li"><i class="bi bi-person"></i><span><small>Contact person</small>{{ $client->contact_person ?: '—' }}</span></div>
            <div class="mc-li"><i class="bi bi-telephone"></i><span><small>Mobile</small>@if($tel)<a href="tel:{{ $tel }}">{{ $client->mobile }}</a>@else — @endif</span></div>
            <div class="mc-li"><i class="bi bi-envelope"></i><span><small>Email</small>@if($client->email)<a href="mailto:{{ $client->email }}">{{ $client->email }}</a>@else — @endif</span></div>
            @if($client->gst_number)<div class="mc-li"><i class="bi bi-receipt"></i><span><small>GST number</small><span style="font-family:monospace">{{ $client->gst_number }}</span></span></div>@endif
            @if($client->address)<div class="mc-li"><i class="bi bi-geo-alt"></i><span><small>Address</small>{{ $client->address }}</span></div>@endif
            @if($client->remarks)<div class="mc-li"><i class="bi bi-chat-left-text"></i><span><small>Notes</small>{{ $client->remarks }}</span></div>@endif
        </div>
        <p class="mc-h">All time</p>
        <div class="mc-card mc-info">
            <div class="mc-li"><i class="bi bi-calendar-check"></i><span><small>Days entered</small>{{ number_format($totalEntries) }}</span></div>
            <div class="mc-li"><i class="bi bi-egg-fried"></i><span><small>Meals planned / served</small>{{ number_format($totalPlanned) }} / {{ number_format($totalActual) }}
                @if($totalActual)<b class="{{ $diff >= 0 ? 'text-success' : 'text-danger' }}" style="margin-left:6px">{{ $diff >= 0 ? '+' : '' }}{{ number_format($diff) }}</b>@endif</span></div>
        </div>
    </aside>
</div>
</x-admin-layout>
