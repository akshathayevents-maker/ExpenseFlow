<x-admin-layout title="Attendance">
@php
    $groups = [
        'not_marked' => ['Not marked yet', 'miss', 'bi-exclamation-circle', ['not_marked']],
        'absent'     => ['Absent', 'bad', 'bi-x-circle', ['absent']],
        'present'    => ['Present', 'ok', 'bi-check-circle', ['present', 'half_day', 'half_day_lop']],
        'leave'      => ['On leave', 'leave', 'bi-airplane', ['leave', 'half_day_leave', 'leave_pending']],
        'off'        => ['Off today', 'off', 'bi-cup-hot', ['weekly_off', 'holiday']],
    ];
    $byGroup = collect($groups)->map(fn ($g) => $todayRows->filter(fn ($r) => in_array($r['status'], $g[3], true))->values());
    $team = max(1, $todayRows->count());
    $pendingFix = $todayRows->where('has_pending_regularization', true)->count();
    $initials = fn ($n) => collect(explode(' ', trim($n)))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $label = fn ($s) => ucwords(str_replace('_', ' ', $s));
    $isThisMonth = $month->isSameMonth($today);
    $monthRows = $monthRows->sortByDesc(fn ($r) => $r['summary']['not_marked'] + $r['summary']['absent'])->values();
