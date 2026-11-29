<?php

use App\Models\HallBooking;
use App\Models\MealPlan;
use App\Models\Recipe;

function kitchenBooking(): HallBooking
{
    $plan = MealPlan::create(['name' => 'Tiffin', 'category' => 'standard', 'price_per_person' => 200, 'is_active' => true, 'description' => "Idly\nRava Upma"]);

    return HallBooking::create([
        'booking_type' => 'food_only', 'created_by' => icUser('manager')->id, 'meal_plan_id' => $plan->id,
        'customer_name' => 'Kumar Family', 'customer_mobile' => '9876543210', 'event_type' => 'wedding',
        'booking_date' => '2026-12-05', 'start_time' => '18:30', 'end_time' => '22:00',
        'number_of_people' => 150, 'has_dinner' => true, 'hall_cost' => 0, 'total_amount' => 30000,
        'payment_status' => 'pending', 'status' => 'confirmed',
    ]);
}

it('shows expandable booking cards with the menu items and recipe links', function () {
    $b = kitchenBooking();
    $r = Recipe::create(['name' => 'Idly', 'yield_per_batch' => 10, 'yield_unit' => 'kg', 'is_active' => true, 'version' => 1, 'created_by' => icUser('admin')->id]);

    $this->actingAs(icUser('manager'))
        ->get(route('hall.bookings.kitchen', ['date' => '2026-12-05']))
        ->assertOk()
        ->assertSee('data-kit-card', false)
        ->assertSee('Kumar Family')
        ->assertSee('Idly')->assertSee('Rava Upma')->assertSee('2 items')
        ->assertSee(route('kitchen.recipes.show', $r), false)
        ->assertSee(route('hall.bookings.menu.edit', $b), false)
        ->assertSee('hall_booking_id='.$b->id, false);
});

it('prefers the final menu and hides removed dishes', function () {
    $b = kitchenBooking();
    $b->menuItems()->create(['name' => 'Paneer Butter Masala', 'meal_type' => 'dinner', 'change_type' => 'added', 'is_removed' => false]);
    $b->menuItems()->create(['name' => 'Rava Upma', 'meal_type' => 'dinner', 'change_type' => 'removed', 'is_removed' => true]);

    $this->actingAs(icUser('admin'))
        ->get(route('hall.bookings.kitchen', ['date' => '2026-12-05']))
        ->assertOk()->assertSee('Paneer Butter Masala')->assertSee('Dinner')
        // removed dishes are not in the dish list — only named in the customization note
        ->assertSee('Removed: Rava Upma')->assertDontSee('instead of Rava Upma');
    $html = $this->get(route('hall.bookings.kitchen', ['date' => '2026-12-05']))->getContent();
    expect(substr_count($html, 'Rava Upma'))->toBe(1);
});

it('falls back to today for an invalid date and blocks employees', function () {
    $this->actingAs(icUser('admin'))->get(route('hall.bookings.kitchen', ['date' => 'bogus']))->assertOk();
    $this->actingAs(icUser('employee'))->get(route('hall.bookings.kitchen'))->assertForbidden();
});

it('shows corporate meal-register entries for the day, counted in the meal totals', function () {
    $mgr = icUser('manager');
    $client = \App\Models\MealClient::create(['name' => 'Stan Meds', 'active' => true, 'created_by' => $mgr->id]);
    $e = \App\Models\MealEntry::create(['meal_client_id' => $client->id, 'entry_date' => '2026-12-05', 'created_by' => $mgr->id]);
    $e->items()->createMany([
        ['meal_type' => 'breakfast', 'planned_count' => 50, 'sort_order' => 1],
        ['meal_type' => 'lunch', 'planned_count' => 65, 'sort_order' => 2],
    ]);
    $other = \App\Models\MealEntry::create(['meal_client_id' => $client->id, 'entry_date' => '2026-12-06', 'created_by' => $mgr->id]);
    $other->items()->create(['meal_type' => 'dinner', 'planned_count' => 10, 'sort_order' => 1]);

    $html = $this->actingAs($mgr)->get(route('hall.bookings.kitchen', ['date' => '2026-12-05']))->assertOk()
        ->assertSee('Stan Meds')->assertSee('Daily corporate meals')->assertDontSee('not entered yet')
        ->assertSee(route('meal-register.entries.show', $e), false)
        ->assertSee('meal_entry_id='.$e->id, false)->getContent();
    expect(substr_count($html, 'data-meal-entry='))->toBe(1);

    // only corporate meals / hall-only filters
    $this->get(route('hall.bookings.kitchen', ['date' => '2026-12-05', 'catering_type' => 'corporate']))->assertSee('Stan Meds');
    $this->get(route('hall.bookings.kitchen', ['date' => '2026-12-05', 'catering_type' => 'hall']))->assertDontSee('Stan Meds');
});

