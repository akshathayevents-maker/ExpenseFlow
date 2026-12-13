{{-- Leave requests board, shared by admin.* and manager.* (pass $prefix = 'admin' | 'manager'). Data: $requests (paginated, filtered by $status). --}}
@php
    $counts = \App\Models\LeaveRequest::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
    $waiting = (int) ($counts['pending'] ?? 0);
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
    $initials = fn ($n) => collect(explode(' ', trim((string) $n)))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $tabs = [
        '' => ['All', 'bi-collection', '--info', 'every request'],
        'pending' => ['Waiting', 'bi-hourglass-split', '--gold', $waiting ? 'need a decision' : 'all caught up'],
        'approved' => ['Approved', 'bi-check-circle', '--ok', 'leave given'],
        'rejected' => ['Rejected', 'bi-x-circle', '--bad', 'not given'],
        'cancelled' => ['Cancelled', 'bi-arrow-counterclockwise', '--grey', 'taken back'],
    ];
    // one steady colour per leave type, so the same type looks the same on every card
    $typeTone = fn ($id) => ['--t1', '--t2', '--t3', '--t4', '--t5'][((int) $id) % 5];
    $items = collect($requests->items());
    $pendingIds = $items->where('status', 'pending');
    // Who else is already off on those days (approved leave overlapping), for staffing decisions.
    $overlap = $pendingIds->mapWithKeys(fn ($r) => [$r->id => \App\Models\LeaveRequest::with('user:id,name')->where('status', 'approved')->where('user_id', '!=', $r->user_id)
        ->whereDate('start_date', '<=', $r->end_date)->whereDate('end_date', '>=', $r->start_date)->get()->pluck('user.name')->filter()->unique()->values()]);
