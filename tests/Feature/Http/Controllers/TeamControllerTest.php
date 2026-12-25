<?php

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\TeamInvitation;

test('a super admin creates a team and starts working in it', function () {
    $this->actingAsSuperAdmin();

    $this->postJson(route('teams.store'), ['name' => 'Team Kenya', 'country' => 'Kenya'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Team Kenya');

    $team = Team::firstWhere('country', 'Kenya');
    expect($team->user_id)->toBe(auth()->id())
        ->and(auth()->user()->fresh()->current_team_id)->toBe($team->id);
});

test('team owners cannot create more teams', function () {
    $this->actingAsUserWithTeam();

    $this->postJson(route('teams.store'), ['name' => 'Team Kenya', 'country' => 'Kenya'])->assertForbidden();
});

test('each country has one team', function () {
    $this->actingAsSuperAdmin();
    Team::factory()->create(['country' => 'Kenya']);

    $this->postJson(route('teams.store'), ['name' => 'Another', 'country' => 'Kenya'])->assertJsonValidationErrors('country');
    $this->postJson(route('teams.store'), ['name' => 'Another', 'country' => 'Narnia'])->assertJsonValidationErrors('country');
});

test('the owner sees members with their roles in this team only, and pending invitations', function () {
    $this->actingAsUserWithTeam();
    $team = auth()->user()->currentTeam;

    $member = User::factory()->memberOf($team)->create();
    $otherTeam = Team::factory()->create();
    $otherTeam->members()->attach($member);
    \DB::table('user_roles')->insert([
        'user_id' => $member->id,
        'role_id' => \DB::table('roles')->insertGetId(['team_id' => $otherTeam->id, 'name' => 'elsewhere']),
    ]);
    TeamInvitation::factory()->create(['role_id' => Role::factory()->create()->id]);

    $response = $this->getJson(route('team.show'))->assertOk()
        ->assertJsonCount(1, 'data.invitations')
        ->assertJsonPath('data.owner.id', auth()->id());

    $row = collect($response->json('data.members'))->firstWhere('user.id', $member->id);
    expect($row['user']['roles'])->toHaveCount(1);
});

test('members need a permission to open the team page', function () {
    $this->actingAsMember();
    $this->getJson(route('team.show'))->assertForbidden();

    $this->actingAsMember('team-members.read');
    $this->getJson(route('team.show'))->assertOk();
});

test('only the owner renames the team', function () {
    $this->actingAsMember('team-members.write');
    $this->putJson(route('team.update'), ['name' => 'Renamed'])->assertForbidden();

    $this->actingAsUserWithTeam();
    $country = auth()->user()->currentTeam->country;
    $this->putJson(route('team.update'), ['name' => 'Renamed', 'country' => 'Kenya'])->assertOk();

    expect(auth()->user()->currentTeam->fresh())->name->toBe('Renamed')->country->toBe($country);
});

test('a new team gets a country that has no team yet', function () {
    $this->actingAsSuperAdmin();
    Team::factory()->create(['country' => 'Kenya']);

    $countries = $this->getJson(route('countries.index'))->assertOk()->json('data');

    expect($countries)->toContain('Rwanda', 'Réunion')->not->toContain('Kenya');
});