it('flags active corporate clients with no register entry for the day', function () {
    $mgr = icUser('manager');
    $fed = \App\Models\MealClient::create(['name' => 'Stan Meds', 'active' => true, 'created_by' => $mgr->id]);
    \App\Models\MealClient::create(['name' => 'Saravana Corp', 'active' => true, 'created_by' => $mgr->id]);
    \App\Models\MealClient::create(['name' => 'Old Client', 'active' => false, 'created_by' => $mgr->id]);
    $e = \App\Models\MealEntry::create(['meal_client_id' => $fed->id, 'entry_date' => '2026-12-05', 'created_by' => $mgr->id]);
    $e->items()->create(['meal_type' => 'lunch', 'planned_count' => 40, 'sort_order' => 1]);

    $this->actingAs($mgr)->get(route('hall.bookings.kitchen', ['date' => '2026-12-05']))->assertOk()
        ->assertSee('1 client not entered yet')->assertSee('Saravana Corp')->assertDontSee('Old Client');
    $this->get(route('hall.bookings.kitchen', ['date' => '2026-12-05', 'catering_type' => 'hall']))->assertDontSee('not entered yet');
});

it('gives employees a read-only kitchen schedule with recipe links to the calculator', function () {
    $b = kitchenBooking();
    $r = Recipe::create(['name' => 'Idly', 'yield_per_batch' => 10, 'yield_unit' => 'kg', 'is_active' => true, 'version' => 1, 'created_by' => icUser('admin')->id]);
    $emp = icUser('employee');
    \App\Models\EmployeeAttendance::create(['user_id' => $emp->id, 'attendance_date' => today(), 'status' => 'present', 'marked_by' => $emp->id, 'marked_at' => now(), 'source' => 'self']);

    $res = $this->actingAs($emp)->get(route('employee.kitchen.schedule', ['date' => '2026-12-05']));
    $res->assertOk()->assertSee('Kumar Family')->assertSee('Idly')
        ->assertSee(e(route('employee.kitchen.calculator', ['recipe' => $r->id, 'people' => 150, 'from' => '2026-12-05'])), false)
        ->assertSee('hall_booking_id='.$b->id, false)
        ->assertDontSee(route('hall.bookings.show', $b), false)
        ->assertDontSee(route('hall.bookings.menu.edit', $b), false)
        ->assertDontSee(route('kitchen.recipes.show', $r), false);
    // the staff page itself stays manager/admin only
    $this->get(route('hall.bookings.kitchen'))->assertForbidden();
});

it('hides inactive recipes from employees and sends the calculator back to the schedule day', function () {
    kitchenBooking();
    $r = Recipe::create(['name' => 'Rava Upma', 'yield_per_batch' => 10, 'yield_unit' => 'kg', 'is_active' => false, 'version' => 1, 'created_by' => icUser('admin')->id]);
    $emp = icUser('employee');
    \App\Models\EmployeeAttendance::create(['user_id' => $emp->id, 'attendance_date' => today(), 'status' => 'present', 'marked_by' => $emp->id, 'marked_at' => now(), 'source' => 'self']);

    $this->actingAs($emp)->get(route('employee.kitchen.schedule', ['date' => '2026-12-05']))->assertOk()
        ->assertSee('Rava Upma')->assertDontSee('recipe='.$r->id, false);
    // managers still see the link (they can open inactive recipes)
    $this->actingAs(icUser('manager'))->get(route('hall.bookings.kitchen', ['date' => '2026-12-05']))
        ->assertSee(route('kitchen.recipes.show', $r), false);

    $this->actingAs($emp)->get(route('employee.kitchen.calculator', ['from' => '2026-12-05']))->assertOk()
        ->assertSee(e(route('employee.kitchen.schedule', ['date' => '2026-12-05'])), false)->assertSee('Kitchen schedule');
    $this->get(route('employee.kitchen.calculator', ['from' => 'bad']))->assertSee(route('employee.dashboard'), false);
});
