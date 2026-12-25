<?php

use App\Models\Team;
use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\ScheduleOverride;
use Illuminate\Support\Facades\Context;

beforeEach(function () {
    $this->actingAsMember('holidays.read', 'holidays.write');
    $this->team = auth()->user()->currentTeam;
});

function holidayInput(array $input = []): array
{
    return ['name' => 'Saint Kizito', 'type' => 'fixed', 'fixed_month' => 6, 'fixed_day' => 3, ...$input];
}

test('it lists what the country celebrates, with the date in a year', function () {
    Holiday::factory()->easter()->create();
    Holiday::factory()->christmas()->create();
    Holiday::factory()->christmas()->for($this->team)->create(['name' => 'Our Christmas']);
    Holiday::factory()->for($this->team)->fixed(6, 3)->create(['name' => 'Uganda Martyrs']);
    Holiday::factory()->for(Team::factory())->create();

    $this->getJson(route('holidays.index', ['year' => 2027]))
        ->assertJsonCount(3, 'data')
        ->assertJson(['data' => [
            ['name' => 'Easter Sunday', 'date' => '2027-03-28', 'is_shared' => true, 'is_customised' => false],
            ['name' => 'Our Christmas', 'date' => '2027-12-25', 'is_shared' => false, 'is_customised' => true],
            ['name' => 'Uganda Martyrs', 'date' => '2027-06-03', 'is_shared' => false, 'is_customised' => false],
        ]]);
});

test('it adds a holiday for the country', function () {
    $this->postJson(route('holidays.store'), holidayInput(['is_holy_day_of_obligation' => true]))
        ->assertCreated()
        ->assertJson(['data' => ['slug' => 'saint-kizito', 'is_shared' => false, 'is_observed' => true, 'is_holy_day_of_obligation' => true]]);

    expect(Holiday::sole()->team_id)->toBe($this->team->id);
});

test('super admins can add shared holidays', function () {
    $this->actingAsSuperAdminWithTeam();

    $this->postJson(route('holidays.store'), holidayInput(['is_shared' => true]))->assertJsonPath('data.is_shared', true);

    expect(Holiday::sole()->team_id)->toBeNull();
});

test('it finds the date in every way there is', function (array $input, string $date) {
    $this->postJson(route('holidays.store'), holidayInput($input))->assertCreated();

    expect(Holiday::sole()->dateIn(2027)->toDateString())->toBe($date);
})->with([
    'fixed' => [[], '2027-06-03'],
    'days before Easter' => [['type' => 'easter_relative', 'easter_offset_days' => -2], '2027-03-26'],
    'the third Sunday' => [['type' => 'computed', 'computation_rule' => ['month' => 9, 'day' => 'sunday', 'nth' => 3]], '2027-09-19'],
    'the last Sunday' => [['type' => 'computed', 'computation_rule' => ['month' => 10, 'day' => 'sunday', 'last' => true]], '2027-10-31'],
    'the Sunday on or after a date' => [['type' => 'computed', 'computation_rule' => ['month' => 1, 'day' => 'sunday', 'on_or_after' => 2]], '2027-01-03'],
    'Holy Family' => [['type' => 'computed', 'computation_rule' => ['special' => 'sunday_in_octave_of_christmas']], '2027-12-26'],
]);

test('it needs everything that its date depends on', function (array $input, string $error) {
    $this->postJson(route('holidays.store'), holidayInput($input))->assertOnlyJsonValidationErrors($error);
})->with([
    'no name' => [['name' => ''], 'name'],
    'an unknown type' => [['type' => 'lunar'], 'type'],
    'no month' => [['fixed_month' => null], 'fixed_month'],
    'a day that does not exist' => [['fixed_month' => 2, 'fixed_day' => 30], 'fixed_day'],
    'no days from Easter' => [['type' => 'easter_relative'], 'easter_offset_days'],
    'no rule' => [['type' => 'computed'], 'computation_rule'],
    'a rule without a day' => [['type' => 'computed', 'computation_rule' => ['month' => 1]], 'computation_rule.day'],
    'an unknown color' => [['liturgical_color' => 'gold'], 'liturgical_color'],
]);

test('29 February is a date', function () {
    $this->postJson(route('holidays.store'), holidayInput(['fixed_month' => 2, 'fixed_day' => 29]))
        ->assertCreated();
});

