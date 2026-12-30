<?php

use App\Models\Parish;
use App\Models\Priest;

beforeEach(fn () => $this->actingAsUserWithTeam());

test('the priests of the team are listed', function () {
    Priest::factory(3)->create();

    $this->getJson(route('priests.index'))->assertOk()->assertJsonCount(3, 'data');
});

test('a priest is added to a parish', function () {
    $parish = Parish::factory()->create();

    $this->postJson(route('priests.store'), ['name' => 'Fr John', 'parish_id' => $parish->id])->assertCreated();

    $this->assertDatabaseHas('priests', ['name' => 'Fr John', 'parish_id' => $parish->id, 'team_id' => $parish->team_id]);
});

test('a priest is updated', function () {
    $priest = Priest::factory()->create();

    $this->putJson(route('priests.update', $priest), ['name' => 'Fr John'])->assertOk();

    expect($priest->fresh()->name)->toBe('Fr John');
});
