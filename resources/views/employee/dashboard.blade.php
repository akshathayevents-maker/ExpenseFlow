<x-admin-layout title="My Workspace">
@push('styles')
<style>
/* Employee workspace — one screen: today, what to do, kitchen, money/leave, waiting. --ef tokens only. */
.ed{max-width:1200px;display:flex;flex-direction:column;gap:14px}
.ed-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 20px;padding:18px 20px;border-radius:18px;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 35%,var(--ef-ink)));color:#fff}
.ed-hero small{display:block;font-size:.72rem;letter-spacing:.14em;text-transform:uppercase;color:var(--ef-gold-hi);font-weight:800}
.ed-hero h1{margin:2px 0 0;font-size:1.45rem;font-weight:800;color:#fff}
.ed-hero p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.7)}
.ed-att{margin-left:auto;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.ed-chip{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;font-size:.84rem;font-weight:800;background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.18)}
.ed-chip.--ok{background:color-mix(in srgb,var(--ef-emerald) 35%,transparent);border-color:color-mix(in srgb,var(--ef-emerald) 60%,transparent)}
.ed-chip.--warn{background:color-mix(in srgb,var(--ef-amber) 30%,transparent);border-color:var(--ef-amber)}
.ed-chip small{display:inline;letter-spacing:0;text-transform:none;color:rgba(255,255,255,.75);font-weight:600;font-size:.76rem}
.ed-cta{display:inline-flex;align-items:center;gap:6px;min-height:42px;padding:8px 16px;border-radius:11px;background:var(--ef-gold);color:var(--ef-ink);font-weight:800;text-decoration:none;font-size:.9rem}
.ed-cta:hover{color:var(--ef-ink);filter:brightness(1.05)}
.ed-link{color:rgba(255,255,255,.75);font-size:.8rem;font-weight:700;text-decoration:none}
.ed-link:hover{color:#fff}
.ed-grid{display:grid;gap:14px}
@media (min-width:992px){.ed-grid{grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);align-items:start}}
.ed-col{display:flex;flex-direction:column;gap:14px;min-width:0}
.ed-card{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden;min-width:0}
.ed-ch{display:flex;align-items:center;gap:8px;padding:11px 14px;border-bottom:1px solid var(--ef-border);font-weight:800;font-size:.95rem}
.ed-ch .bi{color:var(--ef-gold)}
.ed-ch a{margin-left:auto;font-size:.78rem;font-weight:700;color:var(--ef-muted);text-decoration:none}
.ed-ch a:hover{color:var(--ef-ink)}
.ed-ch b{background:var(--ef-ink);color:#fff;border-radius:999px;padding:0 8px;font-size:.72rem}
.ed-todo{display:grid;grid-template-columns:40px minmax(0,1fr) auto;gap:10px;align-items:center;padding:12px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink);border-left:3px solid var(--acc)}
.ed-todo:first-of-type{border-top:0}
.ed-todo:hover{background:color-mix(in srgb,var(--acc) 5%,transparent);color:var(--ef-ink)}
.ed-todo>i{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;background:color-mix(in srgb,var(--acc) 12%,transparent);color:var(--acc)}
.ed-todo b{display:block;font-size:.92rem;overflow-wrap:anywhere}
.ed-todo small{display:block;font-size:.78rem;color:var(--ef-muted)}
.ed-todo em{font-style:normal;padding:7px 12px;border-radius:9px;background:var(--acc);color:#fff;font-size:.8rem;font-weight:800;white-space:nowrap}
.ed-todo[data-tone=info]{--acc:var(--ef-info)}.ed-todo[data-tone=warn]{--acc:color-mix(in srgb,var(--ef-amber) 85%,#000)}
.ed-todo[data-tone=bad]{--acc:var(--ef-danger)}.ed-todo[data-tone=ok]{--acc:var(--ef-emerald)}.ed-todo[data-tone=muted]{--acc:var(--ef-bluegray)}
.ed-done{display:flex;align-items:center;gap:10px;padding:16px 14px;color:var(--ef-muted);font-size:.88rem}
.ed-done .bi{font-size:1.4rem;color:var(--ef-emerald)}
.ed-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;align-items:center;padding:10px 14px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.ed-row:first-of-type{border-top:0}
a.ed-row:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.ed-row b{font-size:.88rem;overflow-wrap:anywhere}
.ed-row small{grid-column:1;font-size:.76rem;color:var(--ef-muted)}
.ed-row .--r{grid-row:1/3;grid-column:2;text-align:right}
.ed-pax{font-weight:800;font-size:1.05rem}
.ed-pax small{display:block;font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
.ed-tag{display:inline-block;padding:1px 7px;border-radius:6px;font-size:.66rem;font-weight:800;background:var(--ef-bg-subtle);color:var(--ef-muted);margin-right:4px;vertical-align:1px}
.ed-wait{font-size:.7rem;font-weight:800;padding:2px 8px;border-radius:999px;background:color-mix(in srgb,var(--ef-gold) 15%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.ed-two{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--ef-border)}
.ed-stat{background:var(--ef-surface);padding:12px 14px;display:flex;flex-direction:column;gap:2px;text-decoration:none;color:var(--ef-ink);min-width:0}
.ed-stat small{font-size:.7rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.ed-stat strong{font-size:1.3rem;font-weight:800;line-height:1.2}
.ed-stat span{font-size:.76rem;color:var(--ef-muted)}
.ed-stat.--bad strong{color:var(--ef-danger)}.ed-stat.--warn strong{color:color-mix(in srgb,var(--ef-amber) 75%,#000)}
.ed-stat:hover{background:var(--ef-bg-subtle);color:var(--ef-ink)}
.ed-acts{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px}
.ed-act{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:78px;padding:10px 6px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);text-decoration:none;color:var(--ef-ink);font-size:.8rem;font-weight:750;text-align:center}
.ed-act .bi{font-size:1.3rem;color:var(--ef-gold)}
.ed-act:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
@media (max-width:639.98px){
 .ed-hero{padding:16px}.ed-hero h1{font-size:1.2rem}.ed-att{margin-left:0;width:100%}.ed-cta{flex:1;justify-content:center}
 .ed-acts{grid-template-columns:repeat(3,minmax(0,1fr))}
 .ed-todo{grid-template-columns:36px minmax(0,1fr) auto;padding:11px 12px}.ed-todo>i{width:36px;height:36px}
 .ed-todo em{padding:6px 10px}
}

/* ── v2: phone-first, grows into a real desktop dashboard ── */
.ed{max-width:none;width:100%}
.ed-hero{background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px 20px;border-radius:22px}
.ed-hi{min-width:0}
.ed-att{grid-column:2;margin-left:0;justify-content:flex-end}
.ed-chip.--ok{background:color-mix(in srgb,var(--ef-emerald) 40%,transparent)}
.ed-k{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.ed-kt{padding:12px 14px;border-radius:15px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);color:#fff;text-decoration:none;display:flex;flex-direction:column;gap:2px;min-width:0}
.ed-kt:hover{background:rgba(255,255,255,.12);color:#fff}
.ed-kt small{font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:rgba(255,255,255,.6)}
.ed-kt strong{font-size:1.7rem;font-weight:850;line-height:1.15;font-variant-numeric:tabular-nums}.ed-kt strong em{font-style:normal;font-size:.85rem;color:rgba(255,255,255,.6)}
.ed-kt span{font-size:.76rem;color:rgba(255,255,255,.7);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ed-kt.--gold{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}.ed-kt.--gold small,.ed-kt.--gold span{color:color-mix(in srgb,var(--ef-ink) 70%,transparent)}
.ed-kt.--bad{border-color:var(--ef-danger);background:color-mix(in srgb,var(--ef-danger) 25%,transparent)}
.ed-kt.--warn{border-color:var(--ef-gold)}
.ed-todo[data-tone=info]{--acc:var(--ef-gold)}
.ed-todo em{color:var(--ef-ink)}.ed-todo:not([data-tone=info]) em{color:#fff}
.ed-layout{display:grid;gap:14px;grid-template-areas:"todo" "acts" "kit" "wait"}
.ed-a-todo{grid-area:todo}.ed-a-acts{grid-area:acts}.ed-a-kit{grid-area:kit}.ed-a-wait{grid-area:wait}
.ed-ah{display:none;margin:0 0 4px;font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)}
.ed-acts{grid-template-columns:repeat(3,minmax(0,1fr))}
.ed-act span{line-height:1.2}
@media (min-width:768px){.ed-acts{grid-template-columns:repeat(auto-fit,minmax(110px,1fr))}}
/* desktop: main work on the left, status rail on the right */
@media (min-width:1100px){
 .ed-layout{grid-template-columns:minmax(0,1.7fr) minmax(320px,1fr);grid-template-areas:"todo wait" "kit wait" "acts wait";grid-template-rows:auto auto 1fr;align-items:start}
 .ed-a-wait{position:sticky;top:80px}
 .ed-acts{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px}
 .ed-act{min-height:92px}
 .ed-ah{display:block;grid-column:1/-1}
 .ed-todo{padding:14px 18px}.ed-todo b{font-size:1rem}
}
@media (min-width:1500px){.ed-layout{grid-template-columns:minmax(0,1.4fr) minmax(0,1fr) minmax(320px,.9fr);grid-template-areas:"todo kit wait" "acts acts wait";grid-template-rows:auto 1fr}}
@media (max-width:639.98px){.ed-hero{grid-template-columns:1fr;padding:16px}.ed-att{grid-column:1;justify-content:flex-start}.ed-k{gap:6px}.ed-kt{padding:10px}.ed-kt strong{font-size:1.2rem}.ed-kt span{display:none}}
.ed-acts .ed-act{width:auto}
@media (min-width:1100px){.ed .ed-acts{grid-template-columns:repeat(auto-fit,minmax(120px,1fr))!important}}
@media (min-width:1100px){.ed .ed-a-acts{display:grid!important;grid-template-columns:repeat(var(--n,5),minmax(0,1fr))!important}}.ed .ed-a-acts .ed-ah{grid-column:1/-1}
</style>
@endpush

@php
    $statusChips = [
        'present'        => ['label' => 'Present',        'bg' => 'rgba(15,123,95,.11)',  'color' => '#0A5240'],
        'half_day'       => ['label' => 'Half Day',       'bg' => 'rgba(216,154,61,.13)', 'color' => '#7D5218'],
        'leave'          => ['label' => 'On Leave',       'bg' => 'rgba(47,111,237,.10)', 'color' => '#1E4DB7'],
        'half_day_leave' => ['label' => 'Half-day Leave', 'bg' => 'rgba(47,111,237,.10)', 'color' => '#1E4DB7'],
        'leave_pending'  => ['label' => 'Leave Pending',  'bg' => 'rgba(184,137,62,.12)', 'color' => '#6B4A12'],
        'absent'         => ['label' => 'Absent',         'bg' => 'rgba(200,75,68,.11)',  'color' => '#9B2C2C'],
        'weekly_off'     => ['label' => 'Weekly Off',     'bg' => 'rgba(100,116,139,.11)','color' => '#334155'],
        'holiday'        => ['label' => 'Holiday',        'bg' => 'rgba(184,137,62,.12)', 'color' => '#6B4A12'],
        'not_marked'     => ['label' => 'Not Marked',     'bg' => 'rgba(100,116,139,.08)','color' => '#64748B'],
    ];

    $attendance = $dayState['attendance'] ?? null;
    if ($attendance) {
        $todayStatus = $attendance->status;
    } elseif ($todayIsNonWorking) {
        $todayStatus = $todayCategory === 'holiday' ? 'holiday' : 'weekly_off';
    } elseif ($dayState['has_pending_leave'] ?? false) {
        $todayStatus = 'leave_pending';
    } else {
        $todayStatus = 'not_marked';
    }
    $todayChip = $statusChips[$todayStatus] ?? $statusChips['not_marked'];
    $todayChipText = $todayStatus === 'not_marked' ? $todayChip['label'] : $todayChip['label'].' today';

    $hasPendingItems = ($leaveCounts['pending'] ?? 0) > 0
        || $pendingRegularizations->isNotEmpty()
        || $pendingOvertime->isNotEmpty();
    $hasRejected = ($leaveCounts['rejected'] ?? 0) > 0;
@endphp
@php
    $hour = now()->hour;
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $chipTone = in_array($todayStatus, ['present', 'holiday', 'weekly_off', 'leave'], true) ? '--ok' : ($todayStatus === 'not_marked' ? '--warn' : '');
    $leaveTotal = collect($leaveBalances)->sum(fn ($b) => (float) ($b['available'] ?? $b['balance'] ?? 0));
    $otOn = \App\Models\Setting::get('employee_overtime_requests_enabled', false);
@endphp

@php
    $waitN = $waiting->count();
    $walletCls = $stats['wallet_negative'] ? '--bad' : ($stats['wallet_low'] ? '--warn' : '');
@endphp
<div class="ed">
    @if($stats['wallet_negative'])
        <div class="alert alert-danger mb-0"><i class="bi bi-exclamation-circle-fill"></i> Wallet balance is <b>negative (₹{{ number_format($stats['wallet_balance'], 2) }})</b>. Contact admin.</div>
    @endif

    {{-- Today: greeting, attendance, and the 3 numbers that matter --}}
    <section class="ed-hero" aria-label="Today">
        <div class="ed-hi">
            <small>{{ $greet }}</small>
            <h1>{{ auth()->user()->name }}</h1>
            <p>{{ now()->format('l, d F Y') }}</p>
        </div>
        <div class="ed-att">
            <span class="ed-chip {{ $chipTone }}"><i class="bi bi-calendar-check"></i> {{ $todayStatus === 'not_marked' ? 'Not marked yet today' : $todayChipText }}@if($todayCard['lines'] && $todayStatus !== 'not_marked') <small>· {{ implode(' · ', $todayCard['lines']) }}</small>@endif</span>
            @if($todayCard['action'])
                <a href="{{ route('employee.attendance.index') }}" class="ed-cta"><i class="bi bi-fingerprint"></i> {{ $todayCard['action']['label'] }}</a>
            @endif
            <a href="{{ route('employee.attendance.index') }}" class="ed-link">History →</a>
        </div>
        <div class="ed-k">
            <a class="ed-kt {{ $walletCls }}" href="{{ route('employee.wallet.show') }}"><small><i class="bi bi-wallet2"></i> Wallet</small><strong>₹{{ number_format($stats['wallet_balance'], 0) }}</strong>
                <span>@if($stats['reimbursement_pending'] > 0)₹{{ number_format($stats['reimbursement_pending'], 0) }} to be reimbursed @else{{ $stats['wallet_low'] ? 'Low — ask admin to top up' : 'Available to spend' }}@endif</span></a>
            <a class="ed-kt" href="{{ route('employee.leave.index') }}"><small><i class="bi bi-airplane"></i> Leave left</small><strong>{{ rtrim(rtrim(number_format($leaveTotal, 1), '0'), '.') ?: '0' }} <em>days</em></strong>
                <span>@if($upcomingLeave)Next: {{ $upcomingLeave->start_date->format('d M') }}@else{{ collect($leaveBalances)->map(fn ($b) => ($b['name'] ?? $b['leave_type']->name ?? '').' '.rtrim(rtrim(number_format((float) ($b['available'] ?? $b['balance'] ?? 0), 1), '0'), '.'))->filter()->take(2)->join(' · ') }}@endif</span></a>
            <a class="ed-kt {{ $waitN ? '--gold' : '' }}" href="#ed-wait"><small><i class="bi bi-hourglass-split"></i> Waiting</small><strong>{{ $waitN }}</strong><span>{{ $waitN ? 'for a manager decision' : 'nothing pending' }}</span></a>
        </div>
    </section>

    <div class="ed-layout">
        {{-- To do now --}}
        <section class="ed-card ed-a-todo" aria-label="To do">
            <div class="ed-ch"><i class="bi bi-lightning-charge"></i> To do now @if(count($todo))<b>{{ count($todo) }}</b>@endif</div>
            @forelse($todo as $t)
                <a class="ed-todo" data-tone="{{ $t['tone'] }}" href="{{ $t['url'] }}">
                    <i class="bi {{ $t['i'] }}"></i>
                    <span><b>{{ $t['t'] }}</b><small>{{ $t['s'] }}</small></span>
                    <em>{{ $t['btn'] }}</em>
                </a>
            @empty
                <div class="ed-done"><i class="bi bi-check2-circle"></i> All caught up — nothing waiting on you.</div>
            @endforelse
        </section>

        {{-- Quick actions --}}
        <nav class="ed-acts ed-a-acts" aria-label="Quick actions" style="--n:{{ $otOn ? 7 : 6 }}">
            <p class="ed-ah">Start something</p>
            <a class="ed-act" href="{{ route('inventory.material-requests.create') }}"><i class="bi bi-basket"></i><span>Request materials</span></a>
            <a class="ed-act" href="{{ route('meal-register.entries.create') }}"><i class="bi bi-journal-check"></i><span>Meal entry</span></a>
            <a class="ed-act" href="{{ route('inventory.plans.suggestions') }}"><i class="bi bi-cart-plus"></i><span>Low stock → plan</span></a>
            <a class="ed-act" href="{{ route('employee.expense-requests.create') }}"><i class="bi bi-receipt"></i><span>Add expense</span></a>
            <a class="ed-act" href="{{ route('employee.leave.create') }}"><i class="bi bi-calendar-plus"></i><span>Apply leave</span></a>
            @if($otOn)<a class="ed-act" href="{{ route('employee.overtime.create') }}"><i class="bi bi-clock-history"></i><span>Request OT</span></a>@endif
            <a class="ed-act" href="{{ route('employee.attendance-regularizations.create') }}"><i class="bi bi-pencil-square"></i><span>Fix attendance</span></a>
        </nav>

        {{-- Kitchen --}}
        <section class="ed-card ed-a-kit" aria-label="Today in the kitchen">
            <div class="ed-ch"><i class="bi bi-fire"></i> Today in the kitchen <a href="{{ route('employee.kitchen.schedule') }}">Full schedule →</a></div>
            @forelse($kitchen as $k)
                <div class="ed-row">
                    <b><span class="ed-tag">{{ $k['k'] }}</span>{{ $k['t'] }}</b>
                    <small>{{ $k['s'] ?: '—' }}</small>
                    <span class="--r ed-pax">{{ $k['n'] }}<small>people</small></span>
                </div>
            @empty
                <div class="ed-done"><i class="bi bi-cup-hot" style="color:var(--ef-muted)"></i> No hall orders or meal entries today.</div>
            @endforelse
        </section>

        {{-- Waiting --}}
        <section class="ed-card ed-a-wait" aria-label="Waiting for approval" id="ed-wait">
            <div class="ed-ch"><i class="bi bi-hourglass-split"></i> Waiting for approval @if($waitN)<b>{{ $waitN }}</b>@endif</div>
            @forelse($waiting->take(6) as $w)
                <a class="ed-row" href="{{ $w['url'] }}"><b>{{ $w['t'] }}</b><small>{{ $w['s'] }}</small><span class="--r"><span class="ed-wait">Pending</span></span></a>
            @empty
                <div class="ed-done"><i class="bi bi-inbox" style="color:var(--ef-muted)"></i> Nothing waiting for a decision.</div>
            @endforelse
            @if($waitN > 6)<div class="ed-row" style="justify-content:center"><small>+ {{ $waitN - 6 }} more</small></div>@endif
        </section>
    </div>
</div>
</x-admin-layout>
