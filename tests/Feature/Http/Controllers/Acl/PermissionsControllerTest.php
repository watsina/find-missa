<?php

namespace Tests\Feature\Http\Controllers\Acl;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

test('it returns the configured permissions grouped by category', function () {
    $this->actingAsSuperAdminWithTeam();

    $response = get(route('permissions.categories'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['*' => ['key', 'label', 'permissions' => ['*' => ['name', 'description']]]]]);

    expect($response->json('data.*.key'))->toBe(array_keys(config('acl.permissions')));
});

test('guests cannot see the permissions', function () {
    getJson(route('permissions.categories'))->assertUnauthorized();
});
