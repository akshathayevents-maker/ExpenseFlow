<?php

use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;

function saveOpening(array $rows)
{
    return test()->post(route('admin.inventory.opening.store'), ['rows' => json_encode($rows)]);
}

it('loads stock in hand and limits for many items through the ledger', function () {
    $admin = icUser('admin');
    icItem('Atta', 'kg', 5);   // in stock: not waiting for an opening balance, and must not stop the count
    [$rice, $oil, $salt] = [icItem('Rice'), icItem('Oil', 'litre'), icItem('Salt')];

    $this->actingAs($admin)->get(route('admin.inventory.opening.index'))->assertOk()->assertSee('Opening stock &amp; limits', false)
        ->assertSee('Not entered yet <em>3</em>', false);
    saveOpening([
        ['id' => $rice->id, 'seen' => 0, 'qty' => 120.5, 'min' => 25, 'max' => 300, 'cost' => 52],
        ['id' => $oil->id, 'min' => 10],
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.inventory.opening.index'));

    $rice->refresh();
    expect($rice->current_stock)->toBe(120.5)->and($rice->minimum_stock)->toBe(25.0)->and($rice->maximum_stock)->toBe(300.0)->and($rice->average_cost)->toBe(52.0);
    $t = InventoryTransaction::sole();
    expect($t->type)->toBe('opening')->and($t->balance_before)->toBe(0.0)->and($t->balance_after)->toBe(120.5)->and($t->created_by)->toBe($admin->id);
    expect($oil->refresh()->minimum_stock)->toBe(10.0)->and($oil->current_stock)->toBe(0.0)->and($salt->refresh()->minimum_stock)->toBe(0.0);
    expect(AuditLog::where('action', 'opening_stock')->count())->toBe(1);

    // the ledger screens understand the new type, and it is not reported as a correction
    $this->get(route('inventory.reports.show', 'movements'))->assertOk()->assertSee('Opening stock');
    $this->get(route('inventory.reports.show', 'adjustments'))->assertOk()->assertDontSee('Opening stock');
    $this->get(route('admin.inventory.items.show', $rice))->assertOk();
});

it('records a stock correction when the item already has movements', function () {
    $this->actingAs(icUser('admin'));
    $rice = icItem('Rice', 'kg', 10);

    saveOpening([['id' => $rice->id, 'seen' => 10, 'qty' => 8]])->assertSessionHasNoErrors();
    $t = InventoryTransaction::sole();
    expect($t->type)->toBe('adjustment')->and($t->signedQuantity())->toBe(-2.0)->and($rice->refresh()->current_stock)->toBe(8.0);

    // same number again: nothing to record
    saveOpening([['id' => $rice->id, 'seen' => 8, 'qty' => 8]])->assertSessionHasNoErrors();
    expect(InventoryTransaction::count())->toBe(1);
});

it('saves nothing when one row is stale, sent twice or wrong', function () {
    $this->actingAs(icUser('admin'));
    [$oil, $rice] = [icItem('Oil', 'litre'), icItem('Rice', 'kg', 10)];

    saveOpening([['id' => $oil->id, 'seen' => 0, 'qty' => 5], ['id' => $rice->id, 'seen' => 12, 'qty' => 9]])->assertSessionHasErrors('rows');
    expect(InventoryTransaction::count())->toBe(0)->and($oil->refresh()->current_stock)->toBe(0.0);

    saveOpening([['id' => $oil->id, 'seen' => 0, 'qty' => 5]])->assertSessionHasNoErrors();
    saveOpening([['id' => $oil->id, 'seen' => 0, 'qty' => 5]])->assertSessionHasErrors('rows');   // double submit
    expect($oil->refresh()->current_stock)->toBe(5.0);

    saveOpening([['id' => $rice->id, 'min' => 20, 'max' => 5]])->assertSessionHasErrors('rows');
    saveOpening([['id' => $rice->id, 'seen' => 10, 'qty' => -1]])->assertSessionHasErrors('rows.0.qty');
    saveOpening([['id' => $rice->id, 'min' => 1], ['id' => $rice->id, 'min' => 2]])->assertSessionHasErrors();
    saveOpening([])->assertSessionHasErrors('rows');
    $this->post(route('admin.inventory.opening.store'), ['rows' => 'not json'])->assertSessionHasErrors('rows');
    expect($rice->refresh()->minimum_stock)->toBe(0.0);

    $rice->update(['status' => 'inactive']);
    saveOpening([['id' => $rice->id, 'min' => 3]])->assertSessionHasErrors('rows');
});

it('gives a count sheet that can be filled in Excel', function () {
    $this->actingAs(icUser('admin'));
    $rice = icItem('Rice');
    $rice->update(['name_ta' => 'அரிசி']);
    icItem('=cmd()', 'kg');

    $csv = $this->get(route('admin.inventory.opening.sheet'))->assertOk()->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF".'ID,Item,"Tamil name"')->toContain($rice->id.',Rice,அரிசி')->toContain("'=cmd()");
});

it('is for admins only', function () {
    $item = icItem('Rice');
    foreach ([icUser('manager'), icUser('employee', true), icUser()] as $user) {
        $this->actingAs($user)->get(route('admin.inventory.opening.index'))->assertForbidden();
        $this->get(route('admin.inventory.opening.sheet'))->assertForbidden();
        saveOpening([['id' => $item->id, 'seen' => 0, 'qty' => 5]])->assertForbidden();
    }
    expect(InventoryItem::find($item->id)->current_stock)->toBe(0.0)->and(InventoryTransaction::count())->toBe(0);
});
