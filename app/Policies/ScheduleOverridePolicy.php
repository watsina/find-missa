<?php

namespace App\Policies;

class ScheduleOverridePolicy extends TeamResourcePolicy
{
    protected string $permission = 'schedules';
}
