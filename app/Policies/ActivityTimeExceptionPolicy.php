<?php

namespace App\Policies;

class ActivityTimeExceptionPolicy extends TeamResourcePolicy
{
    protected string $permission = 'activity-times';
}
