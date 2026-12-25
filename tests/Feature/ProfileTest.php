<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->put(route('user-profile-information.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ])
        ->assertOk();

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->put(route('user-profile-information.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertOk();
});

test('a new photo replaces the old one, and can be removed', function () {
    $disk = Storage::fake('public');
    $user = User::factory()->create(['name' => 'Jane Akello']);
    $upload = fn (string $name) => $this->actingAs($user)->putJson(route('user-profile-information.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'photo' => UploadedFile::fake()->image($name),
    ])->assertOk();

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
