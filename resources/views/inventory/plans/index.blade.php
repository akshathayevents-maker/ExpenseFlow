<x-admin-layout title="Purchase Plans">
@include('inventory.plans._style')
@php
    $isAdmin = auth()->user()->isAdmin();
    $rs = fn ($v) => '₹'.number_format((float) $v, 0);
    $today = now('Asia/Kolkata')->startOfDay();
    $oldest = $insight['oldest_waiting'] ? \Carbon\Carbon::parse($insight['oldest_waiting']) : null;
    $buyUrl = $insight['to_buy'] === 1 && $insight['to_buy_first']
        ? route('inventory.plans.show', $insight['to_buy_first']).'#act-buy'
        : route('inventory.plans.index', ['tab' => 'buy']).'#plans';
    $verdict = match (true) {
        $isAdmin && $counts['approve'] > 0 => ['bad', 'bi-hourglass-split', $counts['approve'].' '.Str::plural('plan', $counts['approve']).' waiting for your approval', ($insight['waiting_value'] > 0 ? 'Worth about '.$rs($insight['waiting_value']) : 'No prices entered yet').($oldest ? ' · oldest sent '.$oldest->diffForHumans() : '').'. The kitchen can buy only after you approve.', ['tab' => 'approve'], 'Review now'],
        $insight['to_buy'] > 0 => ['ok', 'bi-cart-check', $insight['to_buy'].' approved '.Str::plural('plan', $insight['to_buy']).' ready to buy', 'About '.$rs($insight['to_buy_value']).' to spend. Open a plan, pick the shop and create the purchase.', $buyUrl, 'Go buy'],
        $insight['receiving'] > 0 => ['info', 'bi-truck', $insight['receiving'].' '.Str::plural('plan', $insight['receiving']).' waiting for goods', 'Bought — receive the goods when they arrive so stock goes up.', ['tab' => 'buy'], 'See them'],
        default => ['calm', 'bi-check2-circle', 'Nothing waiting', 'No plan needs approval or buying right now. Start one from the low-stock list.', null, null],
    };
    $stage = fn ($p) => ['draft' => 0, 'rejected' => 0, 'submitted' => 1, 'approved' => 2, 'ordered' => 3, 'completed' => 4, 'cancelled' => -1][$p->status] ?? 0;
    $next = function ($p) use ($isAdmin) {
        return match ($p->status) {
            'submitted' => $isAdmin ? ['Approve', 'bad'] : ['With admin', 'muted'],
            'approved' => ['Buy', 'ok'],
            'ordered' => ['Receive', 'info'],
            'draft' => ['Send', 'warn'],
            'rejected' => ['Fix & resend', 'bad'],
            default => null,
        };
    };
    $tabs = [
        'mine' => ['My open plans', 'bi-person'],
        'approve' => ['Waiting approval', 'bi-hourglass-split'],
        'buy' => ['To buy / receive', 'bi-truck'],
        'done' => ['Closed', 'bi-check2-all'],
        'all' => ['All', 'bi-collection'],
    ];
