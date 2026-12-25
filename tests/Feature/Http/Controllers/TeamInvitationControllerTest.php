<?php

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\TeamInvitation;
use App\Mail\TeamInvitationEmail;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

test('inviting someone sends them an email', function () {
    $this->actingAsUserWithTeam();
    $data = ['name' => 'Jane', 'email' => 'jane@example.com', 'role_id' => Role::factory()->create()->id];

    $this->postJson(route('team-invitations.store'), $data)->assertCreated()->assertJsonPath('data.role.id', $data['role_id']);

    $this->assertDatabaseHas('team_invitations', [...$data, 'team_id' => auth()->user()->current_team_id]);
    Mail::assertSent(TeamInvitationEmail::class, 'jane@example.com');
});

test('inviting them again replaces the first invitation and sends a new link', function () {
    $this->actingAsUserWithTeam();
    [$first, $second] = Role::factory(2)->create();

    foreach ([$first, $second] as $role) {
        $this->postJson(route('team-invitations.store'), ['name' => 'Jane', 'email' => 'jane@example.com', 'role_id' => $role->id])
            ->assertSuccessful();
    }

    expect(TeamInvitation::sole()->role_id)->toBe($second->id);
    Mail::assertSentCount(2);
});

test('someone can be invited by two teams, and people who have an account can be invited', function () {
    User::factory()->create(['email' => 'jane@example.com']);
    TeamInvitation::factory()->create(['email' => 'jane@example.com']);

    $this->actingAsUserWithTeam();

    $this->postJson(route('team-invitations.store'), ['name' => 'Jane', 'email' => 'jane@example.com', 'role_id' => Role::factory()->create()->id])
        ->assertCreated();
});

test('members are not invited again', function () {
    $this->actingAsUserWithTeam();

    $this->postJson(route('team-invitations.store'), ['name' => 'Me', 'email' => auth()->user()->email, 'role_id' => Role::factory()->create()->id])
        ->assertJsonValidationErrors(['email' => 'already a member']);
});

test("an invitation can't offer another team's role, or more than the sender can do", function () {
    $foreignRole = Role::factory()->forTeam(Team::factory()->create())->create();
    $this->actingAsMember('team-members.write');
    $strongRole = Role::factory()->create();
    $strongRole->syncPermissions(['roles.write']);

    foreach ([$foreignRole, $strongRole] as $role) {
        $this->postJson(route('team-invitations.store'), ['name' => 'Jane', 'email' => 'jane@example.com', 'role_id' => $role->id])
            ->assertJsonValidationErrors('role_id');
    }

    Mail::assertNothingSent();
});
