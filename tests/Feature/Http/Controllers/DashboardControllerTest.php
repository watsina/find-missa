<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\Diocese;
use App\Models\Schedule;
use App\Models\SubParish;
use App\Models\PublicHoliday;

test('it counts what the team manages', function () {
    $this->actingAsUserWithTeam();

    $dioceses = Diocese::factory(8)->create();
    $parishes = Parish::factory(10)->recycle($dioceses)->create();
    SubParish::factory(12)->recycle($parishes)->create();
    $churches = Church::factory(14)->recycle($parishes)->create(['parishable_id' => null, 'parishable_type' => null]);
    Schedule::factory(16)->recycle($churches)->create();
    Priest::factory(18)->recycle($parishes)->create();

    $this->getJson(route('dashboard.index'))
        ->assertOk()
        ->assertJsonPath('stats.dioceses', 8)
        ->assertJsonPath('stats.parishes', 10)
        ->assertJsonPath('stats.subParishes', 12)
        ->assertJsonPath('stats.churches', 14)
        ->assertJsonPath('stats.schedules', 16)
        ->assertJsonPath('stats.priests', 18);
});

test('it reminds editors of years without public holidays', function (string $today, array $missing) {
    $this->travelTo($today);
    $this->actingAsMember('holidays.write');
    PublicHoliday::factory()->create(['date' => '2026-10-09']);

    $this->getJson(route('dashboard.index'))->assertJsonPath('public_holidays.missing_years', $missing);
})->with([
    'next year is announced from October' => ['2026-10-01', [2027]],
    'in summer it is too early' => ['2026-07-01', []],
    'this year' => ['2027-02-01', [2027]],
]);

test('it reminds editors of dates that are close and not confirmed', function () {
    $this->travelTo('2026-05-01');
    $this->actingAsMember('holidays.write');
    PublicHoliday::factory()->create(['name' => 'Eid', 'date' => '2026-05-27', 'is_tentative' => true]);
    PublicHoliday::factory()->create(['name' => 'Confirmed', 'date' => '2026-05-10']);
    PublicHoliday::factory()->create(['name' => 'Later', 'date' => '2026-08-01', 'is_tentative' => true]);
    PublicHoliday::factory()->create(['name' => 'Cancelled', 'date' => '2026-05-11', 'is_tentative' => true, 'is_cancelled' => true]);

    expect($this->getJson(route('dashboard.index'))->json('public_holidays.unconfirmed.*.name'))->toBe(['Eid']);
});

test('people who cannot edit holidays get no reminders', function () {
    $this->actingAsMember('holidays.read');

    $this->getJson(route('dashboard.index'))->assertOk()->assertJsonPath('public_holidays', null);
});
