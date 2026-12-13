<x-admin-layout title="Audit Logs">
@php
    $tz = 'Asia/Kolkata';
    $hasFilters = collect($filters)->filter()->isNotEmpty();
    $more = collect($filters)->only(['module', 'action', 'user_id', 'from', 'to'])->filter()->count();
    $link = fn (array $over) => route('admin.audit-logs.index', array_filter(array_merge($filters, $over)));
    $exportUrl = $link(['export' => '1']);
    $words = fn ($v) => str_replace('_', ' ', (string) $v);

    // action => [tone, icon]
    $look = fn (string $a) => match (true) {
        in_array($a, ['approved', 'verified', 'finalized', 'settled', 'reimbursed', 'completed', 'reconciled', 'reviewed'], true) => ['ok', 'bi-check2-circle'],
        in_array($a, ['deleted', 'rejected', 'cancelled', 'receipt_undone'], true) => ['bad', match ($a) { 'deleted' => 'bi-trash3', 'receipt_undone' => 'bi-arrow-counterclockwise', default => 'bi-x-circle' }],
        in_array($a, ['credited', 'debited', 'paid', 'marked_paid', 'adjusted', 'adjustment'], true) => ['money', 'bi-currency-rupee'],
        in_array($a, ['created', 'purchase_created', 'duplicated', 'alias_added'], true) => ['new', 'bi-plus-circle'],
        str_contains($a, 'updated') => ['edit', 'bi-pencil'],
        in_array($a, ['goods_received', 'handed_over'], true) => ['new', 'bi-box-seam'],
        $a === 'pdf_generated' => ['edit', 'bi-file-earmark-pdf'],
        $a === 'marked' => ['edit', 'bi-calendar-check'],
        in_array($a, ['submitted', 'requested'], true) => ['edit', 'bi-send'],
        default => ['edit', 'bi-journal-text'],
    };

    // stored value -> plain text
    $show = function ($v) use (&$show) {
        return match (true) {
            $v === null, $v === '', $v === [] => '—',
            is_bool($v) => $v ? 'yes' : 'no',
            is_array($v) => array_is_list($v) && collect($v)->every(fn ($x) => is_scalar($x)) ? implode(', ', $v) : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $v,
        };
    };
    $tiles = [
        '' => ['All events', 'bi-activity', $insights['total'], 'all', $hasFilters ? 'in this view' : 'all time'],
        'approvals' => ['Approvals', 'bi-check2-circle', $insights['approvals'], 'ok', 'approved or verified'],
        'financial' => ['Money', 'bi-currency-rupee', $insights['financial'], 'money', 'added, taken, settled'],
        'critical' => ['Critical', 'bi-exclamation-triangle', $insights['critical'], 'bad', 'deleted, rejected, undone'],
    ];
@endphp

