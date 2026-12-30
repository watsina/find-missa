<?php

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\TeamMember;

function membershipOf(User $user, Team $team): TeamMember
{
    return TeamMember::withoutGlobalScopes()->where(['user_id' => $user->id, 'team_id' => $team->id])->sole();
}

test("changing a member's roles keeps their roles in other teams", function () {
    $elsewhere = User::factory()->memberOf(Team::factory()->create(), ['churches.read']);
    $member = $elsewhere->create();
    $roleElsewhere = $member->roles()->sole();

    $this->actingAsUserWithTeam();
    $team = auth()->user()->currentTeam;
    $team->members()->attach($member);
    [$old, $new] = Role::factory(2)->create();
    $member->roles()->attach($old);

    $this->putJson(route('team-members.update', membershipOf($member, $team)), ['role_ids' => [$new->id]])
        ->assertOk()
        ->assertJsonPath('data.user.roles.*.id', [$new->id]);

    expect($member->roles()->withoutGlobalScopes()->pluck('roles.id')->sort()->values()->all())
        ->toBe([$roleElsewhere->id, $new->id]);
});

test("a role from another team can't be given", function () {
    $foreignRole = Role::factory()->forTeam(Team::factory()->create())->create();

    $this->actingAsUserWithTeam();
    $team = auth()->user()->currentTeam;
    $member = User::factory()->memberOf($team)->create();

    $this->putJson(route('team-members.update', membershipOf($member, $team)), ['role_ids' => [$foreignRole->id]])
        ->assertJsonValidationErrors('role_ids.0');
});

test("members can't promote themselves with a role that can do more than they can", function () {
    $this->actingAsMember('team-members.write');
    $user = auth()->user();
    $strongRole = Role::factory()->create();
    $strongRole->syncPermissions(['team-members.write', 'churches.write']);

    $this->putJson(route('team-members.update', membershipOf($user, $user->currentTeam)), ['role_ids' => [$strongRole->id]])
        ->assertJsonValidationErrors(['role_ids.0' => "permissions you don't have"]);
});

test('a removed member loses their roles and moves to another of their teams', function () {
    $otherTeam = Team::factory()->create();
    $this->actingAsUserWithTeam();
    $team = auth()->user()->currentTeam;
    $member = User::factory()->memberOf($team, ['churches.read'])->create();
    $otherTeam->members()->attach($member);

    $this->deleteJson(route('team-members.destroy', membershipOf($member, $team)))->assertNoContent();

    expect($member->fresh()->current_team_id)->toBe($otherTeam->id)
        ->and($member->roles()->count())->toBe(0)
        ->and($member->teams()->pluck('teams.id')->all())->toBe([$otherTeam->id]);
});

test('members can leave by themselves, but not remove others', function () {
    $this->actingAsMember();
    $user = auth()->user();
    $colleague = User::factory()->memberOf($user->currentTeam)->create();

    $this->deleteJson(route('team-members.destroy', membershipOf($colleague, $user->currentTeam)))->assertForbidden();
    $this->deleteJson(route('team-members.destroy', membershipOf($user, $user->currentTeam)))->assertNoContent();

    expect($user->fresh()->current_team_id)->toBeNull();
});

test("the owner can't be removed, not even by a super admin", function () {
    $this->actingAsSuperAdminWithTeam();
    $owner = auth()->user();

    $this->deleteJson(route('team-members.destroy', membershipOf($owner, $owner->currentTeam)))->assertUnprocessable();
});

test("another team's members are out of reach", function () {
    $otherTeam = Team::factory()->create();
    $member = User::factory()->memberOf($otherTeam)->create();

    $this->actingAsUserWithTeam();

    $this->putJson(route('team-members.update', membershipOf($member, $otherTeam)), ['role_ids' => []])->assertNotFound();
    $this->deleteJson(route('team-members.destroy', membershipOf($member, $otherTeam)))->assertNotFound();
});