@endphp
@include('partials._accent-styles')
@push('styles')
<style>
.lb{display:flex;flex-direction:column;gap:12px;max-width:none;container:lb / inline-size}
.lb-card{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);box-shadow:var(--ef-shadow);padding:12px 14px;display:flex;flex-direction:column;gap:10px;border-left:4px solid var(--ef-gold)}
.lb-who{display:flex;align-items:center;gap:11px}
.lb-av{width:38px;height:38px;flex:0 0 38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:850;background:var(--ef-ink);color:var(--ef-gold-hi)}
.lb-who>div{flex:1;min-width:0}.lb-who b{display:block;font-size:.96rem}.lb-who small{font-size:.76rem;color:var(--ef-muted)}
.lb-age{font-size:.72rem;font-weight:800;padding:3px 9px;border-radius:999px;background:var(--ef-bg-subtle);color:var(--ef-muted);white-space:nowrap}
.lb-age.--late{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.lb-when{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:8px 12px;border-radius:12px;background:var(--ef-bg-subtle)}
.lb-when b{font-size:.95rem}.lb-days{margin-left:auto;font-weight:850;font-size:1rem;white-space:nowrap}
.lb-tag{font-size:.7rem;font-weight:800;padding:2px 8px;border-radius:999px;background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.lb-tag.--lop{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.lb-why{margin:0;padding:6px 10px;border-left:3px solid var(--ef-gold);background:color-mix(in srgb,var(--ef-gold) 6%,var(--ef-surface));border-radius:0 10px 10px 0;font-size:.86rem;word-break:break-word}
.lb-also{margin:0;font-size:.78rem;color:var(--ef-muted)}.lb-also b{color:var(--ef-ink-2)}
.lb-act{display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:start}
.lb-act form{margin:0}
.lb-ok{width:100%;min-height:42px;border:0;border-radius:11px;background:var(--ef-emerald);color:#fff;font-weight:850;display:flex;align-items:center;justify-content:center;gap:7px}
.lb-no>summary{list-style:none;cursor:pointer;min-height:42px;border-radius:11px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));color:var(--ef-danger);font-weight:850;display:flex;align-items:center;justify-content:center;gap:7px}
.lb-no>summary::-webkit-details-marker{display:none}.lb-no[open]{grid-column:1/-1}.lb-no[open]>summary{display:none}
.lb-open{min-height:42px;padding:0 12px;border-radius:11px;border:1px solid var(--ef-border);display:flex;align-items:center;color:var(--ef-ink-2);text-decoration:none;font-weight:750;font-size:.84rem}
.lb-form{display:flex;flex-direction:column;gap:8px;padding:10px;border-radius:12px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 40%,var(--ef-border));background:color-mix(in srgb,var(--ef-danger) 4%,var(--ef-surface))}
.lb-form textarea{border:1px solid var(--ef-border);border-radius:10px;padding:8px 10px;font-size:16px;background:var(--ef-surface);color:var(--ef-ink)}
.lb-form div{display:flex;gap:8px;justify-content:flex-end}
.lb-form button{min-height:40px;padding:0 14px;border-radius:10px;font-weight:800;border:1px solid var(--ef-border);background:var(--ef-surface)}
.lb-form button.--go{background:var(--ef-danger);border-color:var(--ef-danger);color:#fff}
.lb-list{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);overflow:hidden}
.lb-row{display:grid;grid-template-columns:36px minmax(0,1fr) auto auto;gap:12px;align-items:center;padding:10px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.lb-row:first-child{border-top:0}.lb-row:hover{background:var(--ef-bg-subtle)}
.lb-row .lb-av{width:36px;height:36px;flex-basis:36px;font-size:.74rem}
.lb-row b{font-size:.9rem}.lb-row small{display:block;font-size:.76rem;color:var(--ef-muted)}
.lb-chip{font-size:.72rem;font-weight:800;padding:3px 10px;border-radius:999px;white-space:nowrap}
.lb-chip.--approved{background:color-mix(in srgb,var(--ef-emerald) 13%,transparent);color:var(--ef-emerald)}
.lb-chip.--rejected{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.lb-chip.--cancelled{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.lb-chip.--pending{background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.lb-rd{font-weight:850;white-space:nowrap;font-variant-numeric:tabular-nums}
.lb-empty{padding:30px 16px;text-align:center;border:1px dashed var(--ef-border);border-radius:16px;color:var(--ef-muted)}
.lb-empty .bi{display:block;font-size:1.8rem;color:var(--ef-emerald);margin-bottom:4px}
.lb-h{margin:4px 0 -2px;font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)}
@media (max-width:639.98px){.lb-act{grid-template-columns:1fr 1fr}.lb-open{display:none!important}.lb-row{grid-template-columns:36px minmax(0,1fr) auto}.lb-row .lb-rd{display:none}}
/* use the whole screen: requests sit side by side, decided rows in two columns */
.lb-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,400px),1fr));gap:12px}
.lb-cards:has(details[open]){align-items:start}
.lb-act{margin-top:auto}
.lb-act:has(.lb-no[open])>form,.lb-act:has(.lb-no[open])>.lb-open{display:none}   /* rejecting: only the reason form */
@container lb (min-width:860px){
  .lb-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;background:var(--ef-border)}
  .lb-row{border-top:0;background:var(--ef-surface)}.lb-row:last-child:nth-child(odd){grid-column:1/-1}
}
/* colour: card and avatar by leave type, decided rows by decision */
.--t1{--c:var(--ef-info)}.--t2{--c:var(--ef-teal)}.--t3{--c:var(--ef-amber)}.--t4{--c:var(--ef-emerald)}.--t5{--c:var(--ef-bluegray)}
.lb-card{border-left-color:var(--c);background:linear-gradient(90deg,color-mix(in srgb,var(--c) 5%,transparent),transparent 45%),var(--ef-surface)}
.lb-card .lb-av,.lb-row .lb-av{background:color-mix(in srgb,var(--c) 16%,var(--ef-surface));color:color-mix(in srgb,var(--c) 75%,#000)}
.lb-type{display:inline-block;padding:1px 8px;border-radius:999px;font-weight:750;background:color-mix(in srgb,var(--c) 14%,transparent);color:color-mix(in srgb,var(--c) 72%,#000)}
.lb-when{background:color-mix(in srgb,var(--c) 8%,var(--ef-surface));border:1px solid color-mix(in srgb,var(--c) 25%,var(--ef-border))}.lb-when .bi{color:var(--c)}
.lb-row{border-left:4px solid var(--c)}
.lb-row.--approved{--c:var(--ef-emerald)}.lb-row.--rejected{--c:var(--ef-danger)}.lb-row.--cancelled{--c:var(--ef-bluegray)}
.lb-chip.--cancelled{background:color-mix(in srgb,var(--ef-bluegray) 14%,transparent);color:color-mix(in srgb,var(--ef-bluegray) 80%,#000)}
</style>
@endpush

<div class="lb">
    <section class="ac-hero">
        <span class="ac-ic"><i class="bi bi-airplane"></i></span>
        <div class="ac-t"><h1>Leave Requests</h1>
            <p>{{ $waiting ? $waiting.' waiting for a decision.' : 'Nothing waiting.' }}</p></div>
        @if($prefix === 'admin')<div class="ac-act"><a class="ac-b" href="{{ route('admin.leave-types.index') }}"><i class="bi bi-sliders"></i> Leave Types</a></div>@endif
    </section>

    <nav class="ac-tiles" aria-label="Filter by status">
        @foreach($tabs as $k => [$l, $i, $c, $note])
            @php $n = $k === '' ? $counts->sum() : (int) ($counts[$k] ?? 0); @endphp
            <a href="{{ route($prefix.'.leave.requests.index', array_filter(['status' => $k])) }}" class="ac-tile {{ $c }} {{ (string) $status === $k ? '--on' : '' }}" @if((string) $status === $k) aria-current="page" @endif><small><i class="bi {{ $i }}"></i>{{ $l }}</small><b>{{ $n }}</b><em>{{ $note }}</em></a>
        @endforeach
    </nav>

    @php $pend = $items->where('status', 'pending'); $rest = $items->where('status', '!=', 'pending'); @endphp

    @if($pend->isNotEmpty())
        @if($rest->isNotEmpty())<p class="lb-h">Waiting for you</p>@endif
        <div class="lb-cards">
        @foreach($pend as $r)
            @php
                $one = $r->start_date->equalTo($r->end_date);
                $age = (int) $r->created_at->diffInDays(now());
                $also = $overlap[$r->id] ?? collect();
            @endphp
            <article class="lb-card {{ $typeTone($r->leave_type_id) }}">
                <div class="lb-who"><span class="lb-av">{{ $initials($r->user->name ?? '?') }}</span>
                    <div><a href="{{ route($prefix.'.leave.requests.show', $r) }}" style="color:inherit;text-decoration:none"><b>{{ $r->user->name ?? 'Unknown' }}</b></a><small><span class="lb-type">{{ $r->leaveType->name ?? 'Leave' }}</span> asked {{ $r->created_at->format('d M') }}</small></div>
                    <span class="lb-age {{ $age >= 2 ? '--late' : '' }}">{{ $age ? 'waiting '.$age.'d' : 'today' }}</span></div>
                <div class="lb-when">
                    <b><i class="bi bi-calendar-event"></i> {{ $r->start_date->format('D d M') }}@unless($one) → {{ $r->end_date->format('D d M') }}@endunless</b>
                    @if($r->end_date->lt(today()))<span class="lb-tag --lop">Already past</span>@endif
                    @if($r->is_half_day)<span class="lb-tag">{{ $r->half_day_period === 'second_half' ? 'Afternoon' : 'Morning' }} only</span>@endif
                    @if($r->hasLop())<span class="lb-tag --lop">{{ $fmt($r->lop_days) }} unpaid (LOP)</span>@endif
                    <span class="lb-days">{{ $fmt($r->days_requested) }} {{ Str::plural('day', (float) $r->days_requested == 1 ? 1 : 2) }}</span>
                </div>
                @if($r->reason)<p class="lb-why">“{{ $r->reason }}”</p>@endif
                <p class="lb-also"><i class="bi bi-people"></i> @if($also->isNotEmpty())Also off then: <b>{{ $also->take(4)->implode(', ') }}</b>{{ $also->count() > 4 ? ' +'.($also->count() - 4) : '' }}@else No one else is on leave then.@endif</p>
                <div class="lb-act">
                    @can('approve', $r)
                        <form method="POST" action="{{ route($prefix.'.leave.requests.approve', $r) }}">@csrf @method('PATCH')
                            <button type="submit" class="lb-ok"><i class="bi bi-check-lg"></i> Approve</button></form>
                    @endcan
                    @can('reject', $r)
                        <details class="lb-no"><summary><i class="bi bi-x-lg"></i> Reject</summary>
                            <form method="POST" action="{{ route($prefix.'.leave.requests.reject', $r) }}" class="lb-form">@csrf @method('PATCH')
                                <textarea name="review_note" rows="2" maxlength="1000" placeholder="Reason for {{ $r->user->name ?? 'the employee' }} (optional)" aria-label="Reason"></textarea>
                                <div><button type="button" onclick="this.closest('details').open=false">Cancel</button><button type="submit" class="--go">Reject leave</button></div>
                            </form>
                        </details>
                    @endcan
                    <a href="{{ route($prefix.'.leave.requests.show', $r) }}" class="lb-open">Details <i class="bi bi-chevron-right"></i></a>
                </div>
            </article>
        @endforeach
        </div>
    @endif

    @if($rest->isNotEmpty())
        @if($pend->isNotEmpty())<p class="lb-h">Decided</p>@endif
        <div class="lb-list">
            @foreach($rest as $r)
                <a href="{{ route($prefix.'.leave.requests.show', $r) }}" class="lb-row --{{ $r->status }}">
                    <span class="lb-av">{{ $initials($r->user->name ?? '?') }}</span>
                    <span><b>{{ $r->user->name ?? 'Unknown' }}</b> · {{ $r->leaveType->name ?? 'Leave' }}
                        <small>{{ $r->start_date->format('d M Y') }}@unless($r->start_date->equalTo($r->end_date)) – {{ $r->end_date->format('d M Y') }}@endunless @if($r->is_half_day)· half day @endif @if($r->hasLop())· <span style="color:var(--ef-danger)">{{ $fmt($r->lop_days) }} LOP</span>@endif</small></span>
                    <span class="lb-rd">{{ $fmt($r->days_requested) }}d</span>
                    <span class="lb-chip --{{ $r->status }}">{{ ucfirst($r->status) }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if($items->isEmpty())
        <div class="lb-empty"><i class="bi bi-{{ $status === 'pending' ? 'check2-circle' : 'calendar-minus' }}"></i>{{ $status === 'pending' ? 'All caught up — no leave waiting.' : 'No leave requests found.' }}</div>
    @endif

    @if($requests->hasPages())<div style="display:flex;justify-content:center">{{ $requests->links() }}</div>@endif
</div>
