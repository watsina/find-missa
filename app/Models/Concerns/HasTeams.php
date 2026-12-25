<?php

namespace App\Models\Concerns;

use App\Models\Team;
use App\Models\TeamMember;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasTeams
{
    /**
     * The team the user is working in.
     *
     * @return BelongsTo<Team, $this>
     */
    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    /**
     * @return BelongsToMany<Team, $this, TeamMember>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, TeamMember::class)->withTimestamps();
    }

    /**
     * @return HasMany<Team, $this>
     */
    public function ownedTeams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * Get every team the user can work in. Super admins can work in all of them.
     *
     * @return Collection<int, Team>
     */
    public function allTeams(): Collection
    {
        $teams = $this->is_admin
            ? Team::all()
            : $this->ownedTeams()->get()->merge($this->teams()->get());

        return $teams->sortBy('name')->values();
    }

    public function ownsTeam(Team $team): bool
    {
        return $this->id === $team->user_id;
    }

    public function canAccessTeam(Team $team): bool
    {
        return $this->is_admin
            || $this->ownsTeam($team)
            || $this->teams()->whereKey($team->id)->exists();
    }

    public function switchTeam(?Team $team): void
    {
        $this->update(['current_team_id' => $team?->id]);
        $this->setRelation('currentTeam', $team);
    }
}
