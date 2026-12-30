<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

/**
 * Only super admins create teams, and they skip policies altogether.
 */
class TeamPolicy
{
    public function view(User $user, Team $team): bool
    {
        return $user->ownsTeam($team) || $user->can('team-members.read');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Team $team): bool
    {
        return $user->ownsTeam($team);
    }
}
