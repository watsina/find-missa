<?php

use App\Models\Team;
use App\Enums\Season;
use App\Models\Holiday;
use App\Enums\HolidayType;
use Carbon\CarbonImmutable;
use App\Models\PublicHoliday;
use App\Calendar\CountryCalendar;
use Database\Seeders\HolidaySeeder;

beforeEach(function () {
    $this->team = Team::factory()->create();
});

function dateOf(array $holiday, int $year): ?string
{
    return Holiday::factory()->make($holiday)->dateIn($year)?->toDateString();
}

/**
 * The first and last day of a season among the days of a year.
 */
function seasonDates(Season $season, int $year, Team $team): array
{
    $calendar = CountryCalendar::for($team);

    $days = collect(CarbonImmutable::create($year)->daysUntil("{$year}-12-31"))
        ->filter(fn (CarbonImmutable $date) => $season->includes($date, $calendar))
        ->map->toDateString();

    return [$days->first(), $days->last()];
}

test('it calculates holiday dates', function (array $holiday, int $year, ?string $date) {
    expect(dateOf($holiday, $year))->toBe($date);
})->with([
    'fixed' => [['type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 25], 2026, '2026-12-25'],
    '29 February exists' => [['type' => HolidayType::Fixed, 'fixed_month' => 2, 'fixed_day' => 29], 2028, '2028-02-29'],
    '29 February is skipped, not moved' => [['type' => HolidayType::Fixed, 'fixed_month' => 2, 'fixed_day' => 29], 2027, null],
    'before Easter' => [['type' => HolidayType::EasterRelative, 'easter_offset_days' => -46], 2026, '2026-02-18'],
    'fourth Thursday' => [['type' => HolidayType::Computed, 'computation_rule' => ['month' => 11, 'day' => 'thursday', 'nth' => 4]], 2026, '2026-11-26'],
    'first Sunday is the 1st' => [['type' => HolidayType::Computed, 'computation_rule' => ['month' => 11, 'day' => 'sunday', 'nth' => 1]], 2026, '2026-11-01'],
    'fifth Sunday is skipped, not moved' => [['type' => HolidayType::Computed, 'computation_rule' => ['month' => 2, 'day' => 'sunday', 'nth' => 5]], 2026, null],
    'last Sunday' => [['type' => HolidayType::Computed, 'computation_rule' => ['month' => 5, 'day' => 'sunday', 'last' => true]], 2026, '2026-05-31'],
    'Sunday on or after, on the day' => [['type' => HolidayType::Computed, 'computation_rule' => ['month' => 1, 'day' => 'sunday', 'on_or_after' => 2]], 2028, '2028-01-02'],
    'Sunday on or after, at the latest' => [['type' => HolidayType::Computed, 'computation_rule' => ['month' => 1, 'day' => 'sunday', 'on_or_after' => 2]], 2023, '2023-01-08'],
    'Holy Family' => [['type' => HolidayType::Computed, 'computation_rule' => ['special' => 'sunday_in_octave_of_christmas']], 2026, '2026-12-27'],
    'Holy Family when Christmas is a Sunday' => [['type' => HolidayType::Computed, 'computation_rule' => ['special' => 'sunday_in_octave_of_christmas']], 2033, '2033-12-30'],
]);

test('it calculates the seasons', function (Season $season, int $year, string $start, string $end) {
    expect(seasonDates($season, $year, $this->team))->toBe([$start, $end]);
})->with([
    [Season::Advent, 2026, '2026-11-29', '2026-12-24'],
    'Advent when Christmas is a Sunday' => [Season::Advent, 2033, '2033-11-27', '2033-12-24'],
    [Season::Lent, 2026, '2026-02-18', '2026-04-02'],
    [Season::HolyWeek, 2026, '2026-03-29', '2026-04-04'],
    [Season::Easter, 2026, '2026-04-05', '2026-05-24'],
    [Season::Christmas, 2026, '2026-01-01', '2026-12-31'],
    [Season::OrdinaryTime, 2026, '2026-01-12', '2026-11-28'],
]);

test('the Christmas season follows the date of Epiphany in each country', function () {
    $this->seed(HolidaySeeder::class);

    $otherTeam = Team::factory()->create();
    Holiday::factory()->forTeam($otherTeam->id)->create([
        'slug' => 'epiphany',
        'type' => HolidayType::Computed,
        'computation_rule' => ['month' => 1, 'day' => 'sunday', 'on_or_after' => 2],
    ]);

    // Epiphany is on Friday 6 January here, and on Sunday 8 January there.
    $lastDay = fn (Team $team) => collect(range(1, 15))
        ->last(fn (int $day) => Season::Christmas->includes(CarbonImmutable::create(2034, 1, $day), CountryCalendar::for($team)));

    expect($lastDay($this->team))->toBe(8)
        ->and($lastDay($otherTeam))->toBe(9);
});

test("a country's own version of a holiday replaces the shared one", function () {
    Holiday::factory()->fixed(6, 29)->create(['slug' => 'peter-and-paul', 'name' => 'Shared']);
    Holiday::factory()->fixed(6, 29)->forTeam($this->team->id)->create(['slug' => 'peter-and-paul', 'name' => 'Ours']);
    $date = CarbonImmutable::create(2026, 6, 29);

    expect(CountryCalendar::for($this->team)->holidaysOn($date)->pluck('name')->all())->toBe(['Ours'])
        ->and(CountryCalendar::for(Team::factory()->create())->holidaysOn($date)->pluck('name')->all())->toBe(['Shared']);
});

test("a country can leave out a holiday it doesn't observe", function () {
    Holiday::factory()->fixed(6, 29)->create(['slug' => 'peter-and-paul']);
    Holiday::factory()->fixed(6, 29)->forTeam($this->team->id)->create(['slug' => 'peter-and-paul', 'is_observed' => false]);

    expect(CountryCalendar::for($this->team)->holidaysOn(CarbonImmutable::create(2026, 6, 29)))->toBeEmpty();
});

test('it knows the public holidays that go ahead', function () {
    PublicHoliday::factory()->for($this->team)->create();
    PublicHoliday::factory()->for($this->team)->create(['name' => 'Eid al-Adha']);
    PublicHoliday::factory()->for($this->team)->create(['name' => 'Cancelled', 'is_cancelled' => true]);
    PublicHoliday::factory()->create(['name' => 'In another country']);

    $date = CarbonImmutable::create(now()->year, 10, 9);

    expect(CountryCalendar::for($this->team)->publicHolidayOn($date))->toBe('Independence Day and Eid al-Adha')
        ->and(CountryCalendar::for($this->team)->publicHolidayOn($date->addDay()))->toBeNull();
});
