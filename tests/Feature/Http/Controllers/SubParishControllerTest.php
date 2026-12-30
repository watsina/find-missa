<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\SubParish;

beforeEach(fn () => $this->actingAsUserWithTeam());

test('sub-parishes are listed with their parish, and how many churches they have', function () {
    $subParish = SubParish::factory()->create();
    Church::factory()->for($subParish, 'parishable')->create();

    $this->getJson(route('sub-parishes.index'))
        ->assertOk()
        ->assertJsonPath('data.0.parish.name', $subParish->parish->name)
        ->assertJsonPath('data.0.churches_count', 1);
});

test('a sub-parish is added to a parish', function () {
    $parish = Parish::factory()->create();
    $data = ['name' => 'Bukoto', 'parish_id' => $parish->id, 'city' => 'Ntinda', 'district' => 'Kampala'];

    $this->postJson(route('sub-parishes.store'), $data)->assertCreated()->assertJsonPath('data.parish.id', $parish->id);

    $this->assertDatabaseHas('sub_parishes', [...$data, 'code_name' => 'bukoto-ntinda', 'team_id' => $parish->team_id]);
});

test('a sub-parish shows its churches', function () {
    $subParish = SubParish::factory()->create();
    $church = Church::factory()->for($subParish, 'parishable')->create();

    $this->getJson(route('sub-parishes.show', $subParish))->assertOk()->assertJsonPath('data.churches.0.id', $church->id);
});

test('a sub-parish is updated', function () {
    $subParish = SubParish::factory()->create();

    $this->putJson(route('sub-parishes.update', $subParish), [...$subParish->only('parish_id', 'city', 'district'), 'name' => 'Bukoto'])->assertOk();

    expect($subParish->fresh()->name)->toBe('Bukoto');
});
