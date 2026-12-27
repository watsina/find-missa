<?php

use App\Enums\Season;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Models\SubParish;
use App\Enums\ActivityType;
use App\Models\PublicHoliday;
use App\Models\ScheduleOverride;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-12-20 08:00');
    $this->withHeader('Sec-Fetch-Site', 'same-origin');
    $this->church = Church::factory()->create();
});

function churchPage(): TestResponse
{
    return test()->getJson(route('church-details', test()->church->code_name))->assertOk();
}

/**
 * @return array<string, array<int, string>> The times under each label.
 */
function timesByLabel(array $groups): array
{
    return collect($groups)->mapWithKeys(fn (array $group) => [$group['label'] => array_column($group['schedules'], 'start_time')])->all();
}

test('it shows the church with its parish and diocese', function () {
    $diocese = Diocese::factory()->create(['name' => 'Lugazi']);
    $parish = Parish::factory()->for($diocese)->create(['name' => 'Christ the King']);
    $subParish = SubParish::factory()->for($parish)->create(['name' => 'St. Jude']);

    $this->church->parishable()->associate($parish)->save();
    churchPage()->assertJson(['data' => ['name' => $this->church->name, 'sub_parish' => null, 'parish' => 'Christ the King', 'diocese' => 'Lugazi']])
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.team_id');

    $this->church->parishable()->associate($subParish)->save();
    churchPage()->assertJson(['data' => ['sub_parish' => 'St. Jude', 'parish' => 'Christ the King', 'diocese' => 'Lugazi']]);
});

test('old links with an ID keep working', function () {
    $this->getJson(route('church-details', $this->church->id))->assertOk()->assertJsonPath('data.name', $this->church->name);
});

test('an unknown church is not found', function () {
    $this->getJson(route('church-details', 'nowhere'))->assertNotFound();
});

test('it lists the timetable by day, from general to special', function () {
    $schedule = Schedule::factory()->at($this->church);

    $schedule->on(DayPattern::PublicHoliday)->create(['start_time' => '09:00']);
    $schedule->onDays(['Friday'])->create(['season' => Season::Lent, 'start_time' => '17:00']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '08:00']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '06:30']);
    $schedule->on(DayPattern::Weekdays)->create();
    $schedule->onDays(['Monday', 'Tuesday', 'Wednesday', 'Thursday'])->create();
    $schedule->onDays(['Friday', 'Tuesday'])->create();
    $schedule->create(['day_pattern' => DayPattern::MonthlyNth, 'days_of_week' => ['Friday'], 'week_of_month' => 1]);

    expect(timesByLabel(churchPage()->json('timetable.0.days')))->toBe([
        'Weekdays' => ['07:00'],
        'Monday to Thursday' => ['07:00'],
        'Tuesday and Friday' => ['07:00'],
        'Sunday' => ['06:30', '08:00'],
        'First Friday of the month' => ['07:00'],
        'Friday in Lent' => ['17:00'],
        'Public holidays' => ['09:00'],
    ]);
});

test('each type has its own timetable', function () {
    Schedule::factory()->at($this->church)->create(['type' => ActivityType::Confession, 'end_time' => '07:45', 'note' => 'Behind the altar']);

    churchPage()
        ->assertJsonPath('timetable.*.type', ['mass', 'confession', 'adoration'])
        ->assertJsonPath('timetable.0.days', [])
        ->assertJsonPath('timetable.1.days.0.schedules.0', [
            'start_time' => '07:00', 'end_time' => '07:45', 'description' => 'Confession', 'language' => 'English', 'note' => 'Behind the altar', 'period' => null,
        ]);
});

test('it leaves out times that have passed and explains future ones', function () {
    Holiday::factory()->fixed(12, 8)->create(['slug' => 'passed-this-year']);
    $schedule = Schedule::factory()->at($this->church);

    $schedule->create(['start_time' => '01:00', 'effective_until' => '2026-12-19']);
    $schedule->onFeast('passed-this-year', 2026)->create(['start_time' => '02:00']);
    $schedule->onDate('2026-12-19')->create(['start_time' => '03:00']);
    $schedule->create(['start_time' => '07:00', 'effective_from' => '2026-12-01', 'effective_until' => '2026-12-20']);
    $schedule->create(['start_time' => '08:00', 'effective_from' => '2027-01-03']);
    $schedule->onDate('2026-12-24')->create(['start_time' => '20:00']);

    $page = churchPage();

    expect(timesByLabel($page->json('timetable.0.days')))->toBe(['Sunday' => ['07:00', '08:00']])
        ->and($page->json('timetable.0.days.0.schedules.*.period'))->toBe(['until 20 December 2026', 'from 3 January 2027'])
        ->and(timesByLabel($page->json('coming_up')))->toBe(['Thursday 24 December 2026' => ['20:00']]);
});

