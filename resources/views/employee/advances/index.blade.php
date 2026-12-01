<x-admin-layout title="My Advances">
@php
    try {
        $elig = app(\App\Services\AdvanceEligibilityService::class)->evaluate(auth()->user(), app(\App\Services\EmployeeAttendanceService::class)->today());
    } catch (\Throwable $e) { $elig = null; }
    $canTake = (float) ($elig['eligible_advance_amount'] ?? 0);
    $owing = $advances->filter(fn ($a) => $a->isPaid() && (float) $a->outstanding_amount > 0);
    $owed = (float) $owing->sum('outstanding_amount');
    $pending = $advances->filter(fn ($a) => $a->isPending());
    $m = fn ($v) => '₹'.number_format((float) $v, 0);
    $chip = function ($a) {
        if ($a->isPending()) return ['Waiting', 'wait'];
        if ($a->isRejected()) return ['Rejected', 'bad'];
        if ($a->isCancelled()) return ['Cancelled', 'off'];
        if ($a->isFullyRecovered()) return ['Fully repaid', 'ok'];
        if ($a->isPaid()) return ['Repaying', 'gold'];
        return ['Approved · not paid yet', 'ok'];
    };
@endphp
@push('styles')
<style>
.av{width:100%;display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
.av-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
.av-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.av-big{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}.av-big strong{font-size:2.6rem;font-weight:850;line-height:1}.av-big span{color:rgba(255,255,255,.75)}
.av-why{font-size:.8rem;color:rgba(255,255,255,.65)}
.av-k{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.av-kt{padding:11px 13px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12)}
.av-kt small{color:rgba(255,255,255,.6)}.av-kt strong{display:block;font-size:1.4rem;font-weight:850}.av-kt span{font-size:.74rem;color:rgba(255,255,255,.65)}
.av-kt.--owe{border-color:color-mix(in srgb,var(--ef-danger) 55%,transparent);background:color-mix(in srgb,var(--ef-danger) 18%,transparent)}
.av-go{display:flex;align-items:center;justify-content:center;gap:8px;min-height:52px;border-radius:14px;background:var(--ef-gold);color:var(--ef-ink);font-weight:850;font-size:1rem;text-decoration:none}
.av-go.--off{background:rgba(255,255,255,.1);color:rgba(255,255,255,.7)}
.av-h{margin:6px 0 -4px;font-size:.72rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)}
.av-col{display:flex;flex-direction:column;gap:14px;min-width:0}
.av-rep{border:1px solid var(--ef-border);border-left:4px solid var(--ef-gold);border-radius:16px;background:var(--ef-surface);box-shadow:var(--ef-shadow);padding:14px 16px;text-decoration:none;color:var(--ef-ink);display:flex;flex-direction:column;gap:8px}
.av-rep-t{display:flex;justify-content:space-between;gap:10px;align-items:baseline}.av-rep-t b{font-size:1.05rem}
.av-rep-t strong{color:var(--ef-danger);font-size:1.15rem;font-weight:850}
.av-bar{height:10px;border-radius:5px;background:color-mix(in srgb,var(--ef-danger) 18%,transparent);overflow:hidden}.av-bar i{display:block;height:100%;background:var(--ef-emerald)}
.av-rep small{font-size:.78rem;color:var(--ef-muted)}
.av-list{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);overflow:hidden}
.av-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 12px;align-items:center;padding:12px 16px;border-top:1px solid var(--ef-border);text-decoration:none;color:var(--ef-ink)}
.av-row:first-child{border-top:0}.av-row:hover{background:var(--ef-bg-subtle)}
.av-row b{font-size:1rem;font-variant-numeric:tabular-nums}.av-row small{display:block;font-size:.76rem;color:var(--ef-muted)}
.av-st{font-size:.72rem;font-weight:800;padding:3px 10px;border-radius:999px;white-space:nowrap}
.av-st.--wait{background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.av-st.--gold{background:var(--ef-gold);color:var(--ef-ink)}
.av-st.--ok{background:color-mix(in srgb,var(--ef-emerald) 13%,transparent);color:var(--ef-emerald)}
.av-st.--bad{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.av-st.--off{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.av-empty{padding:28px 16px;text-align:center;border:1px dashed var(--ef-border);border-radius:16px;color:var(--ef-muted)}
@media (min-width:1100px){
 .av{grid-template-columns:minmax(0,1.5fr) minmax(320px,1fr);align-items:start}
 .av-hero{grid-column:1/-1;grid-template-columns:minmax(0,1.2fr) minmax(0,1.2fr) auto;align-items:center;gap:20px}
 .av-go{padding:0 28px}
}
@media (max-width:639.98px){.av-hero{padding:16px}.av-big strong{font-size:2.1rem}}
</style>
@endpush

<div class="av">
    <section class="av-hero">
        <div><small>My Advances</small>
            <div class="av-big"><span style="font-size:1.3rem;font-weight:850;color:#fff">Need a small help before payday?</span></div>
            <div class="av-why">@if(! empty($elig['unavailable_reason'])){{ $elig['unavailable_reason'] }}@elseif($elig)Ask for part of salary you have already earned. It is cut from this month's salary.@endif</div></div>
        <div class="av-k">
            <div class="av-kt {{ $owed > 0 ? '--owe' : '' }}"><small>You owe</small><strong>{{ $m($owed) }}</strong><span>{{ $owed > 0 ? 'cut from salary' : 'nothing to repay' }}</span></div>
            <div class="av-kt"><small>Waiting</small><strong>{{ $pending->count() }}</strong><span>{{ $pending->count() ? $m($pending->sum('requested_amount')).' asked' : 'no requests pending' }}</span></div>
        </div>
        <a href="{{ route('employee.advances.create') }}" class="av-go {{ $canTake > 0 ? '' : '--off' }}"><i class="bi bi-plus-lg"></i> Request Advance</a>
    </section>

    <div class="av-col">
        <p class="av-h">All requests</p>
        @if($advances->isEmpty())
            <div class="av-empty"><i class="bi bi-cash-coin" style="font-size:1.5rem;display:block;margin-bottom:6px;color:var(--ef-gold)"></i>No advance requests yet.</div>
        @else
            <div class="av-list">
                @foreach($advances as $a)
                    @php [$cl, $ct] = $chip($a); @endphp
                    <a href="{{ route('employee.advances.show', $a) }}" class="av-row">
                        <span><b>₹{{ number_format((float) $a->requested_amount, 2) }}</b>
                            <small>Asked {{ $a->created_at->format('d M Y') }}@if($a->approved_amount && (float) $a->approved_amount != (float) $a->requested_amount) · approved ₹{{ number_format((float) $a->approved_amount, 0) }}@endif @if($a->paid_at) · paid {{ $a->paid_at->format('d M') }}@endif</small></span>
                        <span class="av-st --{{ $ct }}">{{ $cl }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <aside class="av-col">
        <p class="av-h">Being repaid</p>
        @forelse($owing as $a)
            @php $orig = max((float) ($a->original_amount ?: $a->approved_amount ?: $a->requested_amount), 0.01); $back = $orig - (float) $a->outstanding_amount; @endphp
            <a href="{{ route('employee.advances.show', $a) }}" class="av-rep">
                <div class="av-rep-t"><b>₹{{ number_format($orig, 0) }} advance</b><strong>{{ $m($a->outstanding_amount) }} left</strong></div>
                <div class="av-bar"><i style="width:{{ min(100, round($back / $orig * 100)) }}%"></i></div>
                <small>{{ $m($back) }} repaid · taken {{ $a->paid_at?->format('d M Y') }}</small>
            </a>
        @empty
            <div class="av-empty"><i class="bi bi-check2-circle" style="font-size:1.4rem;display:block;margin-bottom:4px;color:var(--ef-emerald)"></i>Nothing to repay.</div>
        @endforelse
    </aside>
</div>
</x-admin-layout>