@push('styles')
<style>
/* Audit log — compact header, number tiles that filter, one line per event (details open below it). --ef tokens only. */
.al{display:flex;flex-direction:column;gap:14px;max-width:none;padding-bottom:20px}
.al-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 14px;padding:16px 18px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-bluegray) 45%,var(--ef-ink)))}
.al-ic{flex:0 0 auto;width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;background:rgba(255,255,255,.12);color:var(--ef-gold-hi)}
.al-h{flex:1 1 220px;min-width:0}.al-h h1{margin:0;font-size:1.35rem;font-weight:800;color:#fff}
.al-h p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.75)}.al-h p b{color:#fff}
.al-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 14px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap;cursor:pointer}
.al-btn:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.al-btn.--main{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.al-acts{display:flex;gap:8px}.al-acts .al-btn{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff}
.al-q{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
@media (min-width:900px){.al-q{grid-template-columns:repeat(4,minmax(0,1fr))}}
.al-qi{position:relative;display:flex;flex-direction:column;gap:1px;padding:10px 14px;min-width:0;color:var(--ef-ink);text-decoration:none;background:color-mix(in srgb,var(--acc) var(--t,5%),var(--ef-surface))}
.al-qi:hover{color:var(--ef-ink);filter:brightness(.98)}
.al-qi small{font-size:.72rem;font-weight:700;color:var(--ef-muted)}.al-qi small .bi{color:var(--acc);margin-right:4px}
.al-qi strong{font-size:1.3rem;font-weight:800;line-height:1.2;color:var(--acc);font-variant-numeric:tabular-nums}
.al-qi em{font-style:normal;font-size:.72rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.al-qi.--on::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:var(--acc)}
.al-qi[data-k=all]{--acc:var(--ef-ink);--t:0%}.al-qi[data-k=ok]{--acc:var(--ef-emerald)}.al-qi[data-k=money]{--acc:color-mix(in srgb,var(--ef-amber) 70%,#000)}.al-qi[data-k=bad]{--acc:var(--ef-danger)}
.al-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);min-width:0;container:alp / inline-size}
.al-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;padding:10px 12px}
.al-search{position:relative;flex:1 1 110px;min-width:0}.al-search .bi{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--ef-faint)}
.al-bar input,.al-bar select{width:100%;min-height:42px;padding:5px 9px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-size:.86rem;min-width:0}
.al-search input{padding-left:36px}
.al-more{display:contents}
.al-more label{flex:0 1 112px;display:flex;flex-direction:column;gap:2px;margin:0;font-size:.68rem;font-weight:700;color:var(--ef-muted);min-width:0}
.al-more label:has([type=date]){flex-basis:138px}
.al-ft{display:none}
@container alp (max-width:819.98px){
  .al-bar input,.al-bar select{font-size:16px}
  .al-more{display:none}.al-ft{display:inline-flex}
  .al-bar.--open .al-more{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;width:100%;order:5}
  .al-bar:not(.--open) .al-go{display:none}.al-go{order:6}
}
.al-badge{min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:var(--ef-gold);color:#fff;font-size:.66rem;display:inline-flex;align-items:center;justify-content:center}

.al-day{display:flex;align-items:center;gap:8px;padding:7px 14px;border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle);font-size:.76rem;font-weight:800;color:var(--ef-ink-2)}
.al-day span{font-weight:600;color:var(--ef-muted)}
.al-ev{border-top:1px solid var(--ef-border);--c:var(--ef-bluegray)}
.al-day+.al-ev{border-top:0}
.al-ev[data-t=ok]{--c:var(--ef-emerald)}.al-ev[data-t=bad]{--c:var(--ef-danger)}.al-ev[data-t=money]{--c:var(--ef-amber)}.al-ev[data-t=new]{--c:var(--ef-info)}
.al-line{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:2px 11px;align-items:center;padding:10px 14px;list-style:none}
summary.al-line{cursor:pointer}summary.al-line::-webkit-details-marker{display:none}
.al-line:hover{background:var(--ef-bg-subtle)}
.al-i{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--c) 12%,transparent);color:color-mix(in srgb,var(--c) 80%,#000);grid-row:1/3;align-self:start}
.al-w{min-width:0}.al-w b{display:block;font-size:.9rem;font-weight:750;color:var(--ef-ink);overflow-wrap:anywhere}
.al-w small{display:block;font-size:.76rem;color:var(--ef-muted);overflow-wrap:anywhere}
.al-t{font-size:.78rem;font-weight:700;color:var(--ef-muted);white-space:nowrap;font-variant-numeric:tabular-nums;align-self:start;padding-top:2px}
.al-s{grid-column:2/-1;font-size:.78rem;color:var(--ef-ink-2);min-width:0;overflow-wrap:anywhere}.al-s i{font-style:normal;color:var(--ef-muted)}
.al-u{grid-column:2;font-size:.76rem;color:var(--ef-muted);min-width:0}.al-u small{font-size:.72rem;color:var(--ef-muted)}
.al-c{grid-column:3;justify-self:end;font-size:.76rem;font-weight:750;color:var(--ef-muted);white-space:nowrap}
details[open] .al-c .bi{display:inline-block;transform:rotate(180deg)}
@container alp (min-width:820px){
  .al-line{grid-template-columns:68px 32px minmax(190px,1.1fr) minmax(0,1.3fr) 150px 74px;gap:14px;padding:7px 14px}
  .al-line>*{grid-row:1!important;align-self:center!important}
  .al-t{grid-column:1;padding:0}.al-i{grid-column:2;width:32px;height:32px}.al-w{grid-column:3}.al-s{grid-column:4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.al-u{grid-column:5}.al-u small{display:block}.al-u .--dot{display:none}.al-c{grid-column:6}
}
.al-d{margin:0 14px 12px;border:1px solid var(--ef-border);border-radius:10px;overflow:hidden;font-size:.8rem}
@container alp (min-width:820px){.al-d{margin-left:128px}}
.al-d div{display:grid;grid-template-columns:minmax(90px,1fr) minmax(0,1.5fr) minmax(0,1.5fr);gap:10px;padding:6px 12px;border-top:1px solid var(--ef-border)}
.al-d.--one div{grid-template-columns:minmax(90px,1fr) minmax(0,3fr)}
.al-d div:first-child{border-top:0;background:var(--ef-bg-subtle);font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--ef-muted)}
.al-d span{overflow-wrap:anywhere;min-width:0}.al-d .k{color:var(--ef-muted);font-weight:650}
.al-d .--ch .o{color:var(--ef-danger);text-decoration:line-through}.al-d .--ch .n{color:var(--ef-emerald);font-weight:750}
.al-empty{padding:40px 16px;text-align:center;color:var(--ef-muted);font-size:.9rem;border-top:1px solid var(--ef-border)}
.al-empty .bi{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
.al-foot{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;border-top:1px solid var(--ef-border);font-size:.8rem;color:var(--ef-muted)}
.al-foot nav{overflow-x:auto;max-width:100%}
@media (max-width:639.98px){.al-ic{display:none}.al-hero{padding:14px}.al-acts{width:100%}.al-acts .al-btn:first-child{flex:1}.al-qi{padding:8px 11px}.al-qi strong{font-size:1.1rem}}
@media print{.al-acts,.al-bar,.al-foot nav{display:none!important}}
</style>
@endpush

<div class="al">
    <header class="al-hero">
        <span class="al-ic" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
        <div class="al-h"><h1>Audit Logs</h1>
            <p>Who did what, and when · <b>{{ number_format($insights['today']) }}</b> today @if($insights['top_user']) · most active: <b>{{ $insights['top_user'] }}</b>@endif</p></div>
        <div class="al-acts">
            <a href="{{ $exportUrl }}" class="al-btn"><i class="bi bi-download"></i> Export CSV</a>
            <button type="button" class="al-btn" onclick="window.print()" title="Print" aria-label="Print"><i class="bi bi-printer"></i></button>
        </div>
    </header>

    <nav class="al-q" aria-label="Quick groups">
        @foreach($tiles as $k => [$label, $icon, $n, $key, $note])
            <a href="{{ $link(['group' => $k]) }}" class="al-qi {{ $filters['group'] === $k ? '--on' : '' }}" data-k="{{ $key }}" @if($filters['group'] === $k) aria-current="page" @endif>
                <small><i class="bi {{ $icon }}"></i>{{ $label }}</small><strong>{{ number_format($n) }}</strong><em>{{ $note }}</em></a>
        @endforeach
    </nav>

    <section class="al-panel" aria-label="Events">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="al-bar {{ $more ? '--open' : '' }}" id="alBar" role="search">
            @if($filters['group'])<input type="hidden" name="group" value="{{ $filters['group'] }}">@endif
            <div class="al-search"><i class="bi bi-search"></i><input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name or record no." aria-label="Search name or record number"></div>
            <button type="button" class="al-btn al-ft" id="alFt" aria-controls="alBar"><i class="bi bi-sliders"></i> Filters @if($more)<span class="al-badge">{{ $more }}</span>@endif</button>
            <div class="al-more">
                <label>Area<select name="module"><option value="">All</option>@foreach($modules as $m)<option value="{{ $m }}" @selected($filters['module'] === $m)>{{ ucfirst($words($m)) }}</option>@endforeach</select></label>
                <label>Action<select name="action"><option value="">All</option>@foreach($actions as $a)<option value="{{ $a }}" @selected($filters['action'] === $a)>{{ ucfirst($words($a)) }}</option>@endforeach</select></label>
                <label>Person<select name="user_id"><option value="">All</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected($filters['user_id'] == $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                <label>From<input type="date" name="from" value="{{ $filters['from'] }}" max="{{ now($tz)->toDateString() }}"></label>
                <label>To<input type="date" name="to" value="{{ $filters['to'] }}" max="{{ now($tz)->toDateString() }}"></label>
            </div>
            <button type="submit" class="al-btn --main al-go">Apply</button>
            @if($hasFilters)<a href="{{ route('admin.audit-logs.index') }}" class="al-btn">Reset</a>@endif
        </form>

        @forelse($grouped as $dateStr => $dayLogs)
            @php $day = \Illuminate\Support\Carbon::parse($dateStr, $tz); @endphp
            <div class="al-day">{{ $day->isToday() ? 'Today' : ($day->isYesterday() ? 'Yesterday' : $day->format('D, d M Y')) }} <span>{{ $dayLogs->count() }} {{ Str::plural('event', $dayLogs->count()) }}</span></div>
            @foreach($dayLogs as $log)
                @php
                    [$tone, $icon] = $look($log->action);
                    $old = $log->old_values ?? []; $new = $log->new_values ?? [];
                    $keys = collect(array_keys($old))->merge(array_keys($new))->unique()->values();
                    $both = $old !== [] && $new !== [];
                    // what changed, in plain words: the first few simple values
                    $bits = $keys->filter(fn ($k) => ! $both || $show($old[$k] ?? null) !== $show($new[$k] ?? null))
                        ->map(fn ($k) => [$words($k), $show($both ? ($old[$k] ?? null) : null), Str::limit($show($new[$k] ?? ($both ? null : ($old[$k] ?? null))), 40)])
                        ->filter(fn ($b) => $both || $b[2] !== '—')->values();
                    $hidden = $keys->count() > 3 || $keys->contains(fn ($k) => mb_strlen($show($new[$k] ?? $old[$k] ?? null)) > 40);
                    $tag = $hidden ? 'summary' : 'div';
                    $at = $log->created_at->timezone($tz);
                    $title = ucfirst($words($log->action)).(str_contains($log->action, $log->module) ? '' : ' · '.$words($log->module));
                @endphp
                @if($hidden)<details class="al-ev" data-t="{{ $tone }}">@else<div class="al-ev" data-t="{{ $tone }}">@endif
                    <{{ $tag }} class="al-line">
                        <span class="al-i" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
                        <span class="al-w"><b>{{ $title }}</b><small>@if($log->reference_id)#{{ $log->reference_id }} @endif{{ $log->reference_label }}</small></span>
                        <time class="al-t" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $at->format('d M Y, h:i:s A') }}">{{ $at->format('h:i A') }}</time>
                        @if($bits->isNotEmpty())<span class="al-s">@foreach($bits->take(3) as [$k, $o, $n])<i>{{ $k }}:</i> {{ $both ? Str::limit($o, 24).' → ' : '' }}{{ $n }}@if(! $loop->last) · @endif @endforeach</span>@endif
                        <span class="al-u">{{ $log->user?->name ?? 'System' }}@if($log->ip_address)<span class="--dot"> · </span><small>{{ $log->ip_address }}</small>@endif</span>
                        @if($hidden)<span class="al-c">Details <i class="bi bi-chevron-down"></i></span>@endif
                    </{{ $tag }}>
                @if($hidden)
                    <div class="al-d {{ $both ? '' : '--one' }}">
                        <div><span>Field</span>@if($both)<span>Before</span><span>After</span>@else<span>Value</span>@endif</div>
                        @foreach($keys as $k)
                            @php $o = $show($old[$k] ?? null); $n = $show($new[$k] ?? null); @endphp
                            <div class="{{ $both && $o !== $n ? '--ch' : '' }}"><span class="k">{{ ucfirst($words($k)) }}</span>@if($both)<span class="o">{{ $o }}</span><span class="n">{{ $n }}</span>@else<span>{{ $old === [] ? $n : $o }}</span>@endif</div>
                        @endforeach
                    </div>
                </details>@else</div>@endif
            @endforeach
        @empty
            <div class="al-empty"><i class="bi bi-shield-check"></i>@if($hasFilters)No events match. <a href="{{ route('admin.audit-logs.index') }}">Show all</a>@else Nothing has been recorded yet.@endif</div>
        @endforelse
        @if($logs->total())
            <div class="al-foot"><span>Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ number_format($logs->total()) }} · Indian time</span>@if($logs->hasPages()){{ $logs->links() }}@endif</div>
        @endif
    </section>
</div>

@push('scripts')
<script>
document.getElementById('alFt').addEventListener('click', () => document.getElementById('alBar').classList.toggle('--open'));
</script>
@endpush
</x-admin-layout>
