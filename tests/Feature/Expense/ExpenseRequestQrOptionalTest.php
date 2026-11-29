<?php

use App\Http\Requests\Expense\StoreExpenseRequestRequest;
use Illuminate\Support\Facades\Validator;

// Saving an employee expense needs PostgreSQL (expense_category_id is made nullable by a pgsql-only migration),
// so this checks the rule itself: the QR / bill upload is optional since 2026-11-29.
it('does not require the QR / bill upload on an employee expense request', function () {
    $rules = (new StoreExpenseRequestRequest)->rules();

    expect(Validator::make(['title' => 'Vegetables', 'amount' => 250], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['title' => '', 'amount' => 250], $rules)->passes())->toBeFalse();
});
