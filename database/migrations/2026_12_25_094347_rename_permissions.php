<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const array NEW_NAMES = [
        'diocese' => 'dioceses',
        'parish' => 'parishes',
        'subParish' => 'sub-parishes',
        'church' => 'churches',
        'activity-time' => 'activity-times',
        'priest' => 'priests',
        'holiday' => 'holidays',
        'schedule-period' => 'schedule-periods',
        'global-exception' => 'global-exceptions',
        'team-member' => 'team-members',
        'role' => 'roles',
        'action-log' => 'action-logs',
    ];

    /**
     * Old roles use singular names. A seeder used to rename them on every deploy.
     */
    public function up(): void
    {
        foreach (self::NEW_NAMES as $old => $new) {
            foreach (['read', 'write'] as $action) {
                DB::table('role_permissions')
                    ->where('permission', "{$old}.{$action}")
                    ->update(['permission' => "{$new}.{$action}"]);
            }
        }
    }
};
