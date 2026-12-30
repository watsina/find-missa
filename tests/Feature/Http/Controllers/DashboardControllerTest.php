<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Models\SubParish;
use App\Models\SpecialDay;
use App\Models\PublicHoliday;
use Database\Factories\SpecialDayFactory;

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

describe('churches without times for a holiday', function () {
    beforeEach(function () {
        $this->travelTo('2027-03-01');
        $this->actingAsMember('schedules.write', 'churches.read');
        $this->church = Church::factory()->for(Parish::factory()->for(Diocese::factory()), 'parishable')->create();
        Schedule::factory()->at($this->church)->on(DayPattern::Weekdays)->create();
        Holiday::factory()->goodFriday()->create();
        // A Friday that is also a feast without usual times, a Saturday and two weekdays.
        foreach (['2027-03-26', '2027-03-06', '2027-03-08', '2027-03-10'] as $date) {
            PublicHoliday::factory()->create(['date' => $date]);
        }
    });

    $missing = fn () => test()->getJson(route('dashboard.index'))->assertOk()->collect('missing_times')
        ->mapWithKeys(fn (array $holiday) => [$holiday['date'] => array_column($holiday['churches'], 'id')])->all();

    test('it lists feasts that hide the usual times, and the next public holiday on a weekday', function () {
        $this->getJson(route('dashboard.index'))
            ->assertJsonPath('missing_times.*.date', ['2027-03-08', '2027-03-26'])
            ->assertJsonPath('missing_times.*.hides_usual_times', [false, true])
            ->assertJsonPath('missing_times.0.churches', [$this->church->only('id', 'name', 'city')]);
    });

    test('it lists every feast that is a day off, and public holidays are enough for those', function () use ($missing) {
        Holiday::factory()->easter()->create(['easter_offset_days' => 1]);
        PublicHoliday::factory()->create(['date' => '2027-03-29']);

        expect(array_keys($missing()))->toBe(['2027-03-08', '2027-03-26', '2027-03-29']);

        SpecialDay::factory()->at($this->church)->onPublicHolidays()->cancelling('07:00')->create();

        expect(array_keys($missing()))->toBe(['2027-03-26']);
    });

    test('only churches that usually have Mass on that day count', function () use ($missing) {
        Schedule::query()->update(['type' => 'confession']);
        Schedule::factory()->at($this->church)->on(DayPattern::Sunday)->create();

        expect($missing())->toBe([]);
    });

    test('a special day for the holiday is enough', function (\Closure $specialDay, array $stillMissing) use ($missing) {
        $specialDay(SpecialDay::factory()->at($this->church));

        expect(array_keys($missing()))->toBe($stillMissing);
    })->with([
        'public holidays' => [fn (SpecialDayFactory $day) => $day->onPublicHolidays()->cancelling('07:00')->create(), ['2027-03-26']],
        'the feast' => [fn (SpecialDayFactory $day) => $day->onFeasts('good-friday')->create(), ['2027-03-08']],
        'the date' => [fn (SpecialDayFactory $day) => $day->onDates('2027-03-08')->create(), ['2027-03-26']],
        'the whole diocese' => [fn (SpecialDayFactory $day) => $day->at(test()->church->parish->diocese)->onFeasts('good-friday')->create(), ['2027-03-08']],
        'a long period says nothing about holidays' => [fn (SpecialDayFactory $day) => $day->onDates('2027-03-01', '2027-04-30')->create(), ['2027-03-08', '2027-03-26']],
        'only for confession' => [fn (SpecialDayFactory $day) => $day->onPublicHolidays()->create(['activity_type' => 'confession']), ['2027-03-08', '2027-03-26']],
        'turned off' => [fn (SpecialDayFactory $day) => $day->onPublicHolidays()->create(['is_active' => false]), ['2027-03-08', '2027-03-26']],
    ]);

    test('holidays more than three months away can wait', function () use ($missing) {
        $this->travelTo('2026-12-01');

        expect($missing())->toBe([]);
    });

    test('only people who can add special days see them', function (string ...$permissions) use ($missing) {
        $this->actingAsMember(...$permissions);
        Schedule::factory()->at(Church::factory()->create())->on(DayPattern::Weekdays)->create();

        expect($missing())->toBe([]);
    })->with([
        'reading schedules' => ['schedules.read', 'churches.read'],
        'no access to churches' => ['schedules.write', 'holidays.read'],
    ]);
});

test('people who cannot edit holidays get no reminders', function () {
    $this->actingAsMember('holidays.read');

    $this->getJson(route('dashboard.index'))->assertOk()->assertJsonPath('public_holidays', null);
});
