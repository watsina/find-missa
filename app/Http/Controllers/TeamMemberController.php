<?php

namespace App\Http\Controllers;

use App\Models\TeamMember;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\TeamMemberRequest;
use App\Http\Resources\TeamMemberResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class TeamMemberController extends Controller
{
    /**
     * Change the member's roles in the current team.
     */
    #[Authorize('update', 'team_member')]
    public function update(TeamMemberRequest $request, TeamMember $teamMember): TeamMemberResource
    {
        DB::transaction(fn () => $teamMember->syncRoles($request->validated('role_ids')));

        return new TeamMemberResource($teamMember->load('user.roles'));
    }

    #[Authorize('delete', 'team_member')]
    public function destroy(TeamMember $teamMember): Response
    {
        abort_if($teamMember->isOwner(), 422, "The owner can't leave their team.");

        DB::transaction(fn () => $teamMember->delete());

        return response()->noContent();
    }
}
