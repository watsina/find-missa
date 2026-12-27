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
use App\Models\SpecialDay;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use App\Calendar\DaySchedule;
use App\Models\PublicHoliday;
use Illuminate\Support\Facades\DB;
use Database\Factories\ScheduleFactory;
use Database\Factories\SpecialDayFactory;

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->church = Church::factory()->for($this->team)->create();
});

function schedule(): ScheduleFactory
{
    return Schedule::factory()->at(test()->church);
}

function specialDay(): SpecialDayFactory
{
    return SpecialDay::factory()->at(test()->church);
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
    'between dates' => [['day_pattern' => 'daily', 'effective_from' => '2026-06-05', 'effective_until' => '2026-06-07'], ['2026-06-05', '2026-06-07'], ['2026-06-04', '2026-06-08']],
    'every Lent' => [['day_pattern' => 'daily', 'season' => 'lent'], ['2026-02-18', '2027-02-10'], ['2026-02-17', '2026-08-01']],
]);

test('activities are sorted by time, and only include this country', function () {
    schedule()->create(['start_time' => '09:00']);
    schedule()->create(['start_time' => '06:30', 'type' => ActivityType::Confession, 'end_time' => '06:55']);
    Schedule::factory()->create();

    expect(timesOn('2026-06-07'))->toBe(['06:30 Confession', '09:00 Mass']);
});

