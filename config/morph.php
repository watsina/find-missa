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
    'holiday-instance' => Models\HolidayInstance::class,
    'public-holiday' => Models\PublicHoliday::class,
    'schedule' => Models\Schedule::class,
    'schedule-period' => Models\SchedulePeriod::class,
    'activity-schedule' => Models\ActivitySchedule::class,
    'schedule-day-detail' => Models\ScheduleDayDetail::class,
    'schedule-rule' => Models\ScheduleRule::class,
    'schedule-override' => Models\ScheduleOverride::class,
    'liturgical-schedule' => Models\LiturgicalSchedule::class,
    'liturgical-schedule-time' => Models\LiturgicalScheduleTime::class,
    'one-time-activity' => Models\OneTimeActivity::class,
    'adoration-chapel' => Models\AdorationChapel::class,
    'adoration-chapel-schedule' => Models\AdorationChapelSchedule::class,
    'adoration-chapel-schedule-detail' => Models\AdorationChapelScheduleDetail::class,
    'adoration-chapel-exception' => Models\AdorationChapelException::class,
];
