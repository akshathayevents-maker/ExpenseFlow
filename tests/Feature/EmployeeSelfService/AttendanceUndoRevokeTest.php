<?php

use App\Models\AuditLog;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeAttendanceRegularization;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmployeeAttendanceService;

beforeEach(function () {
    Setting::set('weekly_off_days', '[]');
});

function urSvc(): EmployeeAttendanceService
{
    return app(EmployeeAttendanceService::class);
}

function urApproved(User $user, User $manager, string $status = 'present', ?string $prev = null): EmployeeAttendanceRegularization
{
    $date = urSvc()->today()->copy()->subDays(3)->toDateString();
    if ($prev) {
        EmployeeAttendance::create(['user_id' => $user->id, 'attendance_date' => $date, 'status' => $prev, 'marked_by' => $user->id, 'marked_at' => now(), 'source' => 'self']);
    }
    $reg = EmployeeAttendanceRegularization::create(['user_id' => $user->id, 'attendance_date' => $date, 'requested_status' => $status, 'reason' => 'x', 'created_by' => $user->id]);
    test()->actingAs($manager);
    urSvc()->approveRegularization($reg, $manager);

    return $reg->fresh();
}

test('employee can undo today\'s own mark and mark again', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('employee.attendance.mark-present'));
    expect(EmployeeAttendance::where('user_id', $user->id)->count())->toBe(1);

    $this->post(route('employee.attendance.undo-today'))->assertRedirect(route('employee.attendance.index'));

    expect(EmployeeAttendance::where('user_id', $user->id)->count())->toBe(0)
        ->and(AuditLog::where('module', 'employee_attendance')->where('action', 'unmarked')->exists())->toBeTrue();
    $this->post(route('employee.attendance.mark-present'));
    expect(EmployeeAttendance::where('user_id', $user->id)->count())->toBe(1);
});

test('undo never removes past days or rows written by an approval', function () {
    $user = User::factory()->create();
    $past = urSvc()->today()->copy()->subDay()->toDateString();
    EmployeeAttendance::create(['user_id' => $user->id, 'attendance_date' => $past, 'status' => 'present', 'marked_by' => $user->id, 'marked_at' => now(), 'source' => 'self']);
    EmployeeAttendance::create(['user_id' => $user->id, 'attendance_date' => urSvc()->today()->toDateString(), 'status' => 'present', 'marked_by' => $user->id, 'marked_at' => now(), 'source' => 'admin', 'corrected_by' => $user->id, 'corrected_at' => now()]);

    $this->actingAs($user)->post(route('employee.attendance.undo-today'))->assertSessionHas('error');

    expect(EmployeeAttendance::where('user_id', $user->id)->count())->toBe(2);
});

test('employee can ask for a day to be set to not worked (absent)', function () {
    $user = User::factory()->create();
    $manager = User::factory()->create(['role' => 'manager']);
    $reg = urApproved($user, $manager, 'absent', 'present');

    $row = EmployeeAttendance::where('user_id', $user->id)->first();
    expect($reg->request_status)->toBe('approved')->and($row->status)->toBe('absent')->and($row->previous_status)->toBe('present');
});

test('half-day correction needs which half', function () {
    $user = User::factory()->create();
    $date = urSvc()->today()->copy()->subDays(3)->toDateString();

    $this->actingAs($user->fresh())->post(route('employee.attendance-regularizations.store'), ['attendance_date' => $date, 'requested_status' => 'half_day'])
        ->assertSessionHasErrors('half_day_period');
    $this->post(route('employee.attendance-regularizations.store'), ['attendance_date' => $date, 'requested_status' => 'half_day', 'half_day_period' => 'first_half'])
        ->assertSessionHasNoErrors();
});

test('manager can revoke an approved correction with a reason; the day goes back', function () {
    $user = User::factory()->create();
    $manager = User::factory()->create(['role' => 'manager']);
    $reg = urApproved($user, $manager, 'present', 'half_day');

    $this->actingAs($manager)->patch(route('manager.attendance-regularizations.revoke', $reg), ['revoke_reason' => 'x'])->assertSessionHasErrors('revoke_reason');
    $this->patch(route('manager.attendance-regularizations.revoke', $reg), ['revoke_reason' => 'Approved by mistake'])->assertRedirect();

    $reg->refresh();
    $row = EmployeeAttendance::where('user_id', $user->id)->first();
    expect($reg->request_status)->toBe('cancelled')
        ->and($reg->review_note)->toContain('Approved by mistake')
        ->and($row->status)->toBe('half_day')
        ->and(AuditLog::where('module', 'employee_attendance_regularization')->where('action', 'revoked')->exists())->toBeTrue();
});

test('admin revoke removes a row the approval created', function () {
    $user = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $reg = urApproved($user, $admin);

    $this->actingAs($admin)->patch(route('admin.attendance-regularizations.revoke', $reg), ['revoke_reason' => 'Was on leave that day'])->assertRedirect();

    expect(EmployeeAttendance::where('user_id', $user->id)->count())->toBe(0);
});

test('only admin/manager can revoke, never their own, and only approved ones', function () {
    $user = User::factory()->create();
    $manager = User::factory()->create(['role' => 'manager']);
    $reg = urApproved($user, $manager);

    $this->actingAs($user)->patch(route('manager.attendance-regularizations.revoke', $reg), ['revoke_reason' => 'trying it'])->assertForbidden();

    $own = urApproved($manager, User::factory()->create(['role' => 'admin']));
    $this->actingAs($manager)->patch(route('manager.attendance-regularizations.revoke', $own), ['revoke_reason' => 'my own one'])->assertForbidden();

    $pending = EmployeeAttendanceRegularization::create(['user_id' => $user->id, 'attendance_date' => urSvc()->today()->copy()->subDays(5)->toDateString(), 'requested_status' => 'present', 'reason' => 'x', 'created_by' => $user->id]);
    $this->patch(route('manager.attendance-regularizations.revoke', $pending), ['revoke_reason' => 'not approved yet'])->assertForbidden();
});
