<?php

use App\Models\Team;
use App\Models\Church;
use App\Rules\ExistsInTeam;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Validator;

beforeEach(fn () => $this->actingAsUserWithTeam());

function churchIsAccepted(int $id): bool
{
    return Validator::make(['church_id' => $id], ['church_id' => [new ExistsInTeam(Church::class)]])->passes();
}

test('a record of the current team is accepted', function () {
    expect(churchIsAccepted(Church::factory()->create()->id))->toBeTrue();
});

test('a record of another team is refused', function () {
    $church = Context::scope(function () {
        Team::factory()->create()->makeCurrent();

        return Church::factory()->create();
    });

    expect(churchIsAccepted($church->id))->toBeFalse();
});

test('a record that does not exist is refused', function () {
    expect(churchIsAccepted(999))->toBeFalse();
});
