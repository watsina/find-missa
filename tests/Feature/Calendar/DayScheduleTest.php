<?php

use App\Models\Team;
use App\Enums\Season;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Models\SubParish;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use App\Calendar\DaySchedule;
use App\Models\PublicHoliday;
use App\Models\ScheduleOverride;
use Illuminate\Support\Facades\DB;
use App\Enums\ActivityTypeDescription;
use Database\Factories\ScheduleFactory;

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->church = Church::factory()->for($this->team)->create();
});

function schedule(): ScheduleFactory
{
    return Schedule::factory()->at(test()->church);
}

function override(array $attributes): ScheduleOverride
{
    return ScheduleOverride::factory()->for(test()->team)->forChurch(test()->church)->create($attributes);
}

/**
 * @return array<int, string> Such as "07:00 Mass".
 */
function timesOn(string $date): array
{
    return collect(DaySchedule::get(test()->team, CarbonImmutable::parse($date))['activities'])
        ->map(fn (array $activity) => "{$activity['start_time']} {$activity['description']}")
        ->all();
}

test('a schedule happens on its days', function (array $when, array $on, array $notOn) {
    schedule()->create($when);

    foreach ($on as $date) {
        expect(timesOn($date))->toBe(['07:00 Mass'], $date);
    }

    foreach ($notOn as $date) {
        expect(timesOn($date))->toBe([], $date);
    }
})->with([
    'weekdays' => [['day_pattern' => 'weekdays'], ['2026-06-01', '2026-06-05'], ['2026-06-06', '2026-06-07']],
    'saturday' => [['day_pattern' => 'saturday'], ['2026-06-06'], ['2026-06-07']],
    'sunday' => [['day_pattern' => 'sunday'], ['2026-06-07'], ['2026-06-06']],
    'daily' => [['day_pattern' => 'daily'], ['2026-06-05', '2026-06-07'], []],
    'chosen days' => [['day_pattern' => 'specific', 'days_of_week' => ['Tuesday', 'Friday']], ['2026-06-02', '2026-06-05'], ['2026-06-03']],
    'first Friday' => [['day_pattern' => 'monthly-nth', 'days_of_week' => ['Friday'], 'week_of_month' => 1], ['2026-06-05'], ['2026-06-12', '2026-06-04']],
    'last Friday' => [['day_pattern' => 'monthly-nth', 'days_of_week' => ['Friday'], 'week_of_month' => 5], ['2026-06-26', '2026-07-31'], ['2026-06-19', '2026-07-24']],
    'a single date' => [['day_pattern' => 'date', 'date' => '2026-06-05'], ['2026-06-05'], ['2027-06-05']],
    'between dates' => [['day_pattern' => 'daily', 'effective_from' => '2026-06-05', 'effective_until' => '2026-06-07'], ['2026-06-05', '2026-06-07'], ['2026-06-04', '2026-06-08']],
    'every Lent' => [['day_pattern' => 'daily', 'season' => 'lent'], ['2026-02-18', '2027-02-10'], ['2026-02-17', '2026-08-01']],
]);

test('activities are sorted by time, and only include this country', function () {
    schedule()->create(['start_time' => '09:00']);
    schedule()->create(['start_time' => '06:30', 'type' => ActivityType::Confession, 'end_time' => '06:55']);
    Schedule::factory()->create();

    expect(timesOn('2026-06-07'))->toBe(['06:30 Confession', '09:00 Mass']);
});

