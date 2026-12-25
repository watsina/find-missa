<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SwitchTeamController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $team = Team::findOrFail($request->integer('team_id'));

        abort_unless($request->user()->canAccessTeam($team), 404);

        $request->user()->switchTeam($team);

        return response()->noContent();
    }
}
