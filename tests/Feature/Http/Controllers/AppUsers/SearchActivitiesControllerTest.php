<?php

use App\Models\Team;
use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Enums\ActivityType;
use App\Models\PublicHoliday;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-12-20 08:00');
    $this->withHeader('Sec-Fetch-Site', 'same-origin');
    $this->team = Team::factory()->create(['country' => 'Uganda']);
    $this->church = Church::factory()->for($this->team)->create(['name' => 'Christ the King', 'city' => 'Town Centre', 'district' => 'Kampala']);
});

function search(array $query = []): TestResponse
{
    return test()->getJson(route('search', ['type' => 'mass', 'date' => '2026-12-27', ...$query]));
}

test('it returns only what the page shows', function () {
    Schedule::factory()->at($this->church)->create(['end_time' => '08:00', 'note' => 'In the hall']);

    search()->assertOk()->assertExactJsonStructure([
        'data' => [['church' => ['name', 'code_name', 'city', 'district'], 'type', 'description', 'start_time', 'end_time', 'language', 'note', 'occasion']],
        'churches',
        'day' => ['date', 'country', 'holidays', 'public_holiday'],
        'links', 'meta',
    ])->assertJsonPath('data.0.church.name', 'Christ the King')
        // Nobody needs to know when a Mass ends.
        ->assertJsonPath('data.0.end_time', null);
});

test('it finds one type of activity', function () {
    Schedule::factory()->at($this->church)->create();
    Schedule::factory()->at($this->church)->create(['type' => ActivityType::Confession, 'end_time' => '07:30']);

    search(['type' => 'confession'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.end_time', '07:30');
});

test('it leaves out what you would miss', function (string $time, int $masses, int $confessions) {
    Schedule::factory()->at($this->church)->create(['start_time' => '07:00']);
    Schedule::factory()->at($this->church)->create(['type' => ActivityType::Confession, 'start_time' => '07:00', 'end_time' => '09:00']);

    search(['start_time' => $time])->assertJsonCount($masses, 'data');
    search(['start_time' => $time, 'type' => 'confession'])->assertJsonCount($confessions, 'data');
})->with([
    'when it starts' => ['07:00', 1, 1],
    'after it started' => ['08:00', 0, 1],
    'when it ends' => ['09:00', 0, 0],
]);

test('it finds churches by name and by place', function (array $query, int $results) {
    Schedule::factory()->at($this->church)->create();

    search($query)->assertJsonCount($results, 'data');
})->with([
    'part of the name' => [['church_name' => ' the king '], 1],
    'another name' => [['church_name' => 'St. Peter'], 0],
    'district' => [['district' => 'kampala'], 1],
    'town' => [['district' => 'centre'], 1],
    'another district' => [['district' => 'Gulu'], 0],
    'a wildcard is just text' => [['district' => '%'], 0],
]);

test('it says how many times there are and at how many churches, and returns them in pages', function () {
    Schedule::factory()->at(Church::factory()->for($this->team)->create())->create(['start_time' => '07:31']);
    foreach (range(1, 30) as $minute) {
        Schedule::factory()->at($this->church)->create(['start_time' => sprintf('07:%02d', $minute)]);
    }

    search()->assertJsonCount(30, 'data')->assertJsonPath('meta.total', 31)->assertJsonPath('churches', 2)->assertJsonPath('meta.last_page', 2);
    search(['page' => 2])->assertJsonCount(1, 'data')->assertJsonPath('data.0.start_time', '07:31');
});

test('it describes the day', function () {
    Holiday::factory()->christmas()->create();
    PublicHoliday::factory()->for($this->team)->create(['date' => '2026-12-25', 'name' => 'Christmas Day']);

    search(['date' => '2026-12-25'])
        ->assertJsonPath('day.country', 'Uganda')
        ->assertJsonPath('day.public_holiday', 'Christmas Day')
        ->assertJsonPath('day.holidays.0.name', 'Christmas');
});

test('it shows one country, and everyone sees the same', function () {
    $kenya = Team::factory()->create(['country' => 'Kenya']);
    Schedule::factory()->at($this->church)->create();
    Schedule::factory()->at(Church::factory()->for($kenya)->create(['name' => 'In Kenya']))->create();

    search()->assertJsonCount(1, 'data')->assertJsonPath('data.0.church.name', 'Christ the King');
    search(['country' => 'Kenya'])->assertJsonCount(1, 'data')->assertJsonPath('data.0.church.name', 'In Kenya');
    search(['country' => 'Atlantis'])->assertJsonValidationErrorFor('country');

    $this->actingAsMember('schedules.read');
    search()->assertJsonCount(1, 'data')->assertJsonPath('data.0.church.name', 'Christ the King');
});

test('it accepts dates from yesterday to a year ahead', function (string $date, int $status) {
    search(['date' => $date])->assertStatus($status);
})->with([
    ['2026-12-18', 422],
    ['2026-12-19', 200],
    ['2027-12-20', 200],
    ['2027-12-21', 422],
    ['tomorrow', 422],
]);

test('a cached day needs no schedule queries', function () {
    Schedule::factory()->at($this->church)->on(DayPattern::Daily)->create();
    search();

    \DB::enableQueryLog();
    search(['church_name' => 'king', 'start_time' => '06:00'])->assertJsonCount(1, 'data');

    expect(collect(\DB::getQueryLog())->pluck('query')->filter(fn (string $query) => ! str_contains($query, '"teams"')))->toBeEmpty();
});
