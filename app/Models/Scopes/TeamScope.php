<?php

namespace App\Models\Scopes;

use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Limits queries to the current team. On public pages there is no current
 * team, and queries cover every country.
 */
class TeamScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if ($teamId = Team::currentId()) {
            $builder->where($model->qualifyColumn('team_id'), $teamId);
        }
    }
}
