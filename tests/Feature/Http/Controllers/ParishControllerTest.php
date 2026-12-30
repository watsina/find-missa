<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\SubParish;

beforeEach(fn () => $this->actingAsUserWithTeam());

test('parishes are listed with their diocese, and how many churches they have', function () {
    $parish = Parish::factory()->create();
    Church::factory(2)->for($parish, 'parishable')->create();
    SubParish::factory()->for($parish)->create();

    $this->getJson(route('parishes.index'))
        ->assertOk()
        ->assertJsonPath('data.0.diocese.name', $parish->diocese->name)
        ->assertJsonPath('data.0.churches_count', 2)
        ->assertJsonPath('data.0.sub_parishes_count', 1);
});

test('a parish is added to a diocese', function () {
    $diocese = Diocese::factory()->create();
    $data = ['name' => 'St. Jude', 'diocese_id' => $diocese->id, 'city' => 'Naguru', 'district' => 'Kampala'];

    $this->postJson(route('parishes.store'), $data)->assertCreated()->assertJsonPath('data.diocese.id', $diocese->id);

    $this->assertDatabaseHas('parishes', [...$data, 'code_name' => 'st-jude-naguru', 'team_id' => $diocese->team_id]);
});

test('a diocese cannot have two parishes with the same name', function () {
    $parish = Parish::factory()->create();
    $data = $parish->only('name', 'city', 'district');

    $this->postJson(route('parishes.store'), [...$data, 'diocese_id' => $parish->diocese_id])->assertJsonValidationErrors('name');
    $this->postJson(route('parishes.store'), [...$data, 'diocese_id' => Diocese::factory()->create()->id])->assertCreated();
});

test('a parish is updated', function () {
    $parish = Parish::factory()->create();

    $this->putJson(route('parishes.update', $parish), [...$parish->only('diocese_id', 'city', 'district'), 'name' => 'St. Jude'])->assertOk();

    expect($parish->fresh()->name)->toBe('St. Jude');
});

test('a parish shows only the lists that the user has access to', function () {
    $this->actingAsMember('parishes.read', 'churches.read');
    $parish = Parish::factory()->create();

    expect($this->getJson(route('parishes.show', $parish))->assertOk()->json('data'))
        ->toHaveKey('churches')
        ->not->toHaveKeys(['priests', 'sub_parishes']);
});
