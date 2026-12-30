<?php

use App\Models\Church;
use App\Models\Schedule;
use App\Enums\DayPattern;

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
    $schedule->on(DayPattern::Saturday)->create(['effective_until' => '2026-12-19']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '09:00']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '07:00']);
    $schedule->on(DayPattern::Weekdays)->create();
    Schedule::factory()->at(Church::factory()->create())->create();

    $response = $this->getJson(route('churches.schedules.index', $this->church))->assertOk();

    expect($response->collect('data')->map(fn (array $item) => [$item['days_label'], $item['start_time'], $item['has_passed']])->all())->toBe([
        ['Weekdays', '07:00', false],
        ['Saturday', '07:00', true],
        ['Sunday', '07:00', false],
        ['Sunday', '09:00', false],
    ]);
});

test('it keeps the times of a day together', function () {
    $schedule = Schedule::factory()->at($this->church);

    foreach (['07:00', '17:00'] as $time) {
        $schedule->onDays(['Friday'])->create(['start_time' => $time]);
        $schedule->onDays(['Tuesday', 'Thursday'])->create(['start_time' => $time]);
        $schedule->onDays(['Tuesday'])->create(['start_time' => $time]);
    }

    $labels = $this->getJson(route('churches.schedules.index', $this->church))->assertOk()->json('data.*.days_label');

    expect($labels)->toBe([
        'Tuesday', 'Tuesday', 'Tuesday and Thursday', 'Tuesday and Thursday', 'Friday', 'Friday',
    ]);
});

test('it adds a schedule for every kind of day', function (array $input, string $label) {
    $this->postJson(route('churches.schedules.store', $this->church), scheduleInput($input))
        ->assertCreated()
        ->assertJsonPath('data.days_label', $label);

    expect(Schedule::sole()->church_id)->toBe($this->church->id);
})->with([
    'weekdays' => [[], 'Weekdays'],
    'some days' => [['day_pattern' => 'specific', 'days_of_week' => ['Friday', 'Monday']], 'Monday and Friday'],
    'some days that are all weekdays' => [['day_pattern' => 'specific', 'days_of_week' => DayPattern::WORKING_DAYS], 'Weekdays'],
    'once a month' => [['day_pattern' => 'monthly-nth', 'days_of_week' => ['Friday'], 'week_of_month' => 1], 'First Friday of the month'],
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
    'an end before the first day' => [['effective_from' => '2026-12-02', 'effective_until' => '2026-12-01'], 'effective_until'],
]);

test('changing the day pattern clears what the old one used', function () {
    $schedule = Schedule::factory()->at($this->church)->create(['day_pattern' => 'monthly-nth', 'days_of_week' => ['Friday'], 'week_of_month' => 1]);

    $this->putJson(route('schedules.update', $schedule), scheduleInput(['day_pattern' => 'daily', 'days_of_week' => ['Friday'], 'week_of_month' => 1]))
        ->assertOk()
        ->assertJson(['data' => ['days_of_week' => null, 'week_of_month' => null]]);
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
