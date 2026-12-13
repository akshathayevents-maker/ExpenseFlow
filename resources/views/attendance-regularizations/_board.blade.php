{{-- Attendance corrections board, shared by admin.* and manager.* (pass $prefix = 'admin' | 'manager'). --}}
@php
    $pending = $records->where('request_status', 'pending')->sortBy('created_at')->values();
    $decided = $records->where('request_status', '!=', 'pending')->sortByDesc(fn ($r) => $r->reviewed_at ?? $r->updated_at)->values();
    // What each pending day is RIGHT NOW (one query) — so the reviewer sees "now → asked".
    $nowRows = $pending->isEmpty() ? collect() : \App\Models\EmployeeAttendance::whereIn('user_id', $pending->pluck('user_id')->unique())
        ->whereIn('attendance_date', $pending->map(fn ($r) => $r->attendance_date->toDateString())->unique())
        ->get()->keyBy(fn ($a) => $a->user_id.'|'.$a->attendance_date->toDateString());
    $ask = [
        'present'  => ['bi-check-circle-fill', 'Full day present', 'ok'],
        'half_day' => ['bi-circle-half', 'Half day', 'half'],
        'absent'   => ['bi-x-circle-fill', 'Did not work', 'bad'],
    ];
    $initials = fn ($n) => collect(explode(' ', trim($n)))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $oldest = $pending->first();
    $oldDays = $oldest ? (int) $oldest->created_at->diffInDays(now()) : 0;
    $tab = request('tab') === 'decided' ? 'decided' : 'waiting';
    $by = $records->countBy('request_status');
    $st = $tab === 'decided' && in_array(request('status'), ['approved', 'rejected', 'cancelled'], true) ? request('status') : '';
    if ($st !== '') { $decided = $decided->where('request_status', $st)->values(); }
    $url = fn ($q) => request()->url().($q ? '?'.http_build_query($q) : '');
    $tiles = [
        ['Waiting', 'bi-hourglass-split', '--gold', $pending->count(), $pending->isNotEmpty() ? 'need your decision' : 'all caught up', [], $tab === 'waiting'],
        ['Approved', 'bi-check-circle', '--ok', (int) ($by['approved'] ?? 0), 'day was corrected', ['tab' => 'decided', 'status' => 'approved'], $st === 'approved'],
        ['Rejected', 'bi-x-circle', '--bad', (int) ($by['rejected'] ?? 0), 'day stayed as it was', ['tab' => 'decided', 'status' => 'rejected'], $st === 'rejected'],
        ['Withdrawn / revoked', 'bi-arrow-counterclockwise', '--grey', (int) ($by['cancelled'] ?? 0), 'taken back', ['tab' => 'decided', 'status' => 'cancelled'], $st === 'cancelled'],
    ];
