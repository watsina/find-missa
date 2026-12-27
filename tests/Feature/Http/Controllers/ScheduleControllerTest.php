<?php

use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Enums\DayPattern;
use Carbon\CarbonImmutable;
use App\Calendar\DaySchedule;
use App\Models\PublicHoliday;

beforeEach(function () {
    $this->travelTo('2026-12-20');
    $this->actingAsMember('schedules.read', 'schedules.write');
    $this->church = Church::factory()->for(auth()->user()->currentTeam)->create();
});

function scheduleInput(array $input = []): array
{
    return ['activity_type_description' => 'mass', 'start_time' => '07:00', 'day_pattern' => 'weekdays', ...$input];
}

test('it lists the schedules of one church in the order of its timetable', function () {
    $schedule = Schedule::factory()->at($this->church);
    $schedule->onDate('2026-12-19')->create();
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '09:00']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '07:00']);
    $schedule->on(DayPattern::Weekdays)->create();
    Schedule::factory()->at(Church::factory()->create())->create();

    $response = $this->getJson(route('churches.schedules.index', $this->church))->assertOk();

    expect($response->collect('data')->map(fn (array $item) => [$item['days_label'], $item['start_time'], $item['has_passed']])->all())->toBe([
        ['Weekdays', '07:00', false],
        ['Sunday', '07:00', false],
        ['Sunday', '09:00', false],
        ['Saturday 19 December 2026', '07:00', true],
    ]);
});

test('it keeps the times of a day together, and lists feasts by date', function () {
    Holiday::factory()->christmas()->create();
    Holiday::factory()->easter()->create();
    Holiday::factory()->goodFriday()->create();
    $schedule = Schedule::factory()->at($this->church);

    foreach (['christmas', 'easter-sunday', 'good-friday'] as $feast) {
        $schedule->onFeast($feast)->create(['start_time' => '07:00']);
        $schedule->onFeast($feast)->create(['start_time' => '09:00']);
    }

    foreach (['07:00', '17:00'] as $time) {
        $schedule->onDays(['Friday'])->create(['start_time' => $time]);
        $schedule->onDays(['Tuesday', 'Thursday'])->create(['start_time' => $time]);
        $schedule->onDays(['Tuesday'])->create(['start_time' => $time]);
    }

    $labels = $this->getJson(route('churches.schedules.index', $this->church))->assertOk()->json('data.*.days_label');

    expect($labels)->toBe([
        'Tuesday', 'Tuesday', 'Tuesday and Thursday', 'Tuesday and Thursday', 'Friday', 'Friday',
        'Good Friday', 'Good Friday', 'Easter Sunday', 'Easter Sunday', 'Christmas', 'Christmas',
    ]);
});

test('times for public holidays without chosen days replace the usual ones from Monday to Friday', function () {
    $team = auth()->user()->currentTeam;
    PublicHoliday::factory()->for($team)->create(['date' => '2027-01-26']);
    Schedule::factory()->at($this->church)->on(DayPattern::Weekdays)->create(['start_time' => '13:00']);

    // The form sends an empty list when no days are chosen.
    $this->postJson(route('churches.schedules.store', $this->church), scheduleInput(['day_pattern' => 'public-holiday', 'days_of_week' => []]))
        ->assertCreated();

    $times = fn (string $date) => array_column(DaySchedule::get($team, CarbonImmutable::parse($date))['activities'], 'start_time');

    expect($times('2027-01-26'))->toBe(['07:00'])
        ->and($times('2027-01-27'))->toBe(['13:00']);
});

