<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeAttendanceRegularization;
use App\Models\EmployeeAttendanceSegment;
use App\Models\EmployeeOvertime;
use App\Models\ExpenseRequest;
use App\Models\HallBooking;
use App\Models\LeaveRequest;
use App\Models\MaterialRequest;
use App\Models\MealEntry;
use App\Models\Purchase;
use App\Models\PurchasePlan;
use App\Models\User;
use App\Services\AdvanceEligibilityService;
use App\Services\EmployeeAttendanceService;
use App\Services\LeaveBalanceService;
use App\Services\WalletService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private WalletService $walletService,
        private EmployeeAttendanceService $attendanceService,
        private LeaveBalanceService $leaveBalanceService,
        private AdvanceEligibilityService $advanceEligibilityService,
    ) {}

    public function index(): View
    {
        $user = auth()->user();
        $userId = $user->id;
        $today = $this->attendanceService->today();

        $wallet = $this->walletService->getOrCreate($user);

        // ── Today's attendance state (reused, never re-derived) ──
        $dayState = $this->attendanceService->getAttendanceDayState($user, $today);
        $todayIsNonWorking = $this->attendanceService->isTodayNonWorking();
        $todayCategory = $this->attendanceService->todayCategory();
        $markableOtherHalf = $this->attendanceService->markableOtherHalfToday($user);
        $todayCard = $this->resolveTodayCardState($dayState['attendance'] ?? null, $markableOtherHalf, $todayIsNonWorking, $user, $today);

        $stats = [
            'my_requests' => ExpenseRequest::where('requested_by', $userId)->count(),
            'pending_requests' => ExpenseRequest::where('requested_by', $userId)->pending()->count(),
            'approved_requests' => ExpenseRequest::where('requested_by', $userId)->approved()->count(),
            'approved_amount' => ExpenseRequest::where('requested_by', $userId)->approved()->sum('amount'),
            'rejected_requests' => ExpenseRequest::where('requested_by', $userId)->rejected()->count(),
            'monthly_expense' => ExpenseRequest::where('requested_by', $userId)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('amount'),
            'reimbursement_pending' => ExpenseRequest::where('requested_by', $userId)
                ->reimbursementPending()->sum('amount'),
            'wallet_balance' => $wallet->balance,
            'wallet_low' => $wallet->isLow(),
            'wallet_negative' => $wallet->isNegative(),
        ];

        // ── Leave balances (reused service) ──
        $leaveBalances = $this->leaveBalanceService->balancesForAllTypes($user, $today);

        // ── Pending requests (employee's own) ──
        $pendingLeave = LeaveRequest::with('leaveType')
            ->where('user_id', $userId)->where('status', 'pending')
            ->latest('start_date')->limit(5)->get();
        $pendingRegularizations = EmployeeAttendanceRegularization::where('user_id', $userId)
            ->where('request_status', 'pending')
            ->latest('attendance_date')->limit(5)->get();
        $pendingOvertime = EmployeeOvertime::where('user_id', $userId)
            ->where('request_status', 'pending')
            ->latest('ot_date')->limit(5)->get();

        // ── Request summary chips (Leave requests, as the primary HR-request type) ──
        $leaveStatusCounts = LeaveRequest::where('user_id', $userId)
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');
        $leaveCounts = [
            'pending' => (int) ($leaveStatusCounts['pending'] ?? 0),
            'approved' => (int) ($leaveStatusCounts['approved'] ?? 0),
            'rejected' => (int) ($leaveStatusCounts['rejected'] ?? 0),
        ];

        // ── Upcoming approved leave ──
        $upcomingLeave = LeaveRequest::with('leaveType')
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->whereDate('end_date', '>=', $today->toDateString())
            ->orderBy('start_date')
            ->first();

        // ── Overtime summary (hours only — never monetary) ──
        $otSummary = [
            'approved_hours_this_month' => (float) EmployeeOvertime::where('user_id', $userId)
                ->where('request_status', 'approved')
                ->whereMonth('ot_date', $today->month)
                ->whereYear('ot_date', $today->year)
                ->sum('hours'),
            'pending_count' => EmployeeOvertime::where('user_id', $userId)
                ->where('request_status', 'pending')->count(),
        ];

        // ── Advance eligibility (amount only) ──
        $advanceEligibility = $this->advanceEligibilityService->evaluate($user, $today);

        // ── Recent activity across Leave / Regularization / OT ──
        $recentActivity = collect()
            ->concat(LeaveRequest::with('leaveType')->where('user_id', $userId)->whereIn('status', ['approved', 'rejected', 'cancelled'])->latest('updated_at')->limit(5)->get()->map(fn ($r) => [
                'type' => 'leave', 'label' => ($r->leaveType->name ?? 'Leave').' request',
                'status' => $r->status, 'date' => $r->updated_at, 'route' => route('employee.leave.show', $r),
            ]))
            ->concat(EmployeeAttendanceRegularization::where('user_id', $userId)->whereIn('request_status', ['approved', 'rejected', 'cancelled'])->latest('updated_at')->limit(5)->get()->map(fn ($r) => [
                'type' => 'regularization', 'label' => 'Attendance regularization',
                'status' => $r->request_status, 'date' => $r->updated_at, 'route' => route('employee.attendance-regularizations.show', $r),
            ]))
            ->concat(EmployeeOvertime::where('user_id', $userId)->whereIn('request_status', ['approved', 'rejected', 'cancelled'])->latest('updated_at')->limit(5)->get()->map(fn ($r) => [
                'type' => 'overtime', 'label' => 'Overtime request',
                'status' => $r->request_status, 'date' => $r->updated_at, 'route' => route('employee.overtime.show', $r),
            ]))
            ->sortByDesc('date')
            ->take(8)
            ->values();

        $recentRequests = ExpenseRequest::with(['category'])
            ->where('requested_by', $userId)
            ->latest()
            ->limit(5)
            ->get();

        // ── My work: things only this employee can move forward (prioritised, max a handful) ──
        $todo = [];
        $isStore = $user->isStorekeeper();
        $toReceive = Purchase::whereIn('status', ['approved', 'partially_received'])
            ->when(! $isStore, fn ($q) => $q->where(fn ($w) => $w->where('created_by', $userId)
                ->orWhereIn('purchase_plan_id', PurchasePlan::where('created_by', $userId)->select('id'))))
            ->orderBy('purchase_date')->get(['id', 'vendor_id', 'supplier_name', 'purchase_date']);
        if ($toReceive->isNotEmpty()) {
            $first = $toReceive->first();
            $todo[] = ['i' => 'bi-box-arrow-in-down', 'tone' => 'info', 'n' => $toReceive->count(),
                't' => $toReceive->count() === 1 ? 'Receive goods from '.$first->supplierLabel() : 'Receive goods — '.$toReceive->count().' purchases waiting',
                's' => 'When the goods arrive: check quantity, enter bill rates, attach the bill.',
                'url' => $toReceive->count() === 1 ? route('inventory.purchases.receive-form', $first) : route('inventory.purchases.index'), 'btn' => 'Receive'];
        }
        $usage = MaterialRequest::where('requested_by', $userId)->where('status', 'issued')->count();
        if ($usage) {
            $todo[] = ['i' => 'bi-clipboard-check', 'tone' => 'warn', 'n' => $usage, 't' => 'Record usage for '.$usage.' '.Str::plural('material request', $usage),
                's' => 'Enter what was used, wasted and returned after cooking.', 'url' => route('inventory.material-requests.index'), 'btn' => 'Record'];
        }
        $sentBack = PurchasePlan::where('created_by', $userId)->where('status', 'rejected')->latest('rejected_at')->first();
        if ($sentBack) {
            $todo[] = ['i' => 'bi-arrow-return-left', 'tone' => 'bad', 't' => 'Purchase plan sent back: '.$sentBack->title,
                's' => Str::limit((string) $sentBack->rejection_reason, 90), 'url' => route('inventory.plans.show', $sentBack), 'btn' => 'Fix'];
        }
        $toBuy = PurchasePlan::where('created_by', $userId)->where('status', 'approved')->latest('approved_at')->first();
        if ($toBuy) {
            $todo[] = ['i' => 'bi-cart-check', 'tone' => 'ok', 't' => 'Approved — buy: '.$toBuy->title,
                's' => 'Choose the shop, create the purchase and send the list.', 'url' => route('inventory.plans.show', $toBuy).'#act-buy', 'btn' => 'Buy'];
        }
        $drafts = MaterialRequest::where('requested_by', $userId)->where('status', 'draft')->count()
            + PurchasePlan::where('created_by', $userId)->where('status', 'draft')->count();
        if ($drafts) {
            $todo[] = ['i' => 'bi-pencil', 'tone' => 'muted', 'n' => $drafts, 't' => $drafts.' '.Str::plural('draft', $drafts).' not sent yet',
                's' => 'Material requests or purchase plans you started.', 'url' => route('inventory.material-requests.index'), 'btn' => 'Open'];
        }

        // ── Today in the kitchen (hall orders with food + daily meal register) ──
        $todayStr = $today->toDateString();
        $kitchen = HallBooking::whereDate('booking_date', $todayStr)->where('status', '!=', 'cancelled')
            ->whereIn('booking_type', ['hall_food', 'food_only'])->orderBy('start_time')->take(4)
            ->get(['id', 'customer_name', 'event_type', 'start_time', 'number_of_people'])
            ->map(fn ($b) => ['t' => $b->customer_name, 's' => trim(($b->event_type ? ucfirst(str_replace('_', ' ', $b->event_type)).' · ' : '').($b->start_time ? Carbon::parse($b->start_time)->format('g:i A') : '')), 'n' => (int) $b->number_of_people, 'k' => 'Hall'])
            ->concat(MealEntry::with(['client:id,name', 'items'])->whereDate('entry_date', $todayStr)->get()
                ->map(function ($e) {
                    $counts = $e->items->mapWithKeys(fn ($i) => [$i->meal_type => (int) ($i->planned_count ?? $i->actual_count)])->filter();

                    return ['t' => $e->client?->name, 's' => $counts->map(fn ($c, $m) => ucfirst(str_replace('_', ' ', $m)).' '.$c)->join(' · '), 'n' => (int) $counts->max(), 'k' => 'Meals'];
                })->filter(fn ($x) => $x['n'] > 0))
            ->take(5)->values();

        // ── Waiting for someone else's decision (one list) ──
        $waiting = collect()
            ->concat($pendingLeave->map(fn ($r) => ['t' => ($r->leaveType->name ?? 'Leave'), 's' => $r->start_date?->format('d M').($r->end_date && ! $r->end_date->equalTo($r->start_date) ? ' – '.$r->end_date->format('d M') : ''), 'url' => route('employee.leave.show', $r)]))
            ->concat($pendingOvertime->map(fn ($r) => ['t' => 'Overtime', 's' => $r->ot_date?->format('d M').' · '.rtrim(rtrim(number_format((float) $r->hours, 2), '0'), '.').'h', 'url' => route('employee.overtime.show', $r)]))
            ->concat($pendingRegularizations->map(fn ($r) => ['t' => 'Attendance correction', 's' => $r->attendance_date?->format('d M'), 'url' => route('employee.attendance-regularizations.show', $r)]))
            ->concat(PurchasePlan::where('created_by', $userId)->where('status', 'submitted')->latest()->take(3)->get()->map(fn ($p) => ['t' => 'Purchase plan', 's' => $p->title, 'url' => route('inventory.plans.show', $p)]))
            ->concat(MaterialRequest::where('requested_by', $userId)->where('status', 'submitted')->latest()->take(3)->get()->map(fn ($m) => ['t' => 'Material request', 's' => $m->reference(), 'url' => route('inventory.material-requests.show', $m)]))
            ->concat(ExpenseRequest::where('requested_by', $userId)->pending()->latest()->take(3)->get()->map(fn ($e) => ['t' => 'Expense ₹'.number_format((float) $e->amount, 0), 's' => Str::limit((string) $e->title, 40), 'url' => route('employee.expense-requests.show', $e)]));

        return view('employee.dashboard', compact(
            'todo', 'kitchen', 'waiting',
            'stats',
            'recentRequests',
            'dayState',
            'todayIsNonWorking',
            'todayCategory',
            'markableOtherHalf',
            'todayCard',
            'leaveBalances',
            'pendingLeave',
            'pendingRegularizations',
            'pendingOvertime',
            'leaveCounts',
            'upcomingLeave',
            'otSummary',
            'advanceEligibility',
            'recentActivity',
        ));
    }

    /**
     * Presentation-only mapping of today's attendance state (as already
     * computed by EmployeeAttendanceService::getAttendanceDayState()/
     * markableOtherHalfToday()) into one of 7 simplified card states for
     * the dashboard "Today" hero. This adds NO new attendance/leave rules —
     * it only decides which of the already-known facts to show and how to
     * word them. The one extra query below (today's complementary-half
     * EmployeeAttendanceSegment, if any) mirrors the identical lookup
     * already made inline by getMonthlyHistory() for past days; today just
     * doesn't have an equivalent value precomputed for it.
     *
     * Returns: ['headline' => string, 'lines' => string[],
     *           'completion' => ?string, 'action' => ?['label' => string]]
     */
    private function resolveTodayCardState(
        ?EmployeeAttendance $attendance,
        ?string $markableOtherHalf,
        bool $todayIsNonWorking,
        User $user,
        Carbon $today,
    ): array {
        $halfDayFamily = ['half_day', 'half_day_leave', 'half_day_lop'];
        $periodLabel = fn (string $period) => $period === 'first_half' ? 'First Half' : 'Second Half';

        // State 1 — nothing marked at all.
        if ($attendance === null) {
            return [
                'headline' => 'Attendance',
                'lines' => ['Not marked'],
                'completion' => null,
                'action' => $todayIsNonWorking ? null : ['label' => 'Mark Attendance'],
            ];
        }

        // State 4 — a plain full-day present mark.
        if ($attendance->status === 'present') {
            return [
                'headline' => 'Attendance',
                'lines' => ['✓ Full Day'],
                'completion' => null,
                'action' => null,
            ];
        }

        if (in_array($attendance->status, $halfDayFamily, true) && $attendance->half_day_period !== null) {
            $period = $attendance->half_day_period;
            $otherPeriod = $period === 'first_half' ? 'second_half' : 'first_half';
            $ownIsLeave = in_array($attendance->status, ['half_day_leave', 'half_day_lop'], true);
            $ownLabel = $ownIsLeave
                ? ($attendance->leaveRequest?->leaveType?->name ?? ($attendance->status === 'half_day_lop' ? 'Loss of Pay' : 'Leave'))
                : 'Attendance';

            $segment = EmployeeAttendanceSegment::where('user_id', $user->id)
                ->whereDate('attendance_date', $today->toDateString())
                ->where('period', $otherPeriod)
                ->with('leaveRequest.leaveType')
                ->first();

            if ($segment === null) {
                if ($ownIsLeave) {
                    // State 7 — half-day leave only, opposite half genuinely
                    // unmarked. Only ever offer the action when the service
                    // itself says the other half is still markable.
                    return [
                        'headline' => 'Attendance & Leave',
                        'lines' => ["✓ {$periodLabel($period)} · {$ownLabel}"],
                        'completion' => null,
                        'action' => $markableOtherHalf ? ['label' => 'Mark '.$periodLabel($otherPeriod)] : null,
                    ];
                }

                // States 2/3 — one half marked present, other half free.
                return [
                    'headline' => 'Attendance',
                    'lines' => ["✓ {$periodLabel($period)} marked"],
                    'completion' => null,
                    'action' => $markableOtherHalf ? ['label' => 'Mark '.$periodLabel($otherPeriod)] : null,
                ];
            }

            $otherIsLeave = in_array($segment->status, ['leave', 'lop'], true);
            $otherLabel = $otherIsLeave
                ? ($segment->leaveRequest?->leaveType?->name ?? ($segment->status === 'lop' ? 'Loss of Pay' : 'Leave'))
                : 'Attendance';

            if ($ownIsLeave || $otherIsLeave) {
                // States 5/6 — one half attendance, one half leave.
                return [
                    'headline' => 'Attendance & Leave',
                    'lines' => [
                        "✓ {$periodLabel($period)} · {$ownLabel}",
                        "✓ {$periodLabel($otherPeriod)} · {$otherLabel}",
                    ],
                    'completion' => 'Day completed',
                    'action' => null,
                ];
            }

            // Both halves independently marked present -> a completed full day.
            return [
                'headline' => 'Attendance',
                'lines' => ['✓ Full Day'],
                'completion' => null,
                'action' => null,
            ];
        }

        // Full-day leave/LOP/absent — outside the 7 enumerated states, but
        // still needs a sane, non-crashing rendering.
        $label = $attendance->leaveRequest?->leaveType?->name ?? ucfirst(str_replace('_', ' ', $attendance->status));

        return [
            'headline' => 'Attendance',
            'lines' => ["✓ {$label}"],
            'completion' => null,
            'action' => null,
        ];
    }
}
