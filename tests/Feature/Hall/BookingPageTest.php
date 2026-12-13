<?php

use App\Models\HallBooking;
use Carbon\Carbon;

function pageBooking(array $extra = []): HallBooking
{
    return HallBooking::create(array_merge([
        'booking_type' => 'food_only', 'service_location' => 'Ondipudur', 'created_by' => icUser('manager')->id,
        'customer_name' => 'Kumar Family', 'customer_mobile' => '9876543210', 'event_type' => 'wedding',
        'booking_date' => '2026-12-20', 'start_time' => '18:30', 'end_time' => '22:00',
        'number_of_people' => 150, 'has_dinner' => true, 'hall_cost' => 0, 'total_amount' => 30000,
        'payment_status' => 'pending', 'status' => 'confirmed',
    ], $extra));
}

function backButton(string $html): array
{
    preg_match('/<a href="([^"]+)" class="bk-back" data-back>.*?<\/i>\s*([^<]+)<\/a>/s', $html, $m);

    return [html_entity_decode($m[1] ?? ''), trim($m[2] ?? '')];
}

it('goes back to the page the booking was opened from and remembers it', function () {
    $b = pageBooking();
    $other = pageBooking(['customer_name' => 'Other']);
    $this->actingAs(icUser('manager'));
    $open = fn (HallBooking $x, array $h = []) => backButton($this->get(route('hall.bookings.show', $x), $h)->assertOk()->getContent());

    expect($open($b))->toBe([route('hall.bookings.index'), 'Hall bookings'])
        ->and($open($b, ['referer' => route('hall.bookings.calendar')]))->toBe([route('hall.bookings.calendar'), 'Calendar'])
        ->and($open($b, ['referer' => route('hall.bookings.edit', $b)]))->toBe([route('hall.bookings.calendar'), 'Calendar'])   // edit, then back
        ->and($open($b, ['referer' => route('hall.bookings.show', $b)]))->toBe([route('hall.bookings.calendar'), 'Calendar'])   // after a payment
        ->and($open($other))->toBe([route('hall.bookings.index'), 'Hall bookings']);                                            // remembered per booking

    $filtered = route('hall.bookings.index', ['status' => 'confirmed']);
    expect($open($b, ['referer' => $filtered]))->toBe([$filtered, 'Hall bookings']);
});

it('never sends the back button to another site or an unknown address', function () {
    $b = pageBooking();
    $this->actingAs(icUser('manager'));
    foreach (['https://evil.example/hall/bookings/calendar', url('/').'.evil.example/hall/bookings/calendar', url('/no-such-page'), 'not a url'] as $referer) {
        expect(backButton($this->get(route('hall.bookings.show', $b), ['referer' => $referer])->assertOk()->getContent()))
            ->toBe([route('hall.bookings.index'), 'Hall bookings']);
    }
});

it('says live only on the event day, using Indian time', function () {
    $b = pageBooking();
    $this->actingAs(icUser('manager'));

    $this->travelTo(Carbon::parse('2026-12-18 19:00', 'Asia/Kolkata'));   // same clock time, two days early
    $this->get(route('hall.bookings.show', $b))->assertSee('In 2 days')->assertDontSee('Live now');
    $this->travelTo(Carbon::parse('2026-12-20 19:00', 'Asia/Kolkata'));
    $this->get(route('hall.bookings.show', $b))->assertSee('Live now');
    $this->travelTo(Carbon::parse('2026-12-20 22:30', 'Asia/Kolkata'));
    $this->get(route('hall.bookings.show', $b))->assertSee('Finished today')->assertDontSee('Live now');
});

it('never shows a booking as fully paid while money is due', function () {
    $b = pageBooking(['total_amount' => 46122, 'payment_status' => 'paid']);
    $mgr = icUser('manager');
    $b->payments()->create(['recorded_by' => $mgr->id, 'amount' => 46000, 'payment_method' => 'upi', 'payment_type' => 'balance', 'paid_at' => '2026-12-01']);

    $this->actingAs($mgr)->get(route('hall.bookings.show', $b))->assertOk()
        ->assertSee('₹122 due')->assertSee('99% received')->assertSee('Part paid')->assertDontSee('Paid in full')->assertSee('id="record-payment"', false);

    $this->post(route('hall.bookings.payments.add', $b), ['amount' => 122, 'payment_method' => 'cash', 'payment_type' => 'balance', 'paid_at' => '2026-12-02'])->assertSessionHasNoErrors();
    $this->get(route('hall.bookings.show', $b))->assertSee('Paid in full')->assertSee('100% received')->assertDontSee('id="record-payment"', false);
});

it('shows a cancelled booking without asking for money or materials', function () {
    $b = pageBooking(['status' => 'cancelled']);
    $this->actingAs(icUser('manager'))->get(route('hall.bookings.show', $b))->assertOk()
        ->assertDontSee('id="record-payment"', false)->assertDontSee('Collect payment')->assertDontSee('hall_booking_id='.$b->id, false);
});
