{{--
    Shared OT detail page — used by employee/manager/admin show views.
    Expects: $ot (EmployeeOvertime, with user/reviewer/creator loaded), $routePrefix ('employee'|'manager'|'admin').
    Approver views also get $salaryPerHour, $allowedMultipliers, $defaultMultiplier.
    Rule kept from before: an employee never sees compensation figures while the request is pending.
--}}
@php
    $isEmployeeView = $routePrefix === 'employee';
    $canApprove = auth()->user()->can('approve', $ot);
    $canReject  = auth()->user()->can('reject', $ot);
    $canCancel  = auth()->user()->can('cancel', $ot);
    $st = $ot->request_status;
    $hrs = rtrim(rtrim(number_format((float) $ot->hours, 2), '0'), '.');
    $hrsLabel = $hrs.' '.((float) $ot->hours == 1 ? 'hour' : 'hours');
    $age = (int) $ot->created_at->diffInDays(now());
    $byAdmin = $ot->origin === 'admin_recorded';
    $state = [
        'pending'   => ['Waiting for approval', 'bi-hourglass-split', 'wait'],
        'approved'  => [$ot->paid_at ? 'Approved · paid' : 'Approved · to be paid with salary', 'bi-check-circle-fill', 'ok'],
        'rejected'  => ['Rejected', 'bi-x-circle-fill', 'bad'],
        'cancelled' => ['Cancelled', 'bi-slash-circle', 'off'],
    ][$st] ?? [ucfirst($st), 'bi-info-circle', 'off'];
    // Context for the approver: was the person actually at work that day, and how much OT this month already.
    $dayAtt = $isEmployeeView ? null : \App\Models\EmployeeAttendance::where('user_id', $ot->user_id)->whereDate('attendance_date', $ot->ot_date->toDateString())->first();
    $monthOt = $isEmployeeView ? collect() : \App\Models\EmployeeOvertime::where('user_id', $ot->user_id)->where('id', '!=', $ot->id)
        ->whereIn('request_status', ['approved', 'pending'])
        ->whereBetween('ot_date', [$ot->ot_date->copy()->startOfMonth()->toDateString(), $ot->ot_date->copy()->endOfMonth()->toDateString()])->get();
    $showMoney = ! ($isEmployeeView && $st === 'pending');
