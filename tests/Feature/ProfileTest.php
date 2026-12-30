<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Illuminate\Support\Facades\Storage;

function updateProfile(User $user, array $data): TestResponse
{
    return test()->actingAs($user)->putJson(route('user-profile-information.update'), [
        'name' => $user->name,
        'email' => $user->email,
        ...$data,
    ]);
}

test('people can change their name without a code', function (User $user) {
    updateProfile($user, ['name' => 'Jane Akello'])->assertOk();

    expect($user->fresh()->name)->toBe('Jane Akello');
})->with([
    'without two-factor authentication' => fn () => User::factory()->create(),
    'with two-factor authentication' => fn () => User::factory()->withTwoFactor()->create(),
]);

test('people change their email address with a code from their authenticator app', function () {
    $user = User::factory()->withTwoFactor()->create();

    updateProfile($user, ['email' => 'jane@example.com', 'code' => currentCode($user)])
        ->assertOk()
        ->assertJsonPath('data.email', 'jane@example.com');

    expect($user->fresh()->email)->toBe('jane@example.com');
});

test('nothing changes without the right code', function (array $code) {
    $user = User::factory()->withTwoFactor()->create();
    $before = $user->fresh()->getAttributes();

    updateProfile($user, ['name' => 'Jane Akello', 'email' => 'jane@example.com', ...$code])->assertJsonValidationErrorFor('code');

    expect($user->fresh()->getAttributes())->toBe($before);
})->with([
    'no code' => [[]],
    'a wrong code' => [['code' => 'abcdef']],
]);

test('a code changes the email address only once', function () {
    $user = User::factory()->withTwoFactor()->create();
    $code = currentCode($user);
    updateProfile($user, ['email' => 'first@example.com', 'code' => $code])->assertOk();

    updateProfile($user, ['email' => 'second@example.com', 'code' => $code])->assertJsonValidationErrorFor('code');

    expect($user->fresh()->email)->toBe('first@example.com');
});

test('a code still works after an email address that is taken', function () {
    $user = User::factory()->withTwoFactor()->create();
    $taken = User::factory()->create()->email;
    $code = currentCode($user);

    updateProfile($user, ['email' => $taken, 'code' => $code])->assertOnlyJsonValidationErrors('email');
    updateProfile($user, ['email' => 'jane@example.com', 'code' => $code])->assertOk();
});

test('people without two-factor authentication keep their email address', function () {
    $user = User::factory()->create();

    updateProfile($user, ['email' => 'jane@example.com', 'code' => '123456'])
        ->assertOnlyJsonValidationErrors(['email' => 'Turn on two-factor authentication in your profile to change an email address.']);

    expect($user->fresh()->email)->toBe($user->email);
});

test('codes can only be guessed a few times per minute', function () {
    $user = User::factory()->withTwoFactor()->create();

    foreach (range(1, 5) as $attempt) {
        updateProfile($user, ['email' => 'jane@example.com', 'code' => 'abcdef'])->assertUnprocessable();
    }

    updateProfile($user, ['email' => 'jane@example.com', 'code' => currentCode($user)])->assertTooManyRequests();
});

test('a new photo replaces the old one, and can be removed', function () {
    $disk = Storage::fake('public');
    $user = User::factory()->create(['name' => 'Jane Akello']);
    $upload = fn (string $name) => updateProfile($user, ['photo' => UploadedFile::fake()->image($name)])->assertOk();

    $upload('first.jpg');
    $first = $user->profile_photo_path;
    $upload('second.jpg');

    $disk->assertMissing($first);
    $disk->assertExists($user->profile_photo_path);
    expect($user->profile_photo_url)->toBe($disk->url($user->profile_photo_path));

    $this->deleteJson(route('current-user-photo.destroy'))->assertSuccessful();

    expect($disk->allFiles())->toBeEmpty()
        ->and($user->fresh()->profile_photo_url)->toContain('name=J+A');
});
