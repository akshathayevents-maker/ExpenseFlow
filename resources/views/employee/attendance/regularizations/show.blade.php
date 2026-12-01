<x-admin-layout title="Correction · {{ $regularization->attendance_date->format('d M') }}">
@include('inventory._confirm')
@php
    $r = $regularization;
    $st = $r->request_status;
    $revoked = $st === 'cancelled' && str_starts_with((string) $r->review_note, 'Revoked by');
    $state = [
        'pending'   => ['Waiting for your manager', 'bi-hourglass-split', 'wait'],
        'approved'  => ['Approved — your attendance is corrected', 'bi-check-circle-fill', 'ok'],
        'rejected'  => ['Not approved', 'bi-x-circle-fill', 'bad'],
        'cancelled' => [$revoked ? 'Taken back by your manager' : 'You withdrew this request', 'bi-arrow-counterclockwise', 'off'],
    ][$st] ?? [ucfirst($st), 'bi-info-circle', 'off'];
    $ask = [
        'present'  => ['bi-check-circle-fill', 'Worked full day', 'ok'],
        'half_day' => ['bi-circle-half', 'Worked half day', 'half'],
        'absent'   => ['bi-x-circle-fill', 'Did not work', 'bad'],
    ][$r->requested_status] ?? ['bi-question-circle', ucfirst(str_replace('_', ' ', $r->requested_status)), 'off'];
    $half = $r->half_day_period ? ($r->half_day_period === 'first_half' ? 'Morning' : 'Afternoon') : null;
    $canCancel = auth()->user()->can('cancel', $r);
    $reviewed = $r->reviewed_at;
    $steps = [
        ['Sent', $r->created_at, 'done'],
        [$st === 'pending' ? 'Manager review' : ($st === 'rejected' ? 'Not approved' : ($st === 'cancelled' && ! $reviewed ? 'Withdrawn' : 'Approved')), $reviewed ?? ($st === 'cancelled' ? $r->updated_at : null), $st === 'pending' ? 'now' : ($st === 'rejected' ? 'bad' : 'done')],
    ];
    if ($st === 'cancelled' && $reviewed) {
        $steps[] = [$revoked ? 'Revoked' : 'Undone by you', $r->updated_at, 'bad'];
    }
@endphp
@push('styles')
<style>
.rg{max-width:640px;margin:0 auto;display:flex;flex-direction:column;gap:14px}
.rg-back{color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:800;font-size:.84rem;text-decoration:none}
.rg-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)))}
.rg-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.rg-hero h1{margin:2px 0 14px;font-size:1.5rem;font-weight:850;color:#fff}
.rg-st{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14)}
.rg-st i{width:42px;height:42px;flex:0 0 42px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.3rem;background:var(--c);color:#fff}
.rg-st b{font-size:1.02rem}
.rg-st.--ok{--c:var(--ef-emerald)}.rg-st.--bad{--c:var(--ef-danger)}.rg-st.--wait{--c:var(--ef-gold)}.rg-st.--off{--c:var(--ef-muted)}
.rg-st.--wait i{color:var(--ef-ink)}
.rg-card{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);padding:16px}
.rg-h{margin:0 0 10px;font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)}
.rg-ask{display:flex;align-items:center;gap:14px}
.rg-ask>i{width:52px;height:52px;flex:0 0 52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:var(--c);background:color-mix(in srgb,var(--c) 12%,transparent)}
.rg-ask.--ok{--c:var(--ef-emerald)}.rg-ask.--half{--c:var(--ef-gold)}.rg-ask.--bad{--c:var(--ef-danger)}.rg-ask.--off{--c:var(--ef-muted)}
.rg-ask b{display:block;font-size:1.1rem;font-weight:850}.rg-ask span{font-size:.84rem;color:var(--ef-muted)}
.rg-why{margin:12px 0 0;padding:10px 12px;border-radius:12px;background:var(--ef-bg-subtle);font-size:.9rem;white-space:pre-wrap;word-break:break-word}
.rg-why.--none{color:var(--ef-muted);font-style:italic}
.rg-tl{list-style:none;margin:0;padding:0}
.rg-tl li{position:relative;display:flex;gap:12px;padding-bottom:14px}
.rg-tl li:last-child{padding-bottom:0}
.rg-tl li:not(:last-child)::after{content:"";position:absolute;left:11px;top:26px;bottom:2px;width:2px;background:var(--ef-border)}
.rg-dot{width:24px;height:24px;flex:0 0 24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#fff;background:var(--ef-emerald)}
.rg-tl .--now .rg-dot{background:var(--ef-gold);color:var(--ef-ink);box-shadow:0 0 0 5px color-mix(in srgb,var(--ef-gold) 25%,transparent)}
.rg-tl .--bad .rg-dot{background:var(--ef-danger)}
.rg-tl b{display:block;font-size:.92rem}.rg-tl small{font-size:.78rem;color:var(--ef-muted)}
.rg-note{margin-top:12px;padding:12px 14px;border-radius:12px;border-left:4px solid var(--c,var(--ef-gold));background:color-mix(in srgb,var(--c,var(--ef-gold)) 7%,var(--ef-surface));font-size:.9rem}
.rg-note b{display:block;font-size:.72rem;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted);margin-bottom:2px}
.rg-act{display:flex;flex-direction:column;gap:8px}
.rg-act p{margin:0;font-size:.82rem;color:var(--ef-muted)}
.rg-act button{width:100%;min-height:48px;border-radius:13px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));background:var(--ef-surface);color:var(--ef-danger);font-weight:850;font-size:.95rem;display:flex;align-items:center;justify-content:center;gap:8px}
.rg-again{display:flex;align-items:center;justify-content:center;gap:8px;min-height:48px;border-radius:13px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;text-decoration:none}
@media (max-width:479.98px){.rg-hero{padding:16px}.rg-hero h1{font-size:1.25rem}}
</style>
@endpush