describe('which timetable applies', function () {
    beforeEach(function () {
        schedule()->on(DayPattern::Weekdays)->create();
        schedule()->on(DayPattern::Weekdays)->create(['type' => ActivityType::Confession, 'start_time' => '08:00']);
    });

    test('a season replaces the regular times of the same type, on its days only', function () {
        schedule()->onDays(['Friday'])->create(['season' => Season::Lent, 'start_time' => '17:00']);

        expect(timesOn('2026-03-06'))->toBe(['08:00 Confession', '17:00 Mass'])
            ->and(timesOn('2026-03-05'))->toBe(['07:00 Mass', '08:00 Confession'])
            ->and(timesOn('2026-06-05'))->toBe(['07:00 Mass', '08:00 Confession']);
    });

    test('Holy Week replaces Lent', function () {
        schedule()->on(DayPattern::Weekdays)->create(['season' => Season::Lent, 'start_time' => '17:00']);
        schedule()->on(DayPattern::Weekdays)->create(['season' => Season::HolyWeek, 'start_time' => '18:00']);

        expect(timesOn('2026-03-30'))->toBe(['08:00 Confession', '18:00 Mass']);
    });

    test('a public holiday timetable replaces the regular one', function () {
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-09']);
        schedule()->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);

        expect(timesOn('2026-10-09'))->toBe(['08:00 Confession', '09:00 Mass'])
            ->and(timesOn('2026-10-12'))->toBe(['07:00 Mass', '08:00 Confession']);
    });

    test('it applies from Monday to Friday unless the church chooses other days', function () {
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-10']);
        schedule()->on(DayPattern::Saturday)->create();
        $timetable = schedule()->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);

        expect(timesOn('2026-10-10'))->toBe(['07:00 Mass']);

        $timetable->update(['days_of_week' => ['Saturday']]);

        expect(timesOn('2026-10-10'))->toBe(['09:00 Mass']);
    });

    test('a cancelled public holiday is a normal day', function () {
        $holiday = PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-09']);
        schedule()->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);
        $holiday->update(['is_cancelled' => true]);

        expect(timesOn('2026-10-09'))->toBe(['07:00 Mass', '08:00 Confession']);
    });

    test('a feast replaces a public holiday, which replaces the season', function () {
        Holiday::factory()->fixed(12, 25)->create(['slug' => 'christmas']);
        schedule()->on(DayPattern::Daily)->create(['season' => Season::Christmas, 'start_time' => '10:00']);

        expect(timesOn('2026-12-25'))->toBe(['08:00 Confession', '10:00 Mass']);

        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-12-25']);
        schedule()->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);

        expect(timesOn('2026-12-25'))->toBe(['08:00 Confession', '09:00 Mass']);

        schedule()->onFeast('christmas')->create(['start_time' => '00:00', 'activity_type_description' => ActivityTypeDescription::ChristmasMass]);

        expect(timesOn('2026-12-25'))->toBe(['00:00 Christmas Mass', '08:00 Confession']);
    });

    test('a feast schedule can be added to the regular one instead', function () {
        Holiday::factory()->fixed(12, 25)->create(['slug' => 'christmas']);
        schedule()->onFeast('christmas')->create(['start_time' => '10:00', 'replaces_regular' => false]);

        expect(timesOn('2026-12-25'))->toBe(['07:00 Mass', '08:00 Confession', '10:00 Mass']);
    });

    test('a feast schedule for one year replaces the one for every year', function () {
        Holiday::factory()->fixed(12, 25)->create(['slug' => 'christmas']);
        schedule()->onFeast('christmas')->create(['start_time' => '09:00']);
        schedule()->onFeast('christmas', 2026)->create(['start_time' => '10:00']);

        expect(timesOn('2026-12-25'))->toBe(['08:00 Confession', '10:00 Mass'])
            ->and(timesOn('2028-12-25'))->toBe(['08:00 Confession', '09:00 Mass']);
    });

    test('a single date is added, and replaces what happens at the same time', function () {
        schedule()->onDate('2026-06-05')->create(['start_time' => '07:00', 'language' => 'Luganda', 'activity_type_description' => ActivityTypeDescription::AnticipationMass]);
        schedule()->onDate('2026-06-05')->create(['start_time' => '12:00']);

        expect(timesOn('2026-06-05'))->toBe(['07:00 Anticipation Mass', '08:00 Confession', '12:00 Mass']);
    });
});

test('Masses at the same time in different languages are both shown, but not the same one twice', function () {
    schedule()->on(DayPattern::Sunday)->create();
    schedule()->on(DayPattern::Daily)->create();
    schedule()->on(DayPattern::Sunday)->create(['language' => 'Luganda']);

    expect(timesOn('2026-06-07'))->toHaveCount(2);
});

