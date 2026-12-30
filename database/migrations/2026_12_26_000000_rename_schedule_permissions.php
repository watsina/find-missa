<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * One permission now covers everything about a church's timetable. The
     * pages for global exceptions and schedule periods no longer exist.
     */
    public function up(): void
    {
        foreach (['read', 'write'] as $action) {
            DB::table('role_permissions')
                ->where('permission', "activity-times.{$action}")
                ->update(['permission' => "schedules.{$action}"]);

            DB::table('role_permissions')
                ->whereIn('permission', ["global-exceptions.{$action}", "schedule-periods.{$action}"])
                ->delete();
        }
    }
};
