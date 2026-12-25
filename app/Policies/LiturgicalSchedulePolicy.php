<?php

namespace App\Policies;

class LiturgicalSchedulePolicy extends TeamResourcePolicy
{
    protected string $permission = 'activity-times';
}
