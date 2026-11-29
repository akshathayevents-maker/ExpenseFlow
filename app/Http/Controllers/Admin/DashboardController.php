<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeAttendanceRegularization;
use App\Models\EmployeeOvertime;
use App\Models\EventRequest;
use App\Models\ExpenseRequest;
use App\Models\HallBooking;
use App\Models\InventoryItem;
use App\Models\MaterialRequest;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Services\EmployeeAttendanceService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private EmployeeAttendanceService $attendanceService) {}

    public function index(): View
    {
        $approvedTotal = ExpenseRequest::whereIn('status', [
            'approved', 'pending_payment', 'paid', 'reimbursement_pending', 'reimbursed', 'completed',
        ])->count();

        $rejectedTotal = ExpenseRequest::rejected()->count();

        // Pending counts for the "needs attention" roll-up below reuse the
        // exact same status/column conventions each module's own controller
        // already uses (ExpenseRequest::pending() scope; request_status /
        // status = 'pending' columns on Overtime, Advance, Attendance
        // Regularization, Leave — see isPending() on each model). No new
        // "pending" definition is introduced here.
        $overtimePending      = EmployeeOvertime::where('request_status', 'pending')->count();
        $advancePending       = EmployeeAdvance::where('request_status', 'pending')->count();
        $regularizationPending = EmployeeAttendanceRegularization::where('request_status', 'pending')->count();
        $leavePending          = LeaveRequest::where('status', 'pending')->count();

        // Low-wallet threshold (< ₹500) is the same one already used by the
        // pre-existing Wallet Alerts widget below — reused verbatim, not a
        // new figure.
        $lowBalanceCount = Wallet::where('balance', '<', 500)->count();
        $expensePending  = ExpenseRequest::pending()->count();

        // Attendance-today snapshot for the compact dashboard widget — reuses
        // EmployeeAttendanceService::getAttendanceDayState() per active
        // employee (the same per-day classification the admin Attendance
        // page and the employee-facing page already use), never a second,
        // independently-drifting status derivation.
        $today = $this->attendanceService->today();
        $activeEmployees = User::whereIn('role', ['employee', 'manager'])->where('is_active', true)->get();
        $attendanceToday = ['present' => 0, 'absent' => 0, 'on_leave' => 0, 'not_marked' => 0];
        foreach ($activeEmployees as $employee) {
            $state = $this->attendanceService->getAttendanceDayState($employee, $today->copy());
            $attendance = $state['attendance'];
            if ($attendance !== null) {
                if (in_array($attendance->status, ['present', 'half_day'], true)) {
                    $attendanceToday['present']++;
                } elseif (in_array($attendance->status, ['leave', 'half_day_leave'], true)) {
                    $attendanceToday['on_leave']++;
                } elseif ($attendance->status === 'absent') {
                    $attendanceToday['absent']++;
                }
            } elseif ($state['has_approved_leave']) {
                $attendanceToday['on_leave']++;
            } elseif ($state['category'] === 'weekday') {
                $attendanceToday['not_marked']++;
            }
        }

        $leaveToday = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $stats = [
            'pending_approvals'    => $expensePending,
            'approved_today'       => ExpenseRequest::approved()->whereDate('approved_at', today())->count(),
            'approved_today_amount'=> ExpenseRequest::approved()->whereDate('approved_at', today())->sum('amount'),
            'rejected'             => $rejectedTotal,
            'approved_total'       => $approvedTotal,
            'paid_total'           => ExpenseRequest::whereIn('status', ['paid', 'reimbursed', 'completed'])->count(),
            'total_processed'      => $approvedTotal + $rejectedTotal,
            'total_submitted'      => ExpenseRequest::count(),
            'total_expenses_month' => ExpenseRequest::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('amount'),
            'total_employees'      => User::where('role', 'employee')->count(),
            'total_managers'       => User::where('role', 'manager')->count(),
            'active_users'         => User::where('is_active', true)->count(),
            'inactive_users'       => User::where('is_active', false)->count(),
            'total_wallet_balance' => Wallet::sum('balance'),
            'low_balance_count'    => $lowBalanceCount,
            'pending_reimb_amount' => ExpenseRequest::reimbursementPending()->sum('amount'),
            'pending_reimb_count'  => ExpenseRequest::reimbursementPending()->count(),
            'overtime_pending'     => $overtimePending,
            'advance_pending'      => $advancePending,
            'regularization_pending' => $regularizationPending,
            'leave_pending'        => $leavePending,
        ];

        // Attention items: one entry per module with an outstanding count,
        // used to render the "Needs Your Attention" cards. Each links to
        // the existing admin index route for that module (unfiltered where
        // the module's own controller does not support a status filter, so
        // the link never 404s and never invents new query behaviour).
        $attentionItems = collect([
            [
                'key'   => 'expenses',
                'label' => 'Expenses',
                'count' => $expensePending,
                'desc'  => 'expense request(s) awaiting your approval.',
                'icon'  => 'bi-receipt',
                'url'   => route('admin.expense-requests.index', ['status' => 'pending']),
                'cta'   => 'Review Expenses',
            ],
            [
                'key'   => 'overtime',
                'label' => 'Overtime',
                'count' => $overtimePending,
                'desc'  => 'overtime record(s) pending review.',
                'icon'  => 'bi-clock-history',
                'url'   => route('admin.overtime.index'),
                'cta'   => 'Review Overtime',
            ],
            [
                'key'   => 'advances',
                'label' => 'Advances',
                'count' => $advancePending,
                'desc'  => 'salary advance request(s) pending review.',
                'icon'  => 'bi-cash-coin',
                'url'   => route('admin.advances.index'),
                'cta'   => 'Review Advances',
            ],
            [
                'key'   => 'leave',
                'label' => 'Leave',
                'count' => $leavePending,
                'desc'  => 'leave request(s) awaiting decision.',
                'icon'  => 'bi-calendar-check',
                'url'   => route('admin.leave.requests.index', ['status' => 'pending']),
                'cta'   => 'Review Leave',
            ],
            [
                'key'   => 'regularizations',
                'label' => 'Attendance',
                'count' => $regularizationPending,
                'desc'  => 'attendance regularization(s) pending review.',
                'icon'  => 'bi-calendar2-check',
                'url'   => route('admin.attendance-regularizations.index'),
                'cta'   => 'Review Attendance',
            ],
            [
                'key'   => 'plans',
                'label' => 'Purchase Plans',
                'count' => \App\Models\PurchasePlan::where('status', 'submitted')->count(),
                'desc'  => 'purchase plan(s) waiting for approval.',
                'icon'  => 'bi-cart3',
                'url'   => route('inventory.plans.index', ['tab' => 'approve']),
                'cta'   => 'Review Plans',
            ],
            [
                'key'   => 'wallets',
                'label' => 'Wallet Alerts',
                'count' => $lowBalanceCount,
                'desc'  => 'wallet(s) below the ₹500 balance threshold.',
                'icon'  => 'bi-exclamation-triangle-fill',
                'url'   => route('admin.wallets.index'),
                'cta'   => 'Manage Wallets',
                'critical' => true,
            ],
        ]);

        $needsAttention = $attentionItems->filter(fn ($item) => $item['count'] > 0)->values();
        $needsActionTotal = $attentionItems->sum('count');

        // business picture (same numbers as Business insights) — the dashboard leads with this, not expenses
        $insights = app(\App\Services\BusinessInsightsService::class);
        $period = $insights->period('month');
        $month = $insights->summary($period['from'], $period['to']);
        $position = $insights->position();
        $upcoming = HallBooking::whereBetween('booking_date', [today()->addDay()->toDateString(), today()->addDays(7)->toDateString()])
            ->where('status', '!=', 'cancelled')->orderBy('booking_date')->orderBy('start_time')->limit(5)
            ->get(['id', 'booking_type', 'service_location', 'customer_name', 'event_type', 'booking_date', 'start_time', 'number_of_people', 'total_amount']);

        // Operations snapshot (halls, kitchen, store) — plain counts, same status values the modules use.
        $todayBookings = HallBooking::with(['hall:id,name', 'mealPlan:id,name'])
            ->whereDate('booking_date', today())->where('status', '!=', 'cancelled')
            ->orderBy('start_time')->limit(8)
            ->get(['id', 'hall_id', 'meal_plan_id', 'booking_type', 'service_location', 'customer_name', 'event_type', 'start_time', 'end_time', 'number_of_people', 'status']);
        $ops = [
            'bookings_today'   => HallBooking::whereDate('booking_date', today())->where('status', '!=', 'cancelled')->count(),
            'guests_today'     => (int) HallBooking::whereDate('booking_date', today())->where('status', '!=', 'cancelled')->sum('number_of_people'),
            'bookings_week'    => HallBooking::whereBetween('booking_date', [today()->addDay()->toDateString(), today()->addDays(7)->toDateString()])->where('status', '!=', 'cancelled')->count(),
            'event_requests'   => EventRequest::whereIn('status', ['submitted', 'resubmitted'])->count(),
            'mr_to_approve'    => MaterialRequest::where('status', 'submitted')->count(),
            'low_stock'        => InventoryItem::active()->where('minimum_stock', '>', 0)->whereColumn('current_stock', '<=', 'minimum_stock')->count(),
        ];

        // people & purchasing approvals first; expenses last (they are not the core of the business)
        $order = ['plans', 'leave', 'advances', 'overtime', 'regularizations', 'wallets', 'expenses'];
        $attentionItems = $attentionItems->sortBy(fn ($i) => array_search($i['key'], $order, true))->values();

        return view('admin.dashboard', compact('stats', 'month', 'position', 'upcoming', 'needsAttention', 'needsActionTotal', 'attendanceToday', 'leaveToday', 'todayBookings', 'ops', 'attentionItems'));
    }
}
