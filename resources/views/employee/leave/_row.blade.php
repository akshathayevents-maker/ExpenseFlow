@php
    $fmtR = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.') ?: '0';
    $c = ['pending' => ['Waiting', 'wait'], 'approved' => ['Approved', 'ok'], 'rejected' => ['Rejected', 'bad'], 'cancelled' => ['Cancelled', 'off']][$r->status] ?? [ucfirst($r->status), 'off'];
@endphp
<a href="{{ route('employee.leave.show', $r) }}" class="lv2-row {{ $up ? '--up' : '' }} {{ in_array($r->status, ['rejected', 'cancelled'], true) ? '--dim' : '' }}">
    <span class="lv2-date"><b>{{ $r->start_date->format('d') }}</b><small>{{ $r->start_date->format('M') }}</small></span>
    <span>
        <b class="t">{{ $r->leaveType->name ?? 'Leave' }}@if($r->is_half_day)<span class="lv2-tag">{{ $r->half_day_period === 'second_half' ? 'Afternoon' : 'Morning' }}</span>@endif @if($r->hasLop())<span class="lv2-tag --lop">{{ $fmtR($r->lop_days) }} unpaid</span>@endif</b>
        <small class="m">{{ $r->start_date->format('D d M Y') }}@unless($r->start_date->equalTo($r->end_date)) → {{ $r->end_date->format('D d M') }}@endunless · {{ $fmtR($r->days_requested) }} {{ (float) $r->days_requested == 1 ? 'day' : 'days' }}</small>
    </span>
    <span class="lv2-st --{{ $c[1] }}">{{ $c[0] }}</span>
</a>
