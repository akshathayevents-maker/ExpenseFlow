<x-admin-layout title="Leave">
@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.') ?: '0';
    $today = today();
    $totalAvail = collect($balances)->sum('available');
    $waitingList = $requests->where('status', 'pending')->sortBy('start_date')->values();
    $upcoming = $requests->filter(fn ($r) => $r->status === 'approved' && $r->end_date->gte($today))->sortBy('start_date')->values();
    $past = $requests->reject(fn ($r) => $r->status === 'pending' || $upcoming->contains('id', $r->id))->values();
    $next = $upcoming->first() ?? $waitingList->first(fn ($r) => $r->end_date->gte($today));
    $chip = ['pending' => ['Waiting', 'wait'], 'approved' => ['Approved', 'ok'], 'rejected' => ['Rejected', 'bad'], 'cancelled' => ['Cancelled', 'off']];
@endphp
@push('styles')
<style>
.lv2{max-width:1240px;margin:0 auto;display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
.lv2-main,.lv2-side{display:flex;flex-direction:column;gap:14px;min-width:0}
.lv2-hero{order:-2}.lv2-side{order:-1}
@media (min-width:1100px){.lv2{grid-template-columns:minmax(0,1.5fr) minmax(320px,1fr);align-items:start}.lv2 .lv2-hero{grid-column:1/-1;flex-direction:row;align-items:center;gap:20px}.lv2 .lv2-hero>div:first-child{flex:1}.lv2 .lv2-next{flex:1}.lv2 .lv2-apply{padding:0 28px}.lv2-side{order:0;position:sticky;top:80px}.lv2-side .lv2-bals{grid-template-columns:1fr}}
.lv2-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:flex;flex-direction:column;gap:14px}
.lv2-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.lv2-big{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}
.lv2-big strong{font-size:2.6rem;font-weight:850;line-height:1}.lv2-big span{font-size:.95rem;color:rgba(255,255,255,.75)}
.lv2-next{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:13px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);font-size:.86rem;color:#fff;text-decoration:none}
.lv2-next .bi{color:var(--ef-gold-hi);font-size:1.1rem}.lv2-next span{flex:1}
.lv2-apply{display:flex;align-items:center;justify-content:center;gap:8px;min-height:52px;border-radius:14px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;font-size:1rem;text-decoration:none}
.lv2-h{margin:6px 0 -4px;font-size:.72rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)}
.lv2-bals{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
.lv2-bal{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);padding:14px 16px;display:flex;flex-direction:column;gap:10px}
.lv2-bal-t{display:flex;align-items:center;gap:8px}.lv2-bal-t b{flex:1;font-size:.95rem}
.lv2-unpaid{font-size:.66rem;font-weight:800;padding:2px 7px;border-radius:999px;background:var(--ef-bg-subtle);color:var(--ef-muted)}
.lv2-av{display:flex;align-items:baseline;gap:6px}
.lv2-av strong{font-size:2.1rem;font-weight:850;line-height:1;color:var(--ef-emerald);font-variant-numeric:tabular-nums}
.lv2-av strong.--zero{color:var(--ef-danger)}
.lv2-av span{font-size:.84rem;color:var(--ef-muted);font-weight:700}
.lv2-bar{display:flex;height:9px;border-radius:5px;overflow:hidden;background:var(--ef-bg-subtle);gap:2px}
.lv2-bar i{display:block}.lv2-bar .u{background:var(--ef-ink-2)}.lv2-bar .p{background:var(--ef-gold)}.lv2-bar .a{background:var(--ef-emerald)}
.lv2-legend{display:flex;flex-wrap:wrap;gap:4px 12px;font-size:.74rem;color:var(--ef-muted)}
.lv2-legend span{display:inline-flex;align-items:center;gap:5px}.lv2-legend i{width:8px;height:8px;border-radius:2px}
.lv2-legend b{color:var(--ef-ink)}
.lv2-list{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);overflow:hidden}
.lv2-row{display:grid;grid-template-columns:52px minmax(0,1fr) auto;gap:12px;align-items:center;padding:11px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.lv2-row:first-child{border-top:0}.lv2-row:hover{background:var(--ef-bg-subtle)}
.lv2-date{width:52px;height:52px;border-radius:14px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:var(--ef-bg-subtle);line-height:1.05}
.lv2-date b{font-size:1.2rem}.lv2-date small{font-size:.62rem;font-weight:800;text-transform:uppercase;color:var(--ef-muted)}
.lv2-row.--up .lv2-date{background:var(--ef-ink);color:var(--ef-gold-hi)}.lv2-row.--up .lv2-date small{color:rgba(255,255,255,.6)}
.lv2-row b.t{display:block;font-size:.92rem}.lv2-row small.m{display:block;font-size:.76rem;color:var(--ef-muted)}
.lv2-tag{font-size:.66rem;font-weight:800;padding:1px 7px;border-radius:999px;margin-left:4px;background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.lv2-tag.--lop{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.lv2-st{font-size:.72rem;font-weight:800;padding:3px 10px;border-radius:999px;white-space:nowrap}
.lv2-st.--wait{background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.lv2-st.--ok{background:color-mix(in srgb,var(--ef-emerald) 13%,transparent);color:var(--ef-emerald)}
.lv2-st.--bad{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.lv2-st.--off{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.lv2-row.--dim{opacity:.7}
.lv2-empty{padding:28px 16px;text-align:center;color:var(--ef-muted);border:1px dashed var(--ef-border);border-radius:18px}
@media (max-width:639.98px){.lv2-hero{padding:16px}.lv2-big strong{font-size:2.2rem}.lv2-row{grid-template-columns:46px minmax(0,1fr) auto;gap:10px}.lv2-date{width:46px;height:46px}}
</style>
@endpush

<div class="lv2">
    <section class="lv2-hero">
        <div><small>My Leave</small>
            <div class="lv2-big"><strong>{{ $fmt($totalAvail) }}</strong><span>{{ (float) $totalAvail == 1 ? 'day' : 'days' }} of leave you can still take</span></div></div>
        @if($next)
            <a href="{{ route('employee.leave.show', $next) }}" class="lv2-next"><i class="bi bi-calendar-event"></i>
                <span>Next: <b>{{ $next->leaveType->name ?? 'Leave' }}</b> on {{ $next->start_date->format('D d M') }}@unless($next->start_date->equalTo($next->end_date)) → {{ $next->end_date->format('D d M') }}@endunless</span>
                <span class="lv2-st --{{ $chip[$next->status][1] }}" style="flex:0 0 auto">{{ $chip[$next->status][0] }}</span></a>
        @endif
        <a href="{{ route('employee.leave.create') }}" class="lv2-apply"><i class="bi bi-calendar-plus"></i> Apply Leave</a>
    </section>


    <div class="lv2-main">
    @if($waitingList->isNotEmpty())
        <p class="lv2-h">Waiting for approval</p>
        <div class="lv2-list">
            @foreach($waitingList as $r) @include('employee.leave._row', ['r' => $r, 'up' => $r->end_date->gte($today)]) @endforeach
        </div>
    @endif

    <p class="lv2-h">Coming up — approved</p>
    @if($upcoming->isEmpty())
        <div class="lv2-empty"><i class="bi bi-sun" style="font-size:1.4rem;display:block;margin-bottom:4px;color:var(--ef-gold)"></i>No approved leave ahead. Tap <b>Apply Leave</b> to ask for days off.</div>
    @else
        <div class="lv2-list">
            @foreach($upcoming as $r) @include('employee.leave._row', ['r' => $r, 'up' => true]) @endforeach
        </div>
    @endif

    @if($past->isNotEmpty())
        <p class="lv2-h">My leave requests — earlier</p>
        <div class="lv2-list">
            @foreach($past as $r) @include('employee.leave._row', ['r' => $r, 'up' => false]) @endforeach
        </div>
    @endif
    </div>
    <aside class="lv2-side">
    @if(! empty($balances))
        <p class="lv2-h">Balance by type</p>
        <div class="lv2-bals">
            @foreach($balances as $row)
                @php $al = (float) $row['allocated']; $u = (float) $row['used']; $p = (float) $row['pending']; $a = (float) $row['available']; $base = max($al, $u + $p + $a, 0.0001); @endphp
                <div class="lv2-bal">
                    <div class="lv2-bal-t"><b>{{ $row['leave_type']->name }}</b>@if(! $row['leave_type']->is_paid)<span class="lv2-unpaid">Unpaid</span>@endif</div>
                    <div class="lv2-av"><strong class="{{ $a <= 0 ? '--zero' : '' }}">{{ $fmt($a) }}</strong><span>left{{ $al > 0 ? ' of '.$fmt($al) : '' }}</span></div>
                    <div class="lv2-bar" aria-hidden="true">
                        @if($u > 0)<i class="u" style="flex:{{ $u / $base }}"></i>@endif
                        @if($p > 0)<i class="p" style="flex:{{ $p / $base }}"></i>@endif
                        @if($a > 0)<i class="a" style="flex:{{ $a / $base }}"></i>@endif
                    </div>
                    <div class="lv2-legend">
                        <span><i style="background:var(--ef-ink-2)"></i>Used <b>{{ $fmt($u) }}</b></span>
                        <span><i style="background:var(--ef-gold)"></i>Waiting <b>{{ $fmt($p) }}</b></span>
                        <span>Given <b>{{ $fmt($al) }}</b></span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    </aside>
</div>
</x-admin-layout>
