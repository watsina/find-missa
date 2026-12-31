<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The rules shared by everything a team owns: reading needs the ".read"
 * permission, changing needs ".write", and both only within the current team.
 *
 * Super admins skip policies altogether (see AppServiceProvider).
 */
abstract class TeamResourcePolicy
{
    /**
     * The permission in config/acl.php, without ".read" or ".write".
     */
    protected string $permission;

    public function viewAny(User $user): bool
    {
        return $user->can("{$this->permission}.read");
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user) && $this->isInCurrentTeam($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->can("{$this->permission}.write");
    }

    public function update(User $user, Model $model): bool
    {
        return $this->create($user) && $this->isInCurrentTeam($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    protected function isInCurrentTeam(User $user, Model $model): bool
    {
        return $model->getAttribute('team_id') === $user->current_team_id;
    }
}
