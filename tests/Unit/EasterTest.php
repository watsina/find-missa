<?php

use App\Calendar\Easter;

test('it finds Easter Sunday', function (int $year, string $date) {
    expect(Easter::sunday($year)->toDateString())->toBe($date);
})->with([
    [2024, '2024-03-31'],
    [2025, '2025-04-20'],
    [2026, '2026-04-05'],
    [2027, '2027-03-28'],
    [2038, '2038-04-25'], // The latest possible date
]);
