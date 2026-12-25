<?php

namespace App\Policies;

class TeamInvitationPolicy extends TeamResourcePolicy
{
    protected string $permission = 'team-members';
}
