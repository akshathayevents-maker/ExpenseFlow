<x-admin-layout title="Attendance">
@include('inventory._confirm')

{{-- Attendance-gate explanation — shown ONLY on the request immediately
     following a redirect from EnsureAttendanceMarked (session-flashed by
     the middleware), never on an ordinary visit to this page. Colors match
     the existing .ef-ew-alert-warning pattern used on the employee
     dashboard, inlined here since this Blade file styles everything inline
     rather than via a shared utility class. --}}
@if($attendanceGateTriggered && !$today)
<div style="display:flex;align-items:flex-start;gap:10px;padding:14px 16px;border-radius:12px;margin-bottom:16px;font-size:.86rem;background:#fffbeb;border:1px solid #fde68a;color:#92400e" role="alert">
    <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;margin-top:2px;font-size:1rem"></i>
    <div style="flex:1">
        <div style="font-weight:700;margin-bottom:2px">Attendance Required</div>
        <div>Please mark today's attendance before you can access Leave, Overtime and other employee self-service features.</div>
        <a href="#mark-attendance-card" class="ef-btn" style="margin-top:10px;display:inline-flex;min-height:38px">
            <i class="bi bi-arrow-down-circle"></i> Go to Attendance
        </a>
    </div>
</div>
@endif

@php
$statusChips = [
    'present'    => ['label' => 'Present',    'bg' => 'rgba(15,123,95,.11)',  'color' => '#0A5240'],
    'half_day'   => ['label' => 'Half Day',    'bg' => 'rgba(216,154,61,.13)', 'color' => '#7D5218'],
    'leave'      => ['label' => 'On Leave',    'bg' => 'rgba(47,111,237,.10)', 'color' => '#1E4DB7'],
    'half_day_leave' => ['label' => 'Half-day Leave', 'bg' => 'rgba(47,111,237,.10)', 'color' => '#1E4DB7'],
    'leave_pending' => ['label' => 'Leave Pending', 'bg' => 'rgba(184,137,62,.12)', 'color' => '#6B4A12'],
    'absent'     => ['label' => 'Absent',      'bg' => 'rgba(200,75,68,.11)',  'color' => '#9B2C2C'],
    'weekly_off' => ['label' => 'Weekly Off',  'bg' => 'rgba(100,116,139,.11)','color' => '#334155'],
    'holiday'    => ['label' => 'Holiday',     'bg' => 'rgba(184,137,62,.12)', 'color' => '#6B4A12'],
    'not_marked' => ['label' => 'Not Marked',  'bg' => 'rgba(100,116,139,.08)','color' => '#64748B'],
];
$todayChip = $statusChips[$today->status ?? 'not_marked'] ?? $statusChips['not_marked'];
@endphp

