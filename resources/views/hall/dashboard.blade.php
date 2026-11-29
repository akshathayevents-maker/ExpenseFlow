<x-admin-layout title="Hall Operations">
@include('hall._cal-theme')
@php
    $eventTypes  = \App\Models\HallBooking::eventTypes();
    $statusNames = \App\Models\HallBooking::statuses();
    $today       = today();
    $nextEvent   = $todayList->first();
    $todayGuests = $kitchenLoad['today']['total'];
    $calStrip    = $occupancyTimeline->take(5);

    // Pending collection metadata
    $oldestPending = $pendingPaymentBookings->first(); // ordered by booking_date asc
    $oldestDays    = $oldestPending ? (int) now()->diffInDays($oldestPending->booking_date) : 0;
    $topDebtor     = $pendingPaymentBookings->sortByDesc(fn($b) => $b->balance_amount)->first();
    $overdueCount  = $pendingPaymentBookings->filter(fn($b) => $b->booking_date->lt($today))->count();

    $statusTone = fn(string $s) => ['confirmed' => '--success', 'completed' => '--info', 'cancelled' => '--danger'][$s] ?? '--warn';
    $statusIcon = fn(string $s) => ['confirmed' => 'bi-check-circle', 'completed' => 'bi-check2-all', 'cancelled' => 'bi-x-circle'][$s] ?? 'bi-clock';

    $pendingMeta = [['icon' => 'bi-calendar3', 'text' => now()->format('l, j F Y')]];
    $pendingMeta[] = $operations['today_bookings'] > 0
        ? ['icon' => 'bi-calendar-event', 'text' => $operations['today_bookings'] . ' event' . ($operations['today_bookings'] !== 1 ? 's' : '') . ' today' . ($todayGuests > 0 ? ' · ' . number_format($todayGuests) . ' guests' : '')]
        : ['icon' => 'bi-calendar-x', 'text' => 'No events scheduled today'];
    if ($operations['pending_balance'] > 0) {
        $pendingMeta[] = ['icon' => 'bi-exclamation-circle', 'text' => '₹' . number_format($operations['pending_balance'], 0) . ' pending'];
    }

    $quick = [
        ['route' => route('hall.bookings.create'),   'icon' => 'bi-plus-circle',   'label' => 'New Booking',   'primary' => true],
        ['route' => route('hall.bookings.calendar'), 'icon' => 'bi-calendar3',     'label' => 'Calendar'],
        ['route' => route('hall.bookings.kitchen'),  'icon' => 'bi-cup-hot',       'label' => 'Kitchen'],
        ['route' => route('hall.bookings.index', ['payment_status' => 'pending']), 'icon' => 'bi-credit-card', 'label' => 'Follow-up'],
        ['route' => route('meal-register.entries.index'), 'icon' => 'bi-journal-check', 'label' => 'Meal Register'],
        ['route' => route('hall.bookings.index'),    'icon' => 'bi-star',          'label' => 'Reviews'],
    ];
@endphp

@push('styles')
<style>
/* Hall Dashboard — hd-*
   Hero, KPI strip and cards are the shared x-ds.* components. This block only
   adds what has no shared equivalent (week strip, list rows, badges) and
   consumes the same --ef-* tokens as /admin/wallets. Spacing: 4/8/12/16/20. */
