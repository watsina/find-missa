<?php

use App\Models\User;
use App\Models\Church;
use App\Models\Diocese;
use App\Models\UserActionLog;

test('a single change is saved straight away, with who made it and in which team', function () {
    $this->actingAsUserWithTeam();
    $diocese = Diocese::factory()->create(['name' => 'Lira']);
    UserActionLog::query()->delete();

    $diocese->update(['contact_email' => 'office@example.com']);

    expect(UserActionLog::sole())
        ->name->toBe('updated')
        ->entity_type->toBe('diocese')
        ->user_id->toBe(auth()->id())
        ->team_id->toBe(auth()->user()->current_team_id)
        ->before->toHaveKey('contact_email')
        ->after->toBe(['contact_email' => 'office@example.com']);
});

test('deleting a record keeps what it contained', function () {
    $this->actingAsUserWithTeam();
    $diocese = Diocese::factory()->create(['name' => 'Lira']);

    $diocese->delete();

    expect(UserActionLog::firstWhere('name', 'deleted'))->before->toHaveKey('name', 'Lira');
});

test('nothing is logged when nothing changed', function () {
    $diocese = Diocese::factory()->create();
    UserActionLog::query()->delete();

    $diocese->update(['name' => $diocese->name]);
    $diocese->touch();

    expect(UserActionLog::count())->toBe(0);
});

test('passwords and other secrets are never logged', function () {
    $user = User::factory()->create();
    $user->update(['password' => 'another-password']);

    expect(UserActionLog::where('entity_type', 'user')->get()->toJson())
        ->toContain($user->email)
        ->not->toContain('password')
        ->not->toContain('remember_token');
});

test('the migration removes secrets that were logged before', function () {
    $log = UserActionLog::create([
        'event_id' => 'old', 'name' => 'created', 'entity_type' => 'user', 'entity_id' => 1,
        'after' => ['email' => 'jane@example.com', 'password' => '$2y$hash', 'remember_token' => 'token'],
    ]);

    (require collect(glob(database_path('migrations/*_remove_secrets_from_user_action_logs.php')))->sole())->up();

    expect($log->fresh())->after->toBe(['email' => 'jane@example.com'])->before->toBeNull();
});

test('people see only what happened in their team', function () {
    Church::factory()->create();

    $this->actingAsMember('action-logs.read');
    Diocese::factory()->create();

    $types = $this->getJson(route('action-logs.index'))->assertOk()->json('data.*.entity_type');

    expect($types)->toContain('diocese')->not->toContain('church');
});
