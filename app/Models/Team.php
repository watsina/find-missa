<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use App\Models\Concerns\RecordsUserActions;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A team manages the churches of one country.
 */
class Team extends Model
{
    /** @use HasFactory<\Database\Factories\TeamFactory> */
    use HasFactory;

    use RecordsUserActions;

    protected $guarded = [];

    /**
     * Get the ID of the team this request works in, or null on public pages.
     */
    public static function currentId(): ?int
    {
        return Context::get('team_id');
    }

    /**
     * Limit every team-owned model to this team for the rest of the request.
     */
    public function makeCurrent(): void
    {
        Context::add('team_id', $this->id);
    }

    /**
     * Get the team that visitors see: the one they chose, or else the first one.
     */
    public static function forCountry(?string $country): self
    {
        return self::query()
            ->when($country, fn ($query) => $query->where('country', $country))
            ->oldest('id')
            ->firstOrFail();
    }

    /**
     * The owner can do everything in the team, with or without a membership.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<User, $this, TeamMember>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, TeamMember::class)->withTimestamps();
    }

    /**
     * @return HasMany<TeamMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /**
     * @return HasMany<TeamInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }
}
