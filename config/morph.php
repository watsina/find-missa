<?php

use App\Models;

return [
    'user' => Models\User::class,
    'login' => Models\Login::class,
    'team' => Models\Team::class,
    'team-invitation' => Models\TeamInvitation::class,
    'team-member' => Models\TeamMember::class,
    'role' => Models\Role::class,
    'role-permission' => Models\RolePermission::class,
    'diocese' => Models\Diocese::class,
    'parish' => Models\Parish::class,
    'subParish' => Models\SubParish::class,
    'church' => Models\Church::class,
    'priest' => Models\Priest::class,
    'holiday' => Models\Holiday::class,
    'public-holiday' => Models\PublicHoliday::class,
    'schedule' => Models\Schedule::class,
    'schedule-override' => Models\ScheduleOverride::class,
];
