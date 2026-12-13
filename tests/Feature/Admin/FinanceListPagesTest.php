<?php

use App\Models\AuditLog;
use App\Models\DailyClosing;
use App\Models\ExpenseCategory;
use App\Models\ExpenseRequest;
use App\Models\User;
use App\Services\WalletService;

function auditRow(User $u, string $action, string $module, string $utc, array $extra = []): AuditLog
{
    $log = AuditLog::create(['user_id' => $u->id, 'action' => $action, 'module' => $module, 'reference_id' => 7, ...$extra]);
    AuditLog::whereKey($log->id)->update(['created_at' => $utc]);

    return $log;
}

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Asha Admin']);
    $this->actingAs($this->admin);
});

test('audit log shows Indian time and filters by the Indian day', function () {
    auditRow($this->admin, 'updated', 'vendor', '2026-03-09 20:00:00', ['reference_label' => 'Late Night Shop']);   // 10 Mar 01:30 AM in India
    auditRow($this->admin, 'updated', 'vendor', '2026-03-10 19:00:00', ['reference_label' => 'Next Day Shop']);     // 11 Mar 12:30 AM in India

    $this->get(route('admin.audit-logs.index', ['from' => '2026-03-10', 'to' => '2026-03-10']))->assertOk()
        ->assertSee('Late Night Shop')->assertSee('01:30 AM')->assertSee('Tue, 10 Mar 2026')->assertDontSee('Next Day Shop');

    $csv = $this->get(route('admin.audit-logs.index', ['from' => '2026-03-10', 'to' => '2026-03-10', 'export' => 1]))->assertOk()->streamedContent();
    expect($csv)->toContain('10 Mar 2026')->toContain('01:30 AM')->not->toContain('Next Day Shop');
});

test('audit log quick groups and search narrow the list while the tiles keep their numbers', function () {
    auditRow($this->admin, 'deleted', 'vendor', '2026-03-10 05:00:00', ['reference_label' => 'Gone Traders']);
    auditRow($this->admin, 'approved', 'purchase', '2026-03-10 06:00:00', ['reference_label' => 'PO-00099', 'reference_id' => 99]);

    $html = $this->get(route('admin.audit-logs.index', ['group' => 'critical']))->assertOk()->assertSee('Gone Traders')->assertDontSee('PO-00099')->getContent();
    expect($html)->toMatch('/data-k="all".*?<strong>2<\/strong>/s')->toMatch('/data-k="ok".*?<strong>1<\/strong>/s');
    $this->get(route('admin.audit-logs.index', ['q' => '#99']))->assertOk()->assertSee('PO-00099')->assertDontSee('Gone Traders');
    $this->get(route('admin.audit-logs.index', ['q' => 'gone']))->assertOk()->assertSee('Gone Traders')->assertDontSee('PO-00099');
    $this->get(route('admin.audit-logs.index', ['from' => 'not-a-date']))->assertSessionHasErrors('from');
});

test('audit log shows before and after side by side and escapes stored values', function () {
    auditRow($this->admin, 'updated', 'vendor', '2026-03-10 05:00:00', [
        'old_values' => ['name' => 'Old Shop', 'phone' => '1', 'city' => 'A', 'active' => true],
        'new_values' => ['name' => '<script>x</script>', 'phone' => '1', 'city' => 'A', 'active' => false]]);

    $this->get(route('admin.audit-logs.index'))->assertOk()->assertSee('Before')->assertSee('After')->assertSee('Old Shop')
        ->assertDontSee('<script>x</script>', false)->assertSee('&lt;script&gt;x&lt;/script&gt;', false);
});

test('daily closing flags a recent day where money moved but nobody closed it', function () {
    $cat = ExpenseCategory::create(['name' => 'Fuel', 'is_active' => true]);
    $day = today()->subDays(3);
    $e = ExpenseRequest::create(['title' => 'Diesel', 'expense_category_id' => $cat->id, 'requested_by' => $this->admin->id, 'amount' => 750, 'status' => 'approved']);
    ExpenseRequest::whereKey($e->id)->update(['created_at' => $day->copy()->setTime(10, 0)]);

    $this->get(route('admin.daily-closings.index'))->assertOk()->assertSee('1 day with money moved but not closed')
        ->assertSee('data-s="missed"', false)->assertSee(route('admin.daily-closings.create', ['date' => $day->toDateString()]), false);

    DailyClosing::create(['date' => $day->toDateString(), 'status' => 'draft', 'expense_total' => 750, 'payment_total' => 0, 'expense_count' => 1, 'created_by' => $this->admin->id]);
    $this->get(route('admin.daily-closings.index'))->assertOk()->assertDontSee('data-s="missed"', false)->assertSee('draft to review');
    // the tabs keep their numbers when another status is picked
    $html = $this->get(route('admin.daily-closings.index', ['status' => 'verified']))->assertOk()->assertSee('No closings match')->getContent();
    expect($html)->toMatch('/Draft <b>1<\/b>/');
});

test('never-used wallets are marked as such and listed last', function () {
    $new = User::factory()->create(['role' => 'employee', 'name' => 'Aaa Newcomer']);
    $low = User::factory()->create(['role' => 'employee', 'name' => 'Zzz Lowman']);
    $svc = app(WalletService::class);
    $svc->getOrCreate($new);
    $svc->credit($svc->getOrCreate($low), 100, 'Advance', $this->admin);

    $html = $this->get(route('admin.wallets.index'))->assertOk()->assertSee('1 never used')->getContent();
    expect(strpos($html, 'Zzz Lowman'))->toBeLessThan(strpos($html, 'Aaa Newcomer'))
        ->and($html)->toContain('data-state="critical"')->toContain('data-state="unused"');
});

test('a rejected wallet entry reopens for the same person with what was typed', function () {
    $e = User::factory()->create(['role' => 'employee']);
    $w = app(WalletService::class)->getOrCreate($e);

    $this->from(route('admin.wallets.index'))->post(route('admin.wallets.transact', $e), ['type' => 'debit', 'amount' => 0, 'notes' => 'Typed note', 'wallet_user' => $e->id])
        ->assertRedirect(route('admin.wallets.index'))->assertSessionHasErrors('amount');
    $this->get(route('admin.wallets.index'))->assertOk()->assertSee('Typed note')
        ->assertSee('name="wallet_user" id="fundModalUser" value="'.$e->id.'"', false);
    expect((float) $w->fresh()->balance)->toBe(0.0)->and($w->transactions()->count())->toBe(0);
});
