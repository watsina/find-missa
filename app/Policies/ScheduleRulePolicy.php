<?php

namespace App\Policies;

class ScheduleRulePolicy extends TeamResourcePolicy
{
    protected string $permission = 'activity-times';
}
