<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\TeamInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\AcceptInvitationRequest;

class AcceptInvitationController extends Controller
{
    /**
     * Describe the invitation, so the page knows what to ask for.
     */
    public function show(Request $request, TeamInvitation $invitation): JsonResponse
    {
        return response()->json(['data' => [
            'name' => $invitation->name,
            'email' => $invitation->email,
            'team' => $invitation->team->name,
            'has_account' => $invitation->user !== null,
            'is_signed_in' => $invitation->user !== null && $invitation->user->is($request->user()),
        ]]);
    }

    /**
     * Join the team. New people get an account. People who already have one
     * must be signed in to it, because the link alone doesn't prove who they are.
     */
    public function store(AcceptInvitationRequest $request, TeamInvitation $invitation): Response
    {
        $user = $invitation->user;

        if ($user) {
            abort_unless($user->is($request->user()), 403, "Log in as {$user->email} to accept this invitation.");
        } else {
            // Only the owner of the address could have opened the signed link.
            $user = User::create([
                ...$request->validated(),
                'email' => $invitation->email,
                'email_verified_at' => now(),
            ]);
        }

        $invitation->accept($user);

        Auth::login($user);

        return response()->noContent();
    }
}
