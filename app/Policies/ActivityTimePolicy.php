<?php

namespace App\Policies;

class ActivityTimePolicy extends TeamResourcePolicy
{
    protected string $permission = 'activity-times';
}
