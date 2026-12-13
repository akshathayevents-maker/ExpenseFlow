<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * There is no weekly off any more: every day can be marked and counts as a working day.
 *
 * Salary is calculated live and never stored, so simply emptying `weekly_off_days` would turn every past Sunday into
 * an unmarked, unpaid day. The old setting is therefore kept and only ENDS on the day this runs (Indian date): days
 * before it keep their weekly off, that day and all later days do not. Read only by PayableDaysCalculator.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->insertOrIgnore([
            'key' => 'weekly_off_ended_on',
            'value' => Carbon::now('Asia/Kolkata')->toDateString(),
            'type' => 'string',
            'group' => 'employee_self_service',
            'label' => 'No Weekly Off From (date; empty = weekly off still applies)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'weekly_off_ended_on')->delete();
    }
};
