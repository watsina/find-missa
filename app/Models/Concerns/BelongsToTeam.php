<?php

namespace App\Models\Concerns;

use App\Models\Team;
use App\Models\Scopes\TeamScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTeam
{
    protected static function bootBelongsToTeam(): void
    {
        static::addGlobalScope(new TeamScope);

        // Whatever a request sends, new records belong to the team it works in.
        static::creating(function ($model) {
            if ($teamId = Team::currentId()) {
                $model->team_id = $teamId;
            }
        });
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
