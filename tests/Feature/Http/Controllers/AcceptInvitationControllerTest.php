<?php

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\TeamInvitation;
use Illuminate\Testing\TestResponse;
use Illuminate\Support\Facades\Context;

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->role = Role::factory()->forTeam($this->team)->create();
    $this->invitation = TeamInvitation::factory()->create([
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'team_id' => $this->team->id,
        'role_id' => $this->role->id,
    ]);
});

/**
 * Call the API the way the invitation page does: with the signature from the link.
 */
function callInvitation(string $method, TeamInvitation $invitation, array $data = [], ?string $link = null): TestResponse
{
    // The page belongs to no team, even when the visitor does.
    Context::forget('team_id');

    $query = parse_url($link ?? $invitation->acceptUrl(), PHP_URL_QUERY);

    return test()->json($method, "/api/v1/invitations/{$invitation->id}?{$query}", $data);
}

test('the link describes the invitation without accepting it', function () {
    callInvitation('GET', $this->invitation)->assertOk()->assertExactJson(['data' => [
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'team' => $this->team->name,
        'has_account' => false,
        'is_signed_in' => false,
    ]]);

    $this->assertModelExists($this->invitation);
    $this->assertDatabaseMissing('users', ['email' => 'jane@example.com']);
});

test('someone new chooses a password and joins the team', function () {
    callInvitation('POST', $this->invitation, ['name' => 'Jane Doe', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertNoContent();

    $user = User::firstWhere('email', 'jane@example.com');
    $this->assertAuthenticatedAs($user);
    expect($user)->name->toBe('Jane Doe')
        ->current_team_id->toBe($this->team->id)
        ->email_verified_at->not->toBeNull()
        ->and($user->teams()->pluck('teams.id')->all())->toBe([$this->team->id])
        ->and($user->roles()->pluck('roles.id')->all())->toBe([$this->role->id]);
    $this->assertModelMissing($this->invitation);
});

test('someone new needs a password', function () {
    callInvitation('POST', $this->invitation)->assertJsonValidationErrors(['name', 'password']);
});

test('someone with an account has to sign in to it first', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);

    callInvitation('POST', $this->invitation)->assertForbidden();
    $this->assertGuest();

    $this->actingAsRandomUser();
    callInvitation('POST', $this->invitation)->assertForbidden();

    $this->actingAsUser($user);
    callInvitation('GET', $this->invitation)->assertJsonPath('data.is_signed_in', true);
    callInvitation('POST', $this->invitation)->assertNoContent();

    expect($user->fresh()->current_team_id)->toBe($this->team->id);
});

test('joining a second team keeps the first one', function () {
    $firstTeam = Team::factory()->create();
    $user = User::factory()->memberOf($firstTeam)->create(['email' => 'jane@example.com']);

    $this->actingAsUser($user);
    callInvitation('POST', $this->invitation)->assertNoContent();

    expect($user->teams()->count())->toBe(2)
        ->and($user->roles()->withoutGlobalScopes()->count())->toBe(2);
});

test('links stop working after a week, and can not be changed', function () {
    $link = $this->invitation->acceptUrl();
    $other = TeamInvitation::factory()->create();

    callInvitation('GET', $other, link: $link)->assertForbidden();

    $this->travel(8)->days();

    callInvitation('GET', $this->invitation, link: $link)->assertForbidden();
    callInvitation('POST', $this->invitation, link: $link)->assertForbidden();
});