test('a name that is taken is refused', function () {
    Holiday::factory()->create(['slug' => 'saint-kizito']);
    $this->postJson(route('holidays.store'), holidayInput())->assertJsonValidationErrorFor('name');

    Holiday::query()->update(['team_id' => $this->team->id]);
    $this->postJson(route('holidays.store'), holidayInput())->assertJsonValidationErrorFor('name');

    Holiday::query()->update(['team_id' => Team::factory()->create()->id]);
    $this->postJson(route('holidays.store'), holidayInput())->assertCreated();
});

test('a country can have its own version of a shared holiday, and go back', function () {
    $epiphany = Holiday::factory()->fixed(1, 6)->create(['name' => 'Epiphany', 'slug' => 'epiphany']);
    $rule = ['month' => 1, 'day' => 'sunday', 'on_or_after' => 2];

    // The second time replaces the first.
    foreach (['Three Kings', 'Epiphany'] as $name) {
        $this->postJson(route('holidays.customise', $epiphany), ['name' => $name, 'type' => 'computed', 'computation_rule' => $rule])
            ->assertSuccessful()
            ->assertJson(['data' => ['name' => $name, 'slug' => 'epiphany', 'is_customised' => true]]);
    }

    $this->getJson(route('holidays.index', ['year' => 2027]))->assertJsonCount(1, 'data')->assertJsonPath('data.0.date', '2027-01-03');
    expect($epiphany->fresh()->fixed_day)->toBe(6);

    $this->deleteJson(route('holidays.destroy', Holiday::firstWhere('team_id', $this->team->id)))->assertNoContent();
    $this->getJson(route('holidays.index', ['year' => 2027]))->assertJsonPath('data.0.date', '2027-01-06');
});

test('only shared holidays can be customised', function () {
    $theirs = Holiday::factory()->for(Team::factory())->create();

    $this->postJson(route('holidays.customise', $theirs), holidayInput())->assertNotFound();
});

test('renaming a holiday keeps the slug that schedules use', function () {
    $holiday = Holiday::factory()->for($this->team)->create(['slug' => 'martyrs']);

    $this->putJson(route('holidays.update', $holiday), holidayInput(['name' => 'Martyrs Day', 'is_observed' => false]))
        ->assertJson(['data' => ['name' => 'Martyrs Day', 'slug' => 'martyrs', 'is_observed' => false]]);
});

test('changing the type clears the fields of the old type', function () {
    $holiday = Holiday::factory()->for($this->team)->fixed(6, 3)->create();

    $this->putJson(route('holidays.update', $holiday), holidayInput(['type' => 'easter_relative', 'easter_offset_days' => 10]))
        ->assertJson(['data' => ['fixed_month' => null, 'fixed_day' => null, 'easter_offset_days' => 10]]);
});

test('a holiday that schedules use is not deleted', function (\Closure $use) {
    $holiday = Holiday::factory()->for($this->team)->create(['name' => 'Martyrs', 'slug' => 'martyrs']);
    $use(Church::factory()->for($this->team)->create());

    $this->deleteJson(route('holidays.destroy', $holiday))->assertJsonValidationErrorFor('holiday');
    $this->assertModelExists($holiday);
})->with([
    'a schedule' => [fn (Church $church) => Schedule::factory()->at($church)->onFeast('martyrs')->create()],
    'an override' => [fn (Church $church) => ScheduleOverride::factory()->forChurch($church)->for($church->team)->create(['holiday_slugs' => ['christmas', 'martyrs']])],
]);

test("another country's schedules don't matter, unless the holiday is shared", function () {
    Context::scope(function () {
        Team::factory()->create()->makeCurrent();
        Schedule::factory()->at(Church::factory()->create())->onFeast('martyrs')->create();
    });
    $ours = Holiday::factory()->for($this->team)->create(['slug' => 'martyrs']);

    $this->deleteJson(route('holidays.destroy', $ours))->assertNoContent();

    $shared = Holiday::factory()->create(['slug' => 'martyrs']);
    $this->actingAsSuperAdminWithTeam();
    $this->deleteJson(route('holidays.destroy', $shared))->assertJsonValidationErrorFor('holiday');
});