@endphp
@push('styles')
<style>
/* Purchase plans — verdict banner, insight strip, plan cards with stage track. --ef tokens only. */
.pl{display:flex;flex-direction:column;gap:14px;max-width:none}
.pp-body{display:grid;gap:14px}
@media (min-width:1280px){.pp-body{grid-template-columns:minmax(0,1fr) 340px;align-items:start}.pp-rail{position:sticky;top:76px}}
.pp-main{display:flex;flex-direction:column;gap:14px;min-width:0}
.pp-rail{display:flex;flex-direction:column;gap:14px;min-width:0}
@media (min-width:700px) and (max-width:1279.98px){.pp-rail{display:grid;grid-template-columns:1fr 1fr;align-items:start}}
.pp-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;border-top:3px solid var(--acc)}
.pp-ch{display:flex;align-items:center;gap:8px;padding:11px 14px;border-bottom:1px solid var(--ef-border);font-weight:800;font-size:.92rem}
.pp-ch .bi{color:var(--acc)}
.pp-ch a{margin-left:auto;font-size:.76rem;font-weight:700;color:var(--ef-muted);text-decoration:none}
.pp-ch a:hover{color:var(--ef-ink)}
.pp-lanes{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--ef-border)}
.pp-lane{display:flex;flex-direction:column;padding:10px 12px;background:var(--ef-surface);text-decoration:none;color:var(--ef-ink)}
.pp-lane:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.pp-lane strong{font-size:1.25rem;font-weight:800;color:var(--c);line-height:1.1}
.pp-lane span{font-size:.74rem;color:var(--ef-muted);font-weight:650}
.pp-lane.--zero strong{color:var(--ef-faint)}
.pp-li{display:flex;align-items:center;gap:10px;padding:9px 14px;border-top:1px solid var(--ef-border);font-size:.84rem;text-decoration:none;color:var(--ef-ink)}
.pp-li:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.pp-li b{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:700}
.pp-li small{color:var(--ef-muted);white-space:nowrap}
.pp-li .--r{text-align:right;font-weight:800;font-variant-numeric:tabular-nums}
.pp-note{padding:10px 14px;font-size:.8rem;color:var(--ef-muted);border-top:1px solid var(--ef-border)}
.pp-cta{display:flex;align-items:center;justify-content:center;gap:7px;margin:10px 14px 12px;min-height:40px;border-radius:10px;background:var(--ef-ink);color:#fff;font-weight:800;font-size:.84rem;text-decoration:none}
.pp-cta:hover{color:#fff}.pp-cta .bi{color:var(--ef-gold-hi)}
.pp-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--v) 45%,var(--ef-ink)))}
.pp-hero[data-v=bad]{--v:var(--ef-danger)}.pp-hero[data-v=ok]{--v:var(--ef-emerald)}.pp-hero[data-v=info]{--v:var(--ef-info)}.pp-hero[data-v=calm]{--v:var(--ef-gold)}
.pp-hero>.bi{font-size:2rem;color:color-mix(in srgb,var(--v) 55%,#fff)}
.pp-hero h1{margin:0;font-size:1.3rem;font-weight:800;color:#fff}
.pp-hero p{margin:3px 0 0;font-size:.85rem;color:rgba(255,255,255,.78)}
.pp-hero-a{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.pp-hb{display:inline-flex;align-items:center;gap:7px;min-height:42px;padding:8px 14px;border-radius:11px;font-weight:800;font-size:.86rem;text-decoration:none;white-space:nowrap}
.pp-hb.--gold{background:var(--ef-gold);color:var(--ef-ink)}.pp-hb.--gold:hover{color:var(--ef-ink);filter:brightness(1.06)}
.pp-hb.--ghost{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2)}.pp-hb.--ghost:hover{color:#fff;background:rgba(255,255,255,.16)}
@media (max-width:639.98px){.pp-hero{padding:14px}.pp-hero h1{font-size:1.1rem}.pp-hero>.bi{display:none}.pp-hero-a{margin-left:0;width:100%}.pp-hb{flex:1;justify-content:center}}
.pp-kpi{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.pp-k{display:flex;flex-direction:column;gap:2px;padding:12px 14px;background:var(--ef-surface);min-width:0}
.pp-k small{font-size:.7rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted);display:flex;gap:6px;align-items:center}
.pp-k small .bi{color:var(--acc)}
.pp-k strong{font-size:1.35rem;font-weight:800;color:var(--acc);line-height:1.15;font-variant-numeric:tabular-nums}
.pp-k span{font-size:.75rem;color:var(--ef-muted)}
@media (max-width:899.98px){.pp-kpi{grid-template-columns:repeat(2,minmax(0,1fr))}.pp-k strong{font-size:1.15rem}}
.pp-tabs{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none}
.pp-tabs::-webkit-scrollbar{display:none}
.pp-tab{flex:0 0 auto;display:inline-flex;align-items:center;gap:7px;min-height:38px;padding:6px 13px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.82rem;font-weight:750;color:var(--ef-ink-2);text-decoration:none}
.pp-tab b{min-width:20px;height:20px;padding:0 6px;border-radius:10px;background:var(--ef-bg-subtle);font-size:.72rem;display:inline-flex;align-items:center;justify-content:center}
.pp-tab.--on{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}.pp-tab.--on b{background:rgba(255,255,255,.18);color:#fff}
.pp-tab.--alert:not(.--on) b{background:var(--ef-danger);color:#fff}
.pp-list{display:flex;flex-direction:column;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);overflow:hidden;box-shadow:var(--ef-shadow)}
.pp-row{display:grid;grid-template-columns:minmax(0,1.6fr) 120px 110px 170px 130px;gap:14px;align-items:center;padding:13px 16px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink);border-left:4px solid var(--tone,transparent)}
.pp-row:first-child{border-top:0}
.pp-row:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.pp-row[data-n=bad]{--tone:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 3%,var(--ef-surface))}
.pp-row[data-n=ok]{--tone:var(--ef-emerald)}.pp-row[data-n=info]{--tone:var(--ef-info)}.pp-row[data-n=warn]{--tone:var(--ef-amber)}
.pp-t{display:flex;align-items:center;gap:11px;min-width:0}
.pp-av{flex:0 0 auto;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:800;background:color-mix(in srgb,var(--ef-gold) 16%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.pp-t b{display:block;font-size:.93rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pp-t small{display:block;font-size:.75rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pp-due{font-size:.82rem;font-weight:700;white-space:nowrap}
.pp-due small{display:block;font-size:.7rem;font-weight:600;color:var(--ef-muted)}
.pp-due.--late{color:var(--ef-danger)}.pp-due.--soon{color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.pp-money{text-align:right;font-variant-numeric:tabular-nums}
.pp-money b{display:block;font-size:.92rem}
.pp-money small{font-size:.7rem;color:var(--ef-muted)}
.pp-stage{display:flex;flex-direction:column;gap:5px;min-width:0}
.pp-track{display:flex;gap:3px}
.pp-track i{flex:1;height:5px;border-radius:3px;background:var(--ef-border)}
.pp-track i.--on{background:var(--tone,var(--ef-emerald))}
.pp-stage span{font-size:.74rem;font-weight:700;color:var(--ef-ink-2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pp-go{justify-self:end;display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:9px;font-size:.78rem;font-weight:800;white-space:nowrap;background:var(--ef-bg-subtle);color:var(--ef-ink)}
.pp-go[data-n=bad]{background:var(--ef-danger);color:#fff}.pp-go[data-n=ok]{background:var(--ef-emerald);color:#fff}.pp-go[data-n=info]{background:var(--ef-info);color:#fff}.pp-go[data-n=warn]{background:color-mix(in srgb,var(--ef-amber) 85%,#000);color:#fff}
.pp-go[data-n=muted]{background:transparent;color:var(--ef-muted);border:1px dashed var(--ef-border)}
.pp-th{display:grid;grid-template-columns:minmax(0,1.6fr) 120px 110px 170px 130px;gap:14px;padding:8px 16px 8px 20px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.pp-th .--r{text-align:right}
@media (max-width:899.98px){
 .pp-th{display:none}
 .pp-row{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"t go" "st st" "due money";gap:8px 10px;padding:12px}
 .pp-t{grid-area:t}.pp-go{grid-area:go}.pp-stage{grid-area:st}.pp-due{grid-area:due}.pp-money{grid-area:money}
 .pp-due small{display:inline;margin-left:4px}
}
.pp-k{text-decoration:none;color:var(--ef-ink);position:relative;transition:background .15s}
a.pp-k:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.pp-k.--quiet strong{color:var(--ef-faint);font-size:1.15rem}
.pp-k.--quiet small,.pp-k.--quiet span{color:var(--ef-faint)}
.pp-k.--hot{background:color-mix(in srgb,var(--acc) 9%,var(--ef-surface));box-shadow:inset 0 3px 0 var(--acc)}
.pp-k.--hot strong{font-size:1.7rem}
.pp-k.--warm{background:color-mix(in srgb,var(--acc) 6%,var(--ef-surface));box-shadow:inset 0 3px 0 var(--acc)}
.pp-k.--money strong{font-size:1.5rem}
.pp-k em{font-style:normal}
.pp-k .--warn{display:inline-flex;gap:4px;align-items:center;color:color-mix(in srgb,var(--ef-amber) 70%,#000);font-weight:750}
.pp-k .--bad{display:inline-flex;gap:4px;align-items:center;color:var(--ef-danger);font-weight:750}
.pp-k-do{display:inline-block;margin-top:4px;font-size:.76rem;font-weight:800;color:var(--acc)}
/* rows: strong title, quiet meta, flags */
.pp-t b{font-weight:800;font-size:.96rem;color:var(--ef-ink)}
.pp-t small{color:var(--ef-faint)}
.pp-flag{display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 8px;border-radius:7px;font-size:.7rem;font-weight:800}
.pp-flag.--late{background:color-mix(in srgb,var(--ef-danger) 11%,transparent);color:var(--ef-danger)}
.pp-flag.--warn{background:color-mix(in srgb,var(--ef-amber) 14%,transparent);color:color-mix(in srgb,var(--ef-amber) 65%,#000)}
.pp-row[data-status=completed],.pp-row[data-status=cancelled]{opacity:.62}
.pp-row[data-status=completed] .pp-t b,.pp-row[data-status=cancelled] .pp-t b{font-weight:650}
.pp-money .--np{color:color-mix(in srgb,var(--ef-amber) 70%,#000);font-weight:800;font-size:.78rem}
.pp-due.--late{font-weight:800}
.pl-empty{padding:40px 16px;text-align:center;color:var(--ef-muted);font-size:.9rem}
.pl-empty .bi{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
</style>
@endpush
<div class="pl">
    <section class="pp-hero" data-v="{{ $verdict[0] }}">
        <i class="bi {{ $verdict[1] }}"></i>
        <div style="flex:1 1 280px;min-width:0"><h1>{{ $verdict[2] }}</h1><p>{{ $verdict[3] }}</p></div>
        <div class="pp-hero-a">
            @if($verdict[4])<a href="{{ is_string($verdict[4]) ? $verdict[4] : route('inventory.plans.index', $verdict[4]) }}" class="pp-hb --gold">{{ $verdict[5] }} <i class="bi bi-arrow-right"></i></a>@endif
            <a href="{{ route('inventory.plans.suggestions') }}" class="pp-hb --ghost"><i class="bi bi-graph-down"></i> Low-stock list</a>
            <a href="{{ route('inventory.plans.create') }}" class="pp-hb {{ $verdict[4] ? '--ghost' : '--gold' }}"><i class="bi bi-plus-lg"></i> New plan</a>
        </div>
    </section>
    @if(session('success'))<div class="alert alert-success mb-0">{{ session('success') }}</div>@endif

    @php
        $kWait = $counts['approve'] > 0 && $isAdmin; $kBuy = $insight['to_buy'] > 0; $kLate = $insight['receiving_late'] > 0;
    @endphp
    <section class="pp-kpi" aria-label="Insights">
        <a class="pp-k {{ $kWait ? '--hot' : ($counts['approve'] ? '' : '--quiet') }}" href="{{ route('inventory.plans.index', ['tab' => 'approve']) }}" style="--acc:var(--ef-danger)">
            <small><i class="bi bi-hourglass-split"></i>Waiting approval</small><strong>{{ $counts['approve'] }}</strong>
            <span>@if($counts['approve']){{ $insight['waiting_value'] > 0 ? '≈ '.$rs($insight['waiting_value']) : '' }}@if($insight['unpriced_waiting'])<em class="--warn"><i class="bi bi-exclamation-triangle-fill"></i> {{ $insight['unpriced_waiting'] }} without prices</em>@endif {{ $oldest ? '· oldest '.$oldest->diffForHumans(null, true) : '' }}@else none pending @endif</span>
            @if($kWait)<em class="pp-k-do">Approve now →</em>@endif</a>
        <a class="pp-k {{ $kBuy ? '--warm' : '--quiet' }}" href="{{ $kBuy ? $buyUrl : route('inventory.plans.index', ['tab' => 'buy']) }}" style="--acc:var(--ef-emerald)">
            <small><i class="bi bi-cart-check"></i>Ready to buy</small><strong>{{ $insight['to_buy'] }}</strong>
            <span>{{ $kBuy ? '≈ '.$rs($insight['to_buy_value']).' to spend' : 'nothing approved' }}</span>@if($kBuy)<em class="pp-k-do">Go buy →</em>@endif</a>
        <a class="pp-k {{ $kLate ? '--hot' : ($insight['receiving'] ? '' : '--quiet') }}" href="{{ route('inventory.plans.index', ['tab' => 'buy']) }}" style="--acc:{{ $kLate ? 'color-mix(in srgb,var(--ef-amber) 80%,#000)' : 'var(--ef-info)' }}">
            <small><i class="bi bi-truck"></i>Waiting for goods</small><strong>{{ $insight['receiving'] }}</strong>
            <span>@if($kLate)<em class="--warn"><i class="bi bi-exclamation-triangle-fill"></i> {{ $insight['receiving_late'] }} bought 2+ days ago, not received</em>@else bought, not fully received @endif</span></a>
        <div class="pp-k --money" style="--acc:var(--ef-ink)">
            <small><i class="bi bi-currency-rupee"></i>Spent this month</small><strong>{{ $rs($insight['spent_month']) }}</strong>
            <span>@if($insight['overdue'])<em class="--bad"><i class="bi bi-alarm"></i> {{ $insight['overdue'] }} {{ Str::plural('plan', $insight['overdue']) }} past needed date</em>@else via plans · {{ now('Asia/Kolkata')->format('F') }}@endif</span></div>
    </section>

    <div class="pp-body">
    <div class="pp-main">
    <nav class="pp-tabs" aria-label="Plans">
        @foreach($tabs as $k => [$l, $i])
            @continue(! $all && $k === 'approve' && ! $counts['approve'])
            <a href="{{ route('inventory.plans.index', ['tab' => $k]) }}" class="pp-tab {{ $tab === $k ? '--on' : '' }} {{ $k === 'approve' && $isAdmin && $counts['approve'] ? '--alert' : '' }}"><i class="bi {{ $i }}"></i>{{ $l }} <b>{{ $counts[$k] }}</b></a>
        @endforeach
    </nav>

    <section class="pp-list" aria-label="Plans" id="plans" style="scroll-margin-top:80px">
        @if($plans->count())<div class="pp-th" aria-hidden="true"><span>Plan</span><span>Needed by</span><span class="--r">Value</span><span>Stage</span><span class="--r">Next</span></div>@endif
        @forelse($plans as $p)
            @php
                $n = $next($p); $st = $stage($p); $d = $p->planned_date;
                $open = in_array($p->status, ['draft', 'submitted', 'approved', 'rejected'], true);
                $dueCls = $d && $open ? ($d->lt($today) ? '--late' : ($d->lte($today->copy()->addDay()) ? '--soon' : '')) : '';
                $stageTxt = ['draft' => 'Draft — not sent', 'rejected' => 'Sent back', 'submitted' => 'Waiting approval', 'approved' => 'Approved — to buy', 'ordered' => 'Bought — receiving', 'completed' => 'Closed', 'cancelled' => 'Cancelled'][$p->status] ?? $p->statusLabel();
                $initials = collect(explode(' ', (string) $p->creator?->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
            @endphp
            <a class="pp-row" href="{{ route('inventory.plans.show', $p) }}" data-plan="{{ $p->id }}" data-status="{{ $p->status }}" data-n="{{ $n[1] ?? '' }}">
                <span class="pp-t"><span class="pp-av" title="{{ $p->creator?->name }}">{{ $initials ?: '?' }}</span>
                    <span style="min-width:0"><b>{{ $p->title }}</b>@php $openDays = $p->open_since ? (int) \Carbon\Carbon::parse(substr((string) $p->open_since, 0, 10), 'Asia/Kolkata')->diffInDays($today) : 0; @endphp<small>{{ $p->reference() }} · {{ $p->items_count }} {{ Str::plural('item', $p->items_count) }} · {{ $p->creator?->name }}@if($p->purchases_count) · {{ $p->purchases_count }} {{ Str::plural('purchase', $p->purchases_count) }}@endif</small>
                    @if($dueCls === '--late')<span class="pp-flag --late"><i class="bi bi-alarm"></i> {{ $d->diffInDays($today) }} {{ Str::plural('day', $d->diffInDays($today)) }} past needed date</span>@endif
                    @if($p->status === 'ordered' && $openDays >= 2)<span class="pp-flag --warn"><i class="bi bi-truck"></i> bought {{ $openDays }} days ago — goods not received</span>@endif
                    @if($p->status === 'submitted' && (float) $p->est_total <= 0)<span class="pp-flag --warn"><i class="bi bi-question-circle"></i> no prices — cost unknown</span>@endif
                </span></span>
                <span class="pp-due {{ $dueCls }}">{{ $d ? ($d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tomorrow' : $d->format('d M'))) : '—' }}<small>{{ $dueCls === '--late' ? $d->diffInDays($today).' days late' : 'needed by' }}</small></span>
                <span class="pp-money">@if((float) $p->spent_total > 0)<b>{{ $rs($p->spent_total) }}</b><small>spent</small>@elseif((float) $p->est_total > 0)<b>{{ $rs($p->est_total) }}</b><small>estimate</small>@else<b class="--np">? ₹</b><small>no prices</small>@endif</span>
                <span class="pp-stage" style="--tone:{{ $p->status === 'rejected' || $p->status === 'cancelled' ? 'var(--ef-danger)' : 'var(--ef-emerald)' }}">
                    <span class="pp-track" title="Prepared · Approved · Bought · Received">@for($k = 1; $k <= 4; $k++)<i class="{{ $st >= $k ? '--on' : '' }}"></i>@endfor</span>
                    <span>{{ $stageTxt }}</span></span>
                @if($n)<span class="pp-go" data-n="{{ $n[1] }}">{{ $n[0] }} <i class="bi bi-chevron-right"></i></span>@else<span class="pp-go">View <i class="bi bi-chevron-right"></i></span>@endif
            </a>
        @empty
            <div class="pl-empty"><i class="bi bi-cart"></i>No plans here. <a href="{{ route('inventory.plans.suggestions') }}">Start from the low-stock list</a> or <a href="{{ route('inventory.plans.create') }}">a blank plan</a>.</div>
        @endforelse
        @if($plans->hasPages())<div style="padding:10px 14px;border-top:1px solid var(--ef-border)">{{ $plans->links() }}</div>@endif
    </section>
    </div>
    <aside class="pp-rail" aria-label="Insights">
        <section class="pp-card" style="--acc:var(--ef-danger)">
            <div class="pp-ch"><i class="bi bi-graph-down"></i> For the next plan <a href="{{ route('inventory.plans.suggestions') }}">Low-stock list →</a></div>
            <div class="pp-lanes">
                @foreach([['Buy now', $lowSnap['now']->count(), 'var(--ef-danger)'], ['Running low', $lowSnap['low']->count(), 'color-mix(in srgb,var(--ef-amber) 80%,#000)'], ['Ran out', $lowSnap['ranout'], 'color-mix(in srgb,var(--ef-gold) 75%,#000)'], ['Already on order', $lowSnap['covered'], 'var(--ef-info)']] as [$l, $n, $c])
                    <a class="pp-lane {{ $n ? '' : '--zero' }}" href="{{ route('inventory.plans.suggestions') }}" style="--c:{{ $c }}"><strong>{{ $n }}</strong><span>{{ $l }}</span></a>
                @endforeach
            </div>
            @foreach($lowSnap['now']->concat($lowSnap['low'])->take(5) as $it)
                <div class="pp-li"><b>{{ $it->name }}</b><small>{{ rtrim(rtrim(number_format((float) $it->current_stock, 3, '.', ''), '0'), '.') ?: '0' }} {{ $it->unit }} left</small></div>
            @endforeach
            @if($lowSnap['now']->isEmpty() && $lowSnap['low']->isEmpty())
                <div class="pp-note"><i class="bi bi-info-circle"></i> Nothing is below a minimum level.@if($lowSnap['never']) {{ $lowSnap['never'] }} catalogue items were never stocked — set minimum levels so they show here when they run low.@endif</div>
            @endif
            <a class="pp-cta" href="{{ route('inventory.plans.suggestions') }}"><i class="bi bi-cart-plus"></i> Pick items for a plan</a>
        </section>
        <section class="pp-card" style="--acc:var(--ef-gold)">
            <div class="pp-ch"><i class="bi bi-receipt"></i> Recently bought <a href="{{ route('inventory.purchases.index') }}">Purchases →</a></div>
            @forelse($recentBuys as $pu)
                <a class="pp-li" href="{{ route('inventory.purchases.show', $pu) }}"><span style="flex:1;min-width:0"><b style="display:block">{{ $pu->supplierLabel() }}</b><small>{{ $pu->reference() }} · {{ $pu->purchase_date?->format('d M') }} · {{ $pu->statusLabel() }}</small></span><span class="--r">{{ (float) $pu->grand_total > 0 ? $rs($pu->grand_total) : '—' }}</span></a>
            @empty
                <div class="pp-note">No purchases from plans yet.</div>
            @endforelse
        </section>
    </aside>
    </div>
</div>
</x-admin-layout>