<div class="rg">
    <a href="{{ route('employee.attendance.index') }}" class="rg-back"><i class="bi bi-arrow-left"></i> Attendance</a>

    <section class="rg-hero">
        <small>Attendance correction</small>
        <h1>{{ $r->attendance_date->format('l, d M Y') }}</h1>
        <div class="rg-st --{{ $state[2] }}"><i class="bi {{ $state[1] }}"></i><b>{{ $state[0] }}</b></div>
    </section>

    <section class="rg-card">
        <p class="rg-h">You asked for</p>
        <div class="rg-ask --{{ $ask[2] }}"><i class="bi {{ $ask[0] }}"></i>
            <div><b>{{ $ask[1] }}</b><span>{{ $half ? $half.' · ' : '' }}{{ $r->attendance_date->format('d M Y') }}</span></div>
        </div>
        <p class="rg-why {{ $r->reason ? '' : '--none' }}">{{ $r->reason ?: 'No reason given' }}</p>
    </section>

    <section class="rg-card">
        <p class="rg-h">Progress</p>
        <ol class="rg-tl">
            @foreach($steps as [$label, $at, $tone])
                <li class="--{{ $tone }}"><span class="rg-dot"><i class="bi {{ $tone === 'bad' ? 'bi-x-lg' : ($tone === 'now' ? 'bi-three-dots' : 'bi-check-lg') }}"></i></span>
                    <div><b>{{ $label }}</b><small>{{ $at ? $at->format('d M Y, h:i A') : 'Not yet' }}@if($tone !== 'now' && $loop->index === 1 && $r->reviewer) · {{ $r->reviewer->name }}@endif</small></div></li>
            @endforeach
        </ol>
        @if($r->review_note)
            <div class="rg-note" style="--c:{{ $st === 'approved' ? 'var(--ef-emerald)' : ($st === 'pending' ? 'var(--ef-gold)' : 'var(--ef-danger)') }}"><b>Manager's note</b>{{ $r->review_note }}</div>
        @endif
    </section>

    @if($canCancel)
        <section class="rg-card rg-act">
            <p>{{ $r->isApproved() ? 'Was this a mistake? Undoing puts the day back to what it was before.' : 'Changed your mind? You can withdraw it before your manager decides.' }}</p>
            <form method="POST" action="{{ route('employee.attendance-regularizations.cancel', $r) }}"
                  data-confirm-title="{{ $r->isApproved() ? 'Undo this correction?' : 'Withdraw this request?' }}"
                  data-confirm-what="{{ $r->attendance_date->format('d M Y') }} · {{ $ask[1] }}"
                  data-confirm-points='@json($r->isApproved() ? ["The day goes back to what it was before.", "Your payable days update right away."] : ["Your manager will no longer see it."])'
                  data-confirm-ok="{{ $r->isApproved() ? 'Yes, undo it' : 'Yes, withdraw' }}" data-confirm-tone="warn">
                @csrf @method('PATCH')
                <button type="submit"><i class="bi bi-arrow-counterclockwise"></i> {{ $r->isApproved() ? 'Undo correction' : 'Withdraw request' }}</button>
            </form>
        </section>
    @elseif(in_array($st, ['rejected', 'cancelled'], true))
        <a href="{{ route('employee.attendance.index', ['date' => $r->attendance_date->toDateString(), 'month' => $r->attendance_date->format('Y-m')]) }}#regularize-date-card" class="rg-again"><i class="bi bi-pencil-square"></i> Ask again for this day</a>
    @endif
</div>
</x-admin-layout>
