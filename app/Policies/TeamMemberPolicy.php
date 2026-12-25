<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TeamMemberPolicy extends TeamResourcePolicy
{
    protected string $permission = 'team-members';

    /**
     * Members can be removed by whoever manages them, and can leave by themselves.
     */
    public function delete(User $user, Model $model): bool
    {
        return $model->getAttribute('user_id') === $user->id || parent::delete($user, $model);
    }
}
