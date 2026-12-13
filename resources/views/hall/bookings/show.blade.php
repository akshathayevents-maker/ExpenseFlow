<x-admin-layout title="Booking #{{ str_pad($booking->id, 4, '0', STR_PAD_LEFT) }}">
@include('partials._accent-styles')
@include('inventory._confirm')
@push('styles')
<style>
/* Booking page: shared hero + "what is ready" tiles, details and food on the left, money on the right (one column on phones). Nothing floats. */
.bk-back{align-self:flex-start;display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:6px 15px 6px 12px;border:1px solid var(--ef-border-strong);border-radius:999px;background:var(--ef-surface);color:var(--ef-ink);font-size:.86rem;font-weight:750;text-decoration:none}
.bk-back:hover{border-color:var(--ef-gold);color:var(--ef-ink)}.bk-back .bi{color:var(--ef-gold)}
.bk-hero{align-items:flex-start}
.bk-date{flex:0 0 66px;border-radius:14px;overflow:hidden;background:#fff;text-align:center;color:var(--ef-ink)}
.bk-date small{display:block;padding:3px 0;background:var(--ef-gold);color:var(--ef-ink);font-size:.74rem;font-weight:800}
.bk-date b{display:block;font-size:1.6rem;font-weight:800;line-height:1.25}
.bk-date em{display:block;padding-bottom:5px;font-style:normal;font-size:.72rem;font-weight:700;color:var(--ef-muted);line-height:1}
.bk-hero .ac-t h1{font-size:1.5rem;overflow-wrap:anywhere}
.bk-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.ac-chip{--acc:var(--ef-bluegray);display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:999px;font-size:.76rem;font-weight:750;white-space:nowrap;background:color-mix(in srgb,var(--acc) 13%,var(--ef-surface));color:color-mix(in srgb,var(--acc) 62%,#000)}
.bk-hero .ac-chip{background:color-mix(in srgb,var(--acc) 38%,transparent);color:#fff;border:1px solid color-mix(in srgb,var(--acc) 70%,#fff)}
.bk-hero .ac-act{align-self:center}
.bk-wa{background:#1f9d55;border-color:#1f9d55}.bk-wa:hover{background:#23b261}
/* document tools: one connected strip */
.bk-tools{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.bk-tools a{display:flex;align-items:center;justify-content:center;gap:8px;min-height:48px;padding:6px 4px;border-left:1px solid var(--ef-border);color:var(--ef-ink);font-size:.86rem;font-weight:750;text-decoration:none;text-align:center}
.bk-tools a:first-child{border-left:0}.bk-tools a:hover{background:var(--ef-gold-soft);color:var(--ef-ink)}.bk-tools .bi{color:var(--ef-gold);font-size:1.05rem}
.bk-body{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}
.bk-col{display:flex;flex-direction:column;gap:14px;min-width:0}
@media (min-width:1200px){.bk-body{grid-template-columns:minmax(0,1fr) 380px}}
@media (min-width:1700px){.bk-body{grid-template-columns:minmax(0,1fr) 460px}}
.bk-p{padding:14px 16px}.bk-p+.bk-p{border-top:1px solid var(--ef-border)}
.ac-sec{scroll-margin-top:80px}
.bk-facts{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:16px 14px}
.bk-fact{display:flex;gap:11px;min-width:0}
.bk-fact>i,.bk-ic{flex:0 0 38px;width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:1.05rem;background:color-mix(in srgb,var(--acc) 12%,var(--ef-surface));color:var(--acc)}
.bk-fact small,.bk-lb{display:block;font-size:.77rem;font-weight:650;color:var(--ef-muted)}
.bk-fact b{display:block;font-size:.95rem;font-weight:750;color:var(--ef-ink);line-height:1.3;overflow-wrap:anywhere}
.bk-fact em{font-style:normal;font-weight:600;font-size:.8rem;color:var(--ef-muted)}
.bk-lb{margin-bottom:6px}
.bk-line{display:flex;justify-content:space-between;gap:14px;padding:7px 0;font-size:.88rem;color:var(--ef-ink)}
.bk-line+.bk-line{border-top:1px dashed var(--ef-border)}
.bk-line span{min-width:0;overflow-wrap:anywhere}.bk-line small{color:var(--ef-muted);font-size:.8rem}
.bk-line b{white-space:nowrap;font-variant-numeric:tabular-nums}.bk-line.--sum{border-top:1px solid var(--ef-border-strong);font-weight:800}
.bk-note{margin:0;padding:11px 14px;border-radius:11px;background:var(--ef-gold-soft);font-size:.88rem;line-height:1.5;color:var(--ef-ink);white-space:pre-line;overflow-wrap:anywhere}
.bk-mini{font-size:.8rem;color:var(--ef-muted)}.bk-mini a{font-weight:700;color:var(--ef-ink)}
.bk-btns{display:flex;flex-wrap:wrap;gap:8px}
.bk-b{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:8px 15px;border-radius:11px;border:1px solid var(--ef-border-strong);background:var(--ef-surface);color:var(--ef-ink);font-size:.86rem;font-weight:750;text-decoration:none;cursor:pointer}
.bk-b:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.bk-b.--main{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}.bk-b.--main:hover{background:var(--ef-gold-hi)}
.bk-b.--wa{background:#1f9d55;border-color:#1f9d55;color:#fff}.bk-b.--wa:hover{background:#1b8a4a;color:#fff}
.bk-b.--del{color:var(--ef-danger);border-color:color-mix(in srgb,var(--ef-danger) 40%,transparent)}.bk-b.--del:hover{background:color-mix(in srgb,var(--ef-danger) 7%,transparent);color:var(--ef-danger)}
.bk-b.--full{width:100%;min-height:50px;font-size:.95rem}
/* dishes */
.bk-dishes{display:flex;flex-wrap:wrap;gap:6px}
.bk-dish{padding:5px 12px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);font-size:.84rem;font-weight:650;color:var(--ef-ink);overflow-wrap:anywhere}
.bk-dish.--add{background:color-mix(in srgb,var(--ef-emerald) 10%,var(--ef-surface));border-color:color-mix(in srgb,var(--ef-emerald) 30%,transparent)}
.bk-dish.--chg{background:color-mix(in srgb,var(--ef-amber) 14%,var(--ef-surface));border-color:color-mix(in srgb,var(--ef-amber) 35%,transparent)}
.bk-dish.--off{text-decoration:line-through;color:var(--ef-muted)}
.bk-dish small{font-size:.76rem;color:var(--ef-muted)}
.bk-none{display:flex;align-items:center;gap:10px;padding:11px 14px;border:1px dashed var(--ef-border-strong);border-radius:11px;font-size:.86rem;color:var(--ef-muted)}.bk-none .bi{font-size:1.15rem;color:var(--ef-gold)}
.bk-mr{display:flex;align-items:center;gap:10px;min-height:50px;padding:8px 12px;border:1px solid var(--ef-border);border-radius:11px;color:var(--ef-ink);text-decoration:none}.bk-mr+.bk-mr{margin-top:8px}
.bk-mr:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.bk-mr>span:first-child{flex:1;min-width:0;font-size:.88rem;overflow-wrap:anywhere}.bk-mr small{display:block;font-size:.78rem;color:var(--ef-muted)}
/* materials used: columns when wide, two-line cards when narrow */
.bk-use{container:bku / inline-size}
.bk-ur{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px 10px;padding:10px 0;border-top:1px solid var(--ef-border);font-size:.86rem;font-variant-numeric:tabular-nums}
.bk-ur:first-of-type{border-top:0}
.bk-ur>b:first-child{grid-column:1/-1;overflow-wrap:anywhere}.bk-ur small{color:var(--ef-muted);font-weight:600}
.bk-ur>span::before{content:attr(data-l);display:block;font-size:.73rem;color:var(--ef-muted)}.bk-ur .--bad{color:var(--ef-danger);font-weight:750}
.bk-uh{display:none}
@container bku (min-width:620px){
  .bk-uh,.bk-ur{display:grid;grid-template-columns:minmax(130px,1.6fr) repeat(6,minmax(62px,.7fr));gap:10px}
  .bk-uh{padding-bottom:7px;font-size:.74rem;font-weight:750;color:var(--ef-muted)}.bk-uh span:not(:first-child),.bk-ur>span{text-align:right}
  .bk-ur{padding:8px 0}.bk-ur>b:first-child{grid-column:auto}.bk-ur>span::before{content:none}
}
.bk-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px}
.bk-sum>div{padding:9px 12px;border-radius:11px;background:var(--ef-bg-subtle)}.bk-sum small{display:block;font-size:.76rem;color:var(--ef-muted)}.bk-sum b{font-size:1rem;font-variant-numeric:tabular-nums}
/* money */
.bk-due{display:flex;align-items:flex-end;justify-content:space-between;gap:12px}
.bk-due b{display:block;font-size:1.75rem;font-weight:800;line-height:1.15;font-variant-numeric:tabular-nums;color:color-mix(in srgb,var(--acc) 80%,#000)}
.bk-due small{font-size:.8rem;font-weight:650;color:var(--ef-muted)}
.bk-due .ac-bar,.bk-money .ac-bar{height:8px;margin:12px 0 8px}
.bk-fld{margin-bottom:12px;min-width:0}.bk-fld label,.bk-fld legend{display:block;margin:0 0 5px;font-size:.8rem;font-weight:700;color:var(--ef-ink-2)}
fieldset.bk-fld{border:0;padding:0;margin-inline:0}
.bk-in{width:100%;min-height:46px;padding:8px 12px;border:1px solid var(--ef-border-strong);border-radius:11px;background:var(--ef-surface);color:var(--ef-ink);font-size:16px}
.bk-in:focus{outline:none;border-color:var(--ef-gold);box-shadow:0 0 0 3px var(--ef-gold-soft)}
.bk-amt{position:relative}.bk-amt span{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:1.2rem;font-weight:800;color:var(--ef-muted)}.bk-amt .bk-in{min-height:54px;padding-left:34px;font-size:1.3rem;font-weight:800}
.bk-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.bk-ways{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px}
.bk-way{position:relative;margin:0!important;cursor:pointer}.bk-way input{position:absolute;opacity:0;inset:0;width:100%;height:100%;cursor:pointer;margin:0}
.bk-way span{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;height:100%;min-height:58px;padding:5px 3px;border:1.5px solid var(--ef-border-strong);border-radius:11px;font-size:.76rem;font-weight:750;line-height:1.15;text-align:center;color:var(--ef-ink)}
.bk-way .bi{font-size:1.1rem;color:var(--ef-gold)}
.bk-way input:checked+span .bi{color:var(--ef-ink)}
.bk-way input:checked+span{border-color:var(--ef-gold);background:var(--ef-gold-soft);box-shadow:inset 0 0 0 1px var(--ef-gold)}
.bk-way input:focus-visible+span{outline:2px solid var(--ef-emerald);outline-offset:2px}
.bk-more{margin-bottom:12px}.bk-more summary{min-height:40px;display:flex;align-items:center;gap:6px;font-size:.84rem;font-weight:700;color:var(--ef-ink-2);cursor:pointer;list-style:none}.bk-more summary::-webkit-details-marker{display:none}.bk-more summary .bi{color:var(--ef-gold)}
.bk-err{margin-top:4px;font-size:.8rem;font-weight:650;color:var(--ef-danger)}
.bk-pay{display:flex;align-items:center;gap:11px;padding:10px 0}.bk-pay+.bk-pay{border-top:1px solid var(--ef-border)}.bk-pay:first-child{padding-top:0}.bk-pay:last-child{padding-bottom:0}
.bk-pay>div{flex:1;min-width:0}.bk-pay>div b{display:block;font-size:.9rem}.bk-pay small{display:block;font-size:.78rem;color:var(--ef-muted);overflow-wrap:anywhere}.bk-pay>strong{font-size:.98rem;font-variant-numeric:tabular-nums;white-space:nowrap;color:color-mix(in srgb,var(--ef-emerald) 80%,#000)}
.bk-msg{display:flex;gap:9px;padding:11px 15px;border-radius:12px;font-size:.88rem;font-weight:650;background:color-mix(in srgb,var(--acc) 10%,var(--ef-surface));border:1px solid color-mix(in srgb,var(--acc) 35%,transparent);color:color-mix(in srgb,var(--acc) 60%,#000)}
.bk-end{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 16px}
@media (max-width:767.98px){
  .bk-date{flex-basis:58px}.bk-date b{font-size:1.35rem}.bk-hero .ac-t h1{font-size:1.25rem}
  .bk-hero .ac-act{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.bk-hero .ac-b{min-height:46px;padding:8px 6px}.bk-hero .ac-b.--main{grid-column:1/-1;order:-1}
  .bk-tools a{flex-direction:column;gap:3px;min-height:58px;font-size:.76rem}
  .bk-facts{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 10px}.bk-fact{gap:9px}.bk-fact>i{flex-basis:32px;width:32px;height:32px;font-size:.95rem}.bk-fact b{font-size:.88rem}
  .ac-sec{scroll-margin-top:12px}
}
@media (max-width:359.98px){.bk-ways{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endpush

@php
    $totalPaid   = $booking->total_paid;
    $balance     = max(0, $booking->balance_amount);
    $paidPct     = (float) $booking->total_amount > 0
                    ? min($balance > 0 ? 99 : 100, (int) round(($totalPaid / (float) $booking->total_amount) * 100))   // never "100%" while money is due
                    : 0;
    $eventTypes  = \App\Models\HallBooking::eventTypes();
    $eventLabel  = $eventTypes[$booking->event_type] ?? Str::headline($booking->event_type);
    $start       = \Carbon\Carbon::parse($booking->start_time);
    $end         = \Carbon\Carbon::parse($booking->end_time);
    $dur         = $start->diff($end->lte($start) ? $end->copy()->addDay() : $end);
    $durLabel    = trim(($dur->h ? "{$dur->h}h " : '') . ($dur->i ? "{$dur->i}m" : '')) ?: '—';
    $bookingRef  = '#' . str_pad($booking->id, 4, '0', STR_PAD_LEFT);
    $cleanMobile = substr(preg_replace('/\D/', '', $booking->customer_mobile ?? ''), -10);

    // Event times are Indian wall-clock times on the booking date; an end before the start runs past midnight.
    $tz       = 'Asia/Kolkata';
    $startsAt = \Carbon\Carbon::parse($booking->booking_date->toDateString().' '.$start->format('H:i:s'), $tz);
    $endsAt   = \Carbon\Carbon::parse($booking->booking_date->toDateString().' '.$end->format('H:i:s'), $tz);
    if ($endsAt->lte($startsAt)) {
        $endsAt->addDay();
    }
    $isLive   = ! $booking->isCancelled() && now()->between($startsAt, $endsAt);
    $daysAway = (int) now($tz)->startOfDay()->diffInDays($startsAt->copy()->startOfDay(), false);
    $whenLabel = match (true) {
        $isLive => 'Live now',
        $daysAway === 0 => now()->gt($endsAt) ? 'Finished today' : 'Today',
        $daysAway === 1 => 'Tomorrow',
        $daysAway === -1 => 'Yesterday',
        $daysAway > 1 => "In {$daysAway} days",
        default => abs($daysAway).' days ago',
    };

    $mealLabels  = array_filter([
        $booking->has_breakfast ? 'Breakfast' : null,
        $booking->has_lunch     ? 'Lunch'     : null,
        $booking->has_dinner    ? 'Dinner'    : null,
    ]);
    $mealStr = implode(', ', $mealLabels) ?: '—';

    $locationLabel = $booking->location_label;

    // Colours (tones of partials/_accent-styles)
    $statusTone = ['confirmed' => '--ok', 'completed' => '--info', 'cancelled' => '--bad'][$booking->status] ?? '--grey';
    $statusIcon = ['confirmed' => 'bi-check-circle-fill', 'completed' => 'bi-flag-fill', 'cancelled' => 'bi-x-circle-fill'][$booking->status] ?? 'bi-circle';
    $statusLabel      = \App\Models\HallBooking::statuses()[$booking->status] ?? Str::headline($booking->status);

    // WA share message
    $waMessage = ($isLive ? "🔴 *Function Currently Live*" : "🎉 *Upcoming Function Alert*") . "\n\n"
        . ($booking->isFoodOnly() ? "🍽️ Location: {$locationLabel}\n" : "🏛️ Hall: {$locationLabel}\n")
        . "🎊 Event: {$eventLabel}\n"
        . "👤 Customer: {$booking->customer_name}\n"
        . "📞 Contact: {$booking->customer_mobile}\n\n"
        . "📅 Date: {$booking->booking_date->format('d M Y')}\n"
        . "⏰ Time: {$start->format('h:i A')} – {$end->format('h:i A')}\n\n"
        . "👥 Guests: " . number_format($booking->number_of_people) . "\n"
        . ($booking->uses_mixed_food && $booking->foodSplits->isNotEmpty()
            ? "🍽️ Food Plans: " . $booking->foodSplits->map(fn ($s) => "{$s->meal_plan_name} ({$s->guest_count})")->implode(', ') . "\n"
            : ($booking->mealPlan ? "🍽️ Meal Plan: {$booking->mealPlan->name}\n" : ""))
        . "\n💰 Payment:\n"
        . "₹" . number_format($totalPaid) . " Paid\n"
        . ($booking->isCancelled()
            ? "Booking Cancelled\n"
            : ($balance > 0 ? "₹" . number_format($balance) . " Pending\n" : "Fully Settled\n"))
        . "\n━━━━━━━━━━━━━━━\n"
        . "📌 Kitchen: {$mealStr} – " . number_format($booking->number_of_people) . " Covers\n"
        . "\n📄 Invoice: " . route('hall.bookings.invoice', $booking) . "\n"
        . "Shared from ExpenseFlow Hall Operations";
    $waShareUrl  = 'https://wa.me/?text=' . rawurlencode($waMessage);

    // Follow-up
    $fuReviewUrl = 'https://share.google/bBrlCMCM0fpojB4TE';
    $fuInstaUrl  = 'https://www.instagram.com/akshathay_events/';
    $fuMsg = "🙏 Dear Customer,\n\n"
        . "✨ Thank you for choosing *Akshathay Events* for your special occasion!\n\n"
        . "🍽️ We sincerely hope that you and your guests enjoyed our food and service.\n\n"
        . "💬 Your valuable feedback means a lot to us.\n\n"
        . "⭐ *Google Review:*\n{$fuReviewUrl}\n\n"
        . "📸 *Instagram:*\n{$fuInstaUrl}\n\n"
        . "🎊 Thank you once again for your trust and support!\n\n"
        . "Warm regards,\n*Akshathay Events* 🌟";
    $fuWaUrl = $cleanMobile
        ? 'https://wa.me/91' . $cleanMobile . '?text=' . rawurlencode($fuMsg)
        : 'https://wa.me/?text=' . rawurlencode($fuMsg);

    $directCallUrl = 'tel:' . $booking->customer_mobile;
    $directWaUrl   = 'https://wa.me/91' . $cleanMobile;

    // How the total is made up (shown only when the parts really add up to it)
    $parts = array_filter(['Hall' => (float) $booking->hall_cost, 'Food' => $booking->includesFood() ? (float) $booking->meal_cost : 0, 'Extra services' => $booking->services_total]);
    $showParts = count($parts) > 1 && abs(array_sum($parts) - (float) $booking->total_amount) < 1;

    // Label follows the money, so it can never say "paid" next to an amount due
    [$payTone, $payText] = $balance <= 0 ? ['--ok', 'Paid in full'] : ($totalPaid > 0 ? ['--warn', 'Part paid'] : ['--warn', 'Payment pending']);
    $past       = $daysAway < 0;
    $canCollect = $balance > 0 && ! $booking->isCancelled();
    $dishes     = $booking->menuItems->where('is_removed', false)->count();
    $requests   = $booking->materialRequests->whereNotIn('status', ['rejected', 'cancelled']);
    $reqUrl     = route('inventory.material-requests.create', ['hall_booking_id' => $booking->id]);
    $open       = ! $booking->isCancelled();

    // What is ready and what is still to do; each tile opens the place to do it
    $tiles = [[$booking->isCancelled() ? '--grey' : ($isLive ? '--bad' : '--info'), 'bi-calendar-event', 'Event', $whenLabel, $booking->booking_date->format('D, d M Y'), null]];
    if ($booking->includesFood()) {
        $tiles[] = [$dishes ? '--ok' : ($open && ! $past ? '--warn' : '--grey'), 'bi-list-check', 'Final menu', $dishes ? $dishes.' '.Str::plural('dish', $dishes) : 'Not added', $dishes ? 'Tap to change' : ($open ? 'Tap to add dishes' : '—'), route('hall.bookings.menu.edit', $booking)];
        $tiles[] = [$requests->isNotEmpty() ? '--ok' : ($open && ! $past ? '--warn' : '--grey'), 'bi-basket', 'Materials', $requests->isNotEmpty() ? $requests->count().' '.Str::plural('request', $requests->count()) : 'Not requested', $requests->isNotEmpty() ? $requests->first()->statusLabel() : ($open ? 'Tap to request' : '—'), $requests->isNotEmpty() ? '#materials' : ($open ? $reqUrl : null)];
    } else {
        $tiles[] = ['--gold', 'bi-people', 'Guests', number_format($booking->number_of_people), 'expected', null];
    }
    $tiles[] = $booking->isCancelled()
        ? ['--grey', 'bi-wallet2', 'Payment', 'Cancelled', '₹'.number_format($totalPaid).' was received', '#payment']
        : [$balance > 0 ? ($totalPaid > 0 ? '--warn' : '--bad') : '--ok', 'bi-wallet2', 'Payment', $balance > 0 ? '₹'.number_format($balance).' due' : 'Fully paid', $paidPct.'% received', '#payment'];

    $facts = [
        [$booking->isFoodOnly() ? 'bi-geo-alt' : 'bi-building', $booking->isFoodOnly() ? 'Location' : 'Venue', $locationLabel, null],
        ['bi-calendar3', 'Date', $booking->booking_date->format('l, d M Y'), null],
        ['bi-clock', 'Time', $start->format('h:i A').' – '.$end->format('h:i A'), $durLabel],
        ['bi-balloon-heart', 'Event', $eventLabel, \App\Models\HallBooking::bookingTypes()[$booking->booking_type] ?? $booking->booking_type],
        ['bi-people', 'Guests', number_format($booking->number_of_people), null],
    ];
    if ($booking->includesFood()) {
        $facts[] = ['bi-egg-fried', 'Meals', $mealLabels ? implode(', ', $mealLabels) : 'None selected', null];
    }
    $mIcons = ['cash' => 'bi-cash-coin', 'upi' => 'bi-phone', 'card' => 'bi-credit-card', 'bank_transfer' => 'bi-bank'];
    $method = old('payment_method', 'cash');
@endphp

<div class="ac-page">
    <a href="{{ $back['url'] }}" class="bk-back" data-back><i class="bi bi-arrow-left"></i> {{ $back['label'] }}</a>

    {{-- success / error messages are the layout's toast --}}
    @if(session('followup_success'))<div class="bk-msg ac-msg --ok"><i class="bi bi-check-circle-fill"></i> {{ session('followup_success') }}</div>@endif
    @if($errors->any())<div class="bk-msg ac-msg --bad" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> {{ $errors->first() }}</div>@endif

    <section class="ac-hero bk-hero">
        <div class="bk-date" aria-hidden="true"><small>{{ $booking->booking_date->format('M') }}</small><b>{{ $booking->booking_date->format('d') }}</b><em>{{ $booking->booking_date->format('D') }}</em></div>
        <div class="ac-t">
            <h1>{{ $booking->customer_name }}</h1>
            <p>{{ $eventLabel }} · {{ $locationLabel }} · Booking {{ $bookingRef }}</p>
            <div class="bk-chips">
                @if($isLive)<span class="ac-chip --bad"><i class="bi bi-broadcast"></i> Live now</span>@endif
                <span class="ac-chip {{ $statusTone }}"><i class="bi {{ $statusIcon }}"></i> {{ $statusLabel }}</span>
                @unless($booking->isCancelled())<span class="ac-chip {{ $payTone }}"><i class="bi bi-wallet2"></i> {{ $payText }}</span>@endunless
            </div>
        </div>
        <div class="ac-act">
            @if($booking->customer_mobile)<a href="{{ $directCallUrl }}" class="ac-b" aria-label="Call {{ $booking->customer_mobile }}"><i class="bi bi-telephone-fill"></i> {{ $booking->customer_mobile }}</a>@endif
            @if($cleanMobile)<a href="{{ $directWaUrl }}" target="_blank" rel="noopener" class="ac-b bk-wa"><i class="bi bi-whatsapp"></i> WhatsApp</a>@endif
            @if($canCollect)<a href="#record-payment" class="ac-b --main"><i class="bi bi-plus-lg"></i> Collect payment</a>@endif
        </div>
    </section>

    <nav class="ac-tiles" aria-label="What is ready">
        @foreach($tiles as [$tone, $icon, $label, $val, $sub, $href])
            <{{ $href ? 'a' : 'div' }} class="ac-tile {{ $tone }}" @if($href) href="{{ $href }}" @endif><small><i class="bi {{ $icon }}"></i>{{ $label }}</small><b>{{ $val }}</b><em>{{ $sub }}</em></{{ $href ? 'a' : 'div' }}>
        @endforeach
    </nav>

    <nav class="bk-tools" aria-label="Booking tools">
        <a href="{{ route('hall.bookings.edit', $booking) }}"><i class="bi bi-pencil"></i> Edit</a>
        <a href="{{ route('hall.bookings.invoice', $booking) }}"><i class="bi bi-receipt"></i> Invoice</a>
        <a href="{{ route('hall.bookings.invoice', $booking) }}?print=1" target="_blank"><i class="bi bi-printer"></i> Print</a>
        <a href="{{ route('hall.bookings.invoice.pdf', $booking) }}"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
        <a href="{{ $waShareUrl }}" target="_blank" rel="noopener"><i class="bi bi-share"></i> Share</a>
    </nav>

    <div class="bk-body">
        <div class="bk-col">
            <section class="ac-sec ac-x --info">
                <h2 class="ac-sh"><i class="bi bi-calendar-event"></i> Event details</h2>
                <div class="bk-p bk-facts">
                    @foreach($facts as [$icon, $label, $val, $sub])
                        <div class="bk-fact"><i class="bi {{ $icon }}"></i><div style="min-width:0"><small>{{ $label }}</small><b>{{ $val }}</b>@if($sub)<em>{{ $sub }}</em>@endif</div></div>
                    @endforeach
                </div>
                @if($booking->notes)<div class="bk-p"><span class="bk-lb">Notes</span><p class="bk-note">{{ $booking->notes }}</p></div>@endif
                <div class="bk-p bk-mini">
                    @if($booking->customer_alt_mobile)Other contact: <a href="tel:{{ $booking->customer_alt_mobile }}">{{ $booking->customer_alt_mobile }}</a> · @endif
                    Booked by {{ $booking->creator?->name ?? 'System' }} on {{ $booking->created_at->timezone($tz)->format('d M Y') }}
                </div>
            </section>

            @include('hall.bookings._materials')

            @if($booking->additionalServices->isNotEmpty())
                <section class="ac-sec ac-x --teal">
                    <h2 class="ac-sh"><i class="bi bi-stars"></i> Extra services <small>₹{{ number_format($booking->services_total) }}</small></h2>
                    <div class="bk-p">
                        @foreach($booking->additionalServices as $svc)<div class="bk-line"><span>{{ $svc->service_name }}</span><b>₹{{ number_format($svc->amount) }}</b></div>@endforeach
                    </div>
                </section>
            @endif
        </div>

        <div class="bk-col">
            <section class="ac-sec ac-x bk-money {{ $booking->isCancelled() ? '--grey' : ($balance > 0 ? '--bad' : '--ok') }}" id="payment">
                <h2 class="ac-sh"><i class="bi bi-wallet2"></i> Payment</h2>
                <div class="bk-p">
                    <div class="bk-due">
                        <div><small>{{ $booking->isCancelled() ? 'Booking cancelled' : ($balance > 0 ? 'Still to collect' : 'Fully paid') }}</small><b>₹{{ number_format($canCollect ? $balance : $totalPaid) }}</b></div>
                        <small>{{ $booking->isCancelled() ? 'was received' : $paidPct.'% received' }}</small>
                    </div>
                    <span class="ac-bar ac-x --ok" role="progressbar" aria-valuenow="{{ $paidPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Payment received"><i style="width:{{ $paidPct }}%"></i></span>
                    @if($showParts)@foreach($parts as $label => $amt)<div class="bk-line"><span>{{ $label }}</span><b>₹{{ number_format($amt) }}</b></div>@endforeach @endif
                    <div class="bk-line --sum"><span>Booking total</span><b>₹{{ number_format($booking->total_amount) }}</b></div>
                    <div class="bk-line"><span>Received</span><b>₹{{ number_format($totalPaid) }}</b></div>
                </div>
            </section>

            @if($canCollect)
                <section class="ac-sec ac-x --gold" id="record-payment">
                    <h2 class="ac-sh"><i class="bi bi-cash-stack"></i> Collect payment</h2>
                    <form method="POST" action="{{ route('hall.bookings.payments.add', $booking) }}" class="bk-p">
                        @csrf
                        <div class="bk-fld"><label for="amount">Amount</label>
                            <div class="bk-amt"><span>₹</span><input id="amount" type="number" inputmode="decimal" name="amount" class="bk-in" step="0.01" min="0.01" value="{{ old('amount', $balance) }}" required></div>
                            @error('amount')<div class="bk-err">{{ $message }}</div>@enderror
                        </div>
                        <fieldset class="bk-fld"><legend>Paid by</legend>
                            <div class="bk-ways">
                                @foreach(\App\Models\BookingPayment::methods() as $val => $lbl)
                                    <label class="bk-way"><input type="radio" name="payment_method" value="{{ $val }}" required @checked($method === $val)><span><i class="bi {{ $mIcons[$val] ?? 'bi-cash' }}"></i>{{ $lbl }}</span></label>
                                @endforeach
                            </div>
                            @error('payment_method')<div class="bk-err">{{ $message }}</div>@enderror
                        </fieldset>
                        <div class="bk-two">
                            <div class="bk-fld"><label for="payment_type">Type</label>
                                <select id="payment_type" name="payment_type" class="bk-in" required>
                                    @foreach(\App\Models\BookingPayment::types() as $val => $lbl)<option value="{{ $val }}" @selected(old('payment_type', 'balance') === $val)>{{ $lbl }}</option>@endforeach
                                </select></div>
                            <div class="bk-fld"><label for="paid_at">Date</label><input id="paid_at" type="date" name="paid_at" class="bk-in" value="{{ old('paid_at', now($tz)->toDateString()) }}" required>
                                @error('paid_at')<div class="bk-err">{{ $message }}</div>@enderror</div>
                        </div>
                        <details class="bk-more" @if(old('reference_number') || old('notes') || $errors->has('reference_number') || $errors->has('notes')) open @endif>
                            <summary><i class="bi bi-plus-circle"></i> Add reference number or note</summary>
                            <div class="bk-fld"><label for="reference_number">Reference / UTR</label><input id="reference_number" type="text" name="reference_number" class="bk-in" maxlength="100" value="{{ old('reference_number') }}"></div>
                            <div class="bk-fld"><label for="notes">Note</label><input id="notes" type="text" name="notes" class="bk-in" maxlength="500" value="{{ old('notes') }}"></div>
                        </details>
                        <button type="submit" class="bk-b --main --full"><i class="bi bi-check2-circle"></i> Record payment</button>
                    </form>
                </section>
            @endif

            <section class="ac-sec ac-x --ok" id="payment-history">
                <h2 class="ac-sh"><i class="bi bi-clock-history"></i> Payments received <small>{{ $booking->payments->count() ?: '' }}</small></h2>
                <div class="bk-p">
                    @forelse($booking->payments->sortByDesc('paid_at') as $pmt)
                        <div class="bk-pay">
                            <span class="bk-ic"><i class="bi {{ $mIcons[$pmt->payment_method] ?? 'bi-cash' }}"></i></span>
                            <div><b>{{ \App\Models\BookingPayment::methods()[$pmt->payment_method] ?? Str::headline($pmt->payment_method) }} · {{ \App\Models\BookingPayment::types()[$pmt->payment_type] ?? Str::headline($pmt->payment_type) }}</b>
                                <small>{{ $pmt->paid_at->format('d M Y') }} · {{ $pmt->recorder?->name ?? 'System' }}@if($pmt->reference_number) · Ref {{ $pmt->reference_number }}@endif @if($pmt->notes) · {{ $pmt->notes }}@endif</small></div>
                            <strong>₹{{ number_format($pmt->amount) }}</strong>
                        </div>
                    @empty
                        <div class="bk-none"><i class="bi bi-receipt"></i> No payments recorded yet.</div>
                    @endforelse
                </div>
            </section>

            @if($booking->isFollowUpEligible())
                <section class="ac-sec ac-x --teal" id="ef-followup">
                    <h2 class="ac-sh"><i class="bi bi-chat-heart"></i> Thank the customer</h2>
                    <div class="bk-p">
                        <p class="bk-mini" style="margin:0 0 10px">Send a thank-you message with your Google review and Instagram links.
                            @if($booking->review_requested_at)<br><b>Sent on {{ $booking->review_requested_at->timezone($tz)->format('d M Y') }}.</b>@endif
                            @unless($cleanMobile)<br>No mobile number saved. WhatsApp will ask you to choose a contact.@endunless</p>
                        <form method="POST" action="{{ route('hall.bookings.mark-review', $booking) }}">
                            @csrf
                            <button type="submit" class="bk-b --wa --full" onclick="window.open('{{ $fuWaUrl }}', '_blank')"><i class="bi bi-whatsapp"></i> Send thank-you message</button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>

    <div class="bk-end">
        @if($booking->materialRequests->isNotEmpty())
            <span class="bk-mini">This booking has material requests, so it cannot be deleted. Use Edit to cancel it instead.</span>
        @else
            <span class="bk-mini">Event called off? Use Edit to mark it cancelled and keep the record.</span>
            <form method="POST" action="{{ route('hall.bookings.destroy', $booking) }}" style="margin:0"
                  data-confirm-title="Delete this booking?" data-confirm-what="{{ $booking->customer_name }} · {{ $booking->booking_date->format('d M Y') }}"
                  data-confirm-points='["The booking, its menu and its payment records are removed for good.","This cannot be undone."]'
                  data-confirm-ok="Yes, delete" data-confirm-tone="bad">
                @csrf @method('DELETE')
                <button type="submit" class="bk-b --del"><i class="bi bi-trash3"></i> Delete booking</button>
            </form>
        @endif
    </div>
</div>

@push('scripts')
<script>
// Came straight from the page the button names: go back in history, so the month, view and scroll position are kept.
document.querySelector('[data-back]')?.addEventListener('click', e => {
    if (e.ctrlKey || e.metaKey || e.shiftKey || history.length < 2) return;
    if (document.referrer.split('#')[0] === e.currentTarget.href.split('#')[0] && !location.hash) { e.preventDefault(); history.back(); }
});
</script>
@endpush
</x-admin-layout>
