<?php

namespace App\Policies;

class ActivitySchedulePolicy extends TeamResourcePolicy
{
    protected string $permission = 'activity-times';
}
