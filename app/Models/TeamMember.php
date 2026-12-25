<?php

namespace App\Models;

use App\Models\Scopes\TeamScope;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy(TeamScope::class)]
class TeamMember extends Pivot
{
    protected $table = 'team_members';

    public $incrementing = true;

    protected static function booted(): void
    {
        static::deleted(function (self $member) {
            $member->syncRoles([]);

            // Without this, they would stay in the team until they switch.
            if ($member->user->current_team_id === $member->team_id) {
                $member->user->switchTeam($member->user->allTeams()->first());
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOwner(): bool
    {
        return $this->team->user_id === $this->user_id;
    }

    /**
     * Replace the member's roles in this team. Their roles in other teams stay.
     *
     * @param  array<int, int>  $roleIds
     */
    public function syncRoles(array $roleIds): void
    {
        $teamRoleIds = Role::where('team_id', $this->team_id)->pluck('id');

        $this->user->roles()->detach($teamRoleIds);
        $this->user->roles()->attach($teamRoleIds->intersect($roleIds));
        $this->user->unsetRelation('roles');
    }
}