test('holidays are apart from the usual times, in the order of their next date', function () {
    Holiday::factory()->christmas()->create();
    Holiday::factory()->easter()->create();
    Holiday::factory()->goodFriday()->create();
    Holiday::factory()->fixed(6, 3)->create(['name' => 'Martyrs Day', 'slug' => 'martyrs-day']);
    $schedule = Schedule::factory()->at($this->church);

    $schedule->on(DayPattern::Sunday)->create();
    $schedule->onFeast('martyrs-day')->create(['start_time' => '09:00']);
    $schedule->onFeast('easter-sunday')->create(['start_time' => '06:45']);
    $schedule->onFeast('good-friday')->create(['start_time' => '15:00']);
    $schedule->onFeast('christmas')->create(['start_time' => '10:00']);
    $schedule->onDate('2027-05-01')->create(['start_time' => '11:00']);

    $page = churchPage();

    expect(timesByLabel($page->json('timetable.0.days')))->toBe(['Sunday' => ['07:00']])
        ->and($page->json('coming_up.*.label'))->toBe(['Christmas'])
        ->and($page->json('coming_up.*.date'))->toBe(['Friday 25 December 2026'])
        ->and(timesByLabel($page->json('holidays')))->toBe([
            'Good Friday' => ['15:00'],
            'Easter Sunday' => ['06:45'],
            'Saturday 1 May 2027' => ['11:00'],
            'Martyrs Day' => ['09:00'],
        ])
        ->and($page->json('holidays.*.date'))->toBe(['Friday 26 March 2027', 'Sunday 28 March 2027', null, 'Thursday 3 June 2027']);

    $this->travelTo('2026-12-26');
    expect(churchPage()->json('coming_up'))->toBe([])
        ->and(churchPage()->json('holidays.4.date'))->toBe('Saturday 25 December 2027');
});

test('holiday times for one year replace the ones for every year', function () {
    Holiday::factory()->christmas()->create();
    $schedule = Schedule::factory()->at($this->church);

    $schedule->onFeast('christmas')->create(['start_time' => '10:00']);
    $schedule->onFeast('christmas', 2026)->create(['start_time' => '08:00']);
    expect(timesByLabel(churchPage()->json('coming_up')))->toBe(['Christmas 2026' => ['08:00']]);

    $this->travelTo('2026-12-26');
    expect(timesByLabel(churchPage()->json('holidays')))->toBe(['Christmas' => ['10:00']]);
});

test('it mentions changes to the usual times', function () {
    Holiday::factory()->christmas()->create();
    $override = ScheduleOverride::factory()->for($this->church->team)->forChurch($this->church);

    $override->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-19']);
    $override->create(['start_date' => '2027-06-01', 'end_date' => '2027-06-02']);
    $override->inactive()->create();
    $override->create(['start_date' => null, 'end_date' => null, 'holiday_slugs' => ['christmas'], 'activity_type' => 'confession', 'reason' => null]);
    $override->create(['start_date' => '2027-01-04', 'end_date' => '2027-01-15', 'days_of_week' => ['Monday'], 'activity_type' => 'mass', 'target_times' => ['07:00', '09:00'], 'reason' => 'Retreat']);
    $override->modify([['original' => '19:00', 'replacement' => '18:00']])->create(['start_date' => '2027-01-20', 'end_date' => '2027-01-20', 'activity_type' => 'mass', 'reason' => null]);

    expect(churchPage()->json('changes'))->toBe([
        ['days' => 'Christmas', 'change' => 'No Confession', 'reason' => null],
        ['days' => '4 January 2027 to 15 January 2027 (Monday)', 'change' => 'No Mass at 07:00 and 09:00', 'reason' => 'Retreat'],
        ['days' => '20 January 2027', 'change' => 'Mass moves from 19:00 to 18:00', 'reason' => null],
    ]);
});

test('it lists the next public holidays', function () {
    foreach (['2026-10-09', '2026-12-25', '2027-01-01', '2027-01-26', '2027-03-08'] as $date) {
        PublicHoliday::factory()->for($this->church->team)->create(['date' => $date, 'name' => $date]);
    }

    churchPage()->assertJsonPath('public_holidays.*.name', ['2026-12-25', '2027-01-01', '2027-01-26']);
});

test('it needs the same few queries for any number of schedules', function () {
    Schedule::factory(20)->at($this->church)->create();
    ScheduleOverride::factory(5)->for($this->church->team)->forChurch($this->church)->create();

    \DB::enableQueryLog();
    churchPage();

    expect(\DB::getQueryLog())->toHaveCount(count(array_unique(array_column(\DB::getQueryLog(), 'query'))))
        ->and(count(\DB::getQueryLog()))->toBeLessThanOrEqual(10);
});
