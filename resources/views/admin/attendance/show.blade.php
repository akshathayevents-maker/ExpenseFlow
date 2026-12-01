<x-admin-layout title="Attendance · {{ $employee->name }}">
@php
    $days = collect($history)->sortBy(fn ($d) => $d['date']->toDateString())->values();
    $byDate = $days->keyBy(fn ($d) => $d['date']->toDateString());
    $todayStr = today()->toDateString();
    $calStart = $month->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $calEnd = $month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
    $tone = ['present' => 'ok', 'half_day' => 'half', 'leave' => 'leave', 'half_day_leave' => 'leave', 'half_day_lop' => 'half', 'leave_pending' => 'half', 'absent' => 'bad', 'weekly_off' => 'off', 'holiday' => 'off', 'not_marked' => 'miss'];
    $label = fn ($s) => ucwords(str_replace('_', ' ', $s));
    $workDays = $summary['present'] + $summary['half_day'] + $summary['absent'] + $summary['not_marked'] + $summary['leave'];
    $rate = $workDays > 0 ? round(($summary['present'] + $summary['half_day'] / 2) / $workDays * 100) : null;
    $attention = $days->filter(fn ($d) => in_array($d['status'], ['not_marked', 'absent'], true))->sortByDesc(fn ($d) => $d['date']->toDateString());
    $leaves = $days->filter(fn ($d) => ! empty($d['leave_type_name']) || in_array($d['status'], ['leave', 'half_day_leave'], true));
    $pendingFix = \App\Models\EmployeeAttendanceRegularization::where('user_id', $employee->id)->where('request_status', 'pending')->count();
    $initials = collect(explode(' ', $employee->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    $kpis = [['Present', $summary['present'], 'ok'], ['Half day', $summary['half_day'], 'half'], ['Leave', $summary['leave'], 'leave'], ['Absent', $summary['absent'], 'bad'], ['Not marked', $summary['not_marked'], 'miss']];
@endphp
@push('styles')
<style>
.aa{display:flex;flex-direction:column;gap:14px}
.aa-back{color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:800;font-size:.84rem;text-decoration:none}
.aa-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:flex;flex-direction:column;gap:16px}
.aa-top{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.aa-av{width:54px;height:54px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-weight:850;font-size:1.2rem;background:var(--ef-gold);color:var(--ef-ink)}
.aa-who{flex:1 1 200px;min-width:0}.aa-who small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.aa-who h1{margin:0;font-size:1.5rem;font-weight:850;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.aa-who p{margin:0;font-size:.8rem;color:rgba(255,255,255,.65)}
.aa-nav{display:flex;align-items:center;gap:6px}
.aa-nav a{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18);color:#fff;text-decoration:none}
.aa-nav b{min-width:120px;text-align:center;font-weight:850}
.aa-kpis{display:grid;grid-template-columns:1.4fr repeat(5,minmax(0,1fr));gap:8px}
.aa-k{padding:10px 12px;border-radius:13px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1)}
.aa-k small{display:flex;align-items:center;gap:6px;font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:rgba(255,255,255,.6)}
.aa-k small i{width:8px;height:8px;border-radius:3px;background:var(--c)}
.aa-k strong{display:block;font-size:1.4rem;font-weight:850;font-variant-numeric:tabular-nums}
.aa-k.--pay{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.aa-k.--pay small{color:color-mix(in srgb,var(--ef-ink) 65%,transparent)}
.aa-k.--pay span{font-size:.74rem;font-weight:700}
.aa-k.--zero{opacity:.45}
.--ok{--c:var(--ef-emerald)}.--half{--c:var(--ef-gold)}.--leave{--c:var(--ef-bluegray)}.--bad{--c:var(--ef-danger)}.--miss{--c:var(--ef-faint)}.--off{--c:var(--ef-muted)}
.aa-fix{display:flex;align-items:center;gap:10px;padding:11px 16px;border-radius:14px;background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));border:1px solid color-mix(in srgb,var(--ef-gold) 40%,var(--ef-border));color:var(--ef-ink);text-decoration:none;font-size:.88rem}
.aa-fix span{flex:1}.aa-fix .bi:first-child{color:color-mix(in srgb,var(--ef-gold) 75%,#000);font-size:1.1rem}
.aa-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:14px;align-items:start}
.aa-card{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.aa-ch{display:flex;align-items:center;gap:8px;padding:14px 16px 10px;font-weight:850}
.aa-ch small{margin-left:auto;font-weight:650;font-size:.76rem;color:var(--ef-muted)}
.aa-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;padding:0 14px 14px}
.aa-wd{text-align:center;font-size:.66rem;font-weight:800;color:var(--ef-muted)}
.aa-d{min-height:62px;border-radius:12px;padding:6px 7px;display:flex;flex-direction:column;justify-content:space-between;background:var(--ef-bg-subtle);font-size:.8rem}
.aa-d b{font-weight:800}.aa-d em{font-style:normal;font-size:.62rem;font-weight:800;line-height:1.15;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.aa-d.--out{background:none}
.aa-d.--fut{background:none;border:1px dashed var(--ef-border);color:var(--ef-faint)}
.aa-d.--ok{background:var(--ef-emerald);color:#fff}
.aa-d.--half{background:linear-gradient(135deg,var(--ef-gold) 50%,color-mix(in srgb,var(--ef-gold) 22%,var(--ef-surface)) 50%);color:var(--ef-ink)}
.aa-d.--leave{background:color-mix(in srgb,var(--ef-bluegray) 24%,var(--ef-surface))}
.aa-d.--bad{background:var(--ef-danger);color:#fff}
.aa-d.--off{background:repeating-linear-gradient(45deg,color-mix(in srgb,var(--ef-muted) 14%,transparent) 0 4px,transparent 4px 9px);color:var(--ef-muted)}
.aa-d.--miss{background:var(--ef-surface);border:1.5px dashed color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));color:var(--ef-danger)}
.aa-d.--today{outline:2.5px solid var(--ef-ink);outline-offset:2px}
.aa-list{list-style:none;margin:0;padding:0 12px 12px}
.aa-list li{display:flex;align-items:center;gap:10px;padding:9px 6px;border-top:1px solid var(--ef-border);font-size:.86rem}
.aa-list li:first-child{border-top:0}
.aa-list .dt{width:44px;text-align:center;line-height:1.1}.aa-list .dt b{display:block;font-size:1.05rem}.aa-list .dt small{font-size:.66rem;color:var(--ef-muted);text-transform:uppercase;font-weight:800}
.aa-list span{flex:1;min-width:0}
.aa-pill{font-size:.7rem;font-weight:800;padding:3px 9px;border-radius:999px;background:color-mix(in srgb,var(--c) 14%,transparent);color:color-mix(in srgb,var(--c) 80%,#000)}
.aa-pill.--miss{--c:var(--ef-danger)}
.aa-none{padding:16px;text-align:center;color:var(--ef-emerald);font-weight:750;font-size:.86rem}
.aa-side{display:flex;flex-direction:column;gap:14px}
.aa-all>summary{display:flex;align-items:center;gap:8px;padding:14px 16px;cursor:pointer;list-style:none;font-weight:850}
.aa-all>summary::-webkit-details-marker{display:none}.aa-all>summary small{margin-left:auto;font-weight:650;color:var(--ef-muted)}
.aa-all[open]>summary .bi-chevron-down{transform:rotate(180deg)}
.aa-tbl{width:100%;border-collapse:collapse;font-size:.85rem}
.aa-tbl td{padding:8px 16px;border-top:1px solid var(--ef-border)}
.aa-tbl td:last-child{color:var(--ef-muted);text-align:right}
@media (max-width:1099.98px){.aa-grid{grid-template-columns:1fr}}
@media (max-width:767.98px){.aa-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.aa-k.--pay{grid-column:1/-1}.aa-hero{padding:16px}.aa-who h1{font-size:1.25rem}.aa-nav{width:100%;justify-content:space-between}.aa-d{min-height:44px;padding:4px;border-radius:9px;align-items:center;justify-content:center}.aa-d em{display:none}.aa-cal{gap:4px;padding:0 10px 12px}}
</style>
@endpush

<div class="aa">
    <a href="{{ route('admin.attendance.index') }}" class="aa-back"><i class="bi bi-arrow-left"></i> Back to Attendance</a>

    <section class="aa-hero">
        <div class="aa-top">
            <span class="aa-av">{{ $initials }}</span>
            <div class="aa-who"><small>Attendance</small><h1>{{ $employee->name }}</h1><p>{{ ucfirst($employee->role) }} · {{ $employee->email }}</p></div>
            <nav class="aa-nav" aria-label="Month">
                <a href="{{ route('admin.attendance.show', ['employee' => $employee, 'month' => $prevMonth]) }}" aria-label="Previous month" title="Previous month"><i class="bi bi-chevron-left"></i></a>
                <b>{{ $month->format('F Y') }}</b>
                <a href="{{ route('admin.attendance.show', ['employee' => $employee, 'month' => $nextMonth]) }}" aria-label="Next month" title="Next month"><i class="bi bi-chevron-right"></i></a>
            </nav>
        </div>
        <div class="aa-kpis">
            <div class="aa-k --pay"><small>Payable days</small><strong>{{ number_format($summary['payable_days'], 1) }}</strong>@if($rate !== null)<span>{{ $rate }}% attendance on working days</span>@endif</div>
            @foreach($kpis as [$kl, $kv, $kt])
                <div class="aa-k --{{ $kt }} {{ $kv ? '' : '--zero' }}"><small><i></i>{{ $kl }}</small><strong>{{ $kv }}</strong></div>
            @endforeach
        </div>
    </section>

    @if($pendingFix)
        <a href="{{ route('admin.attendance-regularizations.index') }}" class="aa-fix"><i class="bi bi-pencil-square"></i><span><b>{{ $pendingFix }} {{ Str::plural('correction', $pendingFix) }}</b> waiting for your decision</span><i class="bi bi-chevron-right"></i></a>
    @endif

    <div class="aa-grid">
        <section class="aa-card">
            <div class="aa-ch"><i class="bi bi-calendar3"></i> {{ $month->format('F Y') }}<small>Today outlined</small></div>
            <div class="aa-cal">
                @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $wd)<span class="aa-wd">{{ $wd }}</span>@endforeach
                @for($d = $calStart->copy(); $d->lte($calEnd); $d->addDay())
                    @php $ds = $d->toDateString(); $day = $byDate->get($ds); @endphp
                    @if(! $d->isSameMonth($month))
                        <span class="aa-d --out"></span>
                    @else
                        <span class="aa-d {{ $day ? '--'.($tone[$day['status']] ?? 'miss') : ($ds > $todayStr ? '--fut' : '') }} {{ $ds === $todayStr ? '--today' : '' }}"
                              title="{{ $d->format('D d M') }}{{ $day ? ' · '.$label($day['status']) : '' }}{{ ! empty($day['leave_type_name']) ? ' · '.$day['leave_type_name'] : '' }}">
                            <b>{{ $d->day }}</b>@if($day)<em>{{ $day['leave_type_name'] ?? $label($day['status']) }}</em>@endif
                        </span>
                    @endif
                @endfor
            </div>
        </section>

        <div class="aa-side">
            <section class="aa-card">
                <div class="aa-ch"><i class="bi bi-exclamation-circle" style="color:var(--ef-danger)"></i> Needs a look<small>{{ $attention->count() }} {{ Str::plural('day', $attention->count()) }}</small></div>
                @if($attention->isEmpty())
                    <p class="aa-none"><i class="bi bi-check2-circle"></i> Every working day is accounted for.</p>
                @else
                    <ul class="aa-list">
                        @foreach($attention->take(8) as $d)
                            <li><span class="dt"><b>{{ $d['date']->format('d') }}</b><small>{{ $d['date']->format('D') }}</small></span><span>{{ $d['date']->format('d M Y') }}</span><em class="aa-pill --{{ $tone[$d['status']] }}" style="font-style:normal">{{ $label($d['status']) }}</em></li>
                        @endforeach
                    </ul>
                    @if($attention->count() > 8)<p class="aa-none" style="color:var(--ef-muted);padding-top:0">+{{ $attention->count() - 8 }} more — see all days below</p>@endif
                @endif
            </section>
            @if($leaves->isNotEmpty())
                <section class="aa-card">
                    <div class="aa-ch"><i class="bi bi-airplane" style="color:var(--ef-bluegray)"></i> Leave this month<small>{{ $leaves->count() }}</small></div>
                    <ul class="aa-list">
                        @foreach($leaves as $d)
                            <li><span class="dt"><b>{{ $d['date']->format('d') }}</b><small>{{ $d['date']->format('D') }}</small></span><span>{{ $d['leave_type_name'] ?? 'Leave' }}</span><em class="aa-pill --leave" style="font-style:normal">{{ $label($d['status']) }}</em></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>

    <details class="aa-card aa-all">
        <summary><i class="bi bi-list-ul"></i> All days<small>{{ $days->count() }} days</small><i class="bi bi-chevron-down"></i></summary>
        @if($days->isEmpty())
            <p class="aa-none" style="color:var(--ef-muted)">No attendance data for this month.</p>
        @else
            <table class="aa-tbl">
                @foreach($days->sortByDesc(fn ($d) => $d['date']->toDateString()) as $d)
                    <tr><td>{{ $d['date']->format('D, d M') }}</td><td><x-status-badge :status="$d['status']" /></td><td>{{ $d['leave_type_name'] ?? ($d['other_half_label'] ?? '') }}</td></tr>
                @endforeach
            </table>
        @endif
    </details>
</div>
</x-admin-layout>
