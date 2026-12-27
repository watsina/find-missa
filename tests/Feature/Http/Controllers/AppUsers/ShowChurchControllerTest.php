<?php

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
use App\Models\PublicHoliday;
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
    ]);
});

test('each type has its own timetable', function () {
    Schedule::factory()->at($this->church)->create(['type' => ActivityType::Confession, 'end_time' => '07:45', 'note' => 'Behind the altar']);

    churchPage()
        ->assertJsonPath('timetable.*.type', ['mass', 'confession', 'adoration'])
        ->assertJsonPath('timetable.0.days', [])
        ->assertJsonPath('timetable.1.days.0.schedules.0', [
            'type' => 'confession', 'description' => 'Confession', 'start_time' => '07:00', 'end_time' => '07:45', 'language' => 'English', 'note' => 'Behind the altar', 'period' => null,
        ]);
});

test('it leaves out times that have passed and explains future ones', function () {
    $schedule = Schedule::factory()->at($this->church);

    $schedule->create(['start_time' => '01:00', 'effective_until' => '2026-12-19']);
    SpecialDay::factory()->at($this->church)->onDates('2026-12-19')->create();
    $schedule->create(['start_time' => '07:00', 'effective_from' => '2026-12-01', 'effective_until' => '2026-12-20']);
    $schedule->create(['start_time' => '08:00', 'effective_from' => '2027-01-03']);

    $page = churchPage();

    expect(timesByLabel($page->json('timetable.0.days')))->toBe(['Sunday' => ['07:00', '08:00']])
        ->and($page->json('timetable.0.days.0.schedules.*.period'))->toBe(['until 20 December 2026', 'from 3 January 2027'])
        ->and($page->json('coming_up'))->toBe([])
        ->and($page->json('special_days'))->toBe([]);
});

test('special days are in the order of their next date, with the ones in the next two weeks apart', function () {
    Holiday::factory()->christmas()->create();
    Holiday::factory()->easter()->create();
    Holiday::factory()->fixed(6, 3)->create(['name' => 'Martyrs Day', 'slug' => 'martyrs-day']);
    PublicHoliday::factory()->for($this->church->team)->create(['date' => '2027-01-26']);
    $specialDay = SpecialDay::factory()->at($this->church);

    $specialDay->onFeasts('martyrs-day', 'easter-sunday', 'christmas')->create();
    $specialDay->onPublicHolidays()->create();
    $specialDay->onDates('2027-05-01')->create();
    $specialDay->onDates('2026-12-01', '2027-02-01')->create();
    $specialDay->onDates('2027-07-01')->create(['is_active' => false]);

    $days = fn (string $list) => churchPage()->collect($list)->pluck('date', 'label')->all();

    expect($days('coming_up'))->toBe([
        '1 December 2026 to 1 February 2027' => null,
        'Christmas' => 'Friday 25 December 2026',
    ])->and($days('special_days'))->toBe([
        'Public holidays' => 'Next: Tuesday 26 January 2027',
        'Easter Sunday' => 'Sunday 28 March 2027',
        'Saturday 1 May 2027' => null,
        'Martyrs Day' => 'Thursday 3 June 2027',
    ]);

    $this->travelTo('2026-12-26');
    expect($days('special_days'))->toHaveKey('Christmas', 'Saturday 25 December 2027');
});

test('it explains what is different on a special day', function () {
    $specialDay = SpecialDay::factory()->at($this->church)->onDates('2026-12-24');

    $specialDay->replacedBy('20:00', '18:00')->create();
    $specialDay->create(['activity_type' => 'confession', 'reason' => 'Retreat']);
    $specialDay->cancelling('07:00', '09:00')->create(['activity_type' => 'mass']);
    $specialDay->moving('19:00', '18:00')->create(['activity_type' => 'mass']);
    $specialDay->adding('12:00')->create();
    $specialDay->create();

    $changes = churchPage()->assertJsonCount(1, 'coming_up')->collect('coming_up.0.changes');

    expect($changes->map(fn (array $change) => [$change['usual_times'], $change['reason'], array_column($change['schedules'], 'start_time')])->all())->toBe([
        ['Instead of the usual Mass times', null, ['18:00', '20:00']],
        ['No Confession', 'Retreat', []],
        ['No Mass at 07:00 and 09:00', null, []],
        ['Mass at 19:00 moves to 18:00', null, []],
        ['Next to the usual times', null, ['12:00']],
        ['Nothing takes place', null, []],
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
    SpecialDay::factory(5)->at($this->church)->create();

    \DB::enableQueryLog();
    churchPage();

    expect(\DB::getQueryLog())->toHaveCount(count(array_unique(array_column(\DB::getQueryLog(), 'query'))))
        ->and(count(\DB::getQueryLog()))->toBeLessThanOrEqual(10);
});