@endphp
@push('styles')
<style>
.at2{display:flex;flex-direction:column;gap:14px}
.at2-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:flex;flex-direction:column;gap:14px}
.at2-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.at2-hero h1{margin:2px 0 0;font-size:1.6rem;font-weight:850;color:#fff}
.at2-big{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}
.at2-big strong{font-size:2.4rem;font-weight:850;line-height:1}.at2-big span{font-size:.9rem;color:rgba(255,255,255,.7)}
.at2-bar{display:flex;height:14px;border-radius:7px;overflow:hidden;gap:2px;background:rgba(255,255,255,.08)}
.at2-bar i{display:block;background:var(--c)}
.at2-leg{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:.8rem;color:rgba(255,255,255,.75)}
.at2-leg span{display:inline-flex;align-items:center;gap:6px}.at2-leg i{width:9px;height:9px;border-radius:3px;background:var(--c)}.at2-leg b{color:#fff}
.--ok{--c:var(--ef-emerald)}.--miss{--c:var(--ef-danger)}.--bad{--c:color-mix(in srgb,var(--ef-danger) 60%,#000)}.--leave{--c:var(--ef-bluegray)}.--off{--c:var(--ef-muted)}.--half{--c:var(--ef-gold)}
.at2-alert{display:flex;align-items:center;gap:10px;padding:11px 16px;border-radius:14px;background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));border:1px solid color-mix(in srgb,var(--ef-gold) 40%,var(--ef-border));color:var(--ef-ink);text-decoration:none;font-size:.88rem}
.at2-alert span{flex:1}.at2-alert .bi:first-child{color:color-mix(in srgb,var(--ef-gold) 75%,#000);font-size:1.1rem}
.at2-card{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.at2-ch{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:14px 16px;border-bottom:1px solid var(--ef-border)}
.at2-ch h2{margin:0;font-size:1.05rem;font-weight:850;flex:1}
.at2-find{display:flex;align-items:center;gap:8px;padding:0 12px;min-height:40px;border-radius:11px;border:1px solid var(--ef-border);background:var(--ef-bg-subtle);flex:0 1 280px}
.at2-find input{border:0;outline:0;background:transparent;font-size:16px;min-width:0;flex:1;color:var(--ef-ink)}
.at2-g{padding:12px 16px 4px}
.at2-gh{display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:.78rem;font-weight:850;letter-spacing:.04em;text-transform:uppercase;color:color-mix(in srgb,var(--c) 80%,#000)}
.at2-gh b{padding:1px 8px;border-radius:999px;background:color-mix(in srgb,var(--c) 14%,transparent)}
.at2-people{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;margin-bottom:10px}
.at2-p{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:13px;border:1px solid var(--ef-border);background:var(--ef-surface);text-decoration:none;color:var(--ef-ink);border-left:4px solid var(--c)}
.at2-p:hover{background:var(--ef-bg-subtle)}
.at2-av{width:36px;height:36px;flex:0 0 36px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:850;background:var(--ef-ink);color:var(--ef-gold-hi)}
.at2-p>div{flex:1;min-width:0}.at2-p b{display:block;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.at2-p small{font-size:.72rem;color:var(--ef-muted)}
.at2-fix{font-style:normal;font-size:.66rem;font-weight:850;padding:2px 7px;border-radius:999px;background:color-mix(in srgb,var(--ef-gold) 20%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000);white-space:nowrap}
.at2-empty{padding:18px;text-align:center;color:var(--ef-muted)}
.at2-nav{display:flex;align-items:center;gap:6px}
.at2-nav a{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;border:1px solid var(--ef-border);color:var(--ef-ink);text-decoration:none}
.at2-nav b{min-width:130px;text-align:center}
.at2-mh,.at2-mr{display:grid;grid-template-columns:minmax(0,220px) minmax(0,1fr) 90px 70px;gap:14px;align-items:center;padding:10px 16px}
.at2-mh{font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted);background:var(--ef-bg-subtle)}
.at2-mh .r,.at2-mr .r{text-align:right}
.at2-mr{border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.at2-mr:hover{background:var(--ef-bg-subtle)}
.at2-mn{display:flex;align-items:center;gap:10px;min-width:0}.at2-mn b{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:.88rem}
.at2-sb{display:flex;height:12px;border-radius:6px;overflow:hidden;gap:1px;background:var(--ef-bg-subtle)}
.at2-sb i{display:block;background:var(--c)}
.at2-sbt{display:flex;gap:10px;margin-top:4px;font-size:.7rem;color:var(--ef-muted)}.at2-sbt em{font-style:normal;font-weight:800}
.at2-pay{font-size:1.15rem;font-weight:850;font-variant-numeric:tabular-nums}
.at2-mleg{display:flex;flex-wrap:wrap;gap:6px 14px;padding:10px 16px;font-size:.74rem;color:var(--ef-muted)}
.at2-mleg span{display:inline-flex;align-items:center;gap:5px}.at2-mleg i{width:9px;height:9px;border-radius:3px;background:var(--c)}
@media (max-width:767.98px){.at2-hero{padding:16px}.at2-hero h1{font-size:1.3rem}.at2-big strong{font-size:2rem}.at2-find{flex:1 1 100%}
  .at2-mh{display:none}.at2-mr{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"n p" "b b"}.at2-mn{grid-area:n}.at2-mr>.at2-pw{grid-area:p}.at2-mr>.at2-bw{grid-area:b}.at2-mr>.at2-rc{display:none}}
</style>
@endpush

<div class="at2">
    <section class="at2-hero">
        <div><small>People / HR · Attendance</small><h1>{{ $today->format('l, d M') }}</h1></div>
        <div class="at2-big"><strong>{{ $todaySummary['present'] }}<span style="font-size:1.2rem;color:rgba(255,255,255,.5)"> / {{ $todayRows->count() }}</span></strong><span>at work today</span></div>
        <div class="at2-bar" role="img" aria-label="Today's attendance split">
            @foreach($groups as $gk => [$gl, $gt]) @if($byGroup[$gk]->count())<i class="--{{ $gt }}" style="flex:{{ $byGroup[$gk]->count() }}"></i>@endif @endforeach
        </div>
        <div class="at2-leg">
            @foreach($groups as $gk => [$gl, $gt])<span class="--{{ $gt }}"><i></i>{{ $gl }} <b>{{ $byGroup[$gk]->count() }}</b></span>@endforeach
        </div>
    </section>

    @if($pendingFix)
        <a href="{{ route('admin.attendance-regularizations.index') }}" class="at2-alert"><i class="bi bi-pencil-square"></i><span><b>{{ $pendingFix }} {{ Str::plural('person', $pendingFix) }}</b> waiting for a correction decision</span><i class="bi bi-chevron-right"></i></a>
    @endif

    {{-- Today, grouped: what needs action comes first --}}
    <section class="at2-card">
        <div class="at2-ch"><h2>Today</h2>
            <label class="at2-find"><i class="bi bi-search"></i><input type="search" placeholder="Find a person…" data-find aria-label="Search employee by name"></label>
        </div>
        @if($todayRows->isEmpty())
            <p class="at2-empty">No active employees.</p>
        @endif
        @foreach($groups as $gk => [$gl, $gt, $gi])
            @continue($byGroup[$gk]->isEmpty())
            <div class="at2-g --{{ $gt }}" data-group>
                <div class="at2-gh"><i class="bi {{ $gi }}"></i> {{ $gl }} <b>{{ $byGroup[$gk]->count() }}</b></div>
                <div class="at2-people">
                    @foreach($byGroup[$gk] as $row)
                        @php $e = $row['employee']; $split = $row['first_half'] !== $row['second_half']; @endphp
                        <a href="{{ route('admin.attendance.show', $e) }}" class="at2-p" data-name="{{ mb_strtolower($e->name) }}">
                            <span class="at2-av">{{ $initials($e->name) }}</span>
                            <div><b>{{ $e->name }}</b><small>{{ $split ? 'AM '.$row['first_half'].' · PM '.$row['second_half'] : $label($row['status']) }}</small></div>
                            @if($row['has_pending_regularization'])<em class="at2-fix" title="Correction pending">Fix pending</em>@endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
        <p class="at2-empty" data-none hidden>No one matches.</p>
    </section>

    {{-- Month: one bar per person --}}
    <section class="at2-card">
        <div class="at2-ch"><h2>Month</h2>
            <nav class="at2-nav" aria-label="Month">
                <a href="{{ route('admin.attendance.index', ['month' => $prevMonth]) }}" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
                <b>{{ $month->format('F Y') }}</b>
                <a href="{{ route('admin.attendance.index', ['month' => $nextMonth]) }}" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
            </nav>
        </div>
        <div class="at2-mleg">
            @foreach([['Present', 'ok'], ['Half day', 'half'], ['Leave', 'leave'], ['Absent', 'bad'], ['Not marked', 'miss']] as [$l, $t])<span class="--{{ $t }}"><i></i>{{ $l }}</span>@endforeach
            <span style="margin-left:auto">{{ $isThisMonth ? 'So far this month · ' : '' }}most gaps first</span>
        </div>
        <div class="at2-mh"><span>Employee</span><span>Days</span><span class="r">Corrections</span><span class="r">Payable</span></div>
        @forelse($monthRows as $row)
            @php
                $s = $row['summary']; $e = $row['employee'];
                $parts = [['present', 'ok'], ['half_day', 'half'], ['leave', 'leave'], ['absent', 'bad'], ['not_marked', 'miss']];
                $tot = max(1, collect($parts)->sum(fn ($p) => $s[$p[0]] ?? 0));
            @endphp
            <a href="{{ route('admin.attendance.show', ['employee' => $e, 'month' => $month->format('Y-m')]) }}" class="at2-mr">
                <span class="at2-mn"><span class="at2-av">{{ $initials($e->name) }}</span><b>{{ $e->name }}</b></span>
                <span class="at2-bw">
                    <span class="at2-sb">@foreach($parts as [$pk, $pt]) @if(($s[$pk] ?? 0) > 0)<i class="--{{ $pt }}" style="flex:{{ $s[$pk] }}"></i>@endif @endforeach</span>
                    <span class="at2-sbt"><span><em>{{ $s['present'] }}</em> present</span>@if($s['leave'])<span><em>{{ $s['leave'] }}</em> leave</span>@endif @if($s['absent'])<span><em>{{ $s['absent'] }}</em> absent</span>@endif @if($s['not_marked'])<span style="color:var(--ef-danger)"><em>{{ $s['not_marked'] }}</em> not marked</span>@endif</span>
                </span>
                <span class="r at2-rc">{{ $row['regularizations'] ?: '—' }}</span>
                <span class="r at2-pw"><span class="at2-pay">{{ number_format($s['payable_days'], 1) }}</span></span>
            </a>
        @empty
            <p class="at2-empty">No attendance data for this month.</p>
        @endforelse
    </section>
</div>

@push('scripts')
<script>
(() => { const f = document.querySelector('[data-find]'); if (!f) return;
  f.addEventListener('input', () => { const q = f.value.trim().toLowerCase(); let any = 0;
    document.querySelectorAll('[data-group]').forEach(g => { let n = 0; g.querySelectorAll('[data-name]').forEach(p => { const v = !q || p.dataset.name.includes(q); p.hidden = !v; if (v) n++; }); g.hidden = !n; any += n; });
    document.querySelector('[data-none]').hidden = !!any; }); })();
</script>
@endpush
</x-admin-layout>
