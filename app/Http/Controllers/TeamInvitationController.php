<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use App\Models\TeamInvitation;
use App\Mail\TeamInvitationEmail;
use Illuminate\Support\Facades\Mail;
use App\Http\Requests\TeamInvitationRequest;
use App\Http\Resources\TeamInvitationResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class TeamInvitationController extends Controller
{
    /**
     * Invite someone to the current team. Inviting them again sends a new link.
     */
    #[Authorize('create', TeamInvitation::class)]
    public function store(TeamInvitationRequest $request): TeamInvitationResource
    {
        $invitation = TeamInvitation::updateOrCreate(
            $request->safe()->only('email'),
            $request->safe()->only('name', 'role_id'),
        );

        Mail::to($invitation->email)->send(new TeamInvitationEmail($invitation));

        return new TeamInvitationResource($invitation->load('role'));
    }

    #[Authorize('delete', 'team_invitation')]
    public function destroy(TeamInvitation $teamInvitation): Response
    {
        $teamInvitation->delete();

        return response()->noContent();
    }
}
