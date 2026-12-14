<?php

use App\Http\Controllers\Admin\AdvanceController as AdminAdvanceController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AttendanceRegularizationController as AdminAttendanceRegularizationController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DailyClosingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EmployeeSalaryController;
use App\Http\Controllers\Admin\ExpenseRequestController as AdminExpenseRequestController;
use App\Http\Controllers\Admin\Inventory\InventoryBillController;
use App\Http\Controllers\Admin\Inventory\InventoryCategoryController;
use App\Http\Controllers\Admin\Inventory\InventoryItemController;
use App\Http\Controllers\Admin\Inventory\OpeningStockController;
use App\Http\Controllers\Admin\Inventory\StockAlertController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\LeavePolicyController as AdminLeavePolicyController;
use App\Http\Controllers\Admin\LeavePolicyTemplateController as AdminLeavePolicyTemplateController;
use App\Http\Controllers\Admin\LeaveTypeController as AdminLeaveTypeController;
use App\Http\Controllers\Admin\OvertimeController as AdminOvertimeController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PurchasePlanController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Employee\AdvanceController as EmployeeAdvanceController;
use App\Http\Controllers\Employee\AttendanceController as EmployeeAttendanceController;
use App\Http\Controllers\Employee\AttendanceRegularizationController as EmployeeAttendanceRegularizationController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\Employee\ExpenseRequestController as EmployeeExpenseRequestController;
use App\Http\Controllers\Employee\KitchenController as EmployeeKitchenController;
use App\Http\Controllers\Employee\LeaveController as EmployeeLeaveController;
use App\Http\Controllers\Employee\OvertimeController as EmployeeOvertimeController;
use App\Http\Controllers\Employee\WalletController as EmployeeWalletController;
use App\Http\Controllers\Hall\HallBookingController;
use App\Http\Controllers\Hall\HallBookingMenuController;
use App\Http\Controllers\Hall\HallDashboardController;
use App\Http\Controllers\Hall\HallReportController;
use App\Http\Controllers\Hall\MealPlanController;
use App\Http\Controllers\Inventory\InventoryHomeController;
use App\Http\Controllers\Inventory\ItemLookupController;
use App\Http\Controllers\Inventory\ItemQuickAddController;
use App\Http\Controllers\Inventory\LossControlController;
use App\Http\Controllers\Inventory\MaterialRequestController;
use App\Http\Controllers\Inventory\PurchaseController;
use App\Http\Controllers\Inventory\RecipeStandardController;
use App\Http\Controllers\Kitchen\RecipeAiController;
use App\Http\Controllers\Kitchen\RecipeController;
use App\Http\Controllers\Manager\AdvanceController as ManagerAdvanceController;
use App\Http\Controllers\Manager\AttendanceRegularizationController as ManagerAttendanceRegularizationController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\Manager\ExpenseRequestController as ManagerExpenseRequestController;
use App\Http\Controllers\Manager\LeaveController as ManagerLeaveController;
use App\Http\Controllers\Manager\OvertimeController as ManagerOvertimeController;
use App\Http\Controllers\MealRegister\DailyMealEntryController;
use App\Http\Controllers\MealRegister\MealClientController;
use App\Http\Controllers\MealRegister\MealRegisterReportController;
use App\Http\Controllers\Menu\MenuComposerController;
use App\Http\Controllers\Menu\MenuItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentRequestController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $role = auth()->user()->role ?? 'employee';

        return redirect()->route($role.'.dashboard');
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $role = auth()->user()->role ?? 'employee';

    return redirect()->route($role.'.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// ── Admin ─────────────────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role.admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Employees
    Route::resource('employees', EmployeeController::class);
    Route::patch('employees/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus'])
        ->name('employees.toggle-status');
    Route::get('salaries', [EmployeeSalaryController::class, 'listAll'])
        ->name('salaries.index');
    Route::get('employees/{employee}/salaries', [EmployeeSalaryController::class, 'index'])
        ->name('employees.salaries.index');
    Route::post('employees/{employee}/salaries', [EmployeeSalaryController::class, 'store'])
        ->name('employees.salaries.store');
    Route::post('employees/{employee}/overtime-config', [EmployeeSalaryController::class, 'storeOvertimeConfig'])
        ->name('employees.overtime-config.store');
    Route::get('payroll', [EmployeeSalaryController::class, 'payrollIndex'])->name('payroll.index');
    Route::get('payroll/{employee}', [EmployeeSalaryController::class, 'payrollShow'])->name('payroll.show');

    // Categories
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::patch('categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])
        ->name('categories.toggle-status');

    // Vendors
    Route::resource('vendors', VendorController::class)->except(['show']);
    Route::patch('vendors/{vendor}/toggle-status', [VendorController::class, 'toggleStatus'])
        ->name('vendors.toggle-status');

    // Expense Requests
    Route::get('expense-requests', [AdminExpenseRequestController::class, 'index'])->name('expense-requests.index');
    Route::get('expense-requests/create', [AdminExpenseRequestController::class, 'create'])->name('expense-requests.create');
    Route::post('expense-requests', [AdminExpenseRequestController::class, 'store'])->name('expense-requests.store');
    Route::get('expense-requests/{expenseRequest}/success', [AdminExpenseRequestController::class, 'success'])->name('expense-requests.success');
    Route::get('expense-requests/{expenseRequest}', [AdminExpenseRequestController::class, 'show'])->name('expense-requests.show');
    Route::patch('expense-requests/{expenseRequest}/approve', [AdminExpenseRequestController::class, 'approve'])->name('expense-requests.approve');
    Route::patch('expense-requests/{expenseRequest}/reject', [AdminExpenseRequestController::class, 'reject'])->name('expense-requests.reject');
    Route::patch('expense-requests/{expenseRequest}/settle-wallet', [AdminExpenseRequestController::class, 'settleViaWallet'])->name('expense-requests.settle-wallet');
    Route::patch('expense-requests/{expenseRequest}/settle-direct', [AdminExpenseRequestController::class, 'settleViaDirect'])->name('expense-requests.settle-direct');
    Route::patch('expense-requests/{expenseRequest}/reimbursement-pending', [AdminExpenseRequestController::class, 'markReimbursementPending'])->name('expense-requests.reimbursement-pending');
    Route::patch('expense-requests/{expenseRequest}/reimburse', [AdminExpenseRequestController::class, 'reimburse'])->name('expense-requests.reimburse');
    Route::patch('expense-requests/{expenseRequest}/mark-completed', [AdminExpenseRequestController::class, 'markCompleted'])->name('expense-requests.mark-completed');
    Route::delete('expense-requests/{expenseRequest}', [AdminExpenseRequestController::class, 'destroy'])->name('expense-requests.destroy');

    Route::get('overtime', [AdminOvertimeController::class, 'index'])->name('overtime.index');
    Route::get('overtime/create', [AdminOvertimeController::class, 'create'])->name('overtime.create');
    Route::post('overtime', [AdminOvertimeController::class, 'store'])->name('overtime.store');
    Route::get('overtime/{overtime}', [AdminOvertimeController::class, 'show'])->name('overtime.show');
    Route::patch('overtime/{overtime}/approve', [AdminOvertimeController::class, 'approve'])->name('overtime.approve');
    Route::patch('overtime/{overtime}/reject', [AdminOvertimeController::class, 'reject'])->name('overtime.reject');
    Route::delete('overtime/{overtime}', [AdminOvertimeController::class, 'destroy'])->name('overtime.destroy');

    Route::get('attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/{employee}', [AdminAttendanceController::class, 'show'])->name('attendance.show');

    Route::get('attendance-regularizations', [AdminAttendanceRegularizationController::class, 'index'])->name('attendance-regularizations.index');
    Route::patch('attendance-regularizations/{regularization}/approve', [AdminAttendanceRegularizationController::class, 'approve'])->name('attendance-regularizations.approve');
    Route::patch('attendance-regularizations/{regularization}/reject', [AdminAttendanceRegularizationController::class, 'reject'])->name('attendance-regularizations.reject');
    Route::patch('attendance-regularizations/{regularization}/revoke', [AdminAttendanceRegularizationController::class, 'revoke'])->middleware('throttle:30,1')->name('attendance-regularizations.revoke');

    Route::get('advances', [AdminAdvanceController::class, 'index'])->name('advances.index');
    Route::get('advances/{advance}', [AdminAdvanceController::class, 'show'])->name('advances.show');
    Route::patch('advances/{advance}/approve', [AdminAdvanceController::class, 'approve'])->name('advances.approve');
    Route::patch('advances/{advance}/reject', [AdminAdvanceController::class, 'reject'])->name('advances.reject');
    Route::patch('advances/{advance}/disburse', [AdminAdvanceController::class, 'disburse'])->name('advances.disburse');
    Route::post('advances/{advance}/repayment', [AdminAdvanceController::class, 'recordRepayment'])->name('advances.repayment.store');

    Route::get('leave-types', [AdminLeaveTypeController::class, 'index'])->name('leave-types.index');
    Route::get('leave-types/create', [AdminLeaveTypeController::class, 'create'])->name('leave-types.create');
    Route::post('leave-types', [AdminLeaveTypeController::class, 'store'])->name('leave-types.store');
    Route::get('leave-types/{leaveType}/edit', [AdminLeaveTypeController::class, 'edit'])->name('leave-types.edit');
    Route::put('leave-types/{leaveType}', [AdminLeaveTypeController::class, 'update'])->name('leave-types.update');

    Route::get('employees/{employee}/leave-policies', [AdminLeavePolicyController::class, 'index'])->name('employees.leave-policies.index');
    Route::post('employees/{employee}/leave-policies', [AdminLeavePolicyController::class, 'store'])->name('employees.leave-policies.store');
    Route::post('employees/{employee}/leave-policy-template', [AdminLeavePolicyTemplateController::class, 'assign'])->name('employees.leave-policy-template.assign');

    Route::get('leave-policy-templates', [AdminLeavePolicyTemplateController::class, 'index'])->name('leave-policy-templates.index');
    Route::get('leave-policy-templates/create', [AdminLeavePolicyTemplateController::class, 'create'])->name('leave-policy-templates.create');
    Route::post('leave-policy-templates', [AdminLeavePolicyTemplateController::class, 'store'])->name('leave-policy-templates.store');
    Route::get('leave-policy-templates/{leavePolicyTemplate}/edit', [AdminLeavePolicyTemplateController::class, 'edit'])->name('leave-policy-templates.edit');
    Route::put('leave-policy-templates/{leavePolicyTemplate}', [AdminLeavePolicyTemplateController::class, 'update'])->name('leave-policy-templates.update');
    Route::patch('leave-policy-templates/{leavePolicyTemplate}/set-default', [AdminLeavePolicyTemplateController::class, 'setDefault'])->name('leave-policy-templates.set-default');
    Route::patch('leave-policy-templates/{leavePolicyTemplate}/clear-default', [AdminLeavePolicyTemplateController::class, 'clearDefault'])->name('leave-policy-templates.clear-default');
    Route::post('leave-policy-templates/bulk-assign', [AdminLeavePolicyTemplateController::class, 'bulkAssign'])->name('leave-policy-templates.bulk-assign');

    Route::get('leave/overview', [AdminLeaveController::class, 'overview'])->name('leave.overview');

    Route::get('leave/requests', [AdminLeaveController::class, 'index'])->name('leave.requests.index');
    Route::get('leave/requests/{leaveRequest}', [AdminLeaveController::class, 'show'])->name('leave.requests.show');
    Route::patch('leave/requests/{leaveRequest}/approve', [AdminLeaveController::class, 'approve'])->name('leave.requests.approve');
    Route::patch('leave/requests/{leaveRequest}/reject', [AdminLeaveController::class, 'reject'])->name('leave.requests.reject');

    Route::get('leave/balances/{employee}', [AdminLeaveController::class, 'balances'])->name('leave.balances.show');
    Route::post('leave/balances/{employee}/adjustments', [AdminLeaveController::class, 'storeAdjustment'])->name('leave.adjustments.store');

    // Wallets
    Route::get('wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::get('wallets/{user}', [WalletController::class, 'show'])->name('wallets.show');
    Route::post('wallets/{user}/transact', [WalletController::class, 'transact'])->name('wallets.transact');

    // Payments
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/employee', [ReportController::class, 'employee'])->name('reports.employee');
    Route::get('reports/category', [ReportController::class, 'category'])->name('reports.category');
    Route::get('reports/vendor', [ReportController::class, 'vendor'])->name('reports.vendor');
    Route::get('reports/ledger', [ReportController::class, 'ledger'])->name('reports.ledger');
    Route::get('reports/reimbursement', [ReportController::class, 'reimbursement'])->name('reports.reimbursement');
    Route::get('reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
    Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');

    // ── Inventory ─────────────────────────────────────────────────────────────
    Route::prefix('inventory')->name('inventory.')->group(function () {
        // Categories
        Route::resource('categories', InventoryCategoryController::class)->except(['show']);
        Route::patch('categories/{category}/toggle-status', [InventoryCategoryController::class, 'toggleStatus'])
            ->name('categories.toggle-status');

        // Opening stock: enter stock in hand + limits for many items at once
        Route::get('opening-stock', [OpeningStockController::class, 'index'])->name('opening.index');
        Route::get('opening-stock/sheet', [OpeningStockController::class, 'sheet'])->middleware('throttle:20,1')->name('opening.sheet');
        Route::post('opening-stock', [OpeningStockController::class, 'store'])->middleware('throttle:20,1')->name('opening.store');

        // Items + stock transactions
        Route::get('items', [InventoryItemController::class, 'index'])->name('items.index');
        Route::get('items/create', [InventoryItemController::class, 'create'])->name('items.create');
        Route::get('items/duplicates', [InventoryItemController::class, 'duplicates'])->name('items.duplicates');
        Route::post('items', [InventoryItemController::class, 'store'])->name('items.store');
        Route::get('items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
        Route::get('items/{item}/edit', [InventoryItemController::class, 'edit'])->name('items.edit');
        Route::put('items/{item}', [InventoryItemController::class, 'update'])->name('items.update');
        Route::patch('items/{item}/toggle-status', [InventoryItemController::class, 'toggleStatus'])->name('items.toggle-status');
        Route::patch('items/{item}/levels', [InventoryItemController::class, 'levels'])->middleware('throttle:120,1')->name('items.levels');
        Route::patch('items/{item}/reviewed', [InventoryItemController::class, 'markReviewed'])->name('items.reviewed');
        Route::post('items/{item}/transact', [InventoryItemController::class, 'transact'])->name('items.transact');
        Route::post('items/{item}/aliases', [InventoryItemController::class, 'storeAlias'])->name('items.aliases.store');
        Route::delete('items/{item}/aliases/{alias}', [InventoryItemController::class, 'destroyAlias'])->name('items.aliases.destroy');
        Route::post('items/{item}/units', [InventoryItemController::class, 'storeUnit'])->name('items.units.store');
        Route::delete('items/{item}/units/{conversion}', [InventoryItemController::class, 'destroyUnit'])->name('items.units.destroy');

        // Stock alerts
        Route::get('alerts', [StockAlertController::class, 'index'])->name('alerts.index');
        Route::patch('alerts/{alert}/resolve', [StockAlertController::class, 'resolve'])->name('alerts.resolve');
        Route::patch('alerts/resolve-all', [StockAlertController::class, 'resolveAll'])->name('alerts.resolve-all');

        // Bill uploads (OCR invoice scanning)
        Route::get('bills', [InventoryBillController::class, 'index'])->name('bills.index');
        Route::post('bills', [InventoryBillController::class, 'store'])->name('bills.store');
        Route::get('bills/{bill}', [InventoryBillController::class, 'show'])->name('bills.show');
        Route::put('bills/{bill}', [InventoryBillController::class, 'update'])->name('bills.update');
        Route::post('bills/{bill}/import', [InventoryBillController::class, 'import'])->name('bills.import');
        Route::post('bills/{bill}/rerun-ocr', [InventoryBillController::class, 'rerunOcr'])->name('bills.rerun-ocr');
        Route::get('bills/{bill}/file', [InventoryBillController::class, 'file'])->name('bills.file');
        Route::delete('bills/{bill}', [InventoryBillController::class, 'destroy'])->name('bills.destroy');
    });

    // Purchase Plans
    Route::get('purchase-suggestions', [PurchasePlanController::class, 'suggestions'])->name('purchase-plans.suggestions');
    Route::get('purchase-plans', [PurchasePlanController::class, 'index'])->name('purchase-plans.index');
    Route::get('purchase-plans/create', [PurchasePlanController::class, 'create'])->name('purchase-plans.create');
    Route::post('purchase-plans', [PurchasePlanController::class, 'store'])->name('purchase-plans.store');
    Route::get('purchase-plans/{purchasePlan}', [PurchasePlanController::class, 'show'])->name('purchase-plans.show');
    Route::patch('purchase-plans/{purchasePlan}/approve', [PurchasePlanController::class, 'approve'])->name('purchase-plans.approve');
    Route::patch('purchase-plans/{purchasePlan}/status', [PurchasePlanController::class, 'updateStatus'])->name('purchase-plans.status');

    // Analytics
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('analytics/inventory', [AnalyticsController::class, 'inventory'])->name('analytics.inventory');

    // Audit Logs
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Daily Closing
    Route::get('daily-closings', [DailyClosingController::class, 'index'])->name('daily-closings.index');
    Route::get('daily-closings/create', [DailyClosingController::class, 'create'])->name('daily-closings.create');
    Route::post('daily-closings', [DailyClosingController::class, 'store'])->name('daily-closings.store');
    Route::get('daily-closings/{dailyClosing}', [DailyClosingController::class, 'show'])->name('daily-closings.show');
    Route::get('daily-closings/{dailyClosing}/edit', [DailyClosingController::class, 'edit'])->name('daily-closings.edit');
    Route::put('daily-closings/{dailyClosing}', [DailyClosingController::class, 'update'])->name('daily-closings.update');
    Route::patch('daily-closings/{dailyClosing}/verify', [DailyClosingController::class, 'verify'])->name('daily-closings.verify');
    Route::patch('daily-closings/{dailyClosing}/recalculate', [DailyClosingController::class, 'recalculate'])->name('daily-closings.recalculate');
    Route::delete('daily-closings/{dailyClosing}', [DailyClosingController::class, 'destroy'])->name('daily-closings.destroy');
    Route::patch('daily-closings/{dailyClosing}/finalize', [DailyClosingController::class, 'finalize'])->name('daily-closings.finalize');
    Route::get('daily-closings/{dailyClosing}/preview', [DailyClosingController::class, 'preview'])->name('daily-closings.preview');
    Route::patch('daily-closings/{dailyClosing}/snapshot', [DailyClosingController::class, 'captureSnapshot'])->name('daily-closings.snapshot');
    Route::post('daily-closings/{dailyClosing}/expenses', [DailyClosingController::class, 'storeExpense'])->name('daily-closings.expenses.store');
    Route::put('daily-closings/{dailyClosing}/expenses/{expense}', [DailyClosingController::class, 'updateExpense'])->name('daily-closings.expenses.update');
    Route::patch('daily-closings/{dailyClosing}/expenses/{expense}/remove', [DailyClosingController::class, 'removeExpense'])->name('daily-closings.expenses.remove');
    Route::patch('daily-closings/{dailyClosing}/expenses/{expense}/restore', [DailyClosingController::class, 'restoreExpense'])->name('daily-closings.expenses.restore');
    Route::post('daily-closings/{dailyClosing}/adjustments', [DailyClosingController::class, 'storeAdjustment'])->name('daily-closings.adjustments.store');
    Route::delete('daily-closings/{dailyClosing}/adjustments/{adjustment}', [DailyClosingController::class, 'destroyAdjustment'])->name('daily-closings.adjustments.destroy');

    // Settings
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
});

// ── Manager ───────────────────────────────────────────────────────────────────
Route::prefix('manager')->name('manager.')->middleware(['auth', 'verified', 'role.manager'])->group(function () {
    Route::get('/dashboard', [ManagerDashboardController::class, 'index'])->name('dashboard');

    Route::get('expense-requests', [ManagerExpenseRequestController::class, 'index'])->name('expense-requests.index');
    Route::get('expense-requests/create', [ManagerExpenseRequestController::class, 'create'])->name('expense-requests.create');
    Route::post('expense-requests', [ManagerExpenseRequestController::class, 'store'])->name('expense-requests.store');
    Route::get('expense-requests/{expenseRequest}/success', [ManagerExpenseRequestController::class, 'success'])->name('expense-requests.success');
    Route::get('expense-requests/{expenseRequest}', [ManagerExpenseRequestController::class, 'show'])->name('expense-requests.show');
    Route::patch('expense-requests/{expenseRequest}/approve', [ManagerExpenseRequestController::class, 'approve'])->name('expense-requests.approve');
    Route::patch('expense-requests/{expenseRequest}/reject', [ManagerExpenseRequestController::class, 'reject'])->name('expense-requests.reject');

    Route::get('overtime', [ManagerOvertimeController::class, 'index'])->name('overtime.index');
    Route::get('overtime/{overtime}', [ManagerOvertimeController::class, 'show'])->name('overtime.show');
    Route::patch('overtime/{overtime}/approve', [ManagerOvertimeController::class, 'approve'])->name('overtime.approve');
    Route::patch('overtime/{overtime}/reject', [ManagerOvertimeController::class, 'reject'])->name('overtime.reject');

    Route::get('attendance-regularizations', [ManagerAttendanceRegularizationController::class, 'index'])->name('attendance-regularizations.index');
    Route::patch('attendance-regularizations/{regularization}/approve', [ManagerAttendanceRegularizationController::class, 'approve'])->name('attendance-regularizations.approve');
    Route::patch('attendance-regularizations/{regularization}/reject', [ManagerAttendanceRegularizationController::class, 'reject'])->name('attendance-regularizations.reject');
    Route::patch('attendance-regularizations/{regularization}/revoke', [ManagerAttendanceRegularizationController::class, 'revoke'])->middleware('throttle:30,1')->name('attendance-regularizations.revoke');

    Route::get('advances', [ManagerAdvanceController::class, 'index'])->name('advances.index');
    Route::get('advances/{advance}', [ManagerAdvanceController::class, 'show'])->name('advances.show');
    Route::patch('advances/{advance}/approve', [ManagerAdvanceController::class, 'approve'])->name('advances.approve');
    Route::patch('advances/{advance}/reject', [ManagerAdvanceController::class, 'reject'])->name('advances.reject');
    Route::patch('advances/{advance}/disburse', [ManagerAdvanceController::class, 'disburse'])->name('advances.disburse');
    Route::post('advances/{advance}/repayment', [ManagerAdvanceController::class, 'recordRepayment'])->name('advances.repayment.store');

    Route::get('leave/requests', [ManagerLeaveController::class, 'index'])->name('leave.requests.index');
    Route::get('leave/requests/{leaveRequest}', [ManagerLeaveController::class, 'show'])->name('leave.requests.show');
    Route::patch('leave/requests/{leaveRequest}/approve', [ManagerLeaveController::class, 'approve'])->name('leave.requests.approve');
    Route::patch('leave/requests/{leaveRequest}/reject', [ManagerLeaveController::class, 'reject'])->name('leave.requests.reject');
});

// ── Employee ──────────────────────────────────────────────────────────────────
Route::prefix('employee')->name('employee.')->middleware(['auth', 'verified', 'attendance.marked'])->group(function () {
    Route::get('/dashboard', [EmployeeDashboardController::class, 'index'])->name('dashboard');

    Route::get('expense-requests', [EmployeeExpenseRequestController::class, 'index'])->name('expense-requests.index');
    Route::get('expense-requests/create', [EmployeeExpenseRequestController::class, 'create'])->name('expense-requests.create');
    Route::post('expense-requests', [EmployeeExpenseRequestController::class, 'store'])->name('expense-requests.store');
    Route::get('expense-requests/{expenseRequest}/success', [EmployeeExpenseRequestController::class, 'success'])->name('expense-requests.success');
    Route::get('expense-requests/{expenseRequest}', [EmployeeExpenseRequestController::class, 'show'])->name('expense-requests.show');

    Route::get('attendance', [EmployeeAttendanceController::class, 'index'])->name('attendance.index');
    Route::post('attendance/mark-present', [EmployeeAttendanceController::class, 'markPresent'])->name('attendance.mark-present');
    Route::post('attendance/mark-half-day', [EmployeeAttendanceController::class, 'markHalfDay'])->name('attendance.mark-half-day');
    Route::post('attendance/undo-today', [EmployeeAttendanceController::class, 'undoToday'])->middleware('throttle:10,1')->name('attendance.undo-today');

    Route::get('attendance-regularizations/create', [EmployeeAttendanceRegularizationController::class, 'create'])->name('attendance-regularizations.create');
    Route::post('attendance-regularizations', [EmployeeAttendanceRegularizationController::class, 'store'])->name('attendance-regularizations.store');
    Route::get('attendance-regularizations/{regularization}', [EmployeeAttendanceRegularizationController::class, 'show'])->name('attendance-regularizations.show');
    Route::patch('attendance-regularizations/{regularization}/cancel', [EmployeeAttendanceRegularizationController::class, 'cancel'])->name('attendance-regularizations.cancel');

    Route::get('advances', [EmployeeAdvanceController::class, 'index'])->name('advances.index');
    Route::get('advances/create', [EmployeeAdvanceController::class, 'create'])->name('advances.create');
    Route::post('advances', [EmployeeAdvanceController::class, 'store'])->name('advances.store');
    Route::get('advances/{advance}', [EmployeeAdvanceController::class, 'show'])->name('advances.show');
    Route::patch('advances/{advance}/cancel', [EmployeeAdvanceController::class, 'cancel'])->name('advances.cancel');

    Route::get('leave', [EmployeeLeaveController::class, 'index'])->name('leave.index');
    Route::get('leave/create', [EmployeeLeaveController::class, 'create'])->name('leave.create');
    Route::post('leave', [EmployeeLeaveController::class, 'store'])->name('leave.store');
    Route::get('leave/{leaveRequest}', [EmployeeLeaveController::class, 'show'])->name('leave.show');
    Route::patch('leave/{leaveRequest}/cancel', [EmployeeLeaveController::class, 'cancel'])->name('leave.cancel');

    Route::get('overtime', [EmployeeOvertimeController::class, 'index'])->name('overtime.index');
    Route::get('overtime/create', [EmployeeOvertimeController::class, 'create'])->name('overtime.create');
    Route::post('overtime', [EmployeeOvertimeController::class, 'store'])->name('overtime.store');
    Route::get('overtime/{overtime}', [EmployeeOvertimeController::class, 'show'])->name('overtime.show');
    Route::patch('overtime/{overtime}/cancel', [EmployeeOvertimeController::class, 'cancel'])->name('overtime.cancel');

    Route::get('wallet', [EmployeeWalletController::class, 'show'])->name('wallet.show');

    // Read-only hall calendar — financial data is stripped server-side for this role
    Route::get('hall/bookings/calendar', [HallBookingController::class, 'calendar'])->name('hall.bookings.calendar');
    Route::get('hall/bookings/calendar-events', [HallBookingController::class, 'calendarEvents'])->name('hall.bookings.calendar-events');

    // Kitchen calculator (read-only — no financial data, calculation is client-side)
    Route::get('kitchen/calculator', [EmployeeKitchenController::class, 'index'])->name('kitchen.calculator');
    Route::get('kitchen/calculator/{recipe}', [EmployeeKitchenController::class, 'recipe'])->name('kitchen.calculator.recipe');
    Route::get('kitchen/calculator/{recipe}/print', [EmployeeKitchenController::class, 'print'])->name('kitchen.calculator.print');
    // Read-only Kitchen Schedule for kitchen staff (same data as hall.bookings.kitchen; manager-only links hidden)
    Route::get('kitchen/schedule', [HallBookingController::class, 'kitchen'])->name('kitchen.schedule');
});

// ── Kitchen — Recipe Library (admin + manager) ────────────────────────────────
Route::prefix('kitchen')->name('kitchen.')->middleware(['auth', 'verified', 'role.hall'])->group(function () {
    Route::get('recipes', [RecipeController::class, 'index'])->name('recipes.index');
    // AI Recipe Generator + review queue (admin-only actions are gated in the controller)
    Route::get('recipes/ai', [RecipeAiController::class, 'index'])->name('recipes.ai.index');
    Route::post('recipes/ai', [RecipeAiController::class, 'store'])->middleware('throttle:10,1')->name('recipes.ai.store');
    Route::post('recipes/ai/starter', [RecipeAiController::class, 'importStarter'])->middleware('throttle:5,1')->name('recipes.ai.starter');
    Route::post('recipes/ai/initial-plan', [RecipeAiController::class, 'initialPlan'])->middleware('throttle:3,1')->name('recipes.ai.initial-plan');
    Route::get('recipes/ai/batches/{batch}', [RecipeAiController::class, 'batch'])->name('recipes.ai.batch');
    Route::get('recipes/ai/batches/{batch}/progress', [RecipeAiController::class, 'progress'])->middleware('throttle:120,1')->name('recipes.ai.progress');
    Route::post('recipes/ai/batches/{batch}/retry', [RecipeAiController::class, 'retry'])->name('recipes.ai.retry');
    Route::post('recipes/ai/batches/{batch}/cancel', [RecipeAiController::class, 'cancel'])->name('recipes.ai.cancel');
    Route::get('recipes/review', [RecipeAiController::class, 'review'])->name('recipes.review');
    Route::post('recipes/{recipe}/reviewed', [RecipeAiController::class, 'markReviewed'])->name('recipes.reviewed');
    Route::post('recipes/{recipe}/verify', [RecipeAiController::class, 'verify'])->name('recipes.verify');
    Route::post('recipes/{recipe}/archive', [RecipeAiController::class, 'archive'])->name('recipes.archive');
    Route::post('recipes/{recipe}/restore', [RecipeAiController::class, 'restore'])->name('recipes.restore');
    Route::post('recipes/{recipe}/ingredients/{ingredient}/map', [RecipeAiController::class, 'mapIngredient'])->name('recipes.map-ingredient');
    Route::get('recipes/create', [RecipeController::class, 'create'])->name('recipes.create');
    Route::post('recipes', [RecipeController::class, 'store'])->name('recipes.store');
    Route::post('recipes/quick', [RecipeController::class, 'quickAdd'])->middleware('throttle:60,1')->name('recipes.quick');
    Route::get('recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('recipes/{recipe}/print', [RecipeController::class, 'print'])->name('recipes.print');
    Route::get('recipes/{recipe}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
    Route::put('recipes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
    Route::delete('recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
    Route::patch('recipes/{recipe}/toggle-active', [RecipeController::class, 'toggleActive'])->name('recipes.toggle-active');
});

// ── Hall Management (admin + manager) ────────────────────────────────────────
Route::prefix('hall')->name('hall.')->middleware(['auth', 'verified', 'role.hall'])->group(function () {
    Route::get('dashboard', [HallDashboardController::class, 'index'])->name('dashboard');

    // Bookings
    Route::get('bookings', [HallBookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/create', [HallBookingController::class, 'create'])->name('bookings.create');
    Route::post('bookings', [HallBookingController::class, 'store'])->name('bookings.store');
    Route::get('bookings/calendar', [HallBookingController::class, 'calendar'])->name('bookings.calendar');
    Route::get('bookings/calendar-events', [HallBookingController::class, 'calendarEvents'])->name('bookings.calendar-events');
    Route::get('bookings/check-availability', [HallBookingController::class, 'checkAvailability'])->name('bookings.check-availability');
    Route::get('bookings/kitchen', [HallBookingController::class, 'kitchen'])->name('bookings.kitchen');
    Route::get('bookings/{booking}', [HallBookingController::class, 'show'])->name('bookings.show');
    Route::get('bookings/{booking}/edit', [HallBookingController::class, 'edit'])->name('bookings.edit');
    Route::put('bookings/{booking}', [HallBookingController::class, 'update'])->name('bookings.update');
    Route::delete('bookings/{booking}', [HallBookingController::class, 'destroy'])->name('bookings.destroy');
    Route::post('bookings/{booking}/payments', [HallBookingController::class, 'addPayment'])->name('bookings.payments.add');
    Route::get('bookings/{booking}/invoice', [HallBookingController::class, 'invoice'])->name('bookings.invoice');
    Route::post('bookings/{booking}/invoice', [HallBookingController::class, 'updateInvoiceDetails'])->name('bookings.invoice.update');
    Route::get('bookings/{booking}/invoice/pdf', [HallBookingController::class, 'downloadPdf'])->name('bookings.invoice.pdf');
    Route::get('bookings/{booking}/menu', [HallBookingMenuController::class, 'edit'])->name('bookings.menu.edit');
    Route::put('bookings/{booking}/menu', [HallBookingMenuController::class, 'update'])->name('bookings.menu.update');
    Route::post('bookings/{booking}/mark-review', [HallBookingController::class, 'markReviewRequested'])->name('bookings.mark-review');

    // Meal Plans
    Route::get('meal-plans', [MealPlanController::class, 'index'])->name('meal-plans.index');
    Route::get('meal-plans/create', [MealPlanController::class, 'create'])->name('meal-plans.create');
    Route::post('meal-plans', [MealPlanController::class, 'store'])->name('meal-plans.store');
    Route::post('meal-plans/match-recipes', [MealPlanController::class, 'matchRecipes'])->middleware('throttle:120,1')->name('meal-plans.match-recipes');
    Route::get('meal-plans/{mealPlan}/edit', [MealPlanController::class, 'edit'])->name('meal-plans.edit');
    Route::put('meal-plans/{mealPlan}', [MealPlanController::class, 'update'])->name('meal-plans.update');
    Route::delete('meal-plans/{mealPlan}', [MealPlanController::class, 'destroy'])->name('meal-plans.destroy');
    Route::patch('meal-plans/{mealPlan}/toggle-status', [MealPlanController::class, 'toggleStatus'])->name('meal-plans.toggle-status');

    // Reports
    Route::get('reports', [HallReportController::class, 'index'])->name('reports.index');
});

// ── Menu Composer (admin only) ────────────────────────────────────────────────
Route::prefix('menu')->name('menu.')->middleware(['auth', 'verified', 'role.admin'])->group(function () {

    // Menu Item Master
    Route::get('items', [MenuItemController::class, 'index'])->name('items.index');
    Route::get('items/create', [MenuItemController::class, 'create'])->name('items.create');
    Route::post('items', [MenuItemController::class, 'store'])->name('items.store');
    Route::get('items/search', [MenuItemController::class, 'search'])->name('items.search');
    Route::get('items/translate', [MenuItemController::class, 'translate'])->name('items.translate');
    Route::get('items/{item}/edit', [MenuItemController::class, 'edit'])->name('items.edit');
    Route::put('items/{item}', [MenuItemController::class, 'update'])->name('items.update');
    Route::patch('items/{item}/toggle', [MenuItemController::class, 'toggle'])->name('items.toggle');
    Route::delete('items/{item}', [MenuItemController::class, 'destroy'])->name('items.destroy');

    // Menu Composer (draft management)
    Route::get('composer', [MenuComposerController::class, 'index'])->name('composer.index');
    Route::get('composer/create', [MenuComposerController::class, 'create'])->name('composer.create');

    // Draft CRUD (AJAX + web)
    Route::post('drafts', [MenuComposerController::class, 'storeDraft'])->name('drafts.store');
    Route::put('drafts/{draft}', [MenuComposerController::class, 'updateDraft'])->name('drafts.update');
    Route::delete('drafts/{draft}', [MenuComposerController::class, 'destroyDraft'])->name('drafts.destroy');
    Route::get('drafts/{draft}/edit', [MenuComposerController::class, 'edit'])->name('drafts.edit');
    Route::post('drafts/{draft}/duplicate', [MenuComposerController::class, 'duplicateDraft'])->name('drafts.duplicate');

    // Templates
    Route::get('templates', [MenuComposerController::class, 'templatesIndex'])->name('templates.index');
    Route::post('templates', [MenuComposerController::class, 'storeTemplate'])->name('templates.store');
    Route::put('templates/{template}', [MenuComposerController::class, 'updateTemplate'])->name('templates.update');
    Route::delete('templates/{template}', [MenuComposerController::class, 'destroyTemplate'])->name('templates.destroy');
    Route::post('templates/{template}/load', [MenuComposerController::class, 'loadTemplate'])->name('templates.load');

    // PDF generation — POST returns PDF download stream
    Route::post('pdf', [MenuComposerController::class, 'generatePdf'])->name('pdf.generate');
});

// ── Notifications (all authenticated users) ───────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('notifications/count', [NotificationController::class, 'unreadCount'])->name('notifications.count');
});

// ── Public payment request page (no auth — WhatsApp shareable) ───────────────
//
// SECURITY DESIGN:
//   show       → signed middleware guards enumeration (HMAC + expiry).
//                No auth required — public visitors see QR + status.
//                Auth is resolved INSIDE the controller to decide which
//                controls to render (hybrid access model).
//
//   mark-paid  → NO auth/verified middleware at route level (intentional).
//                Auth is validated inside the controller so that the route
//                is reachable without a session cookie — this prevents the
//                "button disappears in WhatsApp browser" failure.
//                CSRF is still enforced by the global web middleware.
//                Controller gates on auth()->user()->role + Gate policy.
//
//   reject     → Same pattern as mark-paid.
//   proof      → Same pattern; controller validates role.
//   serve-proof→ Auth-gated (admin/manager); streams private-disk file.
//
//   login-redirect → Stores the payment URL as url.intended then
//                    redirects to login — used by the "Login as Staff"
//                    button on the payment page so the user is returned
//                    here after authentication.

Route::get('/pay/{id}', [PaymentRequestController::class, 'show'])
    ->name('payment-request.show')
    ->middleware('signed');

// Staff actions — auth validated inside controller, CSRF via web middleware
Route::post('/pay/{id}/mark-paid', [PaymentRequestController::class, 'markPaid'])
    ->name('payment-request.mark-paid');

Route::post('/pay/{id}/reject', [PaymentRequestController::class, 'reject'])
    ->name('payment-request.reject');

Route::post('/pay/{id}/proof', [PaymentRequestController::class, 'uploadProof'])
    ->name('payment-request.proof');

// QR image — signed URL only, no auth required (public payment page access).
// Streams the file from local storage, bypassing public symlink and nginx config.
// Signed URL provides HMAC + expiry security without requiring login.
Route::get('/pay/{id}/qr', [PaymentRequestController::class, 'serveQr'])
    ->name('payment-request.serve-qr')
    ->middleware('signed');

// Proof file download — private storage, auth required
Route::get('/pay/{id}/proof', [PaymentRequestController::class, 'serveProof'])
    ->name('payment-request.serve-proof')
    ->middleware(['auth', 'verified']);

// Login-redirect helper: stores the payment URL as url.intended, then
// redirects to login.  Used by "Login as Staff" button on the payment page.
Route::get('/pay-login', function (Request $request) {
    $return = $request->query('return', '');

    // Only accept same-origin /pay/ URLs — prevent open-redirect abuse
    if ($return && str_starts_with($return, url('/pay/'))) {
        session()->put('url.intended', $return);
    }

    return redirect()->route('login');
})->name('payment-request.login-redirect');

// ── Kitchen inventory control (central store) ───────────────────────────────
// Any authenticated user; object-level rules live in PurchasePolicy /
// MaterialRequestPolicy (approve = admin, receive/handover = storekeeper).
Route::prefix('inventory')->name('inventory.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [InventoryHomeController::class, 'index'])->name('home');
    Route::get('stock', [InventoryHomeController::class, 'stock'])->name('stock');
    Route::get('reports', [LossControlController::class, 'index'])->name('reports.index');
    Route::get('reports/{report}', [LossControlController::class, 'show'])->where('report', '[a-z\-]+')->name('reports.show');
    Route::get('standards', [RecipeStandardController::class, 'index'])->name('standards.index');
    Route::get('standards/item', [RecipeStandardController::class, 'show'])->name('standards.show');
    Route::post('standards', [RecipeStandardController::class, 'store'])->name('standards.store');
    Route::get('items/search', [ItemLookupController::class, 'search'])
        ->middleware('throttle:180,1')->name('items.search');
    Route::post('items/quick', [ItemQuickAddController::class, 'store'])
        ->middleware('throttle:20,1')->name('items.quick');
    Route::post('items/match', [ItemLookupController::class, 'match'])
        ->middleware('throttle:60,1')->name('items.match');

    // Purchase plans prepared by staff (PurchasePlanPolicy): draft → approval → buy → receive → close
    Route::get('plans', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'index'])->name('plans.index');
    Route::get('plans/suggestions', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'suggestions'])->name('plans.suggestions');
    Route::get('plans/create', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'create'])->name('plans.create');
    Route::post('plans', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'store'])->middleware('throttle:30,1')->name('plans.store');
    Route::get('plans/{plan}', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'show'])->name('plans.show');
    Route::get('plans/{plan}/edit', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'edit'])->name('plans.edit');
    Route::put('plans/{plan}', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'update'])->name('plans.update');
    Route::post('plans/{plan}/submit', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'submit'])->name('plans.submit');
    Route::post('plans/{plan}/approve', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'approve'])->name('plans.approve');
    Route::post('plans/{plan}/reject', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'reject'])->name('plans.reject');
    Route::post('plans/{plan}/cancel', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'cancel'])->name('plans.cancel');
    Route::post('plans/{plan}/buy', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'buy'])->middleware('throttle:30,1')->name('plans.buy');
    Route::post('plans/{plan}/close', [\App\Http\Controllers\Inventory\PurchasePlanController::class, 'close'])->name('plans.close');
    Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('purchases/{purchase}/order-pdf', [PurchaseController::class, 'orderPdf'])->middleware('throttle:20,1')->name('purchases.order-pdf');
    Route::get('purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
    Route::post('purchases/{purchase}/submit', [PurchaseController::class, 'submit'])->name('purchases.submit');
    Route::post('purchases/{purchase}/approve', [PurchaseController::class, 'approve'])->name('purchases.approve');
    Route::post('purchases/{purchase}/reject', [PurchaseController::class, 'reject'])->name('purchases.reject');
    Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    Route::post('purchases/{purchase}/complete', [PurchaseController::class, 'complete'])->name('purchases.complete');
    Route::post('purchases/{purchase}/prices', [PurchaseController::class, 'prices'])->middleware('throttle:30,1')->name('purchases.prices');
    Route::post('purchases/{purchase}/receipts/{receipt}/undo', [PurchaseController::class, 'undoReceipt'])->middleware('throttle:20,1')->name('purchases.receipts.undo');
    Route::get('material-requests', [MaterialRequestController::class, 'index'])->name('material-requests.index');
    Route::get('material-requests/recipe-lines', [MaterialRequestController::class, 'recipeLines'])
        ->middleware('throttle:120,1')->name('material-requests.recipe-lines');
    Route::get('material-requests/hall-prefill/{booking}', [MaterialRequestController::class, 'hallPrefill'])
        ->middleware('throttle:60,1')->name('material-requests.hall-prefill');
    Route::get('material-requests/create', [MaterialRequestController::class, 'create'])->name('material-requests.create');
    Route::post('material-requests', [MaterialRequestController::class, 'store'])->name('material-requests.store');
    Route::get('material-requests/{materialRequest}', [MaterialRequestController::class, 'show'])->name('material-requests.show');
    Route::get('material-requests/{materialRequest}/edit', [MaterialRequestController::class, 'edit'])->name('material-requests.edit');
    Route::put('material-requests/{materialRequest}', [MaterialRequestController::class, 'update'])->name('material-requests.update');
    Route::post('material-requests/{materialRequest}/submit', [MaterialRequestController::class, 'submit'])->name('material-requests.submit');
    Route::post('material-requests/{materialRequest}/approve', [MaterialRequestController::class, 'approve'])->name('material-requests.approve');
    Route::post('material-requests/{materialRequest}/reject', [MaterialRequestController::class, 'reject'])->name('material-requests.reject');
    Route::post('material-requests/{materialRequest}/handover', [MaterialRequestController::class, 'handover'])->name('material-requests.handover');
    Route::post('material-requests/{materialRequest}/cancel', [MaterialRequestController::class, 'cancel'])->name('material-requests.cancel');
    Route::post('material-requests/{materialRequest}/returns', [MaterialRequestController::class, 'returns'])->name('material-requests.returns');
    Route::post('material-requests/{materialRequest}/reconcile', [MaterialRequestController::class, 'reconcile'])->name('material-requests.reconcile');
    Route::post('material-requests/{materialRequest}/review', [MaterialRequestController::class, 'review'])->name('material-requests.review');
    Route::post('material-requests/{materialRequest}/revise', [MaterialRequestController::class, 'revise'])->name('material-requests.revise');

    Route::get('purchases/{purchase}/receive', [PurchaseController::class, 'receiveForm'])->name('purchases.receive-form');
    Route::post('purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
    Route::post('purchases/{purchase}/receive/scan', [PurchaseController::class, 'scanBill'])->middleware('throttle:12,1')->name('purchases.receive-scan');
    Route::get('purchases/{purchase}/receipts/{receipt}/bill', [PurchaseController::class, 'receiptBill'])->name('purchases.receipt-bill');
});

