<?php

namespace App\Policies;

use App\Models\User;

class RolePolicy extends TeamResourcePolicy
{
    protected string $permission = 'roles';

    /**
     * People who manage members need the list of roles to choose from.
     */
    public function viewAny(User $user): bool
    {
        return parent::viewAny($user) || $user->can('team-members.write');
    }
}
