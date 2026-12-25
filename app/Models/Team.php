<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\RecordsUserActions;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Team extends Model
{
    /** @use HasFactory<\Database\Factories\TeamFactory> */
    use HasFactory;

    use RecordsUserActions;

    protected $guarded = [];

    /**
     * Get all of the members that belong to the team.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function members()
    {
        return $this->belongsToMany(User::class, TeamMember::class)
            ->withTimestamps()
            ->as('membership');
    }

    /**
     * Get all of the pending member invitations for the team.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function invitations()
    {
        return $this->hasMany(TeamInvitation::class);
    }
}