@push('styles')
<style>
    .at-leave-cta-row { display: flex; gap: 8px; flex-wrap: wrap; margin: 12px 0; }
    .at-leave-cta-row .ef-btn, .at-leave-cta-row .ef-btn-dark { flex: 1 1 140px; }
    .at-today-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .at-today-date { font-weight: 700; font-size: 1.05rem; }
    .at-today-sub { color: var(--ef-faint, #6b7280); font-size: .84rem; margin-top: 2px; }
    /* Attention state for "not yet marked, still time to act today" —
       distinct from the neutral gray used for past unmarked history rows
       (those are just a record; this one needs action right now). Color
       is paired with the record-circle icon and the word "Not marked" —
       never color alone, per accessibility requirement. */
    .at-today-sub-alert { color: #92400e; font-weight: 600; display: flex; align-items: center; gap: 5px; }
    .at-today-sub-alert i { font-size: .6rem; color: #d89a3d; }

    /* Primary attendance CTA — deliberately much heavier than every other
       button on this page: full width, large tap target, strong emerald
       fill, white text, so the action reads correctly even without
       relying on the English label alone. */
    .at-mark-actions { margin-top: 14px; display: flex; flex-direction: column; gap: 10px; }
    .at-mark-present-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        background: var(--ef-emerald, #0F7B5F);
        color: #fff;
        border: none;
        border-radius: 12px;
        padding: 16px 20px;
        min-height: 64px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(15,123,95,.28);
        transition: background .15s ease, transform .1s ease;
    }
    .at-mark-present-btn:hover, .at-mark-present-btn:focus-visible { background: #0c6750; }
    .at-mark-present-btn:active { transform: scale(.99); }
    .at-mark-present-btn:focus-visible { outline: 3px solid #0c6750; outline-offset: 2px; }
    .at-mark-present-btn i { font-size: 1.7rem; flex-shrink: 0; }
    .at-mark-present-text { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.25; }
    .at-mark-present-title { font-size: 1.02rem; letter-spacing: .02em; }
    .at-mark-present-sub { font-size: .76rem; font-weight: 500; opacity: .9; }

    /* Secondary action — clearly present and fully functional, but visibly
       lighter weight than Present so it never competes for attention. */
    .at-mark-halfday-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: transparent;
        color: var(--ef-faint, #6b7280);
        border: 1px solid var(--ef-border, #e5e7eb);
        border-radius: 10px;
        padding: 10px 16px;
        min-height: 44px;
        font-weight: 600;
        font-size: .86rem;
        cursor: pointer;
    }
    .at-mark-halfday-btn:hover, .at-mark-halfday-btn:focus-visible { background: var(--ef-surface-2, #f8f9fa); color: #374151; }
    .at-mark-halfday-btn:focus-visible { outline: 2px solid #9ca3af; outline-offset: 2px; }
    @media (min-width: 576px) {
        /* Enough room to sit side by side once the primary button no
           longer needs the full row to itself — Present still visually
           dominates via width ratio, color, and size. */
        .at-mark-actions { flex-direction: row; align-items: stretch; }
        .at-mark-present-btn { flex: 2 1 0; }
        .at-mark-halfday-btn { flex: 1 1 0; }
    }
    .at-stat-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    @media (min-width: 576px) { .at-stat-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (min-width: 992px) { .at-stat-grid { grid-template-columns: repeat(6, 1fr); } }
    .at-stat-tile { background: var(--ef-surface-2, #f8f9fa); border-radius: 10px; padding: 12px; text-align: center; }
    .at-stat-val { font-size: 1.3rem; font-weight: 800; }
    .at-stat-lbl { font-size: .72rem; color: var(--ef-faint, #6b7280); text-transform: uppercase; letter-spacing: .03em; margin-top: 2px; }
    .at-list { display: flex; flex-direction: column; gap: 8px; }
    /* Mobile-first: date block stacked above status+action. From 576px up,
       everything sits on one row (date left, status+action right) — this
       is the exact structure requested: no collision between the status
       badge and the Regularize button at narrow widths. */
    .at-list-row {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding: 10px 12px;
        border: 1px solid var(--ef-border, #e5e7eb);
        border-radius: 8px;
    }
    .at-list-row-meta { min-width: 0; }
    .at-list-row-aside {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
    }
    @media (min-width: 576px) {
        .at-list-row { flex-direction: row; align-items: center; justify-content: space-between; }
        .at-list-row-aside { justify-content: flex-end; flex-wrap: nowrap; }
    }
    .at-list-date { font-weight: 600; overflow-wrap: anywhere; }
    .at-list-day { color: var(--ef-faint, #6b7280); font-size: .82rem; }
    .at-list-empty { text-align: center; padding: 40px 16px; color: var(--ef-faint, #6b7280); }
    .at-month-nav { display: flex; align-items: center; gap: 6px; }
    .at-month-label { font-weight: 600; font-size: .86rem; text-align: center; flex: 1 1 auto; }
    .at-reg-date-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
    .at-reg-date-field { flex: 1 1 200px; min-width: 0; }
    .at-reg-status-block { margin-top: 14px; padding: 12px; border-radius: 8px; background: var(--ef-surface-2, #f8f9fa); }
    .at-reg-block-msg { color: var(--ef-faint, #6b7280); font-size: .86rem; }

/* ── redesign ── */
.at-hero{position:relative;border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:flex;flex-direction:column;gap:14px;overflow:hidden;margin-bottom:14px}
.at-hero.--done{}
.at-hero.--off{}
.at-hero-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
.at-hero-top small{font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.at-hero h1{margin:2px 0 0;font-size:1.6rem;font-weight:850;color:#fff;letter-spacing:-.02em}
.at-hero-link{flex:0 0 auto;display:inline-flex;gap:6px;align-items:center;padding:7px 12px;border-radius:10px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);color:#fff;font-size:.8rem;font-weight:750;text-decoration:none}
.at-todo{margin:0;font-weight:800;color:var(--ef-gold-hi)}.at-todo .bi{font-size:.7rem;animation:atBlink 1.4s infinite}
@keyframes atBlink{50%{opacity:.3}}
.at-big{width:100%;display:flex;align-items:center;gap:14px;padding:16px 18px;border:0;border-radius:16px;background:var(--ef-gold);color:var(--ef-ink);text-align:left;box-shadow:0 12px 28px color-mix(in srgb,var(--ef-gold) 40%,transparent);transition:transform .1s}
.at-big:active{transform:scale(.98)}
.at-big>.bi{font-size:2rem;width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;background:var(--ef-ink);color:var(--ef-gold-hi)}
.at-big b{display:block;font-size:1.2rem;font-weight:850}.at-big small{font-size:.8rem;opacity:.85}
.at-half{display:grid;grid-template-columns:auto 1fr 1fr;align-items:center;gap:8px}
.at-half>span{font-size:.8rem;color:rgba(255,255,255,.7)}
.at-half button{width:100%;justify-content:center}
.at-half form{margin:0}
.at-half button{display:inline-flex;gap:6px;align-items:center;padding:9px 14px;border-radius:11px;border:1px solid rgba(255,255,255,.22);background:rgba(255,255,255,.08);color:#fff;font-weight:750;font-size:.84rem}
.at-done{display:flex;align-items:center;gap:14px;padding:14px;border-radius:16px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16)}
.at-done-ic{width:52px;height:52px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.7rem;background:var(--ef-emerald);color:#fff;box-shadow:0 0 0 6px color-mix(in srgb,var(--ef-emerald) 30%,transparent)}
.at-done.--off .at-done-ic{background:var(--ef-gold);color:var(--ef-ink);box-shadow:0 0 0 6px color-mix(in srgb,var(--ef-gold) 30%,transparent)}
.at-done b{display:block;font-size:1.25rem;font-weight:850}.at-done span{font-size:.82rem;color:rgba(255,255,255,.75)}
.at-leave{align-self:flex-start;display:inline-flex;gap:6px;align-items:center;font-size:.84rem;font-weight:800;color:var(--ef-gold-hi);text-decoration:none}
.at-card{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);margin-bottom:14px;overflow:hidden}
.at-mh{display:flex;align-items:center;gap:10px;padding:14px 16px}
.at-mh-t{flex:1;text-align:center}.at-mh-t b{display:block;font-size:1.05rem;font-weight:850}.at-mh-t span{font-size:.78rem;color:var(--ef-muted)}.at-mh-t strong{color:var(--ef-emerald);font-size:.95rem}
.at-nav{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;border:1px solid var(--ef-border);color:var(--ef-ink);text-decoration:none}
.at-nav.--off{opacity:.3}
.at-legend{display:flex;flex-wrap:wrap;justify-content:center;gap:6px;padding:0 16px 12px}
.at-legend span{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;background:var(--ef-bg-subtle);font-size:.74rem;font-weight:700;color:var(--ef-ink-2)}
.at-legend span.--zero{opacity:.5}
.at-legend i{width:9px;height:9px;border-radius:3px;background:var(--c)}
.at-legend b{font-weight:850}
.at-legend .--ok{--c:var(--ef-emerald)}.at-legend .--half{--c:var(--ef-gold)}.at-legend .--leave{--c:var(--ef-bluegray)}.at-legend .--bad{--c:var(--ef-danger)}.at-legend .--off{--c:var(--ef-muted)}.at-legend .--miss{--c:var(--ef-danger)}
.at-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;padding:0 14px 6px;max-width:600px;margin:0 auto}
.at-wd{text-align:center;font-size:.66rem;font-weight:800;color:var(--ef-muted);padding:2px 0}
.at-d{position:relative;aspect-ratio:1;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:.9rem;text-decoration:none;color:var(--ef-ink);background:var(--ef-bg-subtle)}
.at-d b{font-weight:750}
.at-d.--out{background:none}
.at-d.--fut{background:none;color:var(--ef-faint);border:1px dashed var(--ef-border)}
.at-d.--ok{background:var(--ef-emerald);color:#fff}
.at-d.--half{background:color-mix(in srgb,var(--ef-gold) 28%,var(--ef-surface));color:var(--ef-ink);background-image:linear-gradient(135deg,var(--ef-gold) 50%,transparent 50%)}
.at-d.--leave{background:color-mix(in srgb,var(--ef-bluegray) 22%,var(--ef-surface));color:var(--ef-ink)}
.at-d.--bad{background:color-mix(in srgb,var(--ef-danger) 14%,var(--ef-surface));color:var(--ef-danger)}
.at-d.--off{background:repeating-linear-gradient(45deg,color-mix(in srgb,var(--ef-muted) 16%,transparent) 0 4px,transparent 4px 9px);color:var(--ef-muted)}
.at-d.--miss{background:var(--ef-surface);border:1.5px dashed color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));color:var(--ef-danger)}
.at-d.--today{outline:2.5px solid var(--ef-ink);outline-offset:2px}
.at-d.--sel{box-shadow:0 0 0 3px var(--ef-gold)}
a.at-d:hover{filter:brightness(.95)}
.at-dot{position:absolute;bottom:5px;width:4px;height:4px;border-radius:50%;background:currentColor}
.at-hint{margin:0;padding:6px 16px 14px;font-size:.76rem;color:var(--ef-muted)}
.at-fix>summary{display:flex;align-items:center;gap:12px;padding:14px 16px;cursor:pointer;list-style:none}
.at-fix>summary::-webkit-details-marker{display:none}
.at-fix>summary>span:nth-child(2){flex:1}.at-fix summary b{display:block;font-weight:850}.at-fix summary small{font-size:.76rem;color:var(--ef-muted)}
.at-fix[open]>summary .bi-chevron-down{transform:rotate(180deg)}
.at-fix-ic{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--ef-gold) 16%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.at-fix[open]{border-color:color-mix(in srgb,var(--ef-gold) 50%,var(--ef-border))}
.at-fix-b{padding:0 16px 16px}
.at-send{width:100%;justify-content:center;min-height:46px}
.at-ch{display:flex;gap:8px;align-items:center;padding:14px 16px 6px;font-weight:850}
.at-reqs .at-list{padding:0 12px 12px}
@media (max-width:639.98px){.at-half{grid-template-columns:1fr 1fr}.at-half>span{grid-column:1/-1}.at-hero{padding:16px;border-radius:18px}.at-hero h1{font-size:1.35rem}.at-cal{gap:4px;padding:0 10px 6px}.at-d{border-radius:9px;font-size:.82rem}}
.at-page{max-width:none;width:100%;margin:0;display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
.at-page>*{margin-bottom:0!important;min-width:0}
@media (min-width:1100px){
 .at-page{grid-template-columns:minmax(0,1.35fr) minmax(340px,1fr);grid-template-rows:auto auto 1fr;align-items:start}
 .at-page>.at-hero{grid-column:1/-1;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);column-gap:24px;align-items:center}
 .at-page>.at-hero>.at-hero-top{grid-column:1/-1}
 .at-page>.at-month{grid-column:1;grid-row:2/4}
 .at-page>.at-fix{grid-row:2}.at-page>.at-reqs{grid-row:3}
 .at-page>.at-fix,.at-page>.at-reqs{grid-column:2}
 .at-cal{max-width:none}
}

/* fix a wrong day v2 + undo */
.at-undo{margin-left:auto}.at-undo button{border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#fff;border-radius:10px;padding:7px 12px;font-size:.8rem;font-weight:750}
.at-done>div{flex:1;min-width:0}
.at-fx{display:flex;flex-direction:column;gap:12px;margin-top:12px}
.at-fx-q{margin:0;font-weight:850;font-size:.95rem}
.at-fx-opts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.at-fx-o,.at-fx-half label{margin:0;cursor:pointer}
.at-fx-o input,.at-fx-half input{position:absolute;opacity:0;pointer-events:none}
.at-fx-o span{display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;padding:14px 8px;border-radius:14px;border:2px solid var(--ef-border);background:var(--ef-surface);font-weight:800;font-size:.84rem;color:var(--ef-ink-2);transition:all .12s}
.at-fx-o span .bi{font-size:1.5rem;color:var(--c)}
.at-fx-o.--ok{--c:var(--ef-emerald)}.at-fx-o.--half{--c:var(--ef-gold)}.at-fx-o.--bad{--c:var(--ef-danger)}
.at-fx-o input:checked+span{border-color:var(--c);background:color-mix(in srgb,var(--c) 9%,var(--ef-surface));color:var(--ef-ink);box-shadow:0 6px 16px color-mix(in srgb,var(--c) 18%,transparent)}
.at-fx-o input:focus-visible+span,.at-fx-half input:focus-visible+span{outline:2px solid var(--ef-gold);outline-offset:2px}
.at-fx-half{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;background:color-mix(in srgb,var(--ef-gold) 8%,var(--ef-surface))}
.at-fx-half[hidden]{display:none}
.at-fx-half>span{font-size:.82rem;font-weight:750;margin-right:auto}
.at-fx-half label span{display:inline-flex;gap:6px;align-items:center;padding:8px 14px;border-radius:10px;border:1.5px solid var(--ef-border);background:var(--ef-surface);font-weight:750;font-size:.84rem}
.at-fx-half input:checked+span{border-color:var(--ef-gold);background:var(--ef-gold);color:var(--ef-ink)}
.at-fx-err{width:100%;font-style:normal;color:var(--ef-danger);font-weight:750;font-size:.8rem}
.at-fx-r{display:flex;flex-direction:column;gap:4px;margin:0;font-size:.8rem;font-weight:800}
.at-fx-r small{font-weight:600;color:var(--ef-muted)}
.at-fx-r textarea{border:1px solid var(--ef-border);border-radius:12px;padding:10px 12px;font-size:16px;background:var(--ef-surface);color:var(--ef-ink);resize:vertical}
.at-send{width:100%;min-height:50px;border:0;border-radius:13px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;font-size:.98rem;display:flex;align-items:center;justify-content:center;gap:8px}
.at-rq{border:1px solid var(--ef-border);border-radius:12px;margin-bottom:8px;overflow:hidden}
.at-rq .at-list-row{border:0!important;margin:0!important}
.at-rq-undo{border-top:1px dashed var(--ef-border);padding:6px 12px;display:flex;justify-content:flex-end}
.at-rq-undo button{border:0;background:none;color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:800;font-size:.8rem;padding:4px 0}
@media (max-width:479.98px){.at-fx-o span{font-size:.76rem;padding:12px 4px}}
@media (min-width:1100px){.at-page .at-d{aspect-ratio:auto;height:64px}}
</style>
@endpush

{{-- Today ─────────────────────────────────────────────────── --}}
@php
    $tState = $today ? 'done' : ($todayIsNonWorking ? 'off' : 'todo');
    $hello = now()->hour < 12 ? 'Good morning' : (now()->hour < 17 ? 'Good afternoon' : 'Good evening');
@endphp
<div class="at-page">
<section class="at-hero --{{ $tState }}" id="mark-attendance-card">
    <div class="at-hero-top">
        <div>
            <small>{{ $hello }}, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</small>
            <h1>{{ $todayDate->format('l, d M') }}</h1>
        </div>
        <a href="{{ route('employee.leave.index') }}" class="at-hero-link"><i class="bi bi-calendar-minus"></i> My Leave</a>
    </div>

    @if($today)
        <div class="at-done">
            <span class="at-done-ic"><i class="bi bi-check-lg"></i></span>
            <div><b>{{ $todayChip['label'] }}</b><span>Marked at {{ $today->marked_at?->format('h:i A') ?? $today->created_at->format('h:i A') }}</span></div>
            @if($canUndoToday ?? false)
                <form method="POST" action="{{ route('employee.attendance.undo-today') }}" class="at-undo"
                      data-confirm-title="Remove today's mark?" data-confirm-what="{{ $todayDate->format('l, d M') }} · {{ $todayChip['label'] }}"
                      data-confirm-points='["Use this only if you marked by mistake.","You can mark again right after."]'
                      data-confirm-ok="Yes, remove it" data-confirm-tone="warn">@csrf
                    <button type="submit"><i class="bi bi-arrow-counterclockwise"></i> Undo</button>
                </form>
            @endif
        </div>
    @elseif($todayIsNonWorking)
        <div class="at-done --off">
            <span class="at-done-ic"><i class="bi bi-cup-hot"></i></span>
            <div><b>{{ $todayCategory === 'holiday' ? 'Holiday' : 'Weekly Off' }}</b><span>{{ $todayCategory === 'holiday' ? 'Holiday — attendance is not applicable today.' : 'Weekly off — attendance is not applicable today.' }}</span></div>
        </div>
    @else
        <p class="at-todo"><i class="bi bi-record-circle-fill"></i> Not marked for today</p>
    @endif

    @if(! $today && ! $todayIsNonWorking)
        <form method="POST" action="{{ route('employee.attendance.mark-present') }}">
            @csrf
            <button type="submit" class="at-big" aria-label="Mark today's attendance as Present">
                <i class="bi bi-fingerprint"></i>
                <span><b>Mark Present</b><small>Tap if you are working today</small></span>
            </button>
        </form>
        <div class="at-half">
            <span>Only half a day?</span>
            @foreach(['first_half' => ['Morning', 'bi-sunrise'], 'second_half' => ['Afternoon', 'bi-sunset']] as $hp => [$hl, $hi])
                <form method="POST" action="{{ route('employee.attendance.mark-half-day') }}">
                    @csrf
                    <input type="hidden" name="half_day_period" value="{{ $hp }}">
                    <button type="submit" aria-label="Mark today's attendance as Half Day ({{ $hl }})"><i class="bi {{ $hi }}"></i> {{ $hl }}</button>
                </form>
            @endforeach
        </div>
    @elseif($markableOtherHalf && ! $todayIsNonWorking)
        {{-- One half of today is already accounted for (e.g. approved half-day leave): mark the other half present. --}}
        <form method="POST" action="{{ route('employee.attendance.mark-present') }}">
            @csrf
            <input type="hidden" name="half_day_period" value="{{ $markableOtherHalf }}">
            <button type="submit" class="at-big" aria-label="Mark {{ $markableOtherHalf === 'first_half' ? 'morning' : 'afternoon' }} present">
                <i class="bi bi-fingerprint"></i>
                <span><b>Mark {{ $markableOtherHalf === 'first_half' ? 'Morning' : 'Afternoon' }} Present</b><small>The other half of today is already accounted for</small></span>
            </button>
        </form>
    @endif

    <a href="{{ route('employee.leave.create') }}" class="at-leave"><i class="bi bi-calendar-plus"></i> Apply Leave</a>
</section>

{{-- Month: colour calendar + counts ────────────────────────── --}}
@php
    $byDate = collect($history)->keyBy(fn ($d) => $d['date']->toDateString());
    $calStart = $monthStart->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $calEnd = $monthStart->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
    $tone = ['present' => 'ok', 'half_day' => 'half', 'leave' => 'leave', 'half_day_leave' => 'leave', 'leave_pending' => 'half', 'absent' => 'bad', 'weekly_off' => 'off', 'holiday' => 'off', 'not_marked' => 'miss'];
    $pay = rtrim(rtrim(number_format($summary['payable_days'], 1), '0'), '.');
    $legend = [['present', 'Present', 'ok'], ['half_day', 'Half Day', 'half'], ['leave', 'Leave', 'leave'], ['holiday', 'Holiday', 'off'], ['not_marked', 'Not Marked', 'miss']];
    if (($summary['weekly_off'] ?? 0) > 0) {   // only months from before the weekly off ended
        $legend[] = ['weekly_off', 'Weekly Off', 'off'];
    }
@endphp
<section class="at-card at-month">
    <header class="at-mh">
        <a href="{{ route('employee.attendance.index', ['month' => $prevMonth]) }}" class="at-nav" title="Previous month" aria-label="View previous month"><i class="bi bi-chevron-left"></i></a>
        <div class="at-mh-t"><b>{{ $monthStart->format('F Y') }}</b><span>Payable days so far: <strong>{{ $pay }}</strong></span></div>
        @if($canGoNext)
            <a href="{{ route('employee.attendance.index', ['month' => $nextMonth]) }}" class="at-nav" title="Next month" aria-label="View next month"><i class="bi bi-chevron-right"></i></a>
        @else
            <span class="at-nav --off" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
        @endif
    </header>

    <div class="at-legend">
        @foreach($legend as [$k, $l, $t])
            <span class="--{{ $t }} {{ $summary[$k] ? '' : '--zero' }}"><i></i>{{ $l }} <b>{{ $summary[$k] }}</b></span>
        @endforeach
    </div>

    <div class="at-cal" role="grid" aria-label="{{ $monthStart->format('F Y') }}">
        @foreach(['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $wd)<span class="at-wd" aria-hidden="true">{{ $wd }}</span>@endforeach
        @for($d = $calStart->copy(); $d->lte($calEnd); $d->addDay())
            @php
                $ds = $d->toDateString(); $day = $byDate->get($ds);
                $in = $d->isSameMonth($monthStart); $fut = $d->gt($todayDate);
                $t = $day ? ($tone[$day['status']] ?? 'miss') : null;
                $lab = $day ? ($statusChips[$day['status']]['label'] ?? '') : '';
            @endphp
            @if(! $in)
                <span class="at-d --out"></span>
            @elseif($day && $day['can_regularize'])
                <a href="{{ route('employee.attendance.index', ['date' => $ds, 'month' => $monthStart->format('Y-m')]) }}#regularize-date-card" class="at-d --{{ $t }} js-regularize-link {{ $d->isSameDay($todayDate) ? '--today' : '' }} {{ $ds === $selectedDate->toDateString() ? '--sel' : '' }}"
                   data-date="{{ $ds }}" data-label="{{ $d->format('d M Y') }}" title="{{ $d->format('d M') }} · {{ $lab }} — tap to fix"><b>{{ $d->day }}</b></a>
            @else
                <span class="at-d {{ $t ? '--'.$t : '' }} {{ $fut ? '--fut' : '' }} {{ $d->isSameDay($todayDate) ? '--today' : '' }}" title="{{ $d->format('d M') }}{{ $lab ? ' · '.$lab : '' }}"><b>{{ $d->day }}</b>@if(! empty($day['leave_type_name']))<i class="at-dot"></i>@endif</span>
            @endif
        @endfor
    </div>
    <p class="at-hint"><i class="bi bi-hand-index"></i> Wrong day? Tap it to ask for a correction.</p>
</section>

{{-- Regularize a Date ──────────────────────────────────────── --}}
<details class="at-card at-fix" id="regularize-date-card" @if(request()->filled('date') || $errors->any()) open @endif>
<summary><span class="at-fix-ic"><i class="bi bi-pencil-square"></i></span><span><b>Fix a wrong day</b><small>Regularize a Date — ask your manager to correct it</small></span><i class="bi bi-chevron-down"></i></summary>
<div class="at-fix-b">
    <form method="GET" action="{{ route('employee.attendance.index') }}" class="at-reg-date-row">
        <div class="at-reg-date-field">
            <label class="ef-label" for="reg_date">Select Date</label>
            <input type="date" id="reg_date" name="date" class="ef-input"
                   value="{{ $selectedDate->toDateString() }}"
                   max="{{ $todayDate->toDateString() }}"
                   onchange="this.form.submit()">
        </div>
        <noscript><button type="submit" class="ef-btn">View</button></noscript>
    </form>

    @php
        $regAttendance = $dayState['attendance'];
        $regChipForDate = $statusChips[$regAttendance->status ?? 'not_marked'] ?? $statusChips['not_marked'];
    @endphp

    <div class="at-reg-status-block">
        <div style="font-weight:700;margin-bottom:2px">{{ $selectedDate->format('d M Y (l)') }}</div>

        @if($regAttendance)
            <div style="margin-bottom:8px">Current status:
                <span style="display:inline-flex;align-items:center;border-radius:6px;font-size:.74rem;font-weight:700;padding:3px 10px;background:{{ $regChipForDate['bg'] }};color:{{ $regChipForDate['color'] }}">
                    {{ $regChipForDate['label'] }}
                </span>
                @if($regAttendance->leaveRequest?->leaveType?->name)
                    <span style="margin-left:6px;font-size:.82rem;color:var(--ef-faint, #6b7280)">{{ $regAttendance->leaveRequest->leaveType->name }}</span>
                @endif
            </div>
        @elseif($dayState['category'] !== 'weekday')
            <div style="margin-bottom:8px">
                <span style="display:inline-flex;align-items:center;border-radius:6px;font-size:.74rem;font-weight:700;padding:3px 10px;background:{{ $statusChips[$dayState['category'] === 'holiday' ? 'holiday' : 'weekly_off']['bg'] }};color:{{ $statusChips[$dayState['category'] === 'holiday' ? 'holiday' : 'weekly_off']['color'] }}">
                    {{ $dayState['category'] === 'holiday' ? 'Holiday' : 'Weekly Off' }}
                </span>
            </div>
        @elseif($dayState['has_approved_leave'])
            <div style="margin-bottom:8px">
                <span style="display:inline-flex;align-items:center;border-radius:6px;font-size:.74rem;font-weight:700;padding:3px 10px;background:{{ $statusChips['leave']['bg'] }};color:{{ $statusChips['leave']['color'] }}">
                    On Leave
                </span>
                @if($dayState['approved_leave']?->leaveType?->name)
                    <span style="margin-left:6px;font-size:.82rem;color:var(--ef-faint, #6b7280)">{{ $dayState['approved_leave']->leaveType->name }}</span>
                @endif
            </div>
        @elseif($dayState['has_pending_leave'])
            <div style="margin-bottom:8px">
                <span style="display:inline-flex;align-items:center;border-radius:6px;font-size:.74rem;font-weight:700;padding:3px 10px;background:{{ $statusChips['leave_pending']['bg'] }};color:{{ $statusChips['leave_pending']['color'] }}">
                    Leave Pending
                </span>
                @if($dayState['pending_leave']?->leaveType?->name)
                    <span style="margin-left:6px;font-size:.82rem;color:var(--ef-faint, #6b7280)">{{ $dayState['pending_leave']->leaveType->name }}</span>
                @endif
            </div>
        @else
            <div style="margin-bottom:8px">
                <span style="display:inline-flex;align-items:center;border-radius:6px;font-size:.74rem;font-weight:700;padding:3px 10px;background:{{ $statusChips['not_marked']['bg'] }};color:{{ $statusChips['not_marked']['color'] }}">
                    Not Marked
                </span>
            </div>
        @endif

        @if(!$dayState['eligible'])
            @if($dayState['pending_regularization'])
                <div class="at-reg-block-msg">
                    Regularization request already submitted —
                    <span style="text-transform:capitalize;font-weight:600">{{ $dayState['pending_regularization']->request_status }}</span>.
                    <a href="{{ route('employee.attendance-regularizations.show', $dayState['pending_regularization']) }}">View Request</a>
                </div>
            @else
                <div class="at-reg-block-msg">{{ $dayState['block_reason'] }}</div>
            @endif
        @else
            <form method="POST" action="{{ route('employee.attendance-regularizations.store') }}" class="at-fx" data-fx>
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $selectedDate->toDateString() }}">
                <p class="at-fx-q">What really happened on {{ $selectedDate->format('d M') }}?</p>
                <div class="at-fx-opts" role="radiogroup">
                    @foreach(['present' => ['bi-check-circle-fill', 'I worked full day', 'ok'], 'half_day' => ['bi-circle-half', 'I worked half day', 'half'], 'absent' => ['bi-x-circle-fill', 'I did not work', 'bad']] as $rs => [$ri, $rl, $rt])
                        <label class="at-fx-o --{{ $rt }}"><input type="radio" name="requested_status" value="{{ $rs }}" @checked(old('requested_status', 'present') === $rs) required><span><i class="bi {{ $ri }}"></i>{{ $rl }}</span></label>
                    @endforeach
                </div>
                <div class="at-fx-half" data-fx-half>
                    <span>Which half did you work?</span>
                    @foreach(['first_half' => ['bi-sunrise', 'Morning'], 'second_half' => ['bi-sunset', 'Afternoon']] as $hp => [$hi, $hl])
                        <label><input type="radio" name="half_day_period" value="{{ $hp }}" @checked(old('half_day_period') === $hp)><span><i class="bi {{ $hi }}"></i> {{ $hl }}</span></label>
                    @endforeach
                    @error('half_day_period')<em class="at-fx-err">Choose morning or afternoon.</em>@enderror
                </div>
                <label class="at-fx-r"><span>Reason <small>(helps your manager decide)</small></span>
                    <textarea id="reg_reason" name="reason" rows="2" maxlength="1000" placeholder="e.g. Forgot to mark · Marked present by mistake">{{ old('reason') }}</textarea></label>
                <button type="submit" class="at-send"><i class="bi bi-send"></i> Send to manager</button>
            </form>
        @endif
    </div>
</div>
</details>

{{-- My Regularization Requests ─────────────────────────────── --}}
@php
$regularizationChips = [
    'pending'   => ['bg' => 'rgba(216,154,61,.13)', 'color' => '#7D5218'],
    'approved'  => ['bg' => 'rgba(15,123,95,.11)',  'color' => '#0A5240'],
    'rejected'  => ['bg' => 'rgba(200,75,68,.11)',  'color' => '#9B2C2C'],
    'cancelled' => ['bg' => 'rgba(100,116,139,.11)','color' => '#334155'],
];
@endphp
<section class="at-card at-reqs">
<header class="at-ch"><i class="bi bi-clock-history"></i> My corrections</header>
    <div class="at-list">
        @forelse($regularizations as $reg)
            @php $regChip = $regularizationChips[$reg->request_status] ?? $regularizationChips['pending']; @endphp
            <div class="at-rq">
            <a href="{{ route('employee.attendance-regularizations.show', $reg) }}" class="at-list-row" style="text-decoration:none;color:inherit">
                <div class="at-list-row-meta">
                    <div class="at-list-date">{{ $reg->attendance_date->format('d M Y') }} — <span style="text-transform:capitalize">{{ $reg->requested_status === 'absent' ? 'Not worked' : str_replace('_', ' ', $reg->requested_status) }}</span> requested</div>
                    @if($reg->reason)
                        <div class="at-list-day" style="overflow-wrap:anywhere">{{ Illuminate\Support\Str::limit($reg->reason, 60) }}</div>
                    @endif
                    @if($reg->review_note)
                        <div class="at-list-day" style="overflow-wrap:anywhere">Manager note: {{ $reg->review_note }}</div>
                    @endif
                </div>
                <div class="at-list-row-aside">
                    <span style="display:inline-flex;align-items:center;border-radius:6px;font-size:.74rem;font-weight:700;padding:3px 10px;background:{{ $regChip['bg'] }};color:{{ $regChip['color'] }};text-transform:capitalize;white-space:nowrap">
                        {{ $reg->request_status }}
                    </span>
                </div>
            </a>
            @can('cancel', $reg)
                <form method="POST" action="{{ route('employee.attendance-regularizations.cancel', $reg) }}" class="at-rq-undo"
                      data-confirm-title="{{ $reg->isApproved() ? 'Undo this correction?' : 'Withdraw this request?' }}"
                      data-confirm-what="{{ $reg->attendance_date->format('d M Y') }} · {{ str_replace('_', ' ', $reg->requested_status) }}"
                      data-confirm-points='@json($reg->isApproved() ? ["The day goes back to what it was before.", "Your payable days update right away."] : ["Your manager will no longer see it."])'
                      data-confirm-ok="{{ $reg->isApproved() ? 'Yes, undo it' : 'Yes, withdraw' }}" data-confirm-tone="warn">
                    @csrf @method('PATCH')
                    <button type="submit"><i class="bi bi-arrow-counterclockwise"></i> {{ $reg->isApproved() ? 'Undo correction' : 'Withdraw' }}</button>
                </form>
            @endcan
            </div>
        @empty
            <div class="at-list-empty">
                <i class="bi bi-pencil-square" style="font-size:1.5rem;display:block;margin-bottom:8px"></i>
                No regularization requests yet.
            </div>
        @endforelse
    </div>
</section>
</div>

@push('scripts')
<script>
(() => { const f = document.querySelector('[data-fx]'); if (!f) return; const h = f.querySelector('[data-fx-half]');
  const sync = () => { const half = f.querySelector('[name=requested_status]:checked')?.value === 'half_day'; h.hidden = !half; h.querySelectorAll('input').forEach(i => i.required = half); };
  f.addEventListener('change', sync); sync(); })();
</script>
<script>
(function () {
    // Progressive enhancement only — the "Regularize" links are real <a
    // href="...?date=X#regularize-date-card"> links that work with no JS at
    // all (full page navigation lands on the correctly-eligible form for
    // that date, pre-filled server-side). When JS is available AND the
    // clicked date is already the one loaded on this page, skip the reload
    // and just scroll+focus for a smoother feel — no date is ever
    // client-side "computed" here, this is purely a UX shortcut.
    var currentSelectedDate = @json($selectedDate->toDateString());

    document.querySelectorAll('.js-regularize-link').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (link.dataset.date !== currentSelectedDate) {
                return; // let the normal link navigation happen
            }

            var card = document.getElementById('regularize-date-card');
            if (!card) {
                return;
            }

            e.preventDefault();
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });

            var reason = document.getElementById('reg_reason');
            if (reason) {
                window.setTimeout(function () { reason.focus(); }, 300);
            }
        });
    });
})();
</script>
@endpush

</x-admin-layout>
