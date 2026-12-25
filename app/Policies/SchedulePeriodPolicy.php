<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Every team can see the universal periods, which have no team. Only super
 * admins can change those.
 */
class SchedulePeriodPolicy extends TeamResourcePolicy
{
    protected string $permission = 'schedule-periods';

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model)
            || ($model->getAttribute('team_id') === null && $this->viewAny($user));
    }
}
