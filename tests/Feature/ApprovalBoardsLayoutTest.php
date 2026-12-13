<?php

use App\Models\EmployeeAttendanceRegularization;
use App\Models\User;

function boardCorrection(User $user, string $date, array $extra = []): EmployeeAttendanceRegularization
{
    $r = EmployeeAttendanceRegularization::create(['user_id' => $user->id, 'attendance_date' => $date,
        'requested_status' => 'present', 'reason' => 'x', 'created_by' => $user->id]);
    $r->forceFill($extra)->save();

    return $r;
}

test('the waiting tab shows requests as cards and the last decided ones below, without revoke', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();
    boardCorrection($user, '2026-08-11');
    boardCorrection($user, '2026-08-12', ['request_status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);

    $this->actingAs($admin)->get(route('admin.attendance-regularizations.index'))->assertOk()
        ->assertSee('class="rb-cards"', false)->assertSee('Recently decided')->assertSee('12 Aug 2026')
        ->assertDontSee('Approved by mistake? Revoke');
    $this->actingAs($admin)->get(route('admin.attendance-regularizations.index', ['tab' => 'decided']))->assertOk()
        ->assertSee('Approved by mistake? Revoke')->assertDontSee('Recently decided');
});

test('empty approval boards still render on admin and manager pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manager = User::factory()->create(['role' => 'manager']);

    $this->actingAs($admin)->get(route('admin.attendance-regularizations.index'))->assertOk()->assertSee('All caught up')->assertDontSee('Recently decided');
    $this->actingAs($admin)->get(route('admin.leave.requests.index'))->assertOk()->assertSee('No leave requests found');
    $this->actingAs($admin)->get(route('admin.overtime.index'))->assertOk()->assertSee('no overtime waiting');
    $this->actingAs($manager)->get(route('manager.attendance-regularizations.index'))->assertOk();
    $this->actingAs($manager)->get(route('manager.leave.requests.index'))->assertOk();
});
