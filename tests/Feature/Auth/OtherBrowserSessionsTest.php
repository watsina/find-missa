<?php

use App\Models\User;

test('it logs out other browsers and keeps this one', function () {
    $user = User::factory()->create();
    $oldHash = $user->password;

    $this->actingAs($user)
        ->deleteJson(route('other-browser-sessions.destroy'), ['password' => 'password'])
        ->assertNoContent();

    // Another browser still has the old hash in its session.
    $this->withSession(['password_hash_sanctum' => $oldHash, 'password_hash_web' => $oldHash])
        ->withHeader('Referer', config('app.url'))
        ->getJson(route('team.show'))
        ->assertUnauthorized();
});

test('it needs the right password', function () {
    $this->actingAs(User::factory()->create())
        ->deleteJson(route('other-browser-sessions.destroy'), ['password' => 'wrong'])
        ->assertJsonValidationErrors('password');
});
