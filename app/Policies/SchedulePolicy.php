<?php

namespace App\Policies;

class SchedulePolicy extends TeamResourcePolicy
{
    protected string $permission = 'schedules';
}
