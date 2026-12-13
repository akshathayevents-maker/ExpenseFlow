<?php

use App\Services\Inventory\GoodsReceiptService;
use App\Services\Inventory\LossControlReportService;
use App\Services\Inventory\MaterialRequestService;
use App\Services\Inventory\PurchaseService;
use App\Services\InventoryService;

function lcScenario(): array
{
    $admin = icUser('admin');
    $store = icUser('employee', true);
    $a = icUser();
    $b = icUser();
    test()->actingAs($admin); // AuditLogService records the signed-in user
    $rice = icItem('Rice', 'kg', 0);
    $svc = app(PurchaseService::class);
    $gr = app(GoodsReceiptService::class);
    foreach ([60, 61, 59, 90] as $rate) {   // 90 is an outlier
        $p = $svc->save(['purchase_date' => now()->toDateString(), 'supplier_name' => 'Shop '.$rate,
            'lines' => [['inventory_item_id' => $rice->id, 'quantity' => 50, 'unit' => 'kg', 'rate' => $rate]]], $a, null, true);
        $svc->approve($p, $admin);
        $gr->receive($p, [$p->items->first()->id => ['received' => 50]], $store);
    }
    $mr = app(MaterialRequestService::class);
    $mk = function ($user, $qty, $guests, $source = 'other') use ($mr, $rice, $admin, $store) {
        $r = $mr->save(['source' => $source, 'department' => 'kitchen', 'purpose' => 'x', 'required_date' => now()->subDay()->toDateString(),
            'guest_count' => $guests, 'lines' => [['inventory_item_id' => $rice->id, 'quantity' => $qty, 'unit' => 'kg']]], $user, null, true);
        $mr->approve($r, $admin);
        $mr->handover($r, $store, $user->id, null);

        return $r;
    };
    $r1 = $mk($a, 10, 100);
    $r2 = $mk($a, 10, 100);
    $r3 = $mk($b, 30, 100);
    $mr->reconcile($r1, $a, [$r1->items->first()->id => ['consumed' => 9, 'wasted' => 1, 'wastage_reason' => 'spill']]);
    $inv = app(InventoryService::class);
    foreach ([1, 2, 3] as $i) {
        $inv->post($rice, -0.5, 'correction', $admin, ['notes' => "recount {$i}"]);
    }

    return compact('admin', 'rice', 'a', 'b', 'r1', 'r3');
}

it('renders every report and the dashboard for management only', function () {
    $s = lcScenario();
    $this->actingAs($s['a'])->get(route('inventory.reports.index'))->assertForbidden();
    $this->actingAs($s['admin'])->get(route('inventory.reports.index'))->assertOk()->assertSee('Worth checking');
    foreach (array_keys(LossControlReportService::REPORTS) as $key) {
        $this->actingAs($s['admin'])->get(route('inventory.reports.show', $key))->assertOk();
    }
    $this->actingAs(icUser('manager'))->get(route('inventory.reports.show', ['report' => 'wastage', 'format' => 'csv']))
        ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $this->actingAs($s['admin'])->get(route('inventory.reports.show', 'no-such-report'))->assertNotFound();
});

it('highlights unusual prices, heavy requesters, unlinked issues, frequent adjustments and missing usage', function () {
    $s = lcScenario();
    $svc = app(LossControlReportService::class);
    $f = ['from' => now()->subDays(5)->toDateString(), 'to' => now()->addDay()->toDateString()];

    $price = collect($svc->run('price-history', $f)['rows']);
    expect($price->where('_flag', true)->pluck('supplier')->all())->toBe(['Shop 90']);

    $emp = collect($svc->run('employee-requests', $f)['rows']);
    expect($emp->firstWhere('employee', $s['b']->name)['_flag'])->toBeTrue()
        ->and($emp->firstWhere('employee', $s['a']->name)['_flag'])->toBeFalse();

    $signals = collect($svc->signals($f))->keyBy('report');
    expect($signals['material-issues']['count'])->toBe(3)   // all three were "other"
        ->and($signals['adjustments']['count'])->toBe(1)
        ->and($signals['reconciliation']['count'])->toBe(2); // r2, r3 handed over yesterday, usage not recorded

    $waste = collect($svc->run('wastage', $f)['rows']);
    expect($waste)->toHaveCount(1)->and($waste->first()['reason'])->toBe('spill');

    $item = collect($svc->run('movements', $f + ['item_id' => $s['rice']->id])['rows']);
    expect($item->count())->toBe(4 + 3 + 3);   // receipts + issues + corrections
});

it('shows the movements report as a day-grouped ledger with value summary', function () {
    $s = lcScenario();
    $this->actingAs($s['admin'])->get(route('inventory.reports.show', 'movements'))
        ->assertOk()
        ->assertSee('Stock movements')->assertSee('Net stock value')->assertSee('Most moved items')
        ->assertSee('Rice')->assertSee('mv-day', false)->assertSee('₹13,500', false);   // received: 50 kg × (60+61+59+90)
    $this->actingAs($s['admin'])->get(route('inventory.reports.show', ['movements', 'format' => 'csv']))->assertOk();
});

it('shows the purchases behind each day, totals and the period before', function () {
    $s = lcScenario();
    $page = $this->actingAs($s['admin'])->get(route('inventory.reports.show', 'daily-purchases'))->assertOk()
        ->assertSee('Amount spent each day')->assertSee('Day by day')->assertSee('Shop 90')->assertSee('PO-0000')
        ->assertSee('₹13,500')          // 50 kg × (60 + 61 + 59 + 90)
        ->assertSee('everything has arrived')->assertSee('nothing in the 30 days before');
    expect(substr_count($page->getContent(), 'class="rs-bill '))->toBe(4);

    $ctx = app(LossControlReportService::class)->purchaseContext(['from' => now('Asia/Kolkata')->addDay()->toDateString(), 'to' => now('Asia/Kolkata')->addDays(2)->toDateString()]);
    expect($ctx['days'])->toBe(2)->and($ctx['previous'])->toBe(13500.0)->and($ctx['suppliers'])->toBe([]);

    // the CSV keeps only the declared columns
    $csv = $this->get(route('inventory.reports.show', ['daily-purchases', 'format' => 'csv']))->streamedContent();
    expect(strtok($csv, "\n"))->toBe('Date,Purchases,Lines,"Amount ₹","Received value ₹"');
    $this->get(route('inventory.reports.show', ['daily-purchases', 'from' => '2020-01-01', 'to' => '2020-01-31']))->assertOk()->assertSee('Nothing in this period');
});
