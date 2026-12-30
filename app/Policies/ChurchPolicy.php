<?php

namespace App\Policies;

class ChurchPolicy extends TeamResourcePolicy
{
    protected string $permission = 'churches';
}
