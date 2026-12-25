<?php

namespace App\Models\Concerns;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasRoles
{
    /**
     * The user's roles in all of their teams. While a team is current, only
     * the roles in that team.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /**
     * Get the names of the permissions the user has in their current team.
     *
     * Team owners have all of them. Everyone else gets them from their roles.
     *
     * @return Collection<int, string>
     */
    public function permissions(): Collection
    {
        if (! $this->currentTeam) {
            return collect();
        }

        if ($this->is_admin || $this->ownsTeam($this->currentTeam)) {
            return Permission::allNames();
        }

        return $this->loadMissing('roles.permissions')->roles
            ->where('team_id', $this->current_team_id)
            ->flatMap(fn (Role $role) => $role->permissions->pluck('permission'))
            ->unique()
            ->values();
    }

    public function hasPermissionTo(string $permission): bool
    {
        return $this->permissions()->contains($permission);
    }
}
