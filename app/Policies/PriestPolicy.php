<?php

namespace App\Policies;

class PriestPolicy extends TeamResourcePolicy
{
    protected string $permission = 'priests';
}
