<?php

it('lists stocked items first and filters by status, search and category without losing items', function () {
    $store = icUser('employee', true);
    icItem('Almonds', 'kg', 0);
    icItem('Rice', 'kg', 25, 5);
    icItem('Rava', 'kg', 2, 5);

    $html = $this->actingAs($store)->get(route('inventory.stock'))->assertOk()
        ->assertSee('In stock')->assertSee('Low / out')->assertSee('<span data-count>3</span> of 3', false)->getContent();
    expect(strpos($html, 'Rice'))->toBeLessThan(strpos($html, 'Almonds'));   // stocked before never-stocked

    // server-side filters still work (links / no JavaScript): non-matching rows are rendered hidden
    $this->get(route('inventory.stock', ['show' => 'low']))->assertOk()->assertSee('<span data-count>2</span>', false);
    $this->get(route('inventory.stock', ['show' => 'in']))->assertOk()->assertSee('<span data-count>2</span>', false);
    $this->get(route('inventory.stock', ['q' => 'ric']))->assertOk()->assertSee('<span data-count>1</span>', false);
    $this->get(route('inventory.stock', ['show' => 'bogus']))->assertOk()->assertSee('<span data-count>3</span>', false);

    $this->actingAs(icUser())->get(route('inventory.stock'))->assertForbidden();
});

it('has an out-of-stock tile and category counts', function () {
    $store = icUser('employee', true);
    icItem('Rice', 'kg', 10);
    icItem('Almonds', 'kg', 0);
    $this->actingAs($store)->get(route('inventory.stock', ['show' => 'out']))->assertOk()
        ->assertSee('Out of stock')->assertSee('data-k="out"', false)->assertSee('<span data-count>1</span>', false);
});

it('separates items that ran out from items never stocked', function () {
    $admin = icUser('admin');
    icItem('Saffron', 'g', 0);
    $rice = icItem('Rice', 'kg', 0);
    \App\Models\InventoryTransaction::create(['inventory_item_id' => $rice->id, 'type' => 'adjustment', 'quantity' => 5,
        'balance_before' => 5, 'balance_after' => 0, 'created_by' => $admin->id]);

    $this->actingAs($admin)->get(route('inventory.stock'))->assertOk()
        ->assertSee('1 ran out · 1 never stocked')->assertSee('Never stocked')->assertSee('2 of 2</b> items have no minimum level', false);
    $this->get(route('inventory.stock', ['show' => 'ranout']))->assertOk()->assertSee('<span data-count>1</span>', false);
});

it('filters requests that exceed the available stock', function () {
    $rice = icItem('Rice', 'kg', 2);
    icItem('Rava', 'kg', 50);
    $this->actingAs(icUser())->post(route('inventory.material-requests.store'), [
        'source' => 'other', 'department' => 'kitchen', 'purpose' => 'Staff breakfast', 'action' => 'submit',
        'required_date' => now('Asia/Kolkata')->addDay()->toDateString(), 'preparation_name' => 'Upma', 'guest_count' => 50,
        'lines' => [['inventory_item_id' => $rice->id, 'quantity' => 5, 'unit' => 'kg']],
    ])->assertSessionHasNoErrors();

    $this->actingAs(icUser('admin'))->get(route('inventory.stock', ['show' => 'short']))->assertOk()
        ->assertSee('<span data-count>1</span>', false)->assertSee('3 short');
});

it('shows stock value to admin only', function () {
    icItem('Rice', 'kg', 10)->update(['average_cost' => 1234]);

    $this->actingAs(icUser('admin'))->get(route('inventory.stock'))->assertOk()->assertSee('₹12,340');
    foreach ([icUser('manager'), icUser('employee', true)] as $user) {
        $this->actingAs($user)->get(route('inventory.stock'))->assertOk()->assertDontSee('12,340')->assertSee('Stock by category');
    }
});
