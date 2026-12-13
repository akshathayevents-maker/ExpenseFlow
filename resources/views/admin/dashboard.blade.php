<x-admin-layout title="Admin Dashboard">
@php
    $hour     = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $name     = explode(' ', auth()->user()->name)[0];
    $eventTypes = \App\Models\HallBooking::eventTypes();
    $att      = $attendanceToday;
    $attTotal = max(1, array_sum($att));
    $processed = $stats['total_processed'] ?: 1;
    $approvalRate = (int) round($stats['approved_total'] / $processed * 100);
    $prioTone = ['urgent' => 'bad', 'high' => 'warn', 'medium' => 'info', 'low' => 'muted'];
    $time = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->format('g:i A') : '—';
    $rs = fn ($v) => abs($v) >= 100000 ? '₹'.number_format($v / 100000, 2).'L' : '₹'.number_format($v, 0);
    $collectPct = $month['revenue'] > 0 ? min(100, round($month['collected'] / $month['revenue'] * 100)) : 0;
@endphp

@push('styles')
<style>
/* Admin dashboard — same language as Purchases / Meal plans / Event requests:
   header, coloured attention strip, panels with a 3px top accent, rail. */
.ad{display:flex;flex-direction:column;gap:14px;container:ad / inline-size}
.ad a:focus-visible{outline:2px solid var(--ef-emerald);outline-offset:2px}
.ad-head{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px 16px;padding-bottom:12px;border-bottom:1px solid var(--ef-border)}
.ad-title{flex:1 1 280px;min-width:0}
.ad-title h1{margin:0;font-size:1.45rem;font-weight:800;letter-spacing:-.02em;color:var(--ef-ink)}
.ad-title p{margin:2px 0 0;font-size:.84rem;color:var(--ef-muted)}
.ad-title p b{color:var(--ef-ink)}
.ad-title p .--warn{color:#b4531c}
.ad-acts{display:flex;gap:8px;flex-wrap:wrap}
.ad-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 14px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap;box-shadow:0 1px 2px rgba(19,17,16,.05)}
.ad-btn:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.ad-btn .bi{color:var(--ef-gold)}
.ad-btn.--main{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.ad-btn.--main .bi{color:#f0c97a}
@media (max-width:639.98px){.ad-acts{width:100%;display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.ad-title h1{font-size:1.25rem}}

/* premium hero */
.ad-hero{display:flex;flex-direction:column;gap:16px;padding:22px 24px;border-radius:20px;color:#fff;position:relative;overflow:hidden;
  background:radial-gradient(120% 140% at 100% 0%,color-mix(in srgb,var(--ef-gold) 28%,transparent) 0%,transparent 45%),linear-gradient(135deg,var(--ef-ink) 0%,color-mix(in srgb,var(--ef-emerald) 42%,var(--ef-ink)) 100%);box-shadow:0 18px 40px -18px rgba(0,0,0,.45)}
.ad-hero-top{display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px 18px}
.ad-hero small{display:block;font-size:.72rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--ef-gold-hi)}
.ad-hero h1{margin:4px 0 0;font-size:1.75rem;font-weight:800;letter-spacing:-.02em;color:#fff}
.ad-hero p{margin:6px 0 0;display:flex;flex-wrap:wrap;gap:6px 16px;font-size:.86rem;color:rgba(255,255,255,.78)}
.ad-hero p .bi{color:var(--ef-gold-hi);margin-right:4px}
.ad-hero p .--warn{color:#ffd28a;font-weight:800}
.ad-hero-acts{display:flex;gap:8px;flex-wrap:wrap}
.ad-hb{display:inline-flex;align-items:center;gap:7px;min-height:42px;padding:8px 15px;border-radius:12px;font-weight:800;font-size:.86rem;text-decoration:none;border:1px solid rgba(255,255,255,.22);background:rgba(255,255,255,.08);color:#fff;backdrop-filter:blur(4px)}
.ad-hb:hover{color:#fff;background:rgba(255,255,255,.16)}
.ad-hb.--gold{background:linear-gradient(180deg,var(--ef-gold-hi),var(--ef-gold));border-color:transparent;color:var(--ef-ink);box-shadow:0 6px 16px -6px color-mix(in srgb,var(--ef-gold) 70%,transparent)}
.ad-hb.--gold:hover{color:var(--ef-ink);filter:brightness(1.05)}
.ad-hero-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1px;border-radius:14px;overflow:hidden;background:rgba(255,255,255,.12)}
.ad-hero-kpis a{display:flex;flex-direction:column;gap:3px;padding:13px 15px;background:rgba(10,12,10,.28);text-decoration:none;color:#fff;min-width:0}
.ad-hero-kpis a:hover{background:rgba(10,12,10,.18);color:#fff}
.ad-hero-kpis small{font-size:.66rem;letter-spacing:.08em;color:rgba(255,255,255,.62);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-hero-kpis b{font-size:1.45rem;font-weight:800;font-variant-numeric:tabular-nums;line-height:1.15}
.ad-hero-kpis span{font-size:.74rem;color:rgba(255,255,255,.66);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-hero-kpis .--alert b{color:#ffb4a8}
.ad-hbar{display:block;height:4px;border-radius:3px;background:rgba(255,255,255,.15);overflow:hidden;margin:2px 0}
.ad-hbar i{display:block;height:100%;background:var(--ef-gold-hi)}
@media (max-width:1099.98px){.ad-hero-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:639.98px){.ad-hero{padding:16px}.ad-hero h1{font-size:1.3rem}.ad-hero-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ad-hero-kpis b{font-size:1.15rem}.ad-hero-acts{width:100%}.ad-hb{flex:1;justify-content:center}}
.ad-hero-kpis a:last-child:nth-child(odd){grid-column:auto}
@media (min-width:640px) and (max-width:1099.98px){.ad-hero-kpis a:last-child:nth-child(3n+2){grid-column:span 2}}
@media (max-width:639.98px){.ad-hero-kpis a:last-child:nth-child(odd){grid-column:1/-1}}
@media (max-width:1099.98px){.ad-q .ad-qi:last-child:nth-child(3n+1){grid-column:1/-1}}
.ad-panel{box-shadow:var(--ef-shadow)}
/* attention strip */
.ad-q{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden;box-shadow:0 1px 2px rgba(19,17,16,.04)}
.ad-qi{position:relative;display:flex;flex-direction:column;gap:2px;padding:11px 14px;color:var(--ef-ink);text-decoration:none;min-width:0;background:linear-gradient(var(--tint,transparent),var(--tint,transparent)),var(--ef-surface)}
.ad-qi:hover{color:var(--ef-ink);filter:brightness(.98)}
.ad-qi small{display:flex;align-items:center;gap:6px;font-size:.72rem;font-weight:700;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-qi small .bi{color:var(--acc)}
.ad-qi strong{font-size:1.35rem;font-weight:800;font-variant-numeric:tabular-nums;line-height:1.15;color:var(--acc)}
.ad-qi span{font-size:.7rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-qi.--zero strong{color:var(--ef-faint)}
.ad-qi.--zero{--tint:transparent}
.ad-qi.--hot small::after{content:"";width:7px;height:7px;border-radius:50%;background:var(--acc);margin-left:auto;flex:0 0 auto;animation:adPulse 1.6s ease-in-out infinite}
@keyframes adPulse{0%,100%{opacity:1}50%{opacity:.25}}
@media (prefers-reduced-motion:reduce){.ad-qi.--hot small::after{animation:none}}
.ad-qi.--hot::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:var(--acc)}
.ad-qi[data-k=expenses]{--acc:var(--ef-bluegray);--tint:transparent}
.ad-qi[data-k=overtime]{--acc:var(--ef-info);--tint:color-mix(in srgb,var(--ef-info) 6%,transparent)}
.ad-qi[data-k=advances]{--acc:var(--ef-teal);--tint:color-mix(in srgb,var(--ef-teal) 6%,transparent)}
.ad-qi[data-k=leave]{--acc:var(--ef-emerald);--tint:rgba(30,122,60,.05)}
.ad-qi[data-k=regularizations]{--acc:var(--ef-teal);--tint:color-mix(in srgb,var(--ef-teal) 6%,transparent)}
.ad-qi[data-k=plans]{--acc:color-mix(in srgb,var(--ef-gold) 75%,#000);--tint:color-mix(in srgb,var(--ef-gold) 9%,transparent)}
.ad-qi[data-k=wallets]{--acc:var(--ef-danger);--tint:color-mix(in srgb,var(--ef-danger) 5%,transparent)}
/* all six stay visible (no swipe) — 3 × 2 on tablets and phones */
@media (max-width:1299.98px){.ad-q{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media (min-width:1100px) and (max-width:1299.98px){.ad-q .ad-qi:last-child:nth-child(4n+3){grid-column:span 2}}
@media (max-width:1099.98px){.ad-q{grid-template-columns:repeat(3,minmax(0,1fr))}.ad-qi{padding:8px 10px}.ad-qi strong{font-size:1.15rem}}
@media (max-width:399.98px){.ad-qi span{display:none}.ad-qi small{font-size:.68rem}}

/* layout */
.ad-body{display:flex;flex-direction:column;gap:14px}
.ad-col{display:contents}   /* phone: one list, most urgent first (order on the panels) */
.ad-col>*{order:var(--o)}
/* tablet: two columns, the last group side by side below */
@container ad (min-width:600px){
  .ad-body{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
  .ad-col{display:flex;flex-direction:column;gap:14px;min-width:0}.ad-col>*{order:0}
  .ad-col>:last-child{flex:1}
  .ad-col.--c{grid-column:1/-1;display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
}
/* laptop and up: three equal columns over the full width, ending on one line */
@container ad (min-width:900px){
  .ad-body{grid-template-columns:repeat(3,minmax(0,1fr))}
  .ad-col.--c{grid-column:auto;display:flex}
}
.ad-panel{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:0 1px 2px rgba(19,17,16,.04);min-width:0;overflow:hidden;border-top:3px solid var(--acc,var(--ef-gold))}
.ad-ph{display:flex;align-items:center;gap:8px;padding:11px 14px;border-bottom:1px solid var(--ef-border);background:var(--tint)}
.ad-ph h2{margin:0;font-size:.95rem;font-weight:800;color:var(--ef-ink);display:flex;align-items:center;gap:8px;min-width:0}
.ad-ph h2 .bi{color:var(--acc)}
.ad-ph h2 em{font-style:normal;font-size:.68rem;font-weight:800;padding:2px 8px;border-radius:8px;background:rgba(200,144,42,.14);color:#8a5a10}
.ad-ph a{margin-left:auto;font-size:.78rem;font-weight:700;color:var(--ef-gold);text-decoration:none;white-space:nowrap}
.ad-pb{padding:6px 14px 12px}
.ad-empty{padding:22px 14px;text-align:center;color:var(--ef-muted);font-size:.86rem}
.ad-empty .bi{display:block;font-size:1.6rem;color:var(--ef-faint);margin-bottom:4px}

/* rows (events + requests) */
.ad-row{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:4px 12px;align-items:center;padding:10px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink);border-left:3px solid var(--tone,transparent)}
.ad-row:first-child{border-top:0}
.ad-row:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.ad-row[data-tone=bad]{--tone:var(--ef-danger)}
.ad-row[data-tone=warn]{--tone:#d89a3d}
.ad-row[data-tone=info]{--tone:#3b6ea5}
.ad-row[data-tone=food]{--tone:#d66e28}
.ad-row[data-tone=hall]{--tone:#3b6ea5}
.ad-row[data-tone=both]{--tone:var(--ef-emerald)}
.ad-time{width:62px;text-align:center;line-height:1.15;font-weight:800;font-size:.84rem;font-variant-numeric:tabular-nums}
.ad-time small{display:block;font-size:.66rem;font-weight:600;color:var(--ef-muted)}
.ad-av{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:rgba(200,144,42,.12);color:#9a6413;font-weight:800;font-size:.78rem}
.ad-t{display:block;font-weight:750;font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-s{display:block;font-size:.75rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-r{text-align:right;white-space:nowrap}
.ad-r b{display:block;font-size:.92rem;font-variant-numeric:tabular-nums}
.ad-r small{font-size:.7rem;color:var(--ef-muted)}
.ad-chip{display:inline-block;padding:1px 7px;border-radius:7px;font-size:.64rem;font-weight:800;text-transform:uppercase;letter-spacing:.03em;vertical-align:1px}
.ad-chip.--bad{background:rgba(192,57,43,.1);color:var(--ef-danger)}
.ad-chip.--warn{background:rgba(200,144,42,.15);color:#8a5a10}
.ad-chip.--info{background:rgba(59,110,165,.1);color:#2c5784}
.ad-chip.--muted{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.ad-foot{display:flex;flex-wrap:wrap;gap:6px 14px;padding:9px 14px;border-top:1px solid var(--ef-border);background:var(--ef-bg-subtle);font-size:.78rem;color:var(--ef-muted)}
.ad-foot a{color:var(--ef-ink);font-weight:700;text-decoration:none}
.ad-foot a:hover{text-decoration:underline}
@media (max-width:479.98px){.ad-row{grid-template-columns:auto minmax(0,1fr)}.ad-r{grid-column:2;text-align:left;display:flex;gap:8px;align-items:center}.ad-r b{display:inline}}

/* rail widgets */
.ad-bar{display:flex;height:8px;border-radius:6px;overflow:hidden;background:var(--ef-bg-subtle);margin:8px 0 10px}
.ad-bar i{display:block;height:100%}
.ad-legend{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 10px;font-size:.8rem}
.ad-legend span{display:flex;align-items:center;gap:6px;color:var(--ef-muted)}
.ad-legend span b{margin-left:auto;color:var(--ef-ink);font-variant-numeric:tabular-nums}
.ad-legend i{width:8px;height:8px;border-radius:50%;flex:0 0 auto}
.ad-kv{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;border-top:1px solid var(--ef-border);font-size:.82rem;color:var(--ef-muted);text-decoration:none}
.ad-kv:first-child{border-top:0}
.ad-kv b{color:var(--ef-ink);font-variant-numeric:tabular-nums;font-size:.9rem}
a.ad-kv:hover b{text-decoration:underline}
.ad-kv b.--bad{color:var(--ef-danger)}
.ad-kv b.--warn{color:#9a6413}
.ad-kv b.--zero{color:var(--ef-faint)}
.ad-meter{height:5px;border-radius:4px;background:var(--ef-bg-subtle);overflow:hidden;margin-top:-2px;margin-bottom:6px}
.ad-meter i{display:block;height:100%;background:var(--ef-emerald)}
.ad-quick{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:12px 14px}
.ad-quick a{display:flex;align-items:center;gap:8px;min-height:42px;padding:8px 10px;border-radius:10px;border:1px solid var(--ef-border);font-size:.8rem;font-weight:700;color:var(--ef-ink);text-decoration:none;min-width:0}
.ad-quick a .bi{color:var(--ef-gold)}
.ad-quick a:hover{border-color:var(--ef-gold)}
.ad-quick a span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>
@endpush

<div class="ad">
    <header class="ad-hero">
        <div class="ad-hero-top">
            <div style="flex:1 1 300px;min-width:0">
                <small>{{ now()->format('l, j F Y') }}</small>
                <h1>{{ $greeting }}, {{ $name }}</h1>
                <p><span><i class="bi bi-calendar-event"></i> {{ $ops['bookings_today'] }} {{ Str::plural('event', $ops['bookings_today']) }} today @if($ops['guests_today'])· {{ number_format($ops['guests_today']) }} guests @endif</span>
                   <span class="{{ $needsActionTotal ? '--warn' : '' }}"><i class="bi bi-bell"></i> {{ $needsActionTotal ? $needsActionTotal.' waiting for you' : 'all caught up' }}</span></p>
            </div>
            <div class="ad-hero-acts">
                <a href="{{ route('admin.analytics.index') }}" class="ad-hb"><i class="bi bi-graph-up-arrow"></i> Insights</a>
                <a href="{{ route('hall.bookings.create') }}" class="ad-hb --gold"><i class="bi bi-plus-lg"></i> New booking</a>
            </div>
        </div>
        <div class="ad-hero-kpis">
            <a href="{{ route('admin.analytics.index') }}"><small>Bookings · {{ now()->format('F') }}</small><b>{{ $rs($month['revenue']) }}</b><span>{{ $month['events'] }} {{ Str::plural('event', $month['events']) }}</span></a>
            <a href="{{ route('admin.analytics.index') }}"><small>Collected</small><b>{{ $rs($month['collected']) }}</b><span class="ad-hbar"><i style="width:{{ $collectPct }}%"></i></span><span>{{ $collectPct }}% of bookings</span></a>
            <a href="{{ route('admin.analytics.index') }}" class="{{ $position['receivable_past'] > 0 ? '--alert' : '' }}"><small>To collect</small><b>{{ $rs($position['receivable']) }}</b><span>{{ $rs($position['receivable_past']) }} from past events</span></a>
            <a href="{{ route('admin.analytics.index') }}"><small>Plates served</small><b>{{ number_format($month['plates']) }}</b><span>hall + daily meals</span></a>
            <a href="{{ route('admin.analytics.index') }}"><small>Spent</small><b>{{ $rs($month['spend']) }}</b><span>purchases + expenses</span></a>
        </div>
    </header>

    <nav class="ad-q" aria-label="Needs your attention">
        @foreach($attentionItems as $it)
            <a href="{{ $it['url'] }}" data-k="{{ $it['key'] }}" class="ad-qi {{ $it['count'] ? '--hot' : '--zero' }}" data-attn="{{ $it['key'] }}">
                <small><i class="bi {{ $it['icon'] }}"></i>{{ $it['label'] }}</small>
                <strong>{{ $it['count'] }}</strong>
                <span>{{ $it['count'] ? $it['cta'] : 'Nothing pending' }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ad-body">
        <div class="ad-col --a">   {{-- events, week ahead, store --}}
            <section class="ad-panel" style="--o:0;--acc:#1f6f6a;--tint:rgba(31,111,106,.05)">
                <div class="ad-ph">
                    <h2><i class="bi bi-calendar-event"></i> Today's events @if($ops['guests_today'])<em>{{ number_format($ops['guests_today']) }} guests</em>@endif</h2>
                    <a href="{{ route('hall.bookings.kitchen') }}">Kitchen schedule →</a>
                </div>
                <div>
                    @forelse($todayBookings as $b)
                        <a class="ad-row" data-tone="{{ $b->booking_type === 'food_only' ? 'food' : ($b->booking_type === 'hall_only' ? 'hall' : 'both') }}" href="{{ route('hall.bookings.show', $b) }}" data-booking>
                            <span class="ad-time">{{ $time($b->start_time) }}<small>→ {{ $time($b->end_time) }}</small></span>
                            <span style="min-width:0">
                                <span class="ad-t">{{ $b->customer_name }}</span>
                                <span class="ad-s">{{ $eventTypes[$b->event_type] ?? ucfirst(str_replace('_', ' ', (string) $b->event_type)) }} · {{ $b->booking_type === 'food_only' ? ($b->service_location ?: 'Food only') : ($b->hall?->name ?? '—') }}@if($b->mealPlan) · {{ $b->mealPlan->name }}@endif</span>
                            </span>
                            <span class="ad-r"><b>{{ number_format($b->number_of_people) }}</b><small>guests</small></span>
                        </a>
                    @empty
                        <div class="ad-empty"><i class="bi bi-calendar2-check"></i>No events today.</div>
                    @endforelse
                </div>
                <div class="ad-foot">
                    <span><a href="{{ route('hall.bookings.index') }}">{{ $ops['bookings_week'] }}</a> in the next 7 days</span>
                    @if($ops['bookings_today'] > $todayBookings->count())<span>+{{ $ops['bookings_today'] - $todayBookings->count() }} more today</span>@endif
                    <span><a href="{{ route('admin.event-requests.index', ['status' => 'submitted']) }}">{{ $ops['event_requests'] }}</a> new event {{ Str::plural('request', $ops['event_requests']) }}</span>
                </div>
            </section>

            <section class="ad-panel" style="--o:1;--acc:var(--ef-info);--tint:color-mix(in srgb,var(--ef-info) 5%,transparent)">
                <div class="ad-ph"><h2><i class="bi bi-calendar-week"></i> Next 7 days</h2><a href="{{ route('hall.bookings.index') }}">All bookings →</a></div>
                <div>
                    @forelse($upcoming as $u)
                        <a class="ad-row" href="{{ route('hall.bookings.show', $u) }}">
                            <span class="ad-time">{{ $u->booking_date->format('d') }}<small>{{ $u->booking_date->format('D') }}</small></span>
                            <span style="min-width:0"><span class="ad-t">{{ $u->customer_name }}</span><span class="ad-s">{{ $eventTypes[$u->event_type] ?? ucfirst(str_replace('_', ' ', (string) $u->event_type)) }} · {{ $time($u->start_time) }}</span></span>
                            <span class="ad-r"><b>{{ number_format($u->number_of_people) }}</b><small>guests</small></span>
                        </a>
                    @empty
                        <div class="ad-empty"><i class="bi bi-calendar2"></i>Nothing booked this week.</div>
                    @endforelse
                </div>
            </section>

            <section class="ad-panel" style="--o:5;--acc:#2c5784;--tint:rgba(59,110,165,.05)">
                <div class="ad-ph"><h2><i class="bi bi-box-seam"></i> Store &amp; kitchen</h2><a href="{{ route('inventory.home') }}">Store →</a></div>
                <div class="ad-pb">
                    <a class="ad-kv" href="{{ route('inventory.material-requests.index', ['tab' => 'approve']) }}">Material requests to approve<b class="{{ $ops['mr_to_approve'] ? '--bad' : '--zero' }}">{{ $ops['mr_to_approve'] }}</b></a>
                    <a class="ad-kv" href="{{ route('inventory.home') }}">Items at or below minimum<b class="{{ $ops['low_stock'] ? '--warn' : '--zero' }}">{{ $ops['low_stock'] }}</b></a>
                    <a class="ad-kv" href="{{ route('admin.event-requests.index', ['status' => 'submitted']) }}">New event requests<b class="{{ $ops['event_requests'] ? '--warn' : '--zero' }}">{{ $ops['event_requests'] }}</b></a>
                </div>
            </section>
        </div>
        <div class="ad-col --b">   {{-- unpaid, quick actions --}}
            <section class="ad-panel" style="--o:2;--acc:var(--ef-danger);--tint:color-mix(in srgb,var(--ef-danger) 4%,transparent)">
                <div class="ad-ph"><h2><i class="bi bi-cash-coin"></i> Unpaid bookings</h2><a href="{{ route('admin.analytics.index') }}">Insights →</a></div>
                <div>
                    @forelse($position['top_due'] as $r)
                        @php $done = $r['b']->booking_date->isPast(); @endphp
                        <a class="ad-row" data-tone="{{ $done ? 'bad' : '' }}" href="{{ route('hall.bookings.show', $r['b']) }}">
                            <span class="ad-av">{{ mb_strtoupper(mb_substr($r['b']->customer_name, 0, 1)) }}</span>
                            <span style="min-width:0"><span class="ad-t">{{ $r['b']->customer_name }}</span><span class="ad-s">{{ $r['b']->booking_date->format('d M') }}{{ $done ? ' · event done' : ' · upcoming' }}</span></span>
                            <span class="ad-r"><b style="color:{{ $done ? 'var(--ef-danger)' : 'var(--ef-ink)' }}">₹{{ number_format($r['due'], 0) }}</b><small>due</small></span>
                        </a>
                    @empty
                        <div class="ad-empty"><i class="bi bi-check2-circle" style="color:var(--ef-emerald)"></i>Every booking is fully paid.</div>
                    @endforelse
                </div>
            </section>

            <section class="ad-panel" style="--o:6;--acc:var(--ef-ink);--tint:var(--ef-bg-subtle)">
                <div class="ad-ph"><h2><i class="bi bi-lightning-charge"></i> Quick actions</h2></div>
                <div class="ad-quick">
                    <a href="{{ route('hall.bookings.create') }}"><i class="bi bi-calendar-plus"></i><span>New booking</span></a>
                    <a href="{{ route('admin.employees.create') }}"><i class="bi bi-person-plus"></i><span>Add employee</span></a>
                    <a href="{{ route('admin.vendors.create') }}"><i class="bi bi-shop"></i><span>Add vendor</span></a>
                    <a href="{{ route('admin.categories.create') }}"><i class="bi bi-tag"></i><span>Add category</span></a>
                </div>
            </section>
        </div>
        <div class="ad-col --c">   {{-- team, money --}}
            <section class="ad-panel" style="--o:3;--acc:var(--ef-emerald);--tint:rgba(30,122,60,.05)">
                <div class="ad-ph"><h2><i class="bi bi-people"></i> Attendance Today</h2><a href="{{ route('admin.attendance.index') }}">Attendance →</a></div>
                <div class="ad-pb">
                    <div class="ad-bar" role="img" aria-label="{{ $att['present'] }} present, {{ $att['absent'] }} absent, {{ $att['on_leave'] }} on leave, {{ $att['not_marked'] }} not marked">
                        <i style="width:{{ $att['present'] / $attTotal * 100 }}%;background:var(--ef-emerald)"></i>
                        <i style="width:{{ $att['on_leave'] / $attTotal * 100 }}%;background:#3b6ea5"></i>
                        <i style="width:{{ $att['absent'] / $attTotal * 100 }}%;background:var(--ef-danger)"></i>
                        <i style="width:{{ $att['not_marked'] / $attTotal * 100 }}%;background:#d8cfc0"></i>
                    </div>
                    <div class="ad-legend">
                        <span><i style="background:var(--ef-emerald)"></i>Present<b>{{ $att['present'] }}</b></span>
                        <span><i style="background:#3b6ea5"></i>On leave<b>{{ $att['on_leave'] }}</b></span>
                        <span><i style="background:var(--ef-danger)"></i>Absent<b>{{ $att['absent'] }}</b></span>
                        <span><i style="background:#d8cfc0"></i>Not marked<b>{{ $att['not_marked'] }}</b></span>
                    </div>
                    <a class="ad-kv" href="{{ route('admin.leave.overview') }}" style="margin-top:8px">Today's Leave<b class="{{ $leaveToday ? '' : '--zero' }}">{{ $leaveToday }} on approved leave</b></a>
                    <a class="ad-kv" href="{{ route('admin.employees.index') }}">Team<b>{{ $stats['total_employees'] }} employees · {{ $stats['total_managers'] }} managers</b></a>
                </div>
            </section>

            <section class="ad-panel" style="--o:4;--acc:var(--ef-gold);--tint:color-mix(in srgb,var(--ef-gold) 6%,transparent)">
                <div class="ad-ph"><h2><i class="bi bi-currency-rupee"></i> Money</h2><a href="{{ route('admin.reports.index') }}">Reports →</a></div>
                <div class="ad-pb">
                    <div class="ad-kv">Purchases this month<b>₹{{ number_format($month['purchases'], 0) }}</b></div>
                    <div class="ad-kv">Material cost / plate<b>{{ $month['cost_per_plate'] !== null ? '₹'.number_format($month['cost_per_plate'], 2) : '—' }}</b></div>
                    <div class="ad-kv">Wastage this month<b class="{{ ($month['waste_pct'] ?? 0) > 5 ? '--bad' : ($month['waste_total'] ? '' : '--zero') }}">₹{{ number_format($month['waste_total'], 0) }}@if($month['waste_pct'] !== null) · {{ number_format($month['waste_pct'], 1) }}%@endif</b></div>
                    <a class="ad-kv" href="{{ route('admin.wallets.index') }}">Staff wallets<b>₹{{ number_format($stats['total_wallet_balance'], 0) }}</b></a>
                    <a class="ad-kv" href="{{ route('admin.expense-requests.index', ['status' => 'pending']) }}">Expense requests<b class="{{ $stats['pending_approvals'] ? '--warn' : '--zero' }}">{{ $stats['pending_approvals'] }} pending · ₹{{ number_format($stats['pending_reimb_amount'], 0) }} to reimburse</b></a>
                </div>
            </section>
        </div>
    </div>
</div>
</x-admin-layout>
