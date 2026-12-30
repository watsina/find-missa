<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\SubParish;

beforeEach(fn () => $this->actingAsUserWithTeam());

test('churches are listed with their parish', function () {
    $church = Church::factory()->create();

    $this->getJson(route('churches.index'))
        ->assertOk()
        ->assertJsonPath('data.0.name', $church->name)
        ->assertJsonPath('data.0.parish.name', $church->parishable->name);
});

test('churches are searched by name', function () {
    Church::factory()->create(['name' => 'Christ the King']);
    Church::factory()->create(['name' => 'St. Jude']);

    expect($this->getJson(route('churches.index', ['search' => 'christ']))->json('data.*.name'))->toBe(['Christ the King']);
});

test('the type of a church decides whether it belongs to a parish or a sub-parish', function (string $type, string $owner, string $other) {
    $right = $owner::factory()->create();
    // Its ID exists, but only in the other table.
    $wrong = $other::factory()->create(['id' => 999]);
    $church = Church::factory()->raw(['type' => $type]);

    $this->postJson(route('churches.store'), [...$church, 'parishable_id' => $wrong->id])
        ->assertJsonValidationErrors(['parishable_id' => 'The selected parish is invalid.']);

    $this->postJson(route('churches.store'), [...$church, 'parishable_id' => $right->id])->assertCreated();

    expect(Church::sole()->parishable->is($right))->toBeTrue();
})->with([
    'parish church' => ['parish', Parish::class, SubParish::class],
    'basilica' => ['basilica', Parish::class, SubParish::class],
    'sub-parish church' => ['sub-parish', SubParish::class, Parish::class],
]);

test('a parish cannot have two churches with the same name', function () {
    $church = Church::factory()->create();
    $data = $church->only('name', 'type', 'latitude', 'longitude', 'city', 'district', 'parishable_id');

    $this->postJson(route('churches.store'), $data)->assertJsonValidationErrors('name');
    $this->putJson(route('churches.update', $church), $data)->assertOk();
});

test('a church moves to a sub-parish', function () {
    $church = Church::factory()->create();
    $subParish = SubParish::factory()->create();

    $this->putJson(route('churches.update', $church), [...$church->getAttributes(), 'type' => 'sub-parish', 'parishable_id' => $subParish->id])
        ->assertOk();

    expect($church->fresh()->parishable->is($subParish))->toBeTrue();
});

test('the message for a church that does not exist is for people', function () {
    $this->getJson(route('churches.show', 999))
        ->assertNotFound()
        ->assertExactJson(['message' => "We couldn't find that. It may have been deleted."]);
});
