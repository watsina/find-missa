<?php

use App\Models\User;

test('only super admins manage users', function () {
    $user = User::factory()->create();
    $this->actingAsUserWithTeam();

    $this->getJson(route('users.index'))->assertForbidden();
    $this->postJson(route('users.store'), ['name' => 'Jane', 'email' => 'jane@example.com'])->assertForbidden();
    $this->putJson(route('users.update', $user), ['name' => 'Jane', 'email' => 'jane@example.com'])->assertForbidden();
});

test('a super admin sees every user', function () {
    User::factory(3)->create();
    $this->actingAsSuperAdmin();

    $this->getJson(route('users.index'))->assertOk()->assertJsonCount(4, 'data');
});

test('a super admin adds a user', function () {
    $this->actingAsSuperAdmin();

    $this->postJson(route('users.store'), ['name' => 'Jane', 'email' => 'jane@example.com', 'is_super_admin' => true])
        ->assertCreated()
        ->assertJsonPath('data.is_admin', false);

    $this->assertDatabaseHas('users', ['name' => 'Jane', 'email' => 'jane@example.com']);
});

test('a super admin changes the name of a user without a code', function () {
    $user = User::factory()->create();
    $this->actingAsSuperAdmin();

    $this->putJson(route('users.update', $user), ['name' => 'Jane', 'email' => $user->email])->assertOk();

    expect($user->fresh()->name)->toBe('Jane');
});

test('a super admin changes an email address with a code of their own', function () {
    $admin = User::factory()->withTwoFactor()->create(['is_super_admin' => true]);
    $user = User::factory()->withTwoFactor()->create();
    $change = fn (string $code) => $this->actingAs($admin)->putJson(route('users.update', $user), ['name' => 'Jane', 'email' => 'jane@example.com', 'code' => $code]);

    $change('')->assertOnlyJsonValidationErrors('code');
    $change(currentCode($user))->assertOnlyJsonValidationErrors('code');
    expect($user->fresh()->email)->toBe($user->email);

    $change(currentCode($admin))->assertOk();
    expect($user->fresh())->name->toBe('Jane')->email->toBe('jane@example.com');
});

test('a super admin needs a code for their own email address too', function () {
    $admin = User::factory()->withTwoFactor()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->putJson(route('users.update', $admin), ['name' => $admin->name, 'email' => 'jane@example.com'])
        ->assertOnlyJsonValidationErrors('code');

    expect($admin->fresh()->email)->toBe($admin->email);
});

test('a super admin without two-factor authentication cannot change email addresses', function () {
    $user = User::factory()->create();
    $this->actingAsSuperAdmin();

    $this->putJson(route('users.update', $user), ['name' => 'Jane', 'email' => 'jane@example.com'])
        ->assertOnlyJsonValidationErrors(['email' => 'Turn on two-factor authentication']);

    expect($user->fresh()->email)->toBe($user->email);
});

test('codes can only be guessed a few times per minute', function () {
    $admin = User::factory()->withTwoFactor()->create(['is_super_admin' => true]);
    $user = User::factory()->create();
    $guess = fn () => $this->actingAs($admin)->putJson(route('users.update', $user), ['name' => 'Jane', 'email' => 'jane@example.com', 'code' => 'abcdef']);

    foreach (range(1, 5) as $attempt) {
        $guess()->assertUnprocessable();
    }

    $guess()->assertTooManyRequests();
});

test('two users cannot share an email address', function () {
    [$jane, $john] = User::factory(2)->create();
    $this->actingAsSuperAdmin();

    $this->putJson(route('users.update', $jane), ['name' => 'Jane', 'email' => $john->email])->assertJsonValidationErrors('email');
    $this->putJson(route('users.update', $jane), ['name' => 'Jane', 'email' => $jane->email])->assertOk();
});