test('it adds a schedule for every kind of day', function (array $input, string $label) {
    Holiday::factory()->christmas()->create();

    $this->postJson(route('churches.schedules.store', $this->church), scheduleInput($input))
        ->assertCreated()
        ->assertJsonPath('data.days_label', $label);

    expect(Schedule::sole()->church_id)->toBe($this->church->id);
})->with([
    'weekdays' => [[], 'Weekdays'],
    'some days' => [['day_pattern' => 'specific', 'days_of_week' => ['Friday', 'Monday']], 'Monday and Friday'],
    'some days that are all weekdays' => [['day_pattern' => 'specific', 'days_of_week' => DayPattern::WORKING_DAYS], 'Weekdays'],
    'once a month' => [['day_pattern' => 'monthly-nth', 'days_of_week' => ['Friday'], 'week_of_month' => 1], 'First Friday of the month'],
    'public holidays' => [['day_pattern' => 'public-holiday'], 'Public holidays'],
    'a feast' => [['day_pattern' => 'feast', 'holiday_slug' => 'christmas'], 'Christmas'],
    'a feast in one year' => [['day_pattern' => 'feast', 'holiday_slug' => 'christmas', 'year' => 2026], 'Christmas 2026'],
    'one date' => [['day_pattern' => 'date', 'date' => '2026-12-31'], 'Thursday 31 December 2026'],
    'a season' => [['season' => 'lent'], 'Weekdays in Lent'],
]);

test('the description decides the type', function (string $description, string $type) {
    $this->postJson(route('churches.schedules.store', $this->church), scheduleInput(['activity_type_description' => $description, 'end_time' => '09:00']))
        ->assertJsonPath('data.type', $type);
})->with([
    ['traditional-latin-mass', 'mass'],
    ['confession', 'confession'],
    ['adoration-chapel', 'adoration'],
]);

test('it needs what the day pattern uses', function (array $input, string $error) {
    $this->postJson(route('churches.schedules.store', $this->church), scheduleInput($input))->assertOnlyJsonValidationErrors($error);
})->with([
    'no start' => [['start_time' => null], 'start_time'],
    'an end before the start' => [['end_time' => '06:00'], 'end_time'],
    'a chapel without closing time' => [['activity_type_description' => 'adoration-chapel'], 'end_time'],
    'an unknown description' => [['activity_type_description' => 'vespers'], 'activity_type_description'],
    'an unknown pattern' => [['day_pattern' => 'biweekly'], 'day_pattern'],
    'no days' => [['day_pattern' => 'specific', 'days_of_week' => []], 'days_of_week'],
    'an unknown day' => [['day_pattern' => 'specific', 'days_of_week' => ['Funday']], 'days_of_week.0'],
    'no week' => [['day_pattern' => 'monthly-nth', 'days_of_week' => ['Friday']], 'week_of_month'],
    'no date' => [['day_pattern' => 'date'], 'date'],
    'no holiday' => [['day_pattern' => 'feast'], 'holiday_slug'],
    'an unknown holiday' => [['day_pattern' => 'feast', 'holiday_slug' => 'nothing'], 'holiday_slug'],
    'an end before the first day' => [['effective_from' => '2026-12-02', 'effective_until' => '2026-12-01'], 'effective_until'],
]);

test('changing the day pattern clears what the old one used', function () {
    Holiday::factory()->christmas()->create();
    $schedule = Schedule::factory()->at($this->church)->onFeast('christmas', 2026)->create(['effective_until' => '2026-12-31']);

    $this->putJson(route('schedules.update', $schedule), scheduleInput(['day_pattern' => 'date', 'date' => '2026-12-31', 'effective_until' => '2026-12-31']))
        ->assertOk()
        ->assertJson(['data' => ['holiday_slug' => null, 'year' => null, 'effective_until' => null, 'date' => '2026-12-31']]);
});

test("another country's church is out of reach", function () {
    $church = Church::factory()->create();
    $this->actingAsMember('schedules.read', 'schedules.write');

    $this->getJson(route('churches.schedules.index', $church))->assertNotFound();
    $this->postJson(route('churches.schedules.store', $church), scheduleInput())->assertNotFound();
});

test('it follows the permissions', function () {
    $this->actingAsMember('schedules.read');
    $church = Church::factory()->for(auth()->user()->currentTeam)->create();
    $this->getJson(route('churches.schedules.index', $church))->assertOk();
    $this->postJson(route('churches.schedules.store', $church), scheduleInput())->assertForbidden();

    $this->actingAsMember('churches.write');
    $church = Church::factory()->for(auth()->user()->currentTeam)->create();
    $this->getJson(route('churches.schedules.index', $church))->assertForbidden();
});
