<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Picks a team for people who don't have one yet, or lost access to theirs.
 */
class SetCurrentTeamOnLogin
{
    public function handle(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;

        if (! $user->currentTeam || ! $user->canAccessTeam($user->currentTeam)) {
            $user->switchTeam($user->allTeams()->first());
        }
    }
}
