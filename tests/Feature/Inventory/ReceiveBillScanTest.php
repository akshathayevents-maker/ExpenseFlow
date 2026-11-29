<?php

use App\Services\HtmlPdfRenderer;
use App\Services\Inventory\BillMatchService;
use App\Services\Inventory\PurchaseService;
use App\Services\InvoiceOCRService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function scanPurchase(): array
{
    $admin = icUser('admin');
    test()->actingAs($admin);
    $rice = icItem('Rice', 'kg', 0);
    $dal = icItem('Toor Dal', 'kg', 0);
    $oil = icItem('Sunflower Oil', 'litre', 0);
    $svc = app(PurchaseService::class);
    $p = $svc->save(['purchase_date' => now()->toDateString(), 'supplier_name' => 'Shop', 'lines' => [
        ['inventory_item_id' => $rice->id, 'quantity' => 50, 'unit' => 'kg', 'rate' => 60],
        ['inventory_item_id' => $dal->id, 'quantity' => 10, 'unit' => 'kg', 'rate' => 120],
        ['inventory_item_id' => $oil->id, 'quantity' => 5, 'unit' => 'litre', 'rate' => 150],
    ]], $admin, null, true);
    $svc->approve($p, $admin);

    return [$admin, $p->fresh('items'), $rice, $dal, $oil];
}

it('matches bill lines to ordered items and reports differences', function () {
    [, $p, $rice, $dal] = scanPurchase();
    $out = app(BillMatchService::class)->match($p, ['invoice_number' => 'B-77', 'total_amount' => 4300, 'items' => [
        ['item_name' => 'RICE', 'quantity' => 50, 'unit_price' => 62, 'total' => 3100],
        ['item_name' => 'Tur dal', 'quantity' => 10, 'unit_price' => 0, 'total' => 1200],
        ['item_name' => 'Sugar', 'quantity' => 2, 'unit_price' => 45],
    ]]);

    $m = collect($out['matches'])->keyBy('item');
    expect($out['bill_number'])->toBe('B-77')
        ->and($m['Rice']['rate'])->toBe(62.0)->and($m['Rice']['quantity'])->toBe(50.0)
        ->and($m['Toor Dal']['rate'])->toBe(120.0)          // derived from total / qty
        ->and($out['not_on_bill'])->toBe(['Sunflower Oil'])
        ->and($out['unmatched'][0]['name'])->toBe('Sugar');
});

it('suggests a catalogue item for bill lines that are not on the order', function () {
    [, $p] = scanPurchase();
    $sugar = icItem('Sugar', 'kg', 0);
    $out = app(BillMatchService::class)->match($p, ['items' => [
        ['item_name' => 'SUGAR', 'quantity' => 2, 'unit_price' => 0, 'total' => 90],
        ['item_name' => 'Zqxw Unknown', 'quantity' => 1, 'unit_price' => 10],
    ]]);

    expect($out['unmatched'][0]['suggest'])->toBe(['id' => $sugar->id, 'name' => 'Sugar', 'unit' => 'kg'])
        ->and($out['unmatched'][0]['rate'])->toBe(45.0)          // derived from total / qty
        ->and($out['unmatched'][1]['suggest'])->toBeNull();
});

it('scan endpoint runs OCR, saves nothing and needs receive permission', function () {
    Storage::fake('private');
    [$admin, $p] = scanPurchase();
    $this->mock(InvoiceOCRService::class)->shouldReceive('extract')->andReturn(['invoice_number' => 'X1', 'total_amount' => 3000, 'ocr_message' => null,
        'items' => [['item_name' => 'Rice', 'quantity' => 50, 'unit_price' => 60]]]);

    $this->actingAs($admin)->post(route('inventory.purchases.receive-scan', $p), ['bill_file' => UploadedFile::fake()->create('bill.pdf', 50, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('bill_number', 'X1')->assertJsonPath('matches.0.item', 'Rice');
    expect(Storage::disk('private')->allFiles())->toBe([])
        ->and($p->receipts()->count())->toBe(0);

    $this->actingAs($admin)->post(route('inventory.purchases.receive-scan', $p), [], ['Accept' => 'application/json'])->assertStatus(422);
    $this->actingAs(icUser())->post(route('inventory.purchases.receive-scan', $p), ['bill_file' => UploadedFile::fake()->create('b.pdf', 50, 'application/pdf')], ['Accept' => 'application/json'])->assertForbidden();
});

it('renders the shop order PDF without our rates unless asked, for viewers only', function () {
    [$admin, $p] = scanPurchase();
    $this->mock(HtmlPdfRenderer::class)->shouldReceive('render')->andReturnUsing(fn ($html) => $html);

    $html = $this->actingAs($admin)->get(route('inventory.purchases.order-pdf', $p))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    expect($html)->toContain($p->reference())->toContain('Rice')->toContain('Rate ₹ (shop)')->not->toContain('60.00');

    $withRates = $this->actingAs($admin)->get(route('inventory.purchases.order-pdf', [$p, 'rates' => 1, 'download' => 1]))
        ->assertHeader('Content-Disposition', 'attachment; filename="Order-'.$p->reference().'.pdf"')->getContent();
    expect($withRates)->toContain('60.00');

    $this->actingAs($admin)->get(route('inventory.purchases.show', $p))->assertOk()->assertSee('Send this order to the shop')->assertSee('wa.me', false);
});

it('lets the buyer (purchase creator) receive and price, but not other employees', function () {
    [$admin, $p] = scanPurchase();
    $buyer = icUser();
    $p->forceFill(['created_by' => $buyer->id])->save();

    expect($buyer->can('receive', $p))->toBeTrue()
        ->and($buyer->can('price', $p))->toBeTrue()
        ->and(icUser()->can('receive', $p))->toBeFalse();
    $this->actingAs($buyer)->get(route('inventory.purchases.receive-form', $p))->assertOk()->assertSee('Rate on bill');
});

it('puts the buyer\'s goods to receive on their employee dashboard', function () {
    [, $p] = scanPurchase();
    $buyer = icUser();
    $p->forceFill(['created_by' => $buyer->id])->save();
    $other = icUser();
    foreach ([$buyer, $other] as $u) {   // the dashboard opens only after today's attendance is marked
        \App\Models\EmployeeAttendance::create(['user_id' => $u->id, 'attendance_date' => app(\App\Services\EmployeeAttendanceService::class)->today()->toDateString(),
            'status' => 'present', 'marked_by' => $u->id, 'marked_at' => now(), 'source' => 'self']);
    }

    $this->actingAs($buyer)->get(route('employee.dashboard'))->assertOk()
        ->assertSee('To do now')->assertSee('Receive goods from Shop')->assertSee(route('inventory.purchases.receive-form', $p), false)
        ->assertSee('Today in the kitchen')->assertSee('Waiting for approval');
    $this->actingAs($other)->get(route('employee.dashboard'))->assertOk()->assertSee('All caught up');
});
