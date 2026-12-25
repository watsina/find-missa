<?php

namespace App\Policies;

class OneTimeActivityPolicy extends TeamResourcePolicy
{
    protected string $permission = 'activity-times';
}
