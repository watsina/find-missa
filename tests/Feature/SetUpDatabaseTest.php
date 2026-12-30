<?php

use App\Models\Team;
use App\Models\User;
use App\Models\Holiday;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;

test('a new installation gets a super admin, a team and the common feasts', function () {
    $this->artisan('db:setup')->assertSuccessful();

    $user = User::sole();
    $team = Team::sole();

    expect($user)
        ->email->toBe('info@findmissa.org')
        ->is_super_admin->toBeTrue()
        ->current_team_id->toBe($team->id)
        ->and($team->country)->toBe('Uganda')
        ->and($team->user_id)->toBe($user->id)
        ->and(Holiday::whereNull('team_id')->exists())->toBeTrue();
});

test('the new super admin can ask for a password', function () {
    Notification::fake();
    $this->artisan('db:setup');

    $this->postJson(route('password.email'), ['email' => 'info@findmissa.org'])->assertOk();

    Notification::assertSentTo(User::sole(), ResetPassword::class);
});

test('setting up again changes nothing', function () {
    $this->artisan('db:setup');
    $user = User::sole();
    $user->update(['name' => 'Another name', 'password' => 'a password of my own']);
    Team::sole()->update(['name' => 'Find Missa Uganda']);
    $before = [User::sole()->getAttributes(), Team::sole()->getAttributes(), Holiday::count()];

    $this->travel(1)->day();
    $this->artisan('db:setup')->assertSuccessful();

    expect([User::sole()->getAttributes(), Team::sole()->getAttributes(), Holiday::count()])->toBe($before);
});

test('a user who exists becomes a super admin, and keeps everything else', function () {
    $user = User::factory()->withTeam()->create(['email' => 'info@findmissa.org']);
    $before = $user->fresh()->getAttributes();
    $uganda = Team::factory()->create(['country' => 'Uganda']);

    $this->artisan('db:setup')->assertSuccessful();

    expect($user->fresh()->getAttributes())->toBe([...$before, 'is_super_admin' => 1])
        ->and($uganda->fresh()->user_id)->toBe($uganda->user_id)
        ->and(Team::where('country', 'Uganda')->count())->toBe(1);
});

test('a super admin who changed their email address stays the only one', function () {
    $this->artisan('db:setup');
    User::sole()->update(['email' => 'jane@example.com']);

    $this->artisan('db:setup')->assertSuccessful();

    expect(User::sole()->email)->toBe('jane@example.com');
});

test('a deleted user stays deleted', function () {
    $user = User::factory()->create(['email' => 'info@findmissa.org']);
    $user->delete();

    $this->artisan('db:setup')->assertSuccessful();

    expect($user->fresh()->trashed())->toBeTrue()
        ->and(User::withTrashed()->where('email', $user->email)->count())->toBe(1);
});

test('another installation can use its own email address and country', function () {
    $this->artisan('db:setup', ['email' => 'admin@example.com', 'country' => 'Kenya'])->assertSuccessful();

    expect(User::sole()->email)->toBe('admin@example.com')
        ->and(Team::sole()->country)->toBe('Kenya');
});
