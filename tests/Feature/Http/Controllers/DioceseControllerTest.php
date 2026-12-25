<?php

use App\Models\Parish;
use App\Models\Diocese;

beforeEach(fn () => $this->actingAsUserWithTeam());

test('dioceses are listed with how many parishes they have', function () {
    $diocese = Diocese::factory()->create(['name' => 'Lira']);
    Parish::factory(2)->for($diocese)->create();

    $this->getJson(route('dioceses.index'))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Lira')
        ->assertJsonPath('data.0.parishes_count', 2);
});

test('a diocese is added', function () {
    $this->postJson(route('dioceses.store'), ['name' => 'Kampala', 'type' => 'archdiocese'])
        ->assertCreated()
        ->assertJsonPath('data.code_name', 'kampala-archdiocese');

    $this->assertDatabaseHas('dioceses', ['name' => 'Kampala', 'type' => 'archdiocese', 'team_id' => auth()->user()->current_team_id]);
});

test('a diocese is opened by its web address, with its parishes', function () {
    $diocese = Diocese::factory()->create();
    $parish = Parish::factory()->for($diocese)->create();

    $this->getJson(route('dioceses.show', $diocese->code_name))
        ->assertOk()
        ->assertJsonPath('data.id', $diocese->id)
        ->assertJsonPath('data.parishes.0.id', $parish->id);
});

test('a diocese is updated', function () {
    $diocese = Diocese::factory()->create();

    $this->putJson(route('dioceses.update', $diocese), ['name' => 'Gulu', 'type' => 'archdiocese'])->assertOk();

    expect($diocese->fresh())->name->toBe('Gulu')->type->toBe('archdiocese');
});

test('a diocese needs a name and a known type', function () {
    $this->postJson(route('dioceses.store'), ['type' => 'kingdom'])->assertJsonValidationErrors(['name', 'type']);
});

test('two countries can have a diocese with the same name', function () {
    Diocese::factory()->create(['name' => 'Saint Mary']);
    $this->actingAsUserWithTeam();

    $this->postJson(route('dioceses.store'), ['name' => 'Saint Mary', 'type' => 'diocese'])->assertCreated();
    $this->postJson(route('dioceses.store'), ['name' => 'Saint Mary', 'type' => 'diocese'])->assertJsonValidationErrors('name');
});