@endphp
@push('styles')
<style>
.od{max-width:860px;margin:0 auto;display:flex;flex-direction:column;gap:14px}
.od-back{color:color-mix(in srgb,var(--ef-gold) 70%,#000);font-weight:800;font-size:.84rem;text-decoration:none}
.od-hero{border-radius:22px;padding:20px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));display:grid;grid-template-columns:auto minmax(0,1fr);gap:18px;align-items:center}
.od-hrs{width:96px;height:96px;border-radius:22px;background:var(--ef-gold);color:var(--ef-ink);display:flex;flex-direction:column;align-items:center;justify-content:center}
.od-hrs strong{font-size:2.1rem;font-weight:850;line-height:1}.od-hrs span{font-size:.7rem;font-weight:850;text-transform:uppercase}
.od-hero small{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--ef-gold-hi)}
.od-hero h1{margin:4px 0 6px;font-size:1.45rem;font-weight:850;color:#fff;line-height:1.25}
.od-hero h1 em{font-style:normal;color:var(--ef-gold-hi)}
.od-meta{display:flex;flex-wrap:wrap;gap:6px}
.od-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:.74rem;font-weight:800;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16)}
.od-pill.--wait{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.od-pill.--ok{background:var(--ef-emerald);border-color:var(--ef-emerald)}
.od-pill.--bad{background:var(--ef-danger);border-color:var(--ef-danger)}
.od-pill.--late{background:color-mix(in srgb,var(--ef-danger) 30%,transparent);border-color:color-mix(in srgb,var(--ef-danger) 55%,transparent)}
.od-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.od-c{border:1px solid var(--ef-border);border-radius:16px;background:var(--ef-surface);padding:12px 14px}
.od-c small{display:block;font-size:.66rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.od-c b{display:block;font-size:1rem;margin-top:3px}.od-c span{font-size:.78rem;color:var(--ef-muted)}
.od-c.--ok{border-color:color-mix(in srgb,var(--ef-emerald) 40%,var(--ef-border));background:color-mix(in srgb,var(--ef-emerald) 6%,var(--ef-surface))}.od-c.--ok b{color:var(--ef-emerald)}
.od-c.--bad{border-color:color-mix(in srgb,var(--ef-danger) 40%,var(--ef-border));background:color-mix(in srgb,var(--ef-danger) 6%,var(--ef-surface))}.od-c.--bad b{color:var(--ef-danger)}
.od-why{border:1px solid var(--ef-border);border-left:4px solid var(--ef-gold);border-radius:16px;background:var(--ef-surface);padding:14px 16px}
.od-why small{font-size:.66rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.od-why p{margin:4px 0 0;font-size:1rem;white-space:pre-wrap;word-break:break-word}.od-why p.--none{color:var(--ef-muted);font-style:italic;font-size:.9rem}
.od-panel{border:3px solid var(--ef-gold);border-radius:20px;background:var(--ef-surface);box-shadow:0 10px 28px color-mix(in srgb,var(--ef-gold) 16%,transparent);overflow:hidden}
.od-ph{display:flex;align-items:center;gap:10px;padding:12px 16px;background:color-mix(in srgb,var(--ef-gold) 12%,var(--ef-surface));font-weight:850}
.od-pb{padding:16px;display:flex;flex-direction:column;gap:14px}
.od-calc{display:flex;align-items:center;flex-wrap:wrap;gap:8px;font-size:.95rem}
.od-calc .n{padding:6px 10px;border-radius:10px;background:var(--ef-bg-subtle);font-weight:800;font-variant-numeric:tabular-nums}
.od-calc .n small{display:block;font-size:.6rem;font-weight:800;text-transform:uppercase;color:var(--ef-muted)}
.od-calc .op{color:var(--ef-muted);font-weight:800}
.od-calc .tot{padding:8px 14px;border-radius:12px;background:var(--ef-emerald);color:#fff;font-weight:850;font-size:1.2rem}
.od-calc .tot small{display:block;font-size:.6rem;font-weight:800;text-transform:uppercase;opacity:.8}
.od-mult{display:flex;gap:8px;flex-wrap:wrap}
.od-mult label{margin:0;cursor:pointer}.od-mult input{position:absolute;opacity:0;pointer-events:none}
.od-mult span{display:inline-block;min-width:64px;text-align:center;padding:10px 14px;border-radius:12px;border:2px solid var(--ef-border);font-weight:850}
.od-mult input:checked+span{border-color:var(--ef-ink);background:var(--ef-ink);color:var(--ef-gold-hi)}
.od-mult input:focus-visible+span{outline:2px solid var(--ef-gold);outline-offset:2px}
.od-lab{font-size:.72rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted);margin:0 0 6px}
.od-more summary{cursor:pointer;font-size:.82rem;font-weight:800;color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.od-more[open] summary{margin-bottom:8px}
.od-in{width:100%;min-height:44px;border:1px solid var(--ef-border);border-radius:11px;padding:8px 12px;font-size:16px;background:var(--ef-surface);color:var(--ef-ink)}
.od-btns{display:grid;grid-template-columns:2fr 1fr;gap:8px}
.od-ok{min-height:50px;border:0;border-radius:13px;background:var(--ef-emerald);color:#fff;font-weight:850;font-size:1rem;display:flex;align-items:center;justify-content:center;gap:8px}
.od-ok[disabled]{opacity:.5}
.od-rjb{min-height:50px;border-radius:13px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));background:var(--ef-surface);color:var(--ef-danger);font-weight:850;display:flex;align-items:center;justify-content:center;gap:8px}
.od-no>summary{list-style:none;cursor:pointer;min-height:50px;border-radius:13px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));color:var(--ef-danger);font-weight:850;display:flex;align-items:center;justify-content:center;gap:8px}
.od-no>summary::-webkit-details-marker{display:none}
.od-rj{border:1.5px solid color-mix(in srgb,var(--ef-danger) 40%,var(--ef-border));border-radius:16px;background:color-mix(in srgb,var(--ef-danger) 4%,var(--ef-surface));padding:14px 16px;display:flex;flex-direction:column;gap:8px}
.od-rj[hidden]{display:none}
.od-rj button{align-self:flex-end;min-height:44px;padding:0 18px;border:0;border-radius:11px;background:var(--ef-danger);color:#fff;font-weight:850}
.od-warn{padding:12px 14px;border-radius:12px;background:color-mix(in srgb,var(--ef-danger) 8%,var(--ef-surface));color:var(--ef-danger);font-weight:700;font-size:.88rem}
.od-res{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);padding:16px;display:flex;flex-direction:column;gap:10px}
.od-res .big{font-size:2rem;font-weight:850;color:var(--ef-emerald);font-variant-numeric:tabular-nums}
.od-res .tag{display:inline-block;font-size:.7rem;font-weight:800;padding:2px 8px;border-radius:999px;background:color-mix(in srgb,var(--ef-gold) 18%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000);margin-left:6px;vertical-align:middle}
.od-res p{margin:0;font-size:.86rem;color:var(--ef-muted)}
.od-cancel{width:100%;min-height:48px;border-radius:13px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));background:var(--ef-surface);color:var(--ef-danger);font-weight:850}
@media (max-width:639.98px){.od-hero{grid-template-columns:1fr;padding:16px;gap:12px}.od-hrs{width:auto;height:auto;flex-direction:row;gap:8px;padding:10px 14px;justify-content:flex-start}.od-hrs strong{font-size:1.6rem}.od-hero h1{font-size:1.2rem}.od-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.od-c{padding:9px 10px}.od-c b{font-size:.86rem}.od-c span{display:none}.od-c small{font-size:.58rem}.od-btns{grid-template-columns:1fr}}
</style>
@endpush

