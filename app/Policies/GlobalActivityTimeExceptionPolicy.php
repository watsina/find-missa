<?php

namespace App\Policies;

class GlobalActivityTimeExceptionPolicy extends TeamResourcePolicy
{
    protected string $permission = 'global-exceptions';
}