.hd-page { display: flex; flex-direction: column; gap: 16px; }
.hd-page .ef-ds-hero,
.hd-page .ef-ds-kpi-wrap { margin-bottom: 0; }
.hd-page .ef-ds-hero-main { padding: 20px 24px; min-width: 0; }
.hd-page .ef-ds-hero-side { padding: 20px 24px; min-width: 240px; justify-content: center; }
.hd-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; align-items: start; }
.hd-col { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
@media (min-width: 1200px) { .hd-layout { grid-template-columns: minmax(0, 1fr) 340px; } }

.hd-page a:focus-visible, .hd-page button:focus-visible, .hd-bottom-bar a:focus-visible {
    outline: 2px solid #a07238; outline-offset: 2px;
}

/* Hero month navigation (on dark) */
.hd-month { display: inline-flex; align-items: center; gap: 8px; }
.hd-month-label { color: var(--ef-on-dark); font-size: .84rem; font-weight: 700; min-width: 108px; text-align: center; }
.hd-side-name { color: var(--ef-on-dark); font-size: 1rem; font-weight: 760; margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.hd-side-sub { color: var(--ef-on-dark-muted); font-size: .78rem; margin-top: 2px; }

/* Week strip */
.hd-week { padding: 16px 20px; }
.hd-week-head { display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px; }
.hd-label { font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--ef-muted); }
.hd-label-sub { font-size: .72rem; color: var(--ef-muted); }
.hd-week-days { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
.hd-day {
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px;
    min-height: 68px; padding: 8px 4px; border-radius: var(--ef-radius-sm);
    border: 1px solid var(--ef-border); background: var(--ef-surface-2);
    color: var(--ef-ink); text-decoration: none;
    transition: background .18s var(--ef-ease), border-color .18s var(--ef-ease);
}
.hd-day:hover { border-color: var(--ef-border-strong); background: var(--ef-surface); color: var(--ef-ink); }
.hd-day-wd { font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--ef-muted); }
.hd-day-num { font-size: 1.15rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
.hd-day-n { font-size: .68rem; color: var(--ef-muted); white-space: nowrap; }
.hd-day.--has .hd-day-n { color: var(--ef-emerald-dk); font-weight: 700; }
.hd-day.--today { background: #a07238; border-color: #a07238; color: #fff; }
.hd-day.--today:hover { background: #b8854a; border-color: #b8854a; color: #fff; }
.hd-day.--today .hd-day-wd, .hd-day.--today .hd-day-n { color: rgba(255,255,255,.85); }

/* Rows inside cards */
.hd-row { display: block; padding: 12px 20px; border-bottom: 1px solid var(--ef-border); color: inherit; text-decoration: none; }
.hd-row:last-child { border-bottom: 0; }
a.hd-row { transition: background .18s var(--ef-ease); }
a.hd-row:hover { background: var(--ef-surface-2); color: inherit; }
.hd-name { font-size: .9rem; font-weight: 700; color: var(--ef-ink); line-height: 1.25; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.hd-sub { font-size: .75rem; color: var(--ef-muted); margin-top: 2px; }
.hd-amt { font-size: 1.05rem; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; white-space: nowrap; color: var(--ef-ink); }
.hd-amt.--danger { color: var(--ef-danger); }
.hd-split { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.hd-split > div:first-child { min-width: 0; flex: 1; }

/* Badges (same geometry as .ef-wlt-health-chip) */
.hd-badge {
    display: inline-flex; align-items: center; gap: 4px; min-height: 24px; padding: 0 8px;
    border-radius: 6px; border: 1px solid transparent;
    font-size: .72rem; font-weight: 700; line-height: 1; white-space: nowrap;
}
.hd-badge i { font-size: .72rem; }
.hd-badge.--success { background: rgba(15,123,95,.10); color: var(--ef-emerald-dk); border-color: rgba(15,123,95,.2); }
.hd-badge.--info    { background: rgba(47,111,237,.08); color: #2350b8; border-color: rgba(47,111,237,.2); }
.hd-badge.--warn    { background: rgba(216,154,61,.10); color: #7D5218; border-color: rgba(216,154,61,.28); }
.hd-badge.--danger  { background: rgba(200,75,68,.08); color: var(--ef-danger); border-color: rgba(200,75,68,.22); }
.hd-badge.--muted   { background: var(--ef-surface-2); color: var(--ef-muted); border-color: var(--ef-border); }
.hd-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }

/* Buttons — .ef-btn geometry */
.hd-btn { min-height: 36px; padding: 0 12px; border-radius: var(--ef-radius-sm); background: var(--ef-surface); font-size: .78rem; }
.hd-btn.--primary { background: var(--ef-ink); border-color: var(--ef-ink); color: #fffdfa; }
.hd-btn.--primary:hover { background: var(--ef-ink-2); border-color: var(--ef-ink-2); color: #fffdfa; }
.hd-btn.--wa { color: #1c9c56; }
.hd-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }

/* Stat cells */
.hd-cells { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; padding: 16px 20px 8px; }
.hd-cells.--meals { grid-template-columns: repeat(3, minmax(0, 1fr)); padding: 0 20px 16px; }
.hd-cell { background: var(--ef-surface-2); border: 1px solid var(--ef-border); border-radius: var(--ef-radius-sm); padding: 12px; min-width: 0; }
.hd-cell-lbl { font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--ef-muted); }
.hd-cell-val { font-size: 1.25rem; font-weight: 800; line-height: 1.2; margin-top: 4px; font-variant-numeric: tabular-nums; color: var(--ef-ink); }
.hd-cell-val.--none { font-size: .8rem; font-weight: 600; color: var(--ef-muted); }
.hd-cell-sub { font-size: .72rem; color: var(--ef-muted); margin-top: 2px; }

/* Timeline rows */
.hd-tl { display: grid; grid-template-columns: 72px minmax(0, 1fr) auto; gap: 4px 12px; align-items: center; }
.hd-tl-time { font-size: .8rem; font-weight: 700; color: var(--ef-ink-2); font-variant-numeric: tabular-nums; }
.hd-tl-meta { grid-column: 2 / -1; font-size: .75rem; color: var(--ef-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* Empty state (same as .ef-wlt-empty) */
.hd-empty { padding: 32px 20px; text-align: center; }
.hd-empty-icon {
    width: 56px; height: 56px; margin: 0 auto 12px; border-radius: 16px;
    background: var(--ef-surface-2); border: 1px solid var(--ef-border);
    display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: var(--ef-faint);
}
.hd-empty-title { font-size: .95rem; font-weight: 700; color: var(--ef-ink); margin-bottom: 4px; }
.hd-empty-text { font-size: .82rem; color: var(--ef-muted); margin-bottom: 16px; }
.hd-empty.--compact { padding: 20px; }
.hd-empty.--compact .hd-empty-text { margin-bottom: 0; }

/* Pending collection */
.hd-collect { padding: 16px 20px 20px; }
.hd-collect-amt { font-size: 2rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: var(--ef-ink); font-variant-numeric: tabular-nums; }
.hd-collect-amt.--danger { color: var(--ef-danger); }
.hd-collect-meta { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 4px; font-size: .8rem; color: var(--ef-muted); }
.hd-collect-meta b { color: var(--ef-ink); }
.hd-collect-top {
    display: flex; align-items: center; gap: 8px; margin-top: 16px; padding: 12px;
    background: var(--ef-surface-2); border: 1px solid var(--ef-border); border-radius: var(--ef-radius-sm);
    font-size: .82rem; color: var(--ef-ink-2); min-width: 0;
}
.hd-collect-top i { color: var(--ef-muted); flex-shrink: 0; }
.hd-collect-top span { min-width: 0; overflow-wrap: anywhere; }
.hd-collect .hd-btn { margin-top: 16px; }

/* Sidebar lists */
.hd-line { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; border-bottom: 1px solid var(--ef-border); font-size: .84rem; }
.hd-line:last-child { border-bottom: 0; }
.hd-line-lbl { color: var(--ef-ink-2); min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.hd-line-val { font-weight: 800; font-variant-numeric: tabular-nums; color: var(--ef-ink); }
.hd-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; background: var(--ef-faint); }
.hd-dot.--success { background: var(--ef-emerald); }
.hd-dot.--warn { background: var(--ef-warning); }
.hd-dot.--danger { background: var(--ef-danger); }
.hd-hall { display: flex; align-items: center; gap: 8px; min-width: 0; }

.hd-quick { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; padding: 16px 20px; }
.hd-quick .ef-btn { min-height: 44px; justify-content: flex-start; padding: 0 12px; background: var(--ef-surface); }
.hd-quick .ef-btn.--primary { background: var(--ef-emerald); border-color: var(--ef-emerald); color: #fff; }
.hd-quick .ef-btn.--primary:hover { background: var(--ef-emerald-hi); border-color: var(--ef-emerald-hi); }
.hd-quick .ef-btn i { color: var(--ef-muted); }
.hd-quick .ef-btn.--primary i { color: #fff; }

/* Mobile bottom bar — hidden on tablet+ and whenever the PWA install banner is up */
.hd-bottom-bar {
    display: none; position: fixed; left: 0; right: 0; bottom: 0; z-index: 200; gap: 8px;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom, 0px));
    background: var(--ef-surface); border-top: 1px solid var(--ef-border); box-shadow: 0 -8px 24px rgba(24,22,18,.06);
}
.hd-bottom-bar .ef-btn { flex: 1; min-height: 44px; background: var(--ef-surface); }
.hd-bottom-bar .ef-btn.--primary { background: var(--ef-ink); border-color: var(--ef-ink); color: #fffdfa; }
body:has(#pwa-install-banner:not([aria-hidden="true"])) .hd-bottom-bar { display: none !important; }

.hd-only-lg { display: none; }
@media (min-width: 1200px) { .hd-only-lg { display: block; } .hd-only-sm { display: none; } }

@media (max-width: 380px) {
    .hd-page .ef-ds-hero-acts { flex-wrap: wrap; overflow: visible; }
}
@media (max-width: 767.98px) {
    .hd-bottom-bar { display: flex; }
    .hd-page { padding-bottom: calc(72px + env(safe-area-inset-bottom, 0px)); }
    .hd-page .ef-ds-hero-acts .ef-ds-btn { min-height: 44px; min-width: 44px; justify-content: center; }
    .hd-btn { min-height: 44px; }
    .hd-page .ef-ds-card-link { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; min-width: 44px; padding: 0 4px; margin: -12px 0; }
    .hd-week { padding: 12px; }
    .hd-week-days { gap: 4px; }
    .hd-row, .hd-line { padding-left: 16px; padding-right: 16px; }
    .hd-cells { padding: 12px 16px 8px; }
    .hd-cells.--meals { padding: 0 16px 12px; }
    .hd-collect { padding: 16px; }
    .hd-collect .hd-btn { width: 100%; }
    .hd-quick { padding: 12px 16px; }
    .hd-collect-amt { font-size: 1.75rem; }
}

/* Needs attention — aging bar, one hero debtor, quiet list */
.na{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.na-top{display:grid;grid-template-columns:auto minmax(0,1fr);gap:22px;align-items:center;padding:18px 20px;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-danger) 30%,var(--ef-ink)));color:#fff}
.na-total small{display:block;font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.65)}
.na-total strong{display:block;font-size:1.9rem;font-weight:850;line-height:1.1;font-variant-numeric:tabular-nums}
.na-total span{font-size:.78rem;color:rgba(255,255,255,.7)}
.na-bar{display:flex;gap:3px;height:12px;border-radius:6px;overflow:hidden}
.na-bar i{display:block;min-width:4px}
.na-leg{list-style:none;margin:10px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:6px 16px;font-size:.76rem;color:rgba(255,255,255,.78)}
.na-leg li{display:flex;align-items:center;gap:6px}.na-leg li>i{width:9px;height:9px;border-radius:3px}
.na-leg b{color:#fff}.na-leg em{font-style:normal;color:rgba(255,255,255,.55)}
.na-note{display:flex;align-items:center;gap:10px;padding:9px 20px;background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));color:var(--ef-ink);text-decoration:none;font-size:.8rem;border-bottom:1px solid var(--ef-border)}
.na-note>.bi:first-child{color:var(--ef-gold)}.na-note span{flex:1}.na-note>.bi:last-child{color:var(--ef-muted)}
.na-first{margin:16px;padding:16px;border-radius:14px;border:1px solid color-mix(in srgb,var(--ef-danger) 30%,var(--ef-border));background:color-mix(in srgb,var(--ef-danger) 5%,var(--ef-surface))}
.na-tag{display:inline-flex;align-items:center;gap:5px;font-size:.68rem;font-weight:850;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-danger)}
.na-first-main{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin:6px 0 12px}
.na-first-main b{display:block;font-size:1.15rem;font-weight:850;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.na-first-main small{font-size:.8rem;color:var(--ef-muted)}.na-first-main em{font-style:normal;font-weight:800;color:var(--ef-danger)}
.na-first-main strong{font-size:1.5rem;font-weight:850;color:var(--ef-danger);font-variant-numeric:tabular-nums;white-space:nowrap}
.na-first-act{display:flex;flex-wrap:wrap;gap:8px}
.na-btn{flex:0 0 auto;height:38px;padding:0 14px;border-radius:11px;display:inline-flex;align-items:center;gap:6px;font-size:.82rem;font-weight:800;text-decoration:none;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink)}
.na-btn.--wa{color:var(--ef-emerald)}.na-btn.--go{margin-left:auto;background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.na-list{padding:0 16px 8px}
.na-list-h{font-size:.68rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted);padding:2px 4px 6px}
.na-row{display:grid;grid-template-columns:52px minmax(0,1fr) auto auto;align-items:center;gap:12px;padding:9px 4px;border-top:1px solid var(--ef-border)}
.na-age-pill{text-align:center;font-size:.72rem;font-weight:850;padding:4px 0;border-radius:8px}
.na-age-pill.--old{background:color-mix(in srgb,var(--ef-danger) 13%,transparent);color:var(--ef-danger)}
.na-age-pill.--mid{background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.na-age-pill.--new,.na-age-pill.--ok{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.na-who{min-width:0;text-decoration:none;color:var(--ef-ink)}
.na-who b{display:block;font-size:.88rem;font-weight:750;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.na-who small{font-size:.72rem;color:var(--ef-muted)}
.na-amt{font-size:.92rem;font-weight:800;font-variant-numeric:tabular-nums}
.na-act{display:flex;gap:4px}
.na-ic{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;color:var(--ef-muted);text-decoration:none}
.na-ic:hover{background:var(--ef-bg-subtle)}.na-ic.--wa{color:var(--ef-emerald)}
.na-more{display:block;text-align:center;padding:11px;border-top:1px solid var(--ef-border);font-size:.8rem;font-weight:800;color:var(--ef-emerald);text-decoration:none}
.na-calm{padding:22px 16px;text-align:center;color:var(--ef-emerald);font-weight:750}
@media (max-width:639.98px){.na-top{grid-template-columns:1fr;gap:12px;padding:16px}.na-first{margin:12px}.na-list{padding:0 12px 6px}.na-row{grid-template-columns:46px minmax(0,1fr) auto}.na-act{display:none}.na-btn.--go{margin-left:0;flex:1 1 100%;justify-content:center}.na-btn{flex:1;justify-content:center}}
</style>
@endpush

<div class="hd-page">

    {{-- Header — same dark operations header as the calendar --}}
    <header class="ef-cal-header --page">
        <div style="position:relative;z-index:1;min-width:0">
            <div class="ef-cal-kicker">Hall Operations</div>
            <h1 class="ef-cal-title">Dashboard</h1>
            <div class="ef-cal-subtitle">
                @foreach($pendingMeta as $m)<span><i class="bi {{ $m['icon'] }}"></i>{{ $m['text'] }}</span>@endforeach
            </div>
            @if($nextEvent)
                <div class="ef-cal-subtitle" style="margin-top:10px">
                    <span><i class="bi bi-clock"></i>Next: <a href="{{ route('hall.bookings.show', $nextEvent) }}" style="color:#fffdfa;font-weight:700;text-decoration:none">{{ $nextEvent->customer_name }}</a>
                        · {{ \Carbon\Carbon::parse($nextEvent->start_time)->format('h:i A') }} · {{ $nextEvent->location_label }}</span>
                </div>
            @endif
        </div>
        <div class="ef-cal-controls">
            <a href="{{ route('hall.dashboard', ['month' => $prevMonth]) }}" class="ef-btn" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
            <span class="ef-btn" aria-live="polite" style="pointer-events:none;min-width:130px;justify-content:center">{{ $month->format('F Y') }}</span>
            <a href="{{ route('hall.dashboard', ['month' => $nextMonth]) }}" class="ef-btn" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
            <a href="{{ route('hall.bookings.create') }}" class="ef-btn ef-btn-dark"><i class="bi bi-plus-lg"></i> New Booking</a>
        </div>
    </header>

    {{-- Insight tiles — same as the calendar --}}
    <section class="ef-cal-insights --4" aria-label="Hall operations summary">
        <a class="ef-cal-insight" href="{{ route('hall.bookings.index', ['date_from' => $today->toDateString(), 'date_to' => $today->toDateString()]) }}">
            <span class="ef-label"><i class="bi bi-calendar-event"></i>Today's Events</span>
            <div class="ef-cal-insight-value {{ $operations['today_bookings'] > 0 ? '--good' : '' }}">{{ $operations['today_bookings'] }}</div>
            <div class="ef-cal-insight-caption">{{ $operations['today_bookings'] > 0 ? $operations['upcoming_bookings'].' more this week' : $operations['upcoming_bookings'].' upcoming' }}</div>
        </a>
        <div class="ef-cal-insight">
            <span class="ef-label"><i class="bi bi-people"></i>Guests Today</span>
            <div class="ef-cal-insight-value">{{ number_format($todayGuests) }}</div>
            <div class="ef-cal-insight-caption">{{ $todayGuests > 0 ? number_format($operations['catering_load']).' this week' : 'Hall available' }}</div>
        </div>
        <div class="ef-cal-insight">
            <span class="ef-label"><i class="bi bi-currency-rupee"></i>Month Revenue</span>
            <div class="ef-cal-insight-value {{ $operations['month_revenue'] > 0 ? '--good' : '' }}">₹{{ number_format($operations['month_revenue'], 0) }}</div>
            <div class="ef-cal-insight-caption">
                @if($operations['month_revenue'] > 0)
                    {{ $operations['month_bookings_count'] }} booking{{ $operations['month_bookings_count'] !== 1 ? 's' : '' }}@if($operations['month_payment_due'] > 0) · ₹{{ number_format($operations['month_payment_due'], 0) }} due @endif
                @else
                    No bookings in {{ $month->format('M Y') }}
                @endif
            </div>
        </div>
        <a class="ef-cal-insight" href="{{ route('hall.bookings.index', ['payment_status' => 'pending']) }}">
            <span class="ef-label"><i class="bi bi-credit-card"></i>Pending Collection</span>
            <div class="ef-cal-insight-value {{ $operations['pending_payments'] > 0 ? '--bad' : '--muted' }}">₹{{ number_format($operations['pending_payments'] > 0 ? $operations['pending_balance'] : 0, 0) }}</div>
            <div class="ef-cal-insight-caption">{{ $operations['pending_payments'] > 0 ? $operations['pending_payments'].' customer'.($operations['pending_payments'] !== 1 ? 's' : '').' due' : 'All clear · no dues' }}</div>
        </a>
    </section>

    {{-- Quick actions — same row as the calendar --}}
    <div class="ef-cal-qactions">
        @foreach($quick as $i => $q)
            <a href="{{ $q['route'] }}" class="ef-cal-qa {{ !empty($q['primary']) ? '--primary' : '' }}"><i class="bi {{ $q['icon'] }}"></i> {{ $q['label'] }}</a>
            @if($i === 0)<div class="ef-cal-qa-sep"></div>@endif
        @endforeach
    </div>

    {{-- Week strip --}}
    <x-ds.card :no-pad="true">
        <div class="hd-week">
            <div class="hd-week-head">
                <span class="hd-label">This Week</span>
                <span class="hd-label-sub">next 5 days from today</span>
            </div>
            <div class="hd-week-days">
                @foreach($calStrip as $i => $day)
                <a href="{{ route('hall.bookings.calendar') }}?date={{ $day['date']->toDateString() }}"
                   class="hd-day {{ $i === 0 ? '--today' : '' }} {{ $day['bookings'] > 0 ? '--has' : '' }}"
                   @if($i === 0) aria-current="date" @endif
                   aria-label="{{ $day['date']->format('l j F') }}{{ $i === 0 ? ', today' : '' }}, {{ $day['bookings'] }} booking{{ $day['bookings'] !== 1 ? 's' : '' }}">
                    <span class="hd-day-wd">{{ $day['date']->format('D') }}</span>
                    <span class="hd-day-num">{{ $day['day'] }}</span>
                    <span class="hd-day-n">{{ $day['bookings'] > 0 ? $day['bookings'] . ' booked' : ($i === 0 ? 'Today' : 'Free') }}</span>
                </a>
                @endforeach
            </div>
        </div>
    </x-ds.card>

    <div class="hd-layout">

        {{-- ── Main column ── --}}
        <div class="hd-col">

            {{-- Needs Attention: aging bar → chase first → rest --}}
            @php
                $dueList = $pendingPaymentBookings->filter(fn($b) => $b->balance_amount > 0)
                    ->sortByDesc(fn($b) => $b->booking_date->lt($today) ? $b->balance_amount * (1 + $b->booking_date->diffInDays($today) / 30) : 0)->values();
                $first   = $dueList->first();
                $rest    = $dueList->slice(1, 4);
                $opExtra = $attentionItems->reject(fn($i) => str_starts_with($i['title'], 'Balance payments') || $i['tone'] === 'emerald')->take(2);
                $ageTot  = max(1, array_sum($dueAging));
                $ages = [
                    'old' => ['90+ days', 'var(--ef-danger)'],
                    'd90' => ['31–90 days', 'var(--ef-gold)'],
                    'd30' => ['≤ 30 days', 'color-mix(in srgb,var(--ef-gold) 45%,var(--ef-surface))'],
                    'upcoming' => ['Before event', 'var(--ef-emerald)'],
                ];
                $lateOf = fn($b) => $b->booking_date->lt($today) ? (int) $b->booking_date->diffInDays($today) : 0;
                $toneOf = fn($d) => $d > 90 ? '--old' : ($d > 30 ? '--mid' : ($d > 0 ? '--new' : '--ok'));
                $dig = fn($b) => preg_replace('/\D/', '', $b->customer_mobile ?? '');
            @endphp
            <section class="na">
                @if($operations['pending_balance'] > 0)
                <div class="na-top">
                    <div class="na-total">
                        <small>Money to collect</small>
                        <strong>₹{{ number_format($operations['pending_balance'], 0) }}</strong>
                        <span>{{ $operations['pending_payments'] }} {{ Str::plural('booking', $operations['pending_payments']) }}</span>
                    </div>
                    <div class="na-age">
                        <div class="na-bar" role="img" aria-label="How old the dues are">
                            @foreach($ages as $k => [$l, $c]) @if($dueAging[$k] > 0)<i style="flex:{{ $dueAging[$k] }};background:{{ $c }}"></i>@endif @endforeach
                        </div>
                        <ul class="na-leg">
                            @foreach($ages as $k => [$l, $c]) @if($dueAging[$k] > 0)
                            <li><i style="background:{{ $c }}"></i>{{ $l }} <b>₹{{ number_format($dueAging[$k] / 1000, $dueAging[$k] < 10000 ? 1 : 0) }}k</b> <em>{{ round($dueAging[$k] / $ageTot * 100) }}%</em></li>
                            @endif @endforeach
                        </ul>
                    </div>
                </div>
                @endif

                @foreach($opExtra as $item)
                <a href="{{ $item['url'] }}" class="na-note"><i class="bi bi-lightning-charge-fill"></i><span><b>{{ $item['title'] }}</b></span><i class="bi bi-chevron-right"></i></a>
                @endforeach

                @if($first)
                @php $fl = $lateOf($first); $fd = $dig($first); @endphp
                <div class="na-first">
                    <span class="na-tag"><i class="bi bi-flag-fill"></i> Chase first</span>
                    <div class="na-first-main">
                        <div style="min-width:0">
                            <b>{{ $first->customer_name }}</b>
                            <small>Event {{ $first->booking_date->format('d M Y') }}@if($fl) · <em>{{ $fl }} days late</em>@endif</small>
                        </div>
                        <strong>₹{{ number_format($first->balance_amount, 0) }}</strong>
                    </div>
                    <div class="na-first-act">
                        @if($fd)
                        <a href="tel:{{ $fd }}" class="na-btn"><i class="bi bi-telephone-fill"></i> Call</a>
                        <a href="https://wa.me/91{{ $fd }}" target="_blank" rel="noopener" class="na-btn --wa"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                        @endif
                        <a href="{{ route('hall.bookings.show', $first) }}#record-payment" class="na-btn --go">Record payment</a>
                    </div>
                </div>
                @endif

                @if($rest->isNotEmpty())
                <div class="na-list">
                    <div class="na-list-h">Next to chase</div>
                    @foreach($rest as $ab)
                    @php $l = $lateOf($ab); $d = $dig($ab); @endphp
                    <div class="na-row">
                        <span class="na-age-pill {{ $toneOf($l) }}">{{ $l ? $l.'d' : 'due' }}</span>
                        <a href="{{ route('hall.bookings.show', $ab) }}#record-payment" class="na-who"><b>{{ $ab->customer_name }}</b><small>{{ $ab->booking_date->format('d M') }}</small></a>
                        <strong class="na-amt">₹{{ number_format($ab->balance_amount, 0) }}</strong>
                        <div class="na-act">
                            @if($d)
                            <a href="tel:{{ $d }}" class="na-ic" aria-label="Call {{ $ab->customer_name }}"><i class="bi bi-telephone"></i></a>
                            <a href="https://wa.me/91{{ $d }}" target="_blank" rel="noopener" class="na-ic --wa" aria-label="WhatsApp {{ $ab->customer_name }}"><i class="bi bi-whatsapp"></i></a>
                            @endif
                        </div>
                    </div>
                    @endforeach
                    @if($operations['pending_payments'] > $dueList->count())
                    <a href="{{ route('hall.bookings.index', ['payment_status' => 'pending']) }}" class="na-more">See all {{ $operations['pending_payments'] }} unpaid bookings <i class="bi bi-arrow-right"></i></a>
                    @endif
                </div>
                @endif

                @if(! $first && $opExtra->isEmpty())
                <div class="na-calm"><i class="bi bi-check2-circle"></i> All clear — nothing to chase.</div>
                @endif
            </section>

            {{-- Today's Operations --}}
            <x-ds.card title="Today's Operations" :no-pad="true">
                <x-slot:head_right><span class="hd-label-sub">{{ now()->format('d M') }}</span></x-slot:head_right>
                @if($todayList->isNotEmpty())
                <div class="hd-cells">
                    <div class="hd-cell">
                        <div class="hd-cell-lbl">Events</div>
                        <div class="hd-cell-val">{{ $todayList->count() }}</div>
                        <div class="hd-cell-sub">{{ number_format($todayGuests) }} guests total</div>
                    </div>
                    <div class="hd-cell">
                        <div class="hd-cell-lbl">Food Only</div>
                        @if($operations['food_only_today'] > 0)
                        <div class="hd-cell-val">{{ $operations['food_only_today'] }}</div>
                        <div class="hd-cell-sub">catering orders</div>
                        @else
                        <div class="hd-cell-val --none">None today</div>
                        @endif
                    </div>
                </div>
                <div class="hd-cells --meals">
                    @foreach(['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dinner' => 'Dinner'] as $mk => $ml)
                    <div class="hd-cell">
                        <div class="hd-cell-lbl">{{ $ml }}</div>
                        @if($kitchenLoad['today'][$mk] > 0)
                        <div class="hd-cell-val">{{ number_format($kitchenLoad['today'][$mk]) }}</div>
                        @else
                        <div class="hd-cell-val --none">—</div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @foreach($todayList as $b)
                <a href="{{ route('hall.bookings.show', $b) }}" class="hd-row hd-tl">
                    <span class="hd-tl-time">{{ \Carbon\Carbon::parse($b->start_time)->format('h:i A') }}</span>
                    <span class="hd-name" title="{{ $b->customer_name }}">{{ $b->customer_name }}</span>
                    <span class="hd-badge {{ $statusTone($b->status) }}"><i class="bi {{ $statusIcon($b->status) }}"></i>{{ $statusNames[$b->status] ?? ucfirst($b->status) }}</span>
                    <span class="hd-tl-meta">{{ $b->location_label }} · {{ number_format($b->number_of_people) }} guests</span>
                </a>
                @endforeach
                @else
                <div class="hd-empty">
                    <div class="hd-empty-icon"><i class="bi bi-calendar2-check"></i></div>
                    <div class="hd-empty-title">No operations scheduled today</div>
                    <div class="hd-empty-text">You're ready for new bookings.</div>
                    <a href="{{ route('hall.bookings.create') }}" class="ef-btn hd-btn --primary"><i class="bi bi-plus-lg"></i> New Booking</a>
                </div>
                @endif
            </x-ds.card>

            {{-- Upcoming Events --}}
            @php $upcoming = $nextEvents->filter(fn($b) => $b->booking_date->gt($today))->take(5)->values(); @endphp
            @if($upcoming->isNotEmpty())
            <x-ds.card title="Upcoming Events" :no-pad="true">
                <x-slot:head_right><a href="{{ route('hall.bookings.calendar') }}" class="ef-ds-card-link">Calendar</a></x-slot:head_right>
                @foreach($upcoming as $ub)
                <a href="{{ route('hall.bookings.show', $ub) }}" class="hd-row hd-tl">
                    <span class="hd-tl-time">{{ $ub->booking_date->format('d M') }}</span>
                    <span class="hd-name" title="{{ $ub->customer_name }}">{{ $ub->customer_name }}</span>
                    <span class="hd-badge {{ $statusTone($ub->status) }}"><i class="bi {{ $statusIcon($ub->status) }}"></i>{{ $statusNames[$ub->status] ?? ucfirst($ub->status) }}</span>
                    <span class="hd-tl-meta">{{ \Carbon\Carbon::parse($ub->start_time)->format('h:i A') }} · {{ number_format($ub->number_of_people) }} guests</span>
                </a>
                @endforeach
            </x-ds.card>
            @endif

            {{-- Recent Activity --}}
            <x-ds.card title="Recent Activity" :no-pad="true">
                <x-slot:head_right><a href="{{ route('hall.bookings.index') }}" class="ef-ds-card-link">View all</a></x-slot:head_right>
                @forelse($recentBookings->take(3) as $rb)
                <a href="{{ route('hall.bookings.show', $rb) }}" class="hd-row">
                    <div class="hd-split">
                        <div>
                            <div class="hd-name" title="{{ $rb->customer_name }}">{{ $rb->customer_name }}</div>
                            <div class="hd-sub">{{ $eventTypes[$rb->event_type] ?? ucfirst($rb->event_type) }} · {{ $rb->booking_date->format('d M') }}</div>
                        </div>
                        <div style="text-align:right">
                            <div class="hd-amt">₹{{ number_format($rb->total_amount, 0) }}</div>
                            <div class="hd-sub">{{ ucfirst($rb->payment_status) }}</div>
                        </div>
                    </div>
                    <div class="hd-badges">
                        <span class="hd-badge {{ $statusTone($rb->status) }}"><i class="bi {{ $statusIcon($rb->status) }}"></i>{{ $statusNames[$rb->status] ?? ucfirst($rb->status) }}</span>
                    </div>
                </a>
                @empty
                <div class="hd-empty --compact">
                    <div class="hd-empty-title">No recent bookings</div>
                </div>
                @endforelse
            </x-ds.card>

        </div>

        {{-- ── Sidebar column ── --}}
        <div class="hd-col">

            <x-ds.card title="Kitchen Load" :no-pad="true">
                <x-slot:head_right><span class="hd-label-sub">Tomorrow</span></x-slot:head_right>
                @if($kitchenLoad['tomorrow']['total'] > 0)
                    @foreach(['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dinner' => 'Dinner'] as $mk => $ml)
                        @if($kitchenLoad['tomorrow'][$mk] > 0)
                        <div class="hd-line">
                            <span class="hd-line-lbl">{{ $ml }}</span>
                            <span class="hd-line-val">{{ number_format($kitchenLoad['tomorrow'][$mk]) }}</span>
                        </div>
                        @endif
                    @endforeach
                @else
                <div class="hd-empty --compact">
                    <div class="hd-empty-icon"><i class="bi bi-moon-stars"></i></div>
                    <div class="hd-empty-text">No meals planned tomorrow</div>
                </div>
                @endif
            </x-ds.card>

            <x-ds.card title="Hall Status" :no-pad="true">
                <x-slot:head_right><span class="hd-label-sub">{{ now()->format('d M') }}</span></x-slot:head_right>
                @foreach($hallStatuses as $hs)
                @php
                    $isBusy = $hs['state'] === 'Busy today';
                    $isAvail = $hs['state'] === 'Available';
                    $stLabel = $isBusy ? 'Busy today' : ($hs['next_booking'] ? 'Next: ' . $hs['next_booking']->booking_date->format('d M') : 'Available');
                    $stTone = $isBusy ? '--danger' : ($isAvail ? '--success' : '--warn');
                @endphp
                <div class="hd-line">
                    <span class="hd-hall"><span class="hd-dot {{ $stTone }}" aria-hidden="true"></span><span class="hd-line-lbl">{{ $hs['hall']->name }}</span></span>
                    <span class="hd-badge {{ $stTone }}">{{ $stLabel }}</span>
                </div>
                @endforeach
            </x-ds.card>

        </div>
    </div>

</div>

{{-- Mobile bottom bar --}}
<nav class="hd-bottom-bar" aria-label="Quick actions">
    <a href="{{ route('hall.bookings.create') }}" class="ef-btn --primary"><i class="bi bi-plus-lg"></i> New</a>
    <a href="{{ route('hall.bookings.calendar') }}" class="ef-btn"><i class="bi bi-calendar3"></i> Calendar</a>
    <a href="{{ route('hall.bookings.kitchen') }}" class="ef-btn"><i class="bi bi-cup-hot"></i> Kitchen</a>
</nav>

</x-admin-layout>
