<?php

use App\Models\BookingPayment;
use App\Models\HallBooking;
use App\Services\BusinessInsightsService;

it('computes money in / out, plates and receivables for a period and renders the insights page', function () {
    $admin = icUser('admin');
    $b = HallBooking::create(baseBookingData(['status' => 'confirmed', 'booking_type' => 'hall_food', 'booking_date' => now()->subDays(2)->toDateString(),
        'number_of_people' => 100, 'total_amount' => 50000, 'customer_name' => 'Karthik']));
    BookingPayment::create(['hall_booking_id' => $b->id, 'recorded_by' => $admin->id, 'amount' => 20000, 'payment_method' => 'cash', 'payment_type' => 'advance', 'paid_at' => now()->subDays(3)->toDateString()]);

    $svc = app(BusinessInsightsService::class);
    $p = $svc->period('quarter');
    $s = $svc->summary($p['from'], $p['to']);
    expect($s['revenue'])->toBe(50000.0)->and($s['collected'])->toBe(20000.0)->and($s['hall_plates'])->toBe(100)
        ->and($svc->position()['receivable'])->toBe(30000.0)
        ->and($svc->trend())->toHaveCount(12);

    $this->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'quarter']))->assertOk()
        ->assertSee('Business insights')->assertSee('Karthik')->assertSee('Biggest unpaid bookings')->assertSee('Material cost / plate');
    $this->actingAs($admin)->get(route('admin.analytics.index', ['period' => 'nope']))->assertSessionHasErrors('period');
    $this->actingAs(icUser())->get(route('admin.analytics.index'))->assertForbidden();
});

it('shows the reports centre with every report area and this month at a glance', function () {
    $this->actingAs(icUser('admin'))->get(route('admin.reports.index'))->assertOk()
        ->assertSee('Every report in one place')->assertSee('Hall & events')->assertSee('Kitchen & meals')->assertSee('Store & purchases')
        ->assertSee('Expenses & wallets')->assertSee(route('inventory.reports.show', 'wastage'), false)->assertSee(route('admin.reports.ledger'), false);
});
