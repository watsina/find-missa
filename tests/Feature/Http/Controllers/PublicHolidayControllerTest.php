<?php

use App\Models\PublicHoliday;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

beforeEach(function () {
    $this->travelTo('2026-12-20');
    $this->actingAsMember('holidays.read', 'holidays.write');
    auth()->user()->currentTeam->update(['country' => 'Uganda']);
    $this->publicHoliday = PublicHoliday::factory()->for(auth()->user()->currentTeam);
});

function fakeFeed(): void
{
    Http::fake(['calendar.google.com/calendar/ical/en.ug%23holiday*' => Http::response(file_get_contents(base_path('tests/Fixtures/public-holidays-uganda.ics')))]);
}

/**
 * @return array<string, mixed> The holiday as the review shows it.
 */
function reviewed(string $name): array
{
    return test()->getJson(route('public-holidays.review', 2027))->assertOk()->collect('data')->firstWhere('name', $name);
}

test('it lists one year', function () {
    $this->publicHoliday->create(['date' => '2027-01-26', 'name' => 'Liberation Day']);
    $this->publicHoliday->create(['date' => '2027-01-01', 'name' => 'New Year']);
    $this->publicHoliday->create(['date' => '2026-12-25', 'name' => 'Christmas Day']);

    $this->getJson(route('public-holidays.index', ['year' => 2027]))->assertJsonPath('data.*.name', ['New Year', 'Liberation Day']);
    $this->getJson(route('public-holidays.index'))->assertJsonPath('data.*.name', ['Christmas Day']);
});

test('one can be added by hand, cancelled and restored', function () {
    $day = ['date' => '2026-12-28', 'name' => 'Day of mourning'];

    $id = $this->postJson(route('public-holidays.store'), $day)
        ->assertCreated()
        ->assertJson(['data' => [...$day, 'is_tentative' => false, 'is_cancelled' => false]])
        ->json('data.id');

    $this->putJson(route('public-holidays.update', $id), [...$day, 'is_cancelled' => true, 'cancellation_reason' => 'Moved to 2027'])
        ->assertJson(['data' => ['is_cancelled' => true, 'cancellation_reason' => 'Moved to 2027']]);

    $this->putJson(route('public-holidays.update', $id), [...$day, 'is_cancelled' => false])
        ->assertJson(['data' => ['is_cancelled' => false]]);
});

test('a review lists the public holidays of the year and saves nothing', function () {
    fakeFeed();

    $response = $this->getJson(route('public-holidays.review', 2027))->assertOk();

    expect($response->json('data'))->toHaveCount(14)
        ->and($response->json('data.0'))->toMatchArray(['date' => '2027-01-01', 'name' => 'New Year', 'is_tentative' => false, 'id' => null, 'status' => 'new'])
        // Ramadan and Mother's Day aren't days off.
        ->and($response->json('data.*.name'))->not->toContain("Mother's Day", 'Ramadan Start')
        ->and(reviewed('Eid al-Fitr'))->toMatchArray(['date' => '2027-03-10', 'is_tentative' => true]);

    $this->assertDatabaseEmpty('public_holidays');
});

test('a review shows what is different from the saved holidays', function () {
    fakeFeed();
    $uid = reviewed('New Year')['source_uid'];

    $this->publicHoliday->create(['date' => '2027-01-01', 'name' => 'The first day', 'source_uid' => $uid]);
    $this->publicHoliday->create(['date' => '2027-01-26', 'name' => 'Liberation Day', 'is_cancelled' => true]);
    $this->publicHoliday->create(['date' => '2027-03-11', 'name' => 'Eid al-Fitr', 'is_tentative' => true, 'source_uid' => 'an-older-id']);
    $this->publicHoliday->create(['date' => '2027-05-01', 'name' => 'Labour Day', 'is_tentative' => true]);

    expect(reviewed('The first day')['status'])->toBe('saved')
        ->and(reviewed('Liberation Day')['status'])->toBe('cancelled')
        ->and(reviewed('Eid al-Fitr'))->toMatchArray(['status' => 'changed', 'date' => '2027-03-10', 'saved_date' => '2027-03-11'])
        ->and(reviewed('Labour Day')['status'])->toBe('changed')
        ->and(reviewed('Christmas Day')['status'])->toBe('new');
});

test('two holidays with the same name stay apart', function () {
    fakeFeed();
    // Uganda had two election days in a row in January 2026.
    $days = fn () => $this->getJson(route('public-holidays.review', 2026))->collect('data')->where('name', 'Election Day Holiday')->values();

    $this->postJson(route('public-holidays.review.store'), ['holidays' => [$days()[0]]])->assertOk();

    expect($days()->pluck('status')->all())->toBe(['saved', 'new']);
});

test('saving a review adds new holidays and updates the ones it knows', function () {
    fakeFeed();
    $eid = $this->publicHoliday->create(['date' => '2027-03-11', 'name' => 'Eid al-Fitr', 'is_tentative' => true]);

    $this->postJson(route('public-holidays.review.store'), ['holidays' => [
        reviewed('Eid al-Fitr'),
        [...reviewed('Christmas Day'), 'name' => 'Christmas'],
    ]])->assertOk()->assertJsonCount(2, 'data');

    expect($eid->fresh()->date->toDateString())->toBe('2027-03-10')
        ->and(PublicHoliday::pluck('name')->all())->toBe(['Eid al-Fitr', 'Christmas'])
        ->and(reviewed('Christmas')['status'])->toBe('saved');
});

test("a review can't change another country's holiday", function () {
    $theirs = PublicHoliday::withoutEvents(fn () => PublicHoliday::factory()->create());

    $this->postJson(route('public-holidays.review.store'), ['holidays' => [
        ['id' => $theirs->id, 'source_uid' => 'x', 'date' => '2027-01-01', 'name' => 'Ours', 'is_tentative' => false],
    ]])->assertJsonValidationErrorFor('holidays.0.id');
});

test('it explains when the calendar is not available', function (\Closure $response) {
    Http::fake($response);

    $this->getJson(route('public-holidays.review', 2027))->assertStatus(502)->assertJsonPath('message', fn (string $message) => str_contains($message, 'by hand'));
})->with([
    'an error' => [fn () => Http::response('', 500)],
    'no connection' => [fn () => throw new ConnectionException],
    'something else than a calendar' => [fn () => Http::response('<html></html>')],
]);

test('a country without a calendar adds its holidays by hand', function () {
    auth()->user()->currentTeam->update(['country' => 'Atlantis']);

    $this->getJson(route('public-holidays.review', 2027))->assertNotFound()->assertJsonPath('message', fn (string $message) => str_contains($message, 'Atlantis'));
});

test('people who can only read holidays cannot review them', function () {
    $this->actingAsMember('holidays.read');

    $this->getJson(route('public-holidays.review', 2027))->assertForbidden();
    $this->postJson(route('public-holidays.review.store'), [])->assertForbidden();
});
