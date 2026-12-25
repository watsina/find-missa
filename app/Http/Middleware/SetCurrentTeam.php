<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits a back-office request to the team the user works in.
 *
 * It runs before route model binding, so another team's records can't be
 * found. Public routes don't use it: signed-in visitors see the same results
 * as everyone else.
 */
class SetCurrentTeam
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $team = $user->currentTeam;

        abort_unless($team && $user->canAccessTeam($team), 403, 'You are not a member of a team.');

        $team->makeCurrent();

        return $next($request);
    }
}