<div class="od">
    <a href="{{ route($routePrefix . '.overtime.index') }}" class="od-back"><i class="bi bi-arrow-left"></i> Overtime</a>

    <section class="od-hero">
        <div class="od-hrs"><strong>{{ $hrs }}</strong><span>{{ (float) $ot->hours == 1 ? 'hour' : 'hours' }}</span></div>
        <div>
            <small>Overtime #{{ $ot->id }}</small>
            <h1>@if($isEmployeeView)You worked <em>{{ $hrsLabel }}</em> extra on {{ $ot->ot_date->format('l, d M Y') }}@else<em>{{ $ot->user->name }}</em> {{ $byAdmin ? 'worked' : 'asks to be paid for' }} <em>{{ $hrsLabel }}</em> extra on {{ $ot->ot_date->format('l, d M Y') }}@endif</h1>
            <div class="od-meta">
                <span class="od-pill --{{ $state[2] }}"><i class="bi {{ $state[1] }}"></i> {{ $state[0] }}</span>
                <span class="od-pill">{{ $byAdmin ? 'Recorded by '.($ot->creator->name ?? 'admin') : 'Asked by employee' }}</span>
                @if($st === 'pending')<span class="od-pill {{ $age >= 3 ? '--late' : '' }}">{{ $age ? 'Waiting '.$age.' '.Str::plural('day', $age) : 'Sent today' }}</span>@endif
                <span class="od-pill" style="text-transform:capitalize">{{ $ot->category }}</span>
            </div>
        </div>
    </section>

    <section class="od-why"><small>Reason given</small>
        <p class="{{ $ot->reason ? '' : '--none' }}">{{ $ot->reason ?: 'No reason given' }}</p></section>

    @unless($isEmployeeView)
        @php $present = $dayAtt && in_array($dayAtt->status, ['present', 'half_day'], true); @endphp
        <div class="od-grid">
            <div class="od-c {{ $present ? '--ok' : '--bad' }}"><small>Attendance that day</small>
                <b>{{ $dayAtt ? ucwords(str_replace('_', ' ', $dayAtt->status)) : 'Not marked' }}</b>
                <span>{{ $present ? 'Was at work — OT makes sense' : 'Check before approving' }}</span></div>
            <div class="od-c"><small>Other OT in {{ $ot->ot_date->format('F') }}</small>
                <b>{{ rtrim(rtrim(number_format((float) $monthOt->sum('hours'), 2), '0'), '.') ?: '0' }} h</b>
                <span>{{ $monthOt->count() }} other {{ Str::plural('request', $monthOt->count()) }}</span></div>
            <div class="od-c"><small>Sent</small><b>{{ $ot->created_at->format('d M Y') }}</b><span>{{ $ot->created_at->format('h:i A') }}</span></div>
        </div>
    @endunless

    {{-- Decision panel (approvers, pending) --}}
    @if($canApprove)
        <section class="od-panel" id="approveOtModal">
            <div class="od-ph"><i class="bi bi-calculator"></i> Set the pay and approve</div>
            <form method="POST" action="{{ route($routePrefix . '.overtime.approve', $ot) }}" id="approveOtForm" class="od-pb">
                @csrf @method('PATCH')
                @if($salaryPerHour !== null)
                    <div>
                        <p class="od-lab">Rate (Multiplier) <span style="color:var(--ef-danger)">*</span></p>
                        <div class="od-mult" id="ot_multiplier_group">
                            @foreach($allowedMultipliers as $m)
                                <label><input type="radio" name="multiplier" value="{{ $m }}" data-multiplier-option {{ (float) $m === (float) $defaultMultiplier ? 'checked' : '' }}><span>{{ rtrim(rtrim(number_format((float) $m, 2), '0'), '.') }}×</span></label>
                            @endforeach
                        </div>
                        @error('multiplier') <div class="ef-field-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="od-calc">
                        <span class="n"><small>Salary / Hour</small><span id="ot_salary_per_hour" data-value="{{ $salaryPerHour }}">₹{{ number_format($salaryPerHour, 2) }}</span></span>
                        <span class="op">×</span><span class="n"><small>Hours</small>{{ $hrs }}</span>
                        <span class="op">×</span><span class="n"><small>Rate</small><span id="ot_mult_echo">—</span></span>
                        <span class="op">=</span><span class="n"><small>Calculated</small><span id="ot_calculated_amount">—</span></span>
                        <span class="tot"><small>Will be paid</small><span id="ot_final_amount">—</span></span>
                    </div>
                    <details class="od-more" @if(old('manual_amount')) open @endif><summary>Pay a different amount? (Manual Override Amount)</summary>
                        <input type="number" step="0.01" min="0.01" id="approve_manual_amount" name="manual_amount" class="od-in @error('manual_amount') --error @enderror" value="{{ old('manual_amount') }}" placeholder="Leave blank to use the calculated amount">
                        @error('manual_amount') <div class="ef-field-error">{{ $message }}</div> @enderror
                    </details>
                @else
                    <div class="od-warn"><i class="bi bi-exclamation-triangle-fill"></i> This employee has no active salary for the OT date — approve is unavailable until a salary is set.</div>
                @endif
                <details class="od-more"><summary>+ Add a note for {{ $ot->user->name }}</summary>
                    <textarea class="od-in" id="approve_review_note" name="review_note" rows="2" maxlength="1000"></textarea></details>
                <div class="od-btns">
                    <button type="submit" class="od-ok" {{ $salaryPerHour === null ? 'disabled' : '' }}><i class="bi bi-check-lg"></i> Approve <span id="ot_btn_amt"></span></button>
                    @if($canReject)<button type="button" class="od-rjb" onclick="var r=document.getElementById('rejectOtModal');r.hidden=false;r.scrollIntoView({behavior:'smooth',block:'center'});document.getElementById('reject_review_note').focus({preventScroll:true})"><i class="bi bi-x-lg"></i> Reject</button>@endif
                </div>
            </form>
        </section>
    @endif
    @if($canReject)
        <form method="POST" action="{{ route($routePrefix . '.overtime.reject', $ot) }}" class="od-rj" id="rejectOtModal" @unless($errors->has('review_note') || ! $canApprove) hidden @endunless>
            @csrf @method('PATCH')
            <label for="reject_review_note" style="font-weight:850">Why reject? <span style="color:var(--ef-danger)">*</span> <small style="font-weight:600;color:var(--ef-muted)">{{ $ot->user->name }} sees this</small></label>
            <textarea class="od-in" id="reject_review_note" name="review_note" rows="3" minlength="5" required placeholder="e.g. Not on the duty roster that day"></textarea>
            @error('review_note') <div class="ef-field-error">{{ $message }}</div> @enderror
            <button type="submit"><i class="bi bi-x-lg"></i> Reject overtime</button>
        </form>
    @endif

    {{-- Result (decided) — figures only when allowed --}}
    @if($st !== 'pending' && $showMoney && ($ot->approved_amount !== null || $ot->calculated_amount !== null))
        <section class="od-res">
            <div>
                @if($ot->approved_amount !== null)
                    <p class="od-lab" style="margin:0">Final Approved Amount</p>
                    <span class="big">₹{{ number_format((float) $ot->approved_amount, 2) }}</span>@if($ot->used_manual_override)<span class="tag">Manual Override</span>@endif
                @endif
            </div>
            <div class="od-calc">
                @if($ot->hourly_rate_snapshot !== null)<span class="n"><small>Hourly Rate</small>₹{{ number_format((float) $ot->hourly_rate_snapshot, 2) }}</span><span class="op">×</span>@endif
                <span class="n"><small>Hours</small>{{ $hrs }}</span>
                @if($ot->rate_multiplier !== null)<span class="op">×</span><span class="n"><small>Multiplier</small>{{ number_format((float) $ot->rate_multiplier, 2) }}x</span>@endif
                @if($ot->calculated_amount !== null)<span class="op">=</span><span class="n"><small>Calculated Amount</small>₹{{ number_format((float) $ot->calculated_amount, 2) }}</span>@endif
            </div>
        </section>
    @endif

    @if($ot->reviewed_by || $ot->review_note)
        <section class="od-res">
            <p class="od-lab" style="margin:0">{{ $st === 'rejected' ? 'Rejected' : 'Reviewed' }} by {{ $ot->reviewer->name ?? '—' }} · {{ $ot->reviewed_at?->format('d M Y, h:i A') ?? '—' }}</p>
            @if($ot->review_note)<p style="color:var(--ef-ink);font-size:.95rem;white-space:pre-wrap">“{{ $ot->review_note }}”</p>@endif
        </section>
    @endif

    @if($canCancel)
        <form method="POST" action="{{ route('employee.overtime.cancel', $ot) }}" onsubmit="return confirm('Cancel this overtime request?')">
            @csrf @method('PATCH')
            <button type="submit" class="od-cancel"><i class="bi bi-x-circle"></i> Cancel Request</button>
        </form>
    @endif
</div>

@if($canApprove && $salaryPerHour !== null)
<script>
(function () {
    var hours = {{ (float) $ot->hours }}, salaryPerHour = {{ (float) $salaryPerHour }};
    var form = document.getElementById('approveOtForm'); if (!form) return;
    var calc = document.getElementById('ot_calculated_amount'), fin = document.getElementById('ot_final_amount'), echo = document.getElementById('ot_mult_echo'), btn = document.getElementById('ot_btn_amt');
    var manual = document.getElementById('approve_manual_amount');
    var money = function (n) { return '₹' + n.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
    function recalc() {
        var c = form.querySelector('[data-multiplier-option]:checked'), m = c ? parseFloat(c.value) : 0, v = salaryPerHour * hours * m;
        echo.textContent = m ? m + '×' : '—'; calc.textContent = money(v);
        var mv = parseFloat(manual.value), f = (!isNaN(mv) && mv > 0) ? mv : v;
        fin.textContent = money(f); btn.textContent = '· ' + money(f);
    }
    form.addEventListener('change', recalc); manual.addEventListener('input', recalc); recalc();
})();
</script>
@endif
