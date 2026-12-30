<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\SpecialDay;

beforeEach(function () {
    $this->travelTo('2026-12-20');
    $this->actingAsMember('schedules.read', 'schedules.write');
    Holiday::factory()->christmas()->create();
    $this->diocese = Diocese::factory()->create();
    $this->church = Church::factory()->for(Parish::factory()->for($this->diocese), 'parishable')->create();
});

function specialDayInput(array $input = []): array
{
    return [
        'scope_type' => 'church',
        'scope_id' => test()->church->id,
        'kind' => 'periods',
        'periods' => [['start' => '2027-01-04', 'end' => '2027-01-15']],
        'activity_type' => 'mass',
        'replaces_usual' => false,
        'cancelled_times' => ['07:00'],
        ...$input,
    ];
}

function addedTime(array $time = []): array
{
    return ['activity_type_description' => 'mass', 'start_time' => '10:00', 'end_time' => null, 'language' => 'English', 'note' => null, ...$time];
}

test('it lists the ones of a church and its diocese, by when they are next', function () {
    SpecialDay::factory()->at($this->church)->onDates('2026-12-01')->create(['reason' => 'Passed']);
    SpecialDay::factory()->at($this->church)->onDates('2027-06-01')->create(['reason' => 'June']);
    SpecialDay::factory()->at($this->church)->onFeasts('christmas')->create(['reason' => 'Christmas']);
    SpecialDay::factory()->at($this->diocese)->onDates('2027-01-04')->create(['reason' => 'From the diocese']);
    SpecialDay::factory()->at(Church::factory()->create())->create(['reason' => 'Of another church']);

    $this->getJson(route('special-days.index', ['church_id' => $this->church->id]))
        ->assertJsonPath('data.*.reason', ['Christmas', 'From the diocese', 'June', 'Passed'])
        ->assertJsonPath('data.*.has_passed', [false, false, false, true]);
    $this->getJson(route('special-days.index', ['diocese_id' => $this->diocese->id]))
        ->assertJsonPath('data.*.reason', ['From the diocese']);
});

test('it adds one for every kind of day', function (array $input, string $days, string $usualTimes) {
    $this->postJson(route('special-days.store'), specialDayInput($input))
        ->assertCreated()
        ->assertJson(['data' => ['days_label' => $days, 'usual_times_label' => $usualTimes, 'is_active' => true]]);
})->with([
    'public holidays' => [['kind' => 'public-holidays', 'days_of_week' => []], 'Public holidays', 'No Mass at 07:00'],
    'feasts' => [
        ['kind' => 'feasts', 'holiday_slugs' => ['christmas'], 'replaces_usual' => true, 'added_times' => [addedTime()]],
        'Christmas', 'Instead of the usual Mass times',
    ],
    'several periods' => [
        ['periods' => [['start' => '2027-06-01', 'end' => '2027-06-01'], ['start' => '2027-01-04', 'end' => '2027-01-15']], 'days_of_week' => ['Monday']],
        '4 January 2027 to 15 January 2027 and Tuesday 1 June 2027 (Monday)', 'No Mass at 07:00',
    ],
]);

test('it only keeps what the choices use', function () {
    $specialDay = SpecialDay::factory()->at($this->church)->create();

    // The form sends every field.
    $this->putJson(route('special-days.update', $specialDay), specialDayInput([
        'kind' => 'public-holidays', 'periods' => [['start' => null, 'end' => null]], 'holiday_slugs' => ['christmas'],
        'replaces_usual' => true, 'cancelled_times' => ['07:00'], 'moved_times' => [['from' => '09:00', 'to' => '10:00']],
    ]))->assertOk()->assertJson(['data' => ['periods' => null, 'holiday_slugs' => null, 'cancelled_times' => null, 'moved_times' => null]]);
});

test('it refuses what makes no sense', function (array $input, array $errors) {
    $this->postJson(route('special-days.store'), specialDayInput($input))->assertOnlyJsonValidationErrors($errors);
})->with([
    'no kind' => [['kind' => null], ['kind']],
    'no feasts' => [['kind' => 'feasts', 'holiday_slugs' => []], ['holiday_slugs']],
    'an unknown feast' => [['kind' => 'feasts', 'holiday_slugs' => ['nothing']], ['holiday_slugs.0']],
    'no periods' => [['periods' => []], ['periods']],
    'a period without an end' => [['periods' => [['start' => '2027-01-04', 'end' => null]]], ['periods.0.end']],
    'an end before the start' => [['periods' => [['start' => '2027-01-04', 'end' => '2027-01-01']]], ['periods.0.end']],
    'an unknown day' => [['days_of_week' => ['Funday']], ['days_of_week.0']],
    'nothing that is different' => [['cancelled_times' => []], ['replaces_usual']],
    'an incomplete move' => [['moved_times' => [['from' => '07:00']]], ['moved_times.0.to']],
    'an incomplete time' => [['added_times' => [addedTime(['start_time' => null])]], ['added_times.0.start_time']],
    'an end time before the start' => [['added_times' => [addedTime(['end_time' => '09:00'])]], ['added_times.0.end_time']],
    'another activity' => [['added_times' => [addedTime(['activity_type_description' => 'confession'])]], ['added_times.0.activity_type_description']],
    'another scope' => [['scope_type' => 'parish'], ['scope_type']],
]);

test('a diocese can only cancel times', function () {
    $input = ['scope_type' => 'diocese', 'scope_id' => $this->diocese->id];

    $this->postJson(route('special-days.store'), specialDayInput([...$input, 'added_times' => [], 'moved_times' => []]))->assertCreated();
    $this->postJson(route('special-days.store'), specialDayInput([...$input, 'added_times' => [addedTime()], 'moved_times' => [['from' => '07:00', 'to' => '08:00']]]))
        ->assertOnlyJsonValidationErrors(['added_times', 'moved_times']);
});