// ── Daily Meal Register (all roles) ──────────────────────────────────────────
Route::prefix('meal-register')->name('meal-register.')->middleware(['auth', 'verified'])->group(function () {

    // Clients — view: all roles; create/edit: admin+manager only
    Route::get('clients', [MealClientController::class, 'index'])->name('clients.index');
    Route::get('clients/create', [MealClientController::class, 'create'])->name('clients.create')->middleware('role.hall');
    Route::post('clients', [MealClientController::class, 'store'])->name('clients.store')->middleware('role.hall');
    Route::get('clients/{client}', [MealClientController::class, 'show'])->name('clients.show');
    Route::get('clients/{client}/edit', [MealClientController::class, 'edit'])->name('clients.edit')->middleware('role.hall');
    Route::put('clients/{client}', [MealClientController::class, 'update'])->name('clients.update')->middleware('role.hall');
    Route::patch('clients/{client}/toggle', [MealClientController::class, 'toggleActive'])->name('clients.toggle')->middleware('role.hall');

    // Daily Entries (Phase 2 — MealEntry model, upsert via save)
    Route::get('entries', [DailyMealEntryController::class, 'index'])->name('entries.index');
    Route::get('entries/create', [DailyMealEntryController::class, 'create'])->name('entries.create');
    Route::post('entries/save', [DailyMealEntryController::class, 'save'])->name('entries.save');
    Route::get('entries/load', [DailyMealEntryController::class, 'loadEntry'])->name('entries.load');
    Route::get('entries/previous-day', [DailyMealEntryController::class, 'previousDay'])->name('entries.previous-day');
    Route::get('entries/{entry}', [DailyMealEntryController::class, 'show'])->name('entries.show');
    Route::delete('entries/{entry}', [DailyMealEntryController::class, 'destroy'])->name('entries.destroy')->middleware('role.hall');

    // Reports
    Route::get('reports', [MealRegisterReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [MealRegisterReportController::class, 'export'])->name('reports.export');
});

// ── Profile ───────────────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/event_request.php';