test('an adoration chapel can open several times a day, next to other adoration', function () {
    schedule()->adorationChapel()->create(['start_time' => '06:00', 'end_time' => '09:00']);
    schedule()->adorationChapel()->create(['start_time' => '15:00', 'end_time' => '18:00']);
    schedule()->onDays(['Friday'])->create(['type' => ActivityType::Adoration, 'start_time' => '17:00', 'end_time' => '18:00', 'season' => Season::Lent]);

    expect(timesOn('2026-03-06'))->toBe(['06:00 Adoration chapel', '15:00 Adoration chapel', '17:00 Adoration']);
});

describe('feasts without regular activities', function () {
    beforeEach(function () {
        $this->goodFriday = Holiday::factory()->goodFriday()->create();
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-04-03']);
        schedule()->on(DayPattern::Weekdays)->create();
        schedule()->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);
        schedule()->adorationChapel()->create();
        schedule()->onDate('2026-04-03')->create(['start_time' => '12:00']);
        schedule()->onFeast('good-friday')->create(['start_time' => '15:00', 'activity_type_description' => ActivityTypeDescription::GoodFridayService]);
    });

    test('only feast schedules, single dates and adoration chapels remain', function () {
        expect(timesOn('2026-04-03'))->toBe(['06:00 Adoration chapel', '12:00 Mass', '15:00 Good Friday Service']);
    });

    test('a feast can close adoration chapels too', function () {
        $this->goodFriday->update(['closes_adoration_chapels' => true]);

        expect(timesOn('2026-04-03'))->toBe(['12:00 Mass', '15:00 Good Friday Service']);
    });
});

describe('overrides', function () {
    beforeEach(function () {
        schedule()->on(DayPattern::Daily)->create();
        schedule()->on(DayPattern::Daily)->create(['type' => ActivityType::Confession, 'start_time' => '17:00', 'end_time' => '17:45']);
    });

    test('they cancel everything between two dates', function () {
        override(['start_date' => '2026-06-05', 'end_date' => '2026-06-06']);

        expect(timesOn('2026-06-05'))->toBe([])
            ->and(timesOn('2026-06-06'))->toBe([])
            ->and(timesOn('2026-06-07'))->toHaveCount(2);
    });

    test('they can be limited to a type, a time or certain days', function (array $limits, string $date, array $times) {
        override(['start_date' => '2026-06-01', 'end_date' => '2026-06-30', ...$limits]);

        expect(timesOn($date))->toBe($times);
    })->with([
        'type' => [['activity_type' => 'confession'], '2026-06-05', ['07:00 Mass']],
        'time' => [['target_times' => ['07:00']], '2026-06-05', ['17:00 Confession']],
        'on the day' => [['days_of_week' => ['Friday']], '2026-06-05', []],
        'on another day' => [['days_of_week' => ['Friday']], '2026-06-06', ['07:00 Mass', '17:00 Confession']],
        'inactive' => [['is_active' => false], '2026-06-05', ['07:00 Mass', '17:00 Confession']],
    ]);

    test('they can apply on chosen feasts every year', function () {
        Holiday::factory()->fixed(8, 15)->create(['slug' => 'assumption']);
        override(['start_date' => null, 'end_date' => null, 'holiday_slugs' => ['assumption']]);

        expect(timesOn('2026-08-15'))->toBe([])
            ->and(timesOn('2027-08-15'))->toBe([])
            ->and(timesOn('2026-08-16'))->toHaveCount(2);
    });

    test('moving a time moves its end as well', function () {
        override([
            'start_date' => '2026-06-05', 'end_date' => '2026-06-05', 'action' => 'modify',
            'replacement_times' => [['original' => '17:00', 'replacement' => '18:30']],
        ]);

        $confession = DaySchedule::get($this->team, CarbonImmutable::parse('2026-06-05'))['activities'][1];

        expect($confession)->toMatchArray(['start_time' => '18:30', 'end_time' => '19:15']);
    });

    test('they never affect feast schedules or single dates', function () {
        Holiday::factory()->fixed(6, 5)->create(['slug' => 'our-feast']);
        schedule()->onFeast('our-feast')->create(['start_time' => '10:00']);
        schedule()->onDate('2026-06-05')->create(['start_time' => '12:00']);
        override(['start_date' => '2026-06-05', 'end_date' => '2026-06-05']);

        expect(timesOn('2026-06-05'))->toBe(['10:00 Mass', '12:00 Mass']);
    });

    test('one for a diocese affects all its churches', function () {
        $parish = Parish::factory()->for(Diocese::factory())->create();
        $subParish = SubParish::factory()->for($parish)->create();
        $this->church->parishable()->associate($subParish)->save();
        override(['start_date' => '2026-06-05', 'end_date' => '2026-06-05', 'scope_type' => 'diocese', 'scope_id' => $parish->diocese_id]);

        expect(timesOn('2026-06-05'))->toBe([]);
    });
});

