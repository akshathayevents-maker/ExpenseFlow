<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Models\LeavePolicyTemplate;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\LeavePolicyAssignmentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private LeavePolicyAssignmentService $assignmentService) {}

    public function index(Request $request): View
    {
        $search = $request->get('search', '');
        $role   = $request->get('role', '');
        $status = $request->get('status', '');

        $employees = User::whereIn('role', ['employee', 'manager'])
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name',  'ilike', "%{$search}%")
                ->orWhere('email', 'ilike', "%{$search}%")
                ->orWhere('phone', 'ilike', "%{$search}%")
            ))
            ->when($role,   fn ($q, $v) => $q->where('role', $v))
            ->when($status !== '', fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Global workforce stats (unfiltered — always reflects full picture)
        $stats = [
            'total'    => User::whereIn('role', ['employee', 'manager'])->count(),
            'managers' => User::where('role', 'manager')->count(),
            'active'   => User::whereIn('role', ['employee', 'manager'])->where('is_active', true)->count(),
            'inactive' => User::whereIn('role', ['employee', 'manager'])->where('is_active', false)->count(),
            'recent'   => User::whereIn('role', ['employee', 'manager'])
                              ->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        // Today's attendance (business day) — so the list doubles as a "who is in today" board.
        $todayStr = app(\App\Services\EmployeeAttendanceService::class)->today()->toDateString();
        $todayRows = \App\Models\EmployeeAttendance::whereDate('attendance_date', $todayStr)
            ->whereIn('user_id', User::whereIn('role', ['employee', 'manager'])->where('is_active', true)->pluck('id'))
            ->pluck('status', 'user_id');
        $today = $todayRows->all();
        $stats['present_today'] = $todayRows->filter(fn ($s) => in_array($s, ['present', 'half_day'], true))->count();
        $stats['leave_today'] = $todayRows->filter(fn ($s) => in_array($s, ['leave', 'half_day_leave'], true))->count();
        $stats['unmarked_today'] = max(0, $stats['active'] - $todayRows->count());

        return view('admin.employees.index',
            compact('employees', 'search', 'role', 'status', 'stats', 'today'));
    }

    public function create(): View
    {
        $leavePolicyTemplates = LeavePolicyTemplate::active()->orderBy('name')->get();
        $defaultLeavePolicyTemplate = $leavePolicyTemplates->firstWhere('is_default', true);

        return view('admin.employees.create', compact('leavePolicyTemplates', 'defaultLeavePolicyTemplate'));
    }

    public function show(User $employee): View
    {
        $currentSalary = $employee->currentSalaryAsOf(now());
        $salaryHistory = $employee->salaries()->orderByDesc('effective_from')->limit(5)->get();

        return view('admin.employees.show', compact('employee', 'currentSalary', 'salaryHistory'));
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Employee creation + leave-policy template assignment must
        // succeed or fail together — one transaction boundary. If the
        // assignment step throws (e.g. a bad template item causes a DB
        // error), the User row created in the same transaction is rolled
        // back too, so no orphaned account is left without its intended
        // policy.
        $user = DB::transaction(function () use ($data) {
            // role/is_active are not in User::$fillable (prevents mass-assignment via
            // other endpoints). Explicit assignment is required here for authorized admin action.
            $user = User::create([
                'name'                   => $data['name'],
                'email'                  => $data['email'],
                'phone'                  => $data['phone'] ?? null,
                'password'               => $data['password'],
                'employment_start_date'  => $data['employment_start_date'] ?? null,
                'employment_end_date'    => $data['employment_end_date'] ?? null,
            ]);
            $user->role      = $data['role'];
            $user->is_active = $data['is_active'] ?? true;
            $user->save();

            // Resolve which template to assign: an explicit selection wins;
            // otherwise fall back to the configured default (if any); if
            // neither exists, the employee is created with no leave policy
            // at all — a silently valid state (e.g. LOP-only employees).
            $template = null;
            if (! empty($data['leave_policy_template_id'])) {
                $template = LeavePolicyTemplate::find($data['leave_policy_template_id']);
            } else {
                $template = LeavePolicyTemplate::where('is_default', true)->first();
            }

            // StoreEmployeeRequest rejects the submission before this point
            // if a template would be assigned (explicit or default) but no
            // employment_start_date was given — effective_from must never
            // be silently invented (e.g. defaulted to today()), since that
            // would corrupt this employee's first-year pro-rata the moment
            // a real start date is added later. So by the time we get
            // here, $user->employment_start_date is guaranteed present
            // whenever $template is non-null.
            if ($template) {
                $this->assignmentService->assignTemplate(
                    $user,
                    $template,
                    auth()->user(),
                    Carbon::parse($user->employment_start_date),
                );
            }

            return $user;
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee created successfully.');
    }

    public function edit(User $employee): View
    {
        return view('admin.employees.edit', compact('employee'));
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        $data = $request->validated();

        // Explicitly assign fillable fields only
        $employee->name                  = $data['name'];
        $employee->email                 = $data['email'];
        $employee->phone                 = $data['phone'] ?? null;
        $employee->employment_start_date = $data['employment_start_date'] ?? null;
        $employee->employment_end_date   = $data['employment_end_date'] ?? null;

        if (! empty($data['password'])) {
            $employee->password = $data['password'];
        }

        // role/is_active are not in $fillable — explicit assignment for authorized admin action
        $employee->role      = $data['role'];
        $employee->is_active = (bool) ($data['is_active'] ?? $employee->is_active);
        // Central-store handover / goods receipt capability (not mass-assignable).
        $wasStorekeeper = (bool) $employee->is_storekeeper;
        $employee->is_storekeeper = $request->boolean('is_storekeeper');

        $employee->save();

        if ($wasStorekeeper !== (bool) $employee->is_storekeeper) {
            app(AuditLogService::class)->log('storekeeper_changed', 'user', $employee->id, $employee->name,
                ['is_storekeeper' => $wasStorekeeper], ['is_storekeeper' => (bool) $employee->is_storekeeper]);
        }

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy(User $employee): RedirectResponse
    {
        if ($employee->id === auth()->id()) {
            return back()->with('error', 'Cannot delete your own account.');
        }

        $employee->delete();

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee deleted successfully.');
    }

    public function toggleStatus(User $employee): RedirectResponse
    {
        if ($employee->id === auth()->id()) {
            return back()->with('error', 'Cannot deactivate your own account.');
        }

        // is_active is intentionally excluded from $fillable (see User model)
        // to prevent mass-assignment from request input — update() would
        // silently discard it here, so it's written via forceFill(), the
        // same pattern already used for every other hardened field in the app.
        $employee->forceFill(['is_active' => ! $employee->is_active])->save();

        $status = $employee->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Employee {$status} successfully.");
    }
}
