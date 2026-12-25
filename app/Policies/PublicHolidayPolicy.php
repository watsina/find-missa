<?php

namespace App\Policies;

class PublicHolidayPolicy extends TeamResourcePolicy
{
    protected string $permission = 'holidays';
}
