<?php

namespace App\Policies;

class SpecialDayPolicy extends TeamResourcePolicy
{
    protected string $permission = 'schedules';
}