describe('seasons', function () {
    beforeEach(function () {
        schedule()->on(DayPattern::Weekdays)->create();
        schedule()->on(DayPattern::Weekdays)->create(['type' => ActivityType::Confession, 'start_time' => '08:00']);
    });

    test('a season replaces the other times of the same type, on its days only', function () {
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

describe('special days', function () {
    beforeEach(function () {
        // 9 October 2026 is a Friday, and 10 October a Saturday.
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-09']);
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-10']);
        Holiday::factory()->fixed(10, 9)->create(['slug' => 'our-feast']);

        schedule()->on(DayPattern::Daily)->create();
        schedule()->on(DayPattern::Daily)->create(['start_time' => '13:00']);
        schedule()->on(DayPattern::Daily)->create(['type' => ActivityType::Confession, 'start_time' => '17:00', 'end_time' => '17:45']);
    });

    test('they cancel, move and add times, and keep the others', function () {
        specialDay()->onDates('2026-06-05')->adding('09:00')->create([
            'activity_type' => null,
            'cancelled_times' => ['13:00'],
            'moved_times' => [['from' => '17:00', 'to' => '18:30']],
        ]);

        expect(timesOn('2026-06-05'))->toBe(['07:00 Mass', '09:00 Mass', '18:30 Confession'])
            ->and(timesOn('2026-06-06'))->toBe(['07:00 Mass', '13:00 Mass', '17:00 Confession']);
    });

    test('they can replace all usual times', function () {
        specialDay()->onDates('2026-06-05')->replacedBy('09:00')->create();
        specialDay()->onDates('2026-06-06')->create(['activity_type' => null]);

        expect(timesOn('2026-06-05'))->toBe(['09:00 Mass', '17:00 Confession'])
            ->and(timesOn('2026-06-06'))->toBe([]);
    });

    test('moving a time moves its end as well', function () {
        specialDay()->onDates('2026-06-05')->moving('17:00', '18:30')->create();

        $confession = DaySchedule::get($this->team, CarbonImmutable::parse('2026-06-05'))['activities'][2];

        expect($confession)->toMatchArray(['start_time' => '18:30', 'end_time' => '19:15']);
    });

    test('an added time takes the place of the usual one at the same time', function () {
        specialDay()->onDates('2026-06-05')->create(['replaces_usual' => false, 'added_times' => [
            ['activity_type_description' => 'christmas-mass', 'start_time' => '07:00'],
        ]]);

        expect(timesOn('2026-06-05'))->toBe(['07:00 Christmas Mass', '13:00 Mass', '17:00 Confession']);
    });

    test('they can be limited', function (array $limits, string $date, array $times) {
        specialDay()->onDates('2026-06-01', '2026-06-30')->create($limits);

        expect(timesOn($date))->toBe($times);
    })->with([
        'to an activity' => [['activity_type' => 'confession'], '2026-06-05', ['07:00 Mass', '13:00 Mass']],
        'to days of the week' => [['days_of_week' => ['Friday']], '2026-06-05', []],
        'to other days of the week' => [['days_of_week' => ['Friday']], '2026-06-06', ['07:00 Mass', '13:00 Mass', '17:00 Confession']],
        'by turning them off' => [['is_active' => false], '2026-06-05', ['07:00 Mass', '13:00 Mass', '17:00 Confession']],
    ]);

    test('one can have several periods', function () {
        specialDay()->cancelling('13:00')->create(['periods' => [
            ['start' => '2026-05-30', 'end' => '2026-06-05'],
            ['start' => '2026-12-01', 'end' => '2026-12-31'],
        ]]);

        expect(timesOn('2026-06-05'))->not->toContain('13:00 Mass')
            ->and(timesOn('2026-06-06'))->toContain('13:00 Mass')
            ->and(timesOn('2026-12-15'))->not->toContain('13:00 Mass');
    });

    test('feasts return every year', function () {
        specialDay()->onFeasts('our-feast')->cancelling('13:00')->create();

        expect(timesOn('2026-10-09'))->not->toContain('13:00 Mass')
            ->and(timesOn('2027-10-09'))->not->toContain('13:00 Mass')
            ->and(timesOn('2026-10-08'))->toContain('13:00 Mass');
    });

    test('public holidays count from Monday to Friday unless the church chooses other days', function () {
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-16']);
        $specialDay = specialDay()->onPublicHolidays()->cancelling('13:00')->create(['days_of_week' => []]);

        expect(timesOn('2026-10-16'))->not->toContain('13:00 Mass')
            ->and(timesOn('2026-10-10'))->toContain('13:00 Mass');

        $specialDay->update(['days_of_week' => ['Saturday']]);

        expect(timesOn('2026-10-16'))->toContain('13:00 Mass')
            ->and(timesOn('2026-10-10'))->not->toContain('13:00 Mass');
    });

    test('a cancelled public holiday is a normal day', function () {
        specialDay()->onPublicHolidays()->cancelling('13:00')->create();
        PublicHoliday::whereDate('date', '2026-10-09')->first()->update(['is_cancelled' => true]);

        expect(timesOn('2026-10-09'))->toContain('13:00 Mass');
    });

    test('the most precise one has the last word, whichever was added first', function () {
        $church = fn () => specialDay()->state(['activity_type' => 'mass']);
        $masses = fn () => array_values(array_diff(timesOn('2026-10-09'), ['17:00 Confession']));

        $church()->onDates('2026-10-09')->replacedBy('12:00')->create(['is_active' => false]);
        $church()->onFeasts('our-feast')->replacedBy('11:00')->create(['is_active' => false]);
        $church()->onPublicHolidays()->replacedBy('10:00')->create(['is_active' => false]);
        $church()->onDates('2026-10-01', '2026-10-31')->replacedBy('09:00')->create(['is_active' => false]);

        // Turn them on from the last to the first.
        $turnOnNext = fn () => SpecialDay::where('is_active', false)->latest('id')->first()->update(['is_active' => true]);
        $turnOnNext();

        foreach (['10:00', '11:00', '12:00'] as $time) {
            $turnOnNext();

            expect($masses())->toBe(["{$time} Mass"]);
        }
    });

    test('cancelled times add up', function () {
        specialDay()->onDates('2026-10-01', '2026-10-31')->cancelling('07:00')->create();
        specialDay()->onPublicHolidays()->cancelling('13:00')->create();

        expect(timesOn('2026-10-09'))->toBe(['17:00 Confession']);
    });

    test('a church can add times when its diocese cancels everything', function () {
        $parish = Parish::factory()->for(Diocese::factory()->for($this->team))->create();
        $subParish = SubParish::factory()->for($parish)->create();
        $this->church->parishable()->associate($subParish)->save();

        specialDay()->onDates('2026-06-05')->replacedBy('09:00')->create();
        SpecialDay::factory()->at($parish->diocese)->onDates('2026-06-05')->create();

        expect(timesOn('2026-06-05'))->toBe(['09:00 Mass']);
    });
});

describe('feasts without usual activities', function () {
    beforeEach(function () {
        $this->goodFriday = Holiday::factory()->goodFriday()->create();
        PublicHoliday::factory()->for($this->team)->create(['date' => '2026-04-03']);
        schedule()->on(DayPattern::Weekdays)->create();
        schedule()->adorationChapel()->create();
        specialDay()->onPublicHolidays()->adding('09:00')->create();
        specialDay()->onDates('2026-04-03')->adding('12:00')->create();
        specialDay()->onFeasts('good-friday')->adding('15:00')->create();
    });

    test('only the times for that feast or date and adoration chapels remain', function () {
        expect(timesOn('2026-04-03'))->toBe(['06:00 Adoration chapel', '12:00 Mass', '15:00 Mass']);
    });

    test('a feast can close adoration chapels too', function () {
        $this->goodFriday->update(['closes_adoration_chapels' => true]);

        expect(timesOn('2026-04-03'))->toBe(['12:00 Mass', '15:00 Mass']);
    });
});

test('a feast with a fixed date only hides the usual times from Monday to Friday', function () {
    Holiday::factory()->fixed(6, 3)->suppressesRegularSchedule()->create(['slug' => 'martyrs']);
    schedule()->on(DayPattern::Daily)->create();

    // A Thursday, a Saturday and a Sunday.
    expect(timesOn('2027-06-03'))->toBe([])
        ->and(timesOn('2028-06-03'))->toBe(['07:00 Mass'])
        ->and(timesOn('2029-06-03'))->toBe(['07:00 Mass']);

    specialDay()->onFeasts('martyrs')->replacedBy('10:00')->create();

    expect(timesOn('2027-06-03'))->toBe(['10:00 Mass'])
        ->and(timesOn('2028-06-03'))->toBe(['10:00 Mass']);
});

test('a feast that is always on a Saturday hides the usual times', function () {
    Holiday::factory()->suppressesRegularSchedule()->create(['type' => 'easter_relative', 'easter_offset_days' => -1]);
    schedule()->on(DayPattern::Daily)->create();

    expect(timesOn('2027-03-27'))->toBe([]);
});

describe('feasts that are a day off', function () {
    beforeEach(function () {
        Holiday::factory()->fixed(1, 1)->create(['slug' => 'mary']);
        // A Friday, a Saturday, and a Tuesday without a feast.
        foreach (['2027-01-01', '2028-01-01', '2027-01-26'] as $date) {
            PublicHoliday::factory()->for($this->team)->create(['date' => $date]);
        }

        schedule()->on(DayPattern::Daily)->create();
        schedule()->on(DayPattern::Daily)->create(['type' => ActivityType::Confession, 'start_time' => '17:00', 'end_time' => '17:45']);
        schedule()->adorationChapel()->create();
    });

    test('visitors see no usual times from Monday to Friday, except of adoration chapels', function () {
        expect(timesOn('2027-01-01'))->toBe(['06:00 Adoration chapel'])
            ->and(timesOn('2028-01-01'))->toContain('07:00 Mass')
            ->and(timesOn('2027-01-26'))->toContain('07:00 Mass');
    });

    test('they see them once the church has entered its Mass times', function (\Closure $specialDay, array $times) {
        $specialDay();

        expect(array_values(array_diff(timesOn('2027-01-01'), ['06:00 Adoration chapel'])))->toBe($times);
    })->with([
        'for the feast' => [fn () => specialDay()->onFeasts('mary')->replacedBy('10:00')->create(), ['10:00 Mass', '17:00 Confession']],
        'for the date' => [fn () => specialDay()->onDates('2027-01-01')->adding('10:00')->create(), ['07:00 Mass', '10:00 Mass', '17:00 Confession']],
        'for public holidays' => [fn () => specialDay()->onPublicHolidays()->adding('10:00')->create(), ['07:00 Mass', '10:00 Mass', '17:00 Confession']],
        'only for confession' => [fn () => specialDay()->onPublicHolidays()->create(['activity_type' => 'confession']), []],
        'for a longer period' => [fn () => specialDay()->onDates('2026-12-20', '2027-01-10')->cancelling('07:00')->create(), []],
    ]);
});

test('it explains what kind of day it is', function () {
    Holiday::factory()->christmas()->create();
    PublicHoliday::factory()->for($this->team)->create(['date' => '2026-12-25', 'name' => 'Christmas Day']);
    specialDay()->onFeasts('christmas')->replacedBy('10:00')->create();

    $day = DaySchedule::get($this->team, CarbonImmutable::parse('2026-12-25'));

    expect($day['holidays'][0])->toMatchArray(['name' => 'Christmas', 'is_holy_day_of_obligation' => true])
        ->and($day['public_holiday'])->toBe('Christmas Day')
        ->and($day['activities'][0])->toMatchArray(['occasion' => 'Christmas']);
});

test('times for public holidays say which one it is', function () {
    PublicHoliday::factory()->for($this->team)->create(['date' => '2026-10-09']);
    specialDay()->onPublicHolidays()->adding('09:00')->create();

    expect(DaySchedule::get($this->team, CarbonImmutable::parse('2026-10-09'))['activities'][0])
        ->toMatchArray(['start_time' => '09:00', 'occasion' => 'Independence Day']);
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
    'a special day' => [fn () => specialDay()->onDates('2026-06-07')->create(), fn () => timesOn('2026-06-07') === []],
    'a holiday' => [fn () => Holiday::factory()->suppressesRegularSchedule()->create(['type' => 'easter_relative', 'easter_offset_days' => 63]), fn () => timesOn('2026-06-07') === []],
    'a renamed church' => [
        fn () => test()->church->update(['name' => 'New name']),
        fn () => DaySchedule::get(test()->team, CarbonImmutable::parse('2026-06-07'))['activities'][0]['church']['name'] === 'New name',
    ],
]);
