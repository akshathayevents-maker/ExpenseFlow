<?php

use App\Models\EmployeeAttendance;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmployeeAttendanceService;
use App\Services\EmployeeSalaryService;
use App\Services\MonthlyPayableService;
use App\Services\PayableDaysCalculator;
use Carbon\Carbon;

// 2026-12-13 is a Sunday. The weekly off ends on that day.
beforeEach(fn () => Setting::set('weekly_off_ended_on', '2026-12-13'));

function nwoMark(User $u, string $date): void
{
    EmployeeAttendance::create(['user_id' => $u->id, 'attendance_date' => $date, 'status' => 'present', 'marked_by' => $u->id, 'marked_at' => now(), 'source' => 'self']);
}

test('an employee can mark attendance on a Sunday and then use the dashboard', function () {
    $this->travelTo(Carbon::parse('2026-12-20 09:00', 'Asia/Kolkata'));
    $u = User::factory()->create()->fresh();

    $this->actingAs($u)->get(route('employee.dashboard'))->assertRedirect(route('employee.attendance.index'));
    $this->get(route('employee.attendance.index'))->assertOk()->assertDontSee('attendance is not applicable today');
    app(EmployeeAttendanceService::class)->markPresent($u);

    expect(EmployeeAttendance::where('user_id', $u->id)->whereDate('attendance_date', '2026-12-20')->value('status'))->toBe('present');
    $this->get(route('employee.dashboard'))->assertOk()->assertDontSee('Weekly Off')
        ->assertSee(route('meal-register.entries.create'), false)->assertSee('Meal entry');
    $this->get(route('meal-register.entries.create'))->assertOk();
});

test('Sundays before the change stay weekly offs, later ones are working days', function () {
    $calc = app(PayableDaysCalculator::class);
    $u = User::factory()->create();

    expect($calc->categoryForDate(Carbon::parse('2026-12-06')))->toBe('weekend')
        ->and($calc->categoryForDate(Carbon::parse('2026-12-13')))->toBe('weekday')
        ->and($calc->categoryForDate(Carbon::parse('2026-12-20')))->toBe('weekday')
        ->and($calc->applicableWorkingDays($u, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30')))->toBe(25)   // 5 Sundays, unchanged
        ->and($calc->applicableWorkingDays($u, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')))->toBe(30)   // only 6 Dec is off
        ->and($calc->applicableWorkingDays($u, Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31')))->toBe(31);
});

test('a past month keeps its full pay and a Sunday worked now is paid', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $u = User::factory()->create();
    $this->actingAs($admin);
    app(EmployeeSalaryService::class)->setSalary($u, 31000, Carbon::parse('2026-01-01'), $admin);
    for ($d = Carbon::parse('2026-11-01'); $d->month === 11; $d->addDay()) {
        if (! $d->isSunday()) {
            nwoMark($u, $d->toDateString());
        }
    }
    for ($d = Carbon::parse('2027-01-01'); $d->month === 1; $d->addDay()) {
        nwoMark($u, $d->toDateString());
    }
    $pay = fn (string $m) => app(MonthlyPayableService::class)->calculate($u, Carbon::parse($m)->startOfMonth(), Carbon::parse($m)->endOfMonth());

    expect($pay('2026-11-01')['payable_salary'])->toEqualWithDelta(31000, 0.01)
        ->and($pay('2027-01-01')['payable_days'])->toEqual(31.0)
        ->and($pay('2027-01-01')['payable_salary'])->toEqualWithDelta(31000, 0.01);

    EmployeeAttendance::where('user_id', $u->id)->whereDate('attendance_date', '2027-01-03')->delete();   // a Sunday not marked
    expect($pay('2027-01-01')['payable_salary'])->toEqualWithDelta(30000, 0.01);
});
