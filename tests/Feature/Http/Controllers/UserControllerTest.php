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

test('a super admin updates a user', function () {
    $user = User::factory()->create();
    $this->actingAsSuperAdmin();

    $this->putJson(route('users.update', $user), ['name' => 'Jane', 'email' => 'jane@example.com'])->assertOk();

    expect($user->fresh())->name->toBe('Jane')->email->toBe('jane@example.com');
});

test('two users cannot share an email address', function () {
    [$jane, $john] = User::factory(2)->create();
    $this->actingAsSuperAdmin();

    $this->putJson(route('users.update', $jane), ['name' => 'Jane', 'email' => $john->email])->assertJsonValidationErrors('email');
    $this->putJson(route('users.update', $jane), ['name' => 'Jane', 'email' => $jane->email])->assertOk();
});
