<?php

use App\Models\Team;
use App\Models\Church;
use App\Models\Diocese;

test('a code name is made from the name and town', function () {
    $church = Church::factory()->create(['name' => "St. Mary's", 'city' => 'Kampala']);

    expect($church->code_name)->toBe('st-marys-kampala');
});

test('a second record with the same name gets a number, even in another country', function () {
    [$first, $second, $third] = Team::factory(3)->create()->map(function (Team $team) {
        $team->makeCurrent();

        return Diocese::factory()->create(['name' => 'Saint Mary', 'type' => 'diocese']);
    });

    expect($first->code_name)->toBe('saint-mary-diocese')
        ->and($second->code_name)->toBe('saint-mary-diocese-2')
        ->and($third->code_name)->toBe('saint-mary-diocese-3');
});

test('renaming a church keeps its public address until the code name is synced', function () {
    $this->actingAsUserWithTeam();
    $church = Church::factory()->create(['name' => 'Old', 'city' => 'Kampala']);

    $church->update(['name' => 'New']);
    expect($church->fresh()->code_name)->toBe('old-kampala');

    $this->postJson(route('churches.sync-codename', $church))->assertOk()->assertJsonPath('data.code_name', 'new-kampala');

    // Syncing again changes nothing, because the record doesn't compete with itself.
    $this->postJson(route('churches.sync-codename', $church->fresh()))->assertJsonPath('data.code_name', 'new-kampala');
});
