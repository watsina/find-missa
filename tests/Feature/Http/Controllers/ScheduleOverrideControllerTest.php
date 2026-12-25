<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\ScheduleOverride;

beforeEach(function () {
    $this->actingAsMember('schedules.read', 'schedules.write');
    $this->diocese = Diocese::factory()->create();
    $this->church = Church::factory()->for(Parish::factory()->for($this->diocese), 'parishable')->create();
});

function overrideInput(array $input = []): array
{
    return [
        'scope_type' => 'church',
        'scope_id' => test()->church->id,
        'action' => 'exclude',
        'start_date' => '2027-01-04',
        'end_date' => '2027-01-15',
        ...$input,
    ];
}

test('it lists the overrides of a church with the ones of its diocese', function () {
    $override = ScheduleOverride::factory();
    $override->forChurch($this->church)->create(['name' => 'Ours']);
    $override->forDiocese($this->diocese->id)->create(['name' => 'From the diocese']);
    $override->forChurch(Church::factory()->create())->create(['name' => 'Theirs']);

    $this->getJson(route('schedule-overrides.index', ['church_id' => $this->church->id]))->assertJsonPath('data.*.name', ['From the diocese', 'Ours']);
    $this->getJson(route('schedule-overrides.index', ['diocese_id' => $this->diocese->id]))->assertJsonPath('data.*.name', ['From the diocese']);
});

test('it cancels times between two dates', function () {
    $this->postJson(route('schedule-overrides.store'), overrideInput([
        'activity_type' => 'mass', 'target_times' => ['07:00', '09:00'], 'days_of_week' => ['Monday'], 'reason' => 'Retreat',
    ]))->assertCreated()->assertJson(['data' => [
        'days_label' => '4 January 2027 to 15 January 2027 (Monday)',
        'change_label' => 'No Mass at 07:00 and 09:00',
        'is_active' => true,
    ]]);
});

test('it moves times on feasts', function () {
    Holiday::factory()->christmas()->create();

    $this->postJson(route('schedule-overrides.store'), overrideInput([
        'start_date' => null,
        'end_date' => null,
        'holiday_slugs' => ['christmas'],
        'action' => 'modify',
        'replacement_times' => [['original' => '07:00', 'replacement' => '08:00']],
    ]))->assertCreated()->assertJson(['data' => [
        'days_label' => 'Christmas',
        'change_label' => 'Regular activities move from 07:00 to 08:00',
    ]]);
});

test('it refuses what makes no sense', function (array $input, array $errors) {
    Holiday::factory()->christmas()->create();

    $this->postJson(route('schedule-overrides.store'), overrideInput($input))->assertOnlyJsonValidationErrors($errors);
})->with([
    'no days at all' => [['start_date' => null, 'end_date' => null], ['start_date', 'end_date']],
    'dates and feasts' => [['holiday_slugs' => ['christmas']], ['holiday_slugs']],
    'an unknown feast' => [['start_date' => null, 'end_date' => null, 'holiday_slugs' => ['nothing']], ['holiday_slugs.0']],
    'an end before the start' => [['end_date' => '2027-01-01'], ['end_date']],
    'nothing to move' => [['action' => 'modify'], ['replacement_times']],
    'an incomplete move' => [['action' => 'modify', 'replacement_times' => [['original' => '07:00']]], ['replacement_times.0.replacement']],
    'an unknown day' => [['days_of_week' => ['Funday']], ['days_of_week.0']],
    'another scope' => [['scope_type' => 'parish'], ['scope_type']],
]);

test('it can be turned off', function () {
    $override = ScheduleOverride::factory()->forChurch($this->church)->create();

    $this->putJson(route('schedule-overrides.update', $override), overrideInput(['is_active' => false]))
        ->assertJsonPath('data.is_active', false);
});
