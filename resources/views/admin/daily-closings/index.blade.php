<x-admin-layout title="Daily Closings">
@php
    $rs = fn ($v) => '₹'.number_format((float) $v, 2);
    $rs0 = fn ($v) => '₹'.number_format((float) $v, 0);
    $tz = 'Asia/Kolkata';
    $variance = $summary['variance'];
    [$vTone, $vNote] = $variance > 0.005 ? ['pos', 'still to be paid'] : ($variance < -0.005 ? ['neg', 'paid more than spent'] : ['zero', 'balanced']);
    $keep = array_filter(request()->only(['from', 'to', 'created_by']));
    $status = in_array(request('status'), ['draft', 'verified', 'closed'], true) ? request('status') : '';
    $tab = fn ($st) => route('admin.daily-closings.index', $keep + array_filter(['status' => $st]));
    $drafts = (int) ($statusCounts['draft'] ?? 0);
    $tabs = ['' => ['All', $statusCounts->sum()], 'draft' => ['Draft', $drafts], 'verified' => ['Verified', (int) ($statusCounts['verified'] ?? 0)], 'closed' => ['Closed', (int) ($statusCounts['closed'] ?? 0)]];
    // days before today where money moved but nobody closed the day
    $missed = $days->filter(fn ($d) => ! $d['closing'] && ! $d['date']->isToday() && ($d['spent'] > 0 || $d['paid'] > 0))->count();
    $tones = ['draft' => 'gold', 'verified' => 'emerald', 'closed' => 'bluegray'];
@endphp

