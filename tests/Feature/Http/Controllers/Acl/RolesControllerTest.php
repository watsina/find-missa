<?php

namespace Tests\Feature\Http\Controllers\Acl;

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\Permission;

test('admin can get all roles for current team', function () {
    $user = User::factory()->withTeam()->create(['is_super_admin' => true]);
    $team = $user->currentTeam;

    // Create roles for the user's team
    Role::factory()->forTeam($team)->count(3)->create();

    // Create roles for another team (should not be returned)
    $otherTeam = Team::factory()->create();
    Role::factory()->forTeam($otherTeam)->count(2)->create();

    $this->actingAsUser($user)
        ->get('/api/v1/roles')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

test('team owner can create a role', function () {
    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;

    $this->actingAsUser($user)
        ->postJson('/api/v1/roles', [
            'name' => 'content-editor',
            'description' => 'Can edit content',
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Content Editor') // Name is title-cased by resource
        ->assertJsonPath('data.description', 'Can edit content');

    $this->assertDatabaseHas('roles', [
        'name' => 'content-editor',
        'team_id' => $team->id,
    ]);
});

test('team owner can create a role with permissions', function () {
    $user = User::factory()->withTeam()->create();
    $permissionNames = Permission::allNames()->take(3)->all();

    $this->actingAsUser($user)
        ->postJson('/api/v1/roles', [
            'name' => 'content-editor',
            'description' => 'Can edit content',
            'permissions' => $permissionNames,
        ])
        ->assertCreated()
        ->assertJsonCount(3, 'data.permissions');
});

test('role name must be unique within team', function () {
    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;

    Role::factory()->forTeam($team)->create(['name' => 'existing-role']);

    $this->actingAsUser($user)
        ->postJson('/api/v1/roles', [
            'name' => 'existing-role',
            'description' => 'Duplicate role',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);
});

test('same role name can exist in different teams', function () {
    $user1 = User::factory()->withTeam()->create();
    $team1 = $user1->currentTeam;

    $user2 = User::factory()->withTeam()->create();
    $team2 = $user2->currentTeam;

    Role::factory()->forTeam($team1)->create(['name' => 'editor']);

    // Should be able to create role with same name in different team
    $this->actingAsUser($user2)
        ->postJson('/api/v1/roles', [
            'name' => 'editor',
            'description' => 'Editor in team 2',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('roles', [
        'name' => 'editor',
        'team_id' => $team2->id,
    ]);
});

test('team owner can update a role', function () {
    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;

    $role = Role::factory()->forTeam($team)->create(['name' => 'old-name']);
    $permissionNames = Permission::allNames()->take(4)->all();

    $this->actingAsUser($user)
        ->put('/api/v1/roles/'.$role->id, [
            'name' => 'new-name',
            'description' => 'Updated description',
            'permissions' => $permissionNames,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'New Name') // Name is title-cased by resource
        ->assertJsonPath('data.description', 'Updated description')
        ->assertJsonCount(4, 'data.permissions');
});

test('admin can remove permissions from a role', function () {
    $user = User::factory()->withTeam()->create(['is_super_admin' => true]);
    $team = $user->currentTeam;

    $role = Role::factory()->forTeam($team)->create();
    $role->syncPermissions(Permission::allNames()->take(5)->all());

    $newPermissions = Permission::allNames()->take(2)->all();

    $this->actingAsUser($user)
        ->put('/api/v1/roles/'.$role->id, [
            'name' => $role->name,
            'permissions' => $newPermissions,
        ])
        ->assertOk()
        ->assertJsonCount(2, 'data.permissions');
});

test('team owner can delete a role', function () {
    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;

    $role = Role::factory()->forTeam($team)->create();

    $this->actingAsUser($user)
        ->delete('/api/v1/roles/'.$role->id)
        ->assertNoContent();

    $this->assertDatabaseMissing('roles', ['id' => $role->id]);
});

test("a role can't get permissions its creator doesn't have", function () {
    $this->actingAsMember('roles.write', 'churches.read');

    $this->postJson(route('roles.store'), ['name' => 'editor', 'permissions' => ['churches.read', 'churches.write']])
        ->assertJsonValidationErrors(['permissions.1' => 'permissions you have yourself'])
        ->assertJsonMissingValidationErrors('permissions.0');
});

test('permissions categories endpoint returns grouped permissions', function () {
    $user = User::factory()->withTeam()->create();

    $this->actingAsUser($user)
        ->get('/api/v1/permissions/categories')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'key',
                    'label',
                    'permissions',
                ],
            ],
        ]);
});
