<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\Request;
use App\Http\Requests\TeamRequest;
use App\Http\Resources\TeamResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class TeamController extends Controller
{
    /**
     * Create a team for a new country, and start working in it.
     */
    #[Authorize('create', Team::class)]
    public function store(TeamRequest $request): TeamResource
    {
        $team = $request->user()->ownedTeams()->create($request->validated());

        $request->user()->switchTeam($team);

        return new TeamResource($team);
    }

    /**
     * Show the current team with its members and pending invitations.
     */
    public function show(Request $request): TeamResource
    {
        $team = $request->user()->currentTeam;

        Gate::authorize('view', $team);

        return new TeamResource($team->load('owner', 'memberships.user.roles', 'invitations.role'));
    }

    public function update(TeamRequest $request): TeamResource
    {
        $team = $request->user()->currentTeam;

        Gate::authorize('update', $team);

        $team->update($request->validated());

        return new TeamResource($team);
    }
}