test('it explains what kind of day it is', function () {
    Holiday::factory()->christmas()->create();
    PublicHoliday::factory()->for($this->team)->create(['date' => '2026-12-25', 'name' => 'Christmas Day']);
    schedule()->onFeast('christmas')->create();

    $day = DaySchedule::get($this->team, CarbonImmutable::parse('2026-12-25'));

    expect($day['holidays'][0])->toMatchArray(['name' => 'Christmas', 'is_holy_day_of_obligation' => true])
        ->and($day['public_holiday'])->toBe('Christmas Day')
        ->and($day['activities'][0])->toMatchArray(['occasion' => 'Christmas', 'is_unconfirmed' => false]);
});

test('on a public holiday, regular times are marked as unconfirmed', function () {
    PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-09']);
    schedule()->on(DayPattern::Weekdays)->create();

    $times = fn (string $date) => DaySchedule::get($this->team, CarbonImmutable::parse($date))['activities'][0];

    expect($times('2026-10-09')['is_unconfirmed'])->toBeTrue()
        ->and($times('2026-10-12')['is_unconfirmed'])->toBeFalse();

    schedule()->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);

    expect($times('2026-10-09'))->toMatchArray(['start_time' => '09:00', 'occasion' => 'Independence Day', 'is_unconfirmed' => false]);
});

test('a day is calculated once, with the same few queries for any number of churches', function () {
    foreach (Church::factory(5)->for($this->team)->for(SubParish::factory(), 'parishable')->create() as $church) {
        Schedule::factory()->at($church)->on(DayPattern::Daily)->create();
    }

    $queries = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        timesOn('2026-06-07');

        return count(DB::getQueryLog());
    };

    expect($queries())->toBeLessThanOrEqual(12)
        ->and($queries())->toBe(0);
});

test('changing anything that affects a day shows straight away', function (\Closure $change, \Closure $expected) {
    $schedule = schedule()->create();
    $holiday = PublicHoliday::factory()->for($this->team)->create();

    expect(timesOn('2026-06-07'))->toBe(['07:00 Mass']);

    $change($schedule);

    expect($expected())->toBeTrue();
})->with([
    'a new schedule' => [fn () => schedule()->create(['start_time' => '09:00']), fn () => timesOn('2026-06-07') === ['07:00 Mass', '09:00 Mass']],
    'an edited schedule' => [fn (Schedule $schedule) => $schedule->update(['start_time' => '08:00']), fn () => timesOn('2026-06-07') === ['08:00 Mass']],
    'a deleted schedule' => [fn (Schedule $schedule) => $schedule->delete(), fn () => timesOn('2026-06-07') === []],
    'an override' => [fn () => override(['start_date' => '2026-06-07', 'end_date' => '2026-06-07']), fn () => timesOn('2026-06-07') === []],
    'a holiday' => [fn () => Holiday::factory()->fixed(6, 7)->suppressesRegularSchedule()->create(), fn () => timesOn('2026-06-07') === []],
    'a renamed church' => [
        fn () => test()->church->update(['name' => 'New name']),
        fn () => DaySchedule::get(test()->team, CarbonImmutable::parse('2026-06-07'))['activities'][0]['church']['name'] === 'New name',
    ],
]);