@push('styles')
<style>
/* Daily closing — dark header with totals, last 14 days, then the closings table. --ef tokens only. */
.dx{display:flex;flex-direction:column;gap:14px;max-width:none;padding-bottom:20px}
.dx-hero{display:flex;flex-direction:column;gap:12px;padding:16px 18px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)))}
.dx-top{display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px}
.dx-ic{flex:0 0 auto;width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;background:color-mix(in srgb,var(--ef-gold) 22%,transparent);color:var(--ef-gold-hi)}
.dx-h{flex:1 1 200px;min-width:0}
.dx-h h1{margin:0;font-size:1.35rem;font-weight:800;color:#fff}
.dx-h p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.72)}
.dx-h p b{color:var(--ef-gold-hi)}
.dx-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 14px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap;cursor:pointer}
.dx-btn:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.dx-btn.--main{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.dx-btn.--sm{min-height:36px;padding:4px 12px;font-size:.8rem}
.dx-acts{display:flex;gap:8px}
.dx-acts .dx-btn{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff}
.dx-acts .dx-btn.--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.dx-k{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
@media (min-width:900px){.dx-k{grid-template-columns:repeat(4,minmax(0,1fr))}}
.dx-k>*{padding:9px 13px;border-radius:12px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#fff;text-decoration:none;min-width:0}
.dx-k strong{display:block;font-size:1.2rem;font-weight:850;line-height:1.25;font-variant-numeric:tabular-nums}
.dx-k span{display:block;font-size:.74rem;color:rgba(255,255,255,.7)}
.dx-k [data-v=pos] strong{color:var(--ef-gold-hi)}.dx-k [data-v=neg] strong{color:#ffb4a8}.dx-k [data-v=zero] strong{color:color-mix(in srgb,var(--ef-emerald) 45%,#fff)}
.dx-k a.--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}.dx-k a.--gold span{color:color-mix(in srgb,var(--ef-ink) 75%,transparent)}
.dx-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);min-width:0}

/* last 14 days */
.dx-ph{display:flex;flex-wrap:wrap;align-items:center;gap:4px 14px;padding:11px 14px 0}
.dx-ph h2{margin:0;font-size:.92rem;font-weight:800;color:var(--ef-ink)}
.dx-ph span{font-size:.78rem;color:var(--ef-muted)}.dx-ph span.--bad{color:var(--ef-danger);font-weight:750}
.dx-days{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;padding:10px 14px 14px}
@media (min-width:900px){.dx-days{grid-template-columns:repeat(14,minmax(0,1fr))}}
.dx-day{--c:var(--ef-faint);display:flex;flex-direction:column;align-items:center;gap:1px;padding:7px 2px;border-radius:10px;border:1px dashed var(--ef-border);color:var(--ef-ink);text-decoration:none;min-width:0;text-align:center}
.dx-day:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.dx-day small{font-size:.66rem;font-weight:700;color:var(--ef-muted)}
.dx-day b{font-size:1rem;font-weight:800;line-height:1.2;font-variant-numeric:tabular-nums}
.dx-day .bi{font-size:.9rem;color:var(--c)}
.dx-day em{font-style:normal;font-size:.64rem;font-weight:700;color:color-mix(in srgb,var(--c) 75%,#000);max-width:100%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.dx-day[data-s=done]{--c:var(--ef-emerald);border-style:solid;border-color:color-mix(in srgb,var(--c) 35%,var(--ef-border));background:color-mix(in srgb,var(--c) 7%,var(--ef-surface))}
.dx-day[data-s=draft]{--c:var(--ef-amber);border-style:solid;border-color:color-mix(in srgb,var(--c) 45%,var(--ef-border));background:color-mix(in srgb,var(--c) 9%,var(--ef-surface))}
.dx-day[data-s=missed]{--c:var(--ef-danger);border-style:solid;border-color:color-mix(in srgb,var(--c) 40%,var(--ef-border));background:color-mix(in srgb,var(--c) 5%,var(--ef-surface))}
.dx-day.--today{outline:2px solid var(--ef-gold);outline-offset:1px}
@media (max-width:1199.98px){.dx-day em{display:none}}

/* list */
.dx-list{container:dxl / inline-size}
.dx-bar{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px 10px;padding:10px 12px;border-bottom:1px solid var(--ef-border)}
.dx-tabs{display:flex;gap:4px;padding:4px;border-radius:11px;background:var(--ef-bg-subtle);border:1px solid var(--ef-border);max-width:100%;overflow-x:auto;scrollbar-width:none}
.dx-tabs a{flex:0 0 auto;padding:6px 11px;border-radius:8px;font-weight:800;font-size:.8rem;color:var(--ef-muted);text-decoration:none}
.dx-tabs a.--on{background:var(--ef-surface);color:var(--ef-ink);box-shadow:var(--ef-shadow)}
.dx-tabs b{margin-left:3px;font-size:.72rem}
.dx-f{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px;margin-left:auto}
.dx-f label{display:flex;flex-direction:column;gap:2px;font-size:.68rem;font-weight:700;color:var(--ef-muted)}
.dx-f input,.dx-f select{min-height:40px;padding:5px 9px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-size:.86rem;min-width:0}
@media (max-width:767.98px){.dx-f{display:none;width:100%;margin:0}.dx-f.--open{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.dx-f input,.dx-f select{font-size:16px;width:100%}.dx-f label.--who{grid-column:1/-1}.dx-acts{display:none}.dx-ic{display:none}.dx-hero{padding:14px}.dx-k strong{font-size:1.05rem}.dx{padding-bottom:80px}}
.dx-th{display:none}
.dx-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 12px;align-items:center;padding:12px 14px;border-top:1px solid var(--ef-border);border-left:3px solid var(--c,transparent)}
.dx-row[data-s=draft]{--c:var(--ef-amber)}.dx-row[data-s=verified]{--c:var(--ef-emerald)}.dx-row[data-s=closed]{--c:var(--ef-bluegray)}
.dx-row:hover{background:var(--ef-bg-subtle)}
.dx-date{text-decoration:none;color:var(--ef-ink);min-width:0}.dx-date b{display:block;font-size:.94rem;font-weight:800}.dx-date:hover b{text-decoration:underline}
.dx-date small,.dx-n small{display:block;font-size:.74rem;color:var(--ef-muted)}
.dx-figs{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.dx-n{font-weight:750;font-size:.9rem;font-variant-numeric:tabular-nums}
.dx-n i{display:block;font-style:normal;font-size:.68rem;font-weight:700;color:var(--ef-muted)}
.dx-n[data-v=pos]>span{color:color-mix(in srgb,var(--ef-gold) 80%,#000)}.dx-n[data-v=neg]>span{color:var(--ef-danger)}.dx-n[data-v=zero]>span{color:var(--ef-emerald)}
.dx-by{grid-column:1/-1;font-size:.76rem;color:var(--ef-muted)}
.dx-do{grid-column:1/-1;display:flex;gap:6px}.dx-do>.dx-btn{flex:1}
@container dxl (min-width:820px){
  .dx-th,.dx-row{display:grid;grid-template-columns:minmax(130px,1.1fr) minmax(110px,1fr) minmax(110px,1fr) minmax(120px,1fr) 96px minmax(130px,1.1fr) 178px;gap:14px}
  .dx-th{padding:8px 14px 8px 17px;background:var(--ef-bg-subtle);font-size:.66rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
  .dx-th .r{text-align:right}
  .dx-row{padding:9px 14px}
  .dx-figs{display:contents}.dx-n{text-align:right;grid-row:1}.dx-n i{display:none}
  .dx-date{grid-column:1;grid-row:1}.dx-n:nth-child(1){grid-column:2}.dx-n:nth-child(2){grid-column:3}.dx-n:nth-child(3){grid-column:4}
  .dx-by span{display:block}.dx-by i{display:none}
  .dx-st{grid-column:5;grid-row:1}.dx-by{grid-column:6;grid-row:1}.dx-do{grid-column:7;grid-row:1;justify-content:flex-end}.dx-do>.dx-btn{flex:0 0 auto}
}
.dx-empty{padding:36px 16px;text-align:center;color:var(--ef-muted);font-size:.9rem;border-top:1px solid var(--ef-border)}
.dx-empty .bi-calendar-check{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
.dx-foot{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;border-top:1px solid var(--ef-border);font-size:.8rem;color:var(--ef-muted)}
.dx-foot nav{overflow-x:auto;max-width:100%}
/* phone action bar */
.dx-mbar{display:none;position:fixed;left:0;right:0;bottom:0;z-index:1040;gap:8px;grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:var(--ef-surface);border-top:1px solid var(--ef-border)}
@media (max-width:767.98px){.dx-mbar{display:grid}.dx-mbar .dx-btn{padding-left:8px;padding-right:8px}.dx-mbar #mobileFilterBtn{width:44px}}
/* modals */
.dx-modal .modal-content{background:var(--ef-surface);border:1px solid var(--ef-border);border-radius:16px}
.dx-modal .modal-title{color:var(--ef-ink);font-size:.95rem;font-weight:750}
.dx-lab{display:block;margin-bottom:6px;font-size:.76rem;font-weight:700;color:var(--ef-muted)}
.dx-in{width:100%;height:44px;padding:0 12px;font-size:16px;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-surface);color:var(--ef-ink)}
@media print{.dx-acts,.dx-f,.dx-do,.dx-mbar,.dx-tabs{display:none!important}}
</style>
@endpush

<div class="dx">
    <header class="dx-hero">
        <div class="dx-top">
            <span class="dx-ic" aria-hidden="true"><i class="bi bi-calendar-check"></i></span>
            <div class="dx-h">
                <h1>Daily Closing</h1>
                <p>@if($todayClosed)<i class="bi bi-check2-circle"></i> Today is closed @else<b>Today is not closed yet</b>@endif · check each day's spending against what was paid</p>
            </div>
            <div class="dx-acts">
                @if(! $todayClosed)<a href="{{ route('admin.daily-closings.create') }}" class="dx-btn --gold"><i class="bi bi-calendar-check"></i> Close Today</a>@endif
                <button type="button" class="dx-btn" data-bs-toggle="modal" data-bs-target="#pastDateModal"><i class="bi bi-calendar-plus"></i> Past Date</button>
                <button type="button" class="dx-btn" onclick="window.print()" title="Print" aria-label="Print"><i class="bi bi-printer"></i></button>
            </div>
        </div>
        <div class="dx-k">
            <div><strong>{{ $rs($summary['expense_total']) }}</strong><span>Expenses · {{ $summary['total_count'] }} {{ Str::plural('closing', $summary['total_count']) }}</span></div>
            <div><strong>{{ $rs($summary['payment_total']) }}</strong><span>Payments made</span></div>
            <div data-v="{{ $vTone }}"><strong>{{ $rs(abs($variance)) }}</strong><span>Difference · {{ $vNote }}</span></div>
            <a href="{{ $tab('draft') }}" class="{{ $drafts ? '--gold' : '' }}"><strong>{{ $drafts }}</strong><span>{{ $drafts ? Str::plural('draft', $drafts).' to review →' : 'no drafts to review' }}</span></a>
        </div>
    </header>

    {{-- Was each recent day closed? Tap a day to open it, or to close it. --}}
    <section class="dx-panel" aria-label="Last 14 days">
        <div class="dx-ph"><h2>Last 14 days</h2>
            @if($missed)<span class="--bad"><i class="bi bi-exclamation-circle"></i> {{ $missed }} {{ Str::plural('day', $missed) }} with money moved but not closed</span>
            @else<span>No day with money movement was missed</span>@endif
            <span>Tap a day to open or close it</span></div>
        <div class="dx-days">
            @foreach($days as $d)
                @php
                    $c = $d['closing']; $moved = $d['spent'] > 0 || $d['paid'] > 0; $isToday = $d['date']->isToday();
                    [$s, $ic, $say] = match (true) {
                        $c && $c->isDraft() => ['draft', 'bi-pencil-square', 'Draft'],
                        (bool) $c => ['done', 'bi-check-circle-fill', ucfirst($c->status)],
                        $moved && ! $isToday => ['missed', 'bi-exclamation-circle-fill', $rs0(max($d['spent'], $d['paid']))],
                        $moved => ['open', 'bi-circle', $rs0(max($d['spent'], $d['paid']))],
                        default => ['open', 'bi-dash', $isToday ? 'Open' : 'No money'],
                    };
                    $full = $d['date']->format('D d M Y').': '.($c ? ucfirst($c->status) : ($moved ? 'not closed, expenses '.$rs($d['spent']).', payments '.$rs($d['paid']) : 'not closed, no expenses or payments'));
                @endphp
                <a class="dx-day {{ $isToday ? '--today' : '' }}" data-s="{{ $s }}" title="{{ $full }}" aria-label="{{ $full }}"
                   href="{{ $c ? route($c->canEdit() ? 'admin.daily-closings.edit' : 'admin.daily-closings.show', $c) : route('admin.daily-closings.create', $isToday ? [] : ['date' => $d['date']->toDateString()]) }}">
                    <small>{{ $isToday ? 'Today' : $d['date']->format('D') }}</small><b>{{ $d['date']->format('d') }}</b><i class="bi {{ $ic }}"></i><em>{{ $say }}</em></a>
            @endforeach
        </div>
    </section>

    <section class="dx-panel dx-list" aria-label="Closings">
        <div class="dx-bar">
            <nav class="dx-tabs" aria-label="Status">
                @foreach($tabs as $k => [$l, $n])<a href="{{ $tab($k) }}" class="{{ $status === $k ? '--on' : '' }}" @if($status === $k) aria-current="page" @endif>{{ $l }} <b>{{ $n }}</b></a>@endforeach
            </nav>
            <form method="GET" class="dx-f {{ $keep ? '--open' : '' }}" id="filterBar">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <label>From<input type="date" name="from" value="{{ request('from') }}" max="{{ today()->toDateString() }}"></label>
                <label>To<input type="date" name="to" value="{{ request('to') }}" max="{{ today()->toDateString() }}"></label>
                <label class="--who">Created by<select name="created_by"><option value="">All users</option>
                    @foreach($adminUsers as $u)<option value="{{ $u->id }}" @selected(request('created_by') == $u->id)>{{ $u->name }}</option>@endforeach</select></label>
                <button type="submit" class="dx-btn --main" style="min-height:40px">Apply</button>
                @if($keep)<a href="{{ route('admin.daily-closings.index', array_filter(['status' => $status])) }}" class="dx-btn" style="min-height:40px">Reset</a>@endif
            </form>
        </div>

        @if($closings->isNotEmpty())
            <div class="dx-th" aria-hidden="true"><span>Date</span><span class="r">Expenses</span><span class="r">Payments</span><span class="r">Difference</span><span>Status</span><span>Last change</span><span class="r">Action</span></div>
        @endif
        @forelse($closings as $closing)
            @php
                $var = (float) $closing->expense_total - (float) $closing->payment_total;
                [$vt, $vn] = $var > 0.005 ? ['pos', 'to be paid'] : ($var < -0.005 ? ['neg', 'overpaid'] : ['zero', 'balanced']);
                $who = $closing->updater ?? $closing->creator;
                $when = ($closing->updater ? $closing->updated_at : $closing->created_at)->timezone($tz);
            @endphp
            <div class="dx-row" data-s="{{ $closing->status }}">
                <a class="dx-date" href="{{ route('admin.daily-closings.show', $closing) }}"><b>{{ $closing->date->format('d M Y') }}</b><small>{{ $closing->date->isToday() ? 'Today' : $closing->date->format('l') }} · {{ $closing->expense_count }} {{ Str::plural('expense', $closing->expense_count) }}</small></a>
                <div class="dx-figs">
                    <div class="dx-n"><i>Expenses</i><span>{{ $rs($closing->expense_total) }}</span></div>
                    <div class="dx-n"><i>Payments</i><span>{{ $rs($closing->payment_total) }}</span></div>
                    <div class="dx-n" data-v="{{ $vt }}"><i>Difference</i><span>{{ $var < -0.005 ? '−' : '' }}{{ $rs(abs($var)) }}</span><small>{{ $vn }}</small></div>
                </div>
                <div class="dx-st"><x-premium.chip :tone="$tones[$closing->status] ?? 'neutral'">{{ ucfirst($closing->status) }}</x-premium.chip></div>
                <div class="dx-by"><span>{{ $who?->name ?? '—' }}</span><i> · </i><span>{{ $when->format('d M, h:i A') }}</span></div>
                <div class="dx-do">
                    @if($closing->canEdit())
                        <a href="{{ route('admin.daily-closings.edit', $closing) }}" class="dx-btn --sm --main"><i class="bi bi-pencil-square"></i> Review</a>
                        <div class="dropdown">
                            <button type="button" class="dx-btn --sm" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions" title="More actions"><i class="bi bi-three-dots"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-color:var(--ef-border);border-radius:12px;min-width:170px;font-size:.86rem">
                                <li><a class="dropdown-item" href="{{ route('admin.daily-closings.show', $closing) }}"><i class="bi bi-eye me-2"></i> View details</a></li>
                                <li><form method="POST" action="{{ route('admin.daily-closings.recalculate', $closing) }}">@csrf @method('PATCH')
                                    <button type="submit" class="dropdown-item"><i class="bi bi-arrow-repeat me-2"></i> Recalculate</button></form></li>
                                @if($closing->canDelete())
                                    <li><hr class="dropdown-divider"></li>
                                    <li><button type="button" class="dropdown-item" style="color:var(--ef-danger)" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $closing->id }}"><i class="bi bi-trash me-2"></i> Delete</button></li>
                                @endif
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('admin.daily-closings.show', $closing) }}" class="dx-btn --sm"><i class="bi bi-eye"></i> View</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="dx-empty"><i class="bi bi-calendar-check"></i>
                @if($keep || $status) No closings match. <a href="{{ route('admin.daily-closings.index') }}">Show all</a>
                @else No daily closings yet. Close a day to compare what was spent with what was paid.@endif</div>
        @endforelse
        @if($closings->total())
            <div class="dx-foot"><span>Showing {{ $closings->firstItem() }}–{{ $closings->lastItem() }} of {{ $closings->total() }}</span>@if($closings->hasPages()){{ $closings->links() }}@endif</div>
        @endif
    </section>
</div>

{{-- phone: main actions stay in reach --}}
<div class="dx-mbar">
    @if(! $todayClosed)<a href="{{ route('admin.daily-closings.create') }}" class="dx-btn --main"><i class="bi bi-calendar-check"></i> Close Today</a>@else<span></span>@endif
    <button type="button" class="dx-btn" data-bs-toggle="modal" data-bs-target="#pastDateModal"><i class="bi bi-calendar-plus"></i> Past Date</button>
    <button type="button" class="dx-btn" id="mobileFilterBtn" aria-label="Show filters"><i class="bi {{ $keep ? 'bi-x-lg' : 'bi-funnel' }}"></i></button>
</div>

{{-- ═══ DELETE MODALS ══════════════════════════════════════════════════════ --}}
@foreach($closings as $closing)
    @if($closing->canDelete())
    <div class="modal fade dx-modal" id="deleteModal{{ $closing->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h6 class="modal-title">
                        <i class="bi bi-trash me-2" style="color:var(--ef-danger)"></i> Delete Closing
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="rounded-3 p-3 mb-3"
                         style="background:rgba(141,74,60,.06);border:1px solid rgba(141,74,60,.14)">
                        <p class="mb-0" style="color:var(--ef-danger);font-size:.82rem;font-weight:680">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            This cannot be undone.
                        </p>
                    </div>
                    <p style="color:var(--ef-ink-2);font-size:.88rem;margin:0">
                        Delete the closing for
                        <strong>{{ $closing->date->format('d M Y') }}</strong>?
                    </p>
                </div>
                <div class="modal-footer border-0 py-2 gap-2">
                    <button type="button" class="ef-btn" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST"
                          action="{{ route('admin.daily-closings.destroy', $closing) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="ef-btn"
                                style="background:var(--ef-danger);border-color:var(--ef-danger);color:#fff"
                                data-loading-text="Deleting…">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
@endforeach

{{-- ═══ PAST DATE MODAL ══════════════════════════════════════════════════ --}}
<div class="modal fade dx-modal" id="pastDateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h6 class="modal-title">
                    <i class="bi bi-calendar-plus me-2" style="color:var(--ef-bluegray)"></i>
                    Close Past Date
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p style="color:var(--ef-muted);font-size:.86rem;margin-bottom:18px;line-height:1.6">
                    Select a past date to create its daily closing record.
                </p>
                <div>
                    <label class="dx-lab">Select Date</label>
                    <input type="date" id="pastDateInput" class="dx-in"
                                                      max="{{ today()->subDay()->toDateString() }}" required>
                    <div style="color:var(--ef-faint);font-size:.74rem;margin-top:7px">
                        Future dates are not allowed.
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 gap-2">
                <button type="button" class="ef-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="ef-btn ef-btn-dark" id="pastDateProceed">
                    <i class="bi bi-arrow-right"></i> Proceed
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    // Past date modal
    const input   = document.getElementById('pastDateInput');
    const proceed = document.getElementById('pastDateProceed');

    proceed.addEventListener('click', function () {
        if (!input.value) {
            input.style.borderColor = 'var(--ef-danger)';
            input.focus();
            return;
        }
        window.location.href =
            "{{ route('admin.daily-closings.create') }}?date=" + encodeURIComponent(input.value);
    });

    input.addEventListener('input', function () {
        input.style.borderColor = '';
    });

    // Mobile filter toggle
    const filterBar     = document.getElementById('filterBar');
    const mobileFilterBtn = document.getElementById('mobileFilterBtn');

    if (mobileFilterBtn && filterBar) {
        mobileFilterBtn.addEventListener('click', function () {
            const open = filterBar.classList.toggle('--open');
            if (open) filterBar.scrollIntoView({ behavior: 'smooth', block: 'center' });
            this.querySelector('i').className = open ? 'bi bi-x-lg' : 'bi bi-funnel';
        });
    }
})();
</script>
@endpush

</x-admin-layout>
