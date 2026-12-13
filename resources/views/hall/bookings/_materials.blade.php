{{-- Hall order: final menu + materials + cost per event (kitchen inventory control). Styles: hall/bookings/show (bk-*). --}}
@php
    $fq = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $guests = max(1, (int) $booking->number_of_people);
@endphp
@if($booking->includesFood())
<section class="ac-sec ac-x --gold" id="materials">
    <h2 class="ac-sh"><i class="bi bi-egg-fried"></i> Menu &amp; materials</h2>

    <div class="bk-p">
        <span class="bk-lb">Food plan</span>
        @if($booking->uses_mixed_food && $booking->foodSplits->isNotEmpty())
            @foreach($booking->foodSplits as $split)
                <div class="bk-line"><span>{{ $split->meal_plan_name }} <small>{{ number_format($split->guest_count) }} guests × ₹{{ number_format($split->price_per_guest, 2) }}</small></span><b>₹{{ number_format($split->amount, 2) }}</b></div>
            @endforeach
            <div class="bk-line --sum"><span>Total food</span><b>₹{{ number_format($booking->meal_cost, 2) }}</b></div>
        @elseif($booking->mealPlan)
            <div class="bk-line" style="padding:0"><span><b style="white-space:normal">{{ $booking->mealPlan->name }}</b> @if($booking->mealPlan->price_per_person)<small>₹{{ number_format($booking->mealPlan->price_per_person, 2) }} × {{ number_format($booking->number_of_people) }} guests</small>@endif</span>@if($booking->meal_cost > 0)<b>₹{{ number_format($booking->meal_cost) }}</b>@endif</div>
        @else
            <span class="bk-mini">No meal plan chosen.</span>
        @endif
    </div>

    <div class="bk-p">
        <span class="bk-lb">Final menu</span>
        @if($booking->menuItems->isNotEmpty())
            <div class="bk-dishes">
                @foreach($booking->menuItems as $m)
                    <span class="bk-dish {{ $m->is_removed ? '--off' : ($m->change_type === 'added' ? '--add' : (in_array($m->change_type, ['modified', 'replaced'], true) ? '--chg' : '')) }}">@if($m->change_type === 'replaced' && $m->replaces){{ $m->replaces }} → @elseif($m->change_type === 'added')Extra: @endif{{ $m->name }}@if($m->servings) <small>{{ number_format($m->servings) }} servings</small>@endif @if($m->notes)<small>· {{ $m->notes }}</small>@endif</span>
                @endforeach
            </div>
        @else
            <div class="bk-none"><i class="bi bi-list-ul"></i> Final menu not recorded yet.</div>
        @endif
        <div class="bk-btns" style="margin-top:12px"><a href="{{ route('hall.bookings.menu.edit', $booking) }}" class="bk-b"><i class="bi bi-list-ul"></i> {{ $booking->menuItems->isNotEmpty() ? 'Change menu' : 'Add final menu' }}</a></div>
    </div>

    <div class="bk-p">
        <span class="bk-lb">Materials from the store</span>
        @forelse($booking->materialRequests as $r)
            @php $rt = \App\Models\MaterialRequest::statusTone($r->status); @endphp
            <a href="{{ route('inventory.material-requests.show', $r) }}" class="bk-mr">
                <span><b>{{ $r->preparation_name ?: 'Materials' }}</b><small>{{ $r->reference() }} · {{ $r->requester?->name }}</small></span>
                <span class="ac-chip --{{ $rt === 'neutral' ? 'grey' : $rt }}">{{ $r->statusLabel() }}</span><i class="bi bi-chevron-right" style="color:var(--ef-faint)"></i>
            </a>
        @empty
            <div class="bk-none"><i class="bi bi-basket"></i> No material requests yet.</div>
        @endforelse
        @if($booking->status !== 'cancelled')
            <div class="bk-btns" style="margin-top:12px"><a href="{{ route('inventory.material-requests.create', ['hall_booking_id' => $booking->id]) }}" class="bk-b"><i class="bi bi-basket"></i> Request materials</a></div>
        @endif
    </div>

    {{-- only once something has really left the store: before that every figure is 0 and the margin would mislead --}}
    @if(collect($materials['rows'] ?? [])->contains(fn ($row) => $row['issued'] > 0 || $row['approved'] > 0))
        @php
            $mealRevenue = $booking->meal_cost;
            $margin = $mealRevenue - $materials['cost'];
        @endphp
        <div class="bk-p">
            <span class="bk-lb">Materials used</span>
            <div class="bk-use">
                <div class="bk-uh" aria-hidden="true"><span>Item</span><span>Issued</span><span>Returned</span><span>Used</span><span>Wasted</span><span>Missing</span><span>Cost</span></div>
                @foreach($materials['rows'] as $row)
                    <div class="bk-ur">
                        <b>{{ $row['item'] }} <small>{{ $row['unit'] }}</small></b>
                        <span data-l="Issued">{{ $fq($row['issued'] ?: $row['approved']) }}</span>
                        <span data-l="Returned">{{ $fq($row['returned']) }}</span>
                        <span data-l="Used">{{ $fq($row['consumed']) }}</span>
                        <span data-l="Wasted" class="{{ $row['wasted'] > 0 ? '--bad' : '' }}">{{ $fq($row['wasted']) }}</span>
                        <span data-l="Missing" class="{{ $row['unexplained'] > 0 ? '--bad' : '' }}">{{ $fq($row['unexplained']) }}</span>
                        <span data-l="Cost">₹{{ number_format($row['cost'], 2) }}</span>
                    </div>
                @endforeach
            </div>
            <div class="bk-sum" style="margin-top:10px">
                <div><small>Material cost</small><b>₹{{ number_format($materials['cost'], 2) }}</b></div>
                <div><small>Per guest</small><b>₹{{ number_format($materials['cost'] / $guests, 2) }}</b></div>
                @if($mealRevenue > 0)
                    <div><small>Food revenue</small><b>₹{{ number_format($mealRevenue, 2) }}</b></div>
                    <div><small>Food margin (materials only)</small><b style="color:{{ $margin >= 0 ? 'var(--ef-emerald)' : 'var(--ef-danger)' }}">₹{{ number_format($margin, 2) }}</b></div>
                @endif
            </div>
            <p class="bk-mini" style="margin:8px 0 0">Cost uses the store's average purchase cost at approval time. Labour, gas and overheads are not included.</p>
        </div>
    @endif
</section>
@endif