@endphp
@include('partials._accent-styles')
@push('styles')
<style>
.rb{display:flex;flex-direction:column;gap:14px;max-width:none;container:rb / inline-size}
.rb-card{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);box-shadow:var(--ef-shadow);padding:16px;display:flex;flex-direction:column;gap:12px}
.rb-who{display:flex;align-items:center;gap:12px}
.rb-av{width:42px;height:42px;flex:0 0 42px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-weight:850;background:var(--ef-ink);color:var(--ef-gold-hi)}
.rb-who>div{flex:1;min-width:0}.rb-who b{display:block;font-size:1rem}.rb-who small{font-size:.78rem;color:var(--ef-muted)}
.rb-age{font-size:.74rem;font-weight:800;padding:3px 9px;border-radius:999px;background:var(--ef-bg-subtle);color:var(--ef-muted);white-space:nowrap}
.rb-age.--late{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.rb-change{display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);gap:10px;align-items:center}
.rb-box{padding:10px 12px;border-radius:13px;border:1px solid var(--ef-border);background:var(--ef-bg-subtle)}
.rb-box small{display:block;font-size:.64rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--ef-muted)}
.rb-box b{font-size:.95rem}
.rb-box.--to{border:2px solid var(--c);background:color-mix(in srgb,var(--c) 8%,var(--ef-surface))}.rb-box.--to b{color:color-mix(in srgb,var(--c) 85%,#000)}
.rb-box.--to .bi{color:var(--c)}
.--ok{--c:var(--ef-emerald)}.--half{--c:var(--ef-gold)}.--bad{--c:var(--ef-danger)}
.rb-arrow{font-size:1.2rem;color:var(--ef-muted)}
.rb-why{margin:0;padding:10px 12px;border-left:3px solid var(--ef-gold);background:color-mix(in srgb,var(--ef-gold) 6%,var(--ef-surface));border-radius:0 10px 10px 0;font-size:.9rem;white-space:pre-wrap;word-break:break-word}
.rb-why.--none{color:var(--ef-muted);font-style:italic;border-left-color:var(--ef-border);background:var(--ef-bg-subtle)}
.rb-act{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.rb-act form{margin:0}
.rb-ok{width:100%;min-height:48px;border:0;border-radius:13px;background:var(--ef-emerald);color:#fff;font-weight:850;font-size:.95rem;display:flex;align-items:center;justify-content:center;gap:8px}
.rb-no>summary{list-style:none;cursor:pointer;min-height:48px;border-radius:13px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 45%,var(--ef-border));color:var(--ef-danger);font-weight:850;font-size:.95rem;display:flex;align-items:center;justify-content:center;gap:8px}
.rb-no>summary::-webkit-details-marker{display:none}
.rb-no[open]{grid-column:1/-1}
.rb-no[open]>summary{display:none}
.rb-form{display:flex;flex-direction:column;gap:8px;padding:12px;border-radius:13px;border:1.5px solid color-mix(in srgb,var(--ef-danger) 40%,var(--ef-border));background:color-mix(in srgb,var(--ef-danger) 4%,var(--ef-surface))}
.rb-form textarea,.rb-note textarea{border:1px solid var(--ef-border);border-radius:11px;padding:9px 11px;font-size:16px;background:var(--ef-surface);color:var(--ef-ink)}
.rb-form div{display:flex;gap:8px;justify-content:flex-end}
.rb-form button{min-height:42px;padding:0 16px;border-radius:11px;font-weight:800;border:1px solid var(--ef-border);background:var(--ef-surface)}
.rb-form button.--go{background:var(--ef-danger);border-color:var(--ef-danger);color:#fff}
.rb-note{font-size:.78rem;color:var(--ef-muted)}.rb-note summary{cursor:pointer;font-weight:750}
.rb-note textarea{width:100%;margin-top:6px}
.rb-empty{padding:34px 16px;text-align:center;border:1px dashed var(--ef-border);border-radius:18px;color:var(--ef-muted)}
.rb-empty .bi{display:block;font-size:2rem;color:var(--ef-emerald);margin-bottom:6px}
.rb-list{border:1px solid var(--ef-border);border-radius:18px;background:var(--ef-surface);overflow:hidden}
.rb-row{display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:12px;align-items:center;padding:12px 16px;border-top:1px solid var(--ef-border)}
.rb-row:first-child{border-top:0}
.rb-row .rb-av{width:36px;height:36px;flex-basis:36px;font-size:.78rem}
.rb-row b{font-size:.9rem}.rb-row small{display:block;font-size:.76rem;color:var(--ef-muted);word-break:break-word}
.rb-chip{font-size:.72rem;font-weight:800;padding:3px 10px;border-radius:999px;white-space:nowrap}
.rb-chip.--approved{background:color-mix(in srgb,var(--ef-emerald) 13%,transparent);color:var(--ef-emerald)}
.rb-chip.--rejected{background:color-mix(in srgb,var(--ef-danger) 12%,transparent);color:var(--ef-danger)}
.rb-chip.--cancelled{background:var(--ef-bg-subtle);color:var(--ef-muted)}
.rb-rev{grid-column:2/-1}.rb-rev summary{cursor:pointer;font-size:.78rem;font-weight:800;color:var(--ef-danger);list-style:none}
.rb-rev summary::-webkit-details-marker{display:none}.rb-rev .rb-form{margin-top:8px}
@media (max-width:639.98px){.rb-change{grid-template-columns:1fr}.rb-arrow{transform:rotate(90deg);justify-self:center}.rb-row{grid-template-columns:36px minmax(0,1fr)}.rb-row .rb-chip{grid-column:2;justify-self:start}}

/* compact v2 */
.rb-card{padding:12px 14px;gap:10px;border-radius:16px}
.rb{gap:10px}
.rb-av{width:36px;height:36px;flex-basis:36px;border-radius:11px;font-size:.8rem}
.rb-who b{font-size:.95rem}.rb-who small{font-size:.74rem}
.rb-change{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:8px 12px;border-radius:12px;background:color-mix(in srgb,var(--c) 8%,var(--ef-surface));border:1px solid color-mix(in srgb,var(--c) 35%,var(--ef-border));grid-template-columns:none}
.rb-from{font-size:.82rem;font-weight:700;color:var(--ef-muted);text-decoration:line-through;text-decoration-color:color-mix(in srgb,var(--ef-muted) 60%,transparent)}
.rb-change .rb-arrow{transform:none!important;font-size:.95rem}
.rb-change>b{font-size:.92rem;color:color-mix(in srgb,var(--c) 85%,#000)}.rb-change>b .bi{color:var(--c)}
.rb-why{padding:6px 10px;font-size:.84rem}
.rb-ok,.rb-no>summary{min-height:42px;font-size:.9rem;border-radius:11px}
.rb-act{align-items:start}
.rb-note{margin-top:4px}
/* use the whole screen: requests sit side by side, decided rows in two columns */
.rb-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,400px),1fr));gap:12px}
.rb-cards:has(details[open]){align-items:start}
.rb-act,.rb-self{margin-top:auto}
.rb-act:has(.rb-no[open])>form{display:none}   /* rejecting: only the reason form */
.rb-h{display:flex;align-items:baseline;gap:8px;margin:8px 0 -2px;font-size:.7rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--ef-muted)}
.rb-h a{color:var(--ef-gold);letter-spacing:0;text-transform:none;font-size:.78rem}
@container rb (min-width:860px){
  .rb-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;background:var(--ef-border)}
  .rb-list>*{background:var(--ef-surface)}
  .rb-row{border-top:0}.rb-row:last-child:nth-child(odd),.rb-list>.rb-empty{grid-column:1/-1}
}
/* colour: each card carries the colour of what is asked, each decided row the colour of the decision */
.rb-card{border-left:4px solid var(--c);background:linear-gradient(90deg,color-mix(in srgb,var(--c) 5%,transparent),transparent 45%),var(--ef-surface)}
.rb-card .rb-av,.rb-row .rb-av{background:color-mix(in srgb,var(--c) 16%,var(--ef-surface));color:color-mix(in srgb,var(--c) 75%,#000)}
.rb-row{border-left:4px solid var(--c)}
.rb-row.--approved{--c:var(--ef-emerald)}.rb-row.--rejected{--c:var(--ef-danger)}.rb-row.--cancelled{--c:var(--ef-bluegray)}
.rb-row.--rejected,.rb-row.--approved{background:color-mix(in srgb,var(--c) 3%,var(--ef-surface))!important}
.rb-chip.--cancelled{background:color-mix(in srgb,var(--ef-bluegray) 14%,transparent);color:color-mix(in srgb,var(--ef-bluegray) 80%,#000)}
</style>
@endpush

<div class="rb">
    <section class="ac-hero">
        <span class="ac-ic"><i class="bi bi-calendar2-check"></i></span>
        <div class="ac-t"><h1>Attendance corrections</h1>
            <p>@if($pending->isNotEmpty())Oldest has waited {{ $oldDays ? $oldDays.' '.Str::plural('day', $oldDays) : 'less than a day' }}. Check what the day is now and what they ask.@else Nothing waiting — all requests are decided.@endif</p></div>
        @if($tab === 'decided')<div class="ac-act"><a class="ac-b --main" href="{{ request()->url() }}"><i class="bi bi-hourglass-split"></i> {{ $pending->count() }} waiting</a></div>@endif
    </section>

    <nav class="ac-tiles" aria-label="View">
        @foreach($tiles as [$l, $i, $c, $n, $note, $q, $on])<a class="ac-tile {{ $c }} {{ $on ? '--on' : '' }}" href="{{ $url($q) }}" @if($on) aria-current="page" @endif><small><i class="bi {{ $i }}"></i>{{ $l }}</small><b>{{ $n }}</b><em>{{ $note }}</em></a>@endforeach
    </nav>

    @if($tab === 'waiting')
        @if($pending->isNotEmpty())<div class="rb-cards">@endif
        @forelse($pending as $r)
            @php
                $now = $nowRows->get($r->user_id.'|'.$r->attendance_date->toDateString());
                $a = $ask[$r->requested_status] ?? ['bi-question-circle', ucfirst($r->requested_status), 'half'];
                $half = $r->half_day_period ? ($r->half_day_period === 'first_half' ? ' · Morning' : ' · Afternoon') : '';
                $age = (int) $r->created_at->diffInDays(now());
            @endphp
            <article class="rb-card --{{ $a[2] }}">
                <div class="rb-who"><span class="rb-av">{{ $initials($r->user->name) }}</span>
                    <div><b>{{ $r->user->name }}</b><small>{{ $r->attendance_date->format('l, d M Y') }} @if($prefix === 'admin')· <a href="{{ route('admin.attendance.show', ['employee' => $r->user, 'month' => $r->attendance_date->format('Y-m')]) }}">see month</a>@endif</small></div>
                    <span class="rb-age {{ $age >= 3 ? '--late' : '' }}">{{ $age ? 'waiting '.$age.'d' : 'today' }}</span></div>
                <div class="rb-change --{{ $a[2] }}">
                    <span class="rb-from" title="Now">{{ $now ? ucwords(str_replace('_', ' ', $now->status)) : 'Not marked' }}</span>
                    <i class="bi bi-arrow-right rb-arrow"></i>
                    <b><i class="bi {{ $a[0] }}"></i> {{ $a[1] }}{{ $half }}</b>
                </div>
                @if($r->reason)<p class="rb-why">“{{ $r->reason }}”</p>@endif
                @if(auth()->user()->can('approve', $r) || auth()->user()->can('reject', $r))
                    <div class="rb-act">
                        @can('approve', $r)
                            <form method="POST" action="{{ route($prefix.'.attendance-regularizations.approve', $r) }}">@csrf @method('PATCH')
                                <button type="submit" class="rb-ok"><i class="bi bi-check-lg"></i> Approve</button>
                                <details class="rb-note"><summary>+ add a note</summary><textarea name="review_note" rows="2" maxlength="1000" placeholder="Optional note for {{ $r->user->name }}"></textarea></details>
                            </form>
                        @endcan
                        @can('reject', $r)
                            <details class="rb-no"><summary><i class="bi bi-x-lg"></i> Reject</summary>
                                <form method="POST" action="{{ route($prefix.'.attendance-regularizations.reject', $r) }}" class="rb-form">@csrf @method('PATCH')
                                    <label for="rj{{ $r->id }}" style="font-weight:800;font-size:.84rem">Why not? <span style="color:var(--ef-danger)">*</span> <small style="font-weight:600;color:var(--ef-muted)">{{ $r->user->name }} sees this</small></label>
                                    <textarea id="rj{{ $r->id }}" name="review_note" rows="2" minlength="5" maxlength="1000" required placeholder="e.g. Was not on the duty roster that day"></textarea>
                                    <div><button type="button" onclick="this.closest('details').open=false">Cancel</button><button type="submit" class="--go">Reject request</button></div>
                                </form>
                            </details>
                        @endcan
                    </div>
                @else
                    <p class="rb-note rb-self" style="margin-bottom:0"><i class="bi bi-info-circle"></i> This is your own request — someone else has to decide it.</p>
                @endif
            </article>
        @empty
            <div class="rb-empty"><i class="bi bi-check2-circle"></i><b>All caught up.</b><br>No corrections are waiting.</div>
        @endforelse
        @if($pending->isNotEmpty())</div>@endif
        @if($decided->isNotEmpty())<p class="rb-h">Recently decided <a href="{{ request()->url() }}?tab=decided">see all</a></p>@endif
    @endif
    @if($tab === 'decided' || $decided->isNotEmpty())
        <div class="rb-list">
            @forelse($tab === 'decided' ? $decided : $decided->take(6) as $r)
                @php $a = $ask[$r->requested_status] ?? [null, ucfirst($r->requested_status)]; $revoked = $r->request_status === 'cancelled' && str_starts_with((string) $r->review_note, 'Revoked by'); @endphp
                <div class="rb-row --{{ $r->request_status }}">
                    <span class="rb-av">{{ $initials($r->user->name) }}</span>
                    <div><b>{{ $r->user->name }}</b> · {{ $r->attendance_date->format('d M Y') }} · {{ $a[1] }}
                        <small>{{ $r->reviewer ? 'by '.$r->reviewer->name.' · ' : '' }}{{ ($r->reviewed_at ?? $r->updated_at)->format('d M, h:i A') }}@if($r->review_note) · “{{ Str::limit($r->review_note, 90) }}”@endif</small></div>
                    <span class="rb-chip --{{ $r->request_status }}">{{ $revoked ? 'Revoked' : ($r->request_status === 'cancelled' ? 'Withdrawn' : ucfirst($r->request_status)) }}</span>
                    @if($tab === 'decided' && auth()->user()->can('revoke', $r))
                        <details class="rb-rev"><summary><i class="bi bi-arrow-counterclockwise"></i> Approved by mistake? Revoke</summary>
                            <form method="POST" action="{{ route($prefix.'.attendance-regularizations.revoke', $r) }}" class="rb-form">@csrf @method('PATCH')
                                <small style="color:var(--ef-muted)">The day goes back to what it was before. Payable days update. {{ $r->user->name }} sees your reason.</small>
                                <textarea name="revoke_reason" rows="2" minlength="5" maxlength="500" required placeholder="e.g. Approved by mistake — was on leave that day" aria-label="Reason"></textarea>
                                <div><button type="button" onclick="this.closest('details').open=false">Keep it</button><button type="submit" class="--go">Revoke</button></div>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <p class="rb-empty" style="border:0">{{ $st === '' ? 'No decided requests yet.' : 'None here.' }}</p>
            @endforelse
        </div>
    @endif
</div>
