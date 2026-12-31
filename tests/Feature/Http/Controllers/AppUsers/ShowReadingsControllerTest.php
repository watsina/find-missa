<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Http\Client\ConnectionException;

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00');
    $this->withHeader('Sec-Fetch-Site', 'same-origin');
});

/**
 * What the feed returned for 31 December 2026.
 */
function readingsFeed(): string
{
    return file_get_contents(base_path('tests/Fixtures/daily-readings.xml'));
}

/**
 * The feed gives the readings, and the author and source of the reflection, in separate responses.
 */
function fakeReadingsFeed(mixed $readings = null, mixed $author = null): void
{
    $html = fn (string $text) => Http::response("<font style=\"align-text:left\" dir=\"ltr\">{$text}</font>\n<br /><a href=\"https://dailygospel.org\">dailygospel.org</a>");

    Http::fake([
        'feed.evangelizo.org/*type=xml*' => $readings ?? Http::response(readingsFeed()),
        'feed.evangelizo.org/*type=comment_a*' => $author ?? $html('Saint Ephrem (c.306-373), deacon in Syria'),
        'feed.evangelizo.org/*type=comment_s*' => $html('Hymns 5 and 6 on the Nativity; the people&#039;s hymns'),
    ]);
}

test('it shows the readings of a day', function () {
    fakeReadingsFeed();

    $this->getJson(route('readings', ['date' => '2026-12-31']))
        ->assertOk()
        ->assertJsonPath('data.date', '2026-12-31')
        ->assertJsonPath('data.name', 'The Seventh Day in the Octave of Christmas')
        // This weekday has no second reading.
        ->assertJsonPath('data.readings.*.title', ['First reading', 'Psalm', 'Gospel'])
        ->assertJsonPath('data.readings.2.reference', 'Holy Gospel of Jesus Christ according to Saint John 1,1-18')
        ->assertJsonPath('data.readings.2.text', fn (string $text) => str_starts_with($text, 'In the beginning was the Word') && str_ends_with($text, 'has revealed him.'));

    Http::assertSent(fn ($request) => $request['date'] === '20261231' && $request['type'] === 'xml');
});

test('a day with a second reading shows it before the Gospel', function () {
    $feed = str_replace('<reading_text3><![CDATA[]]>', '<reading_text3><![CDATA[Brothers and sisters]]>', readingsFeed());
    fakeReadingsFeed(Http::response($feed));

    $this->getJson(route('readings', ['date' => '2026-12-31']))
        ->assertJsonPath('data.readings.*.title', ['First reading', 'Psalm', 'Second reading', 'Gospel']);
});

test('it shows the reflection with its author and source', function () {
    fakeReadingsFeed();

    $this->getJson(route('readings', ['date' => '2026-12-31']))->assertJsonPath('data.reflection', [
        'title' => '« Mary kept all these things, reflecting on them in her heart » (Lk 2,19)',
        'text' => "In sublime words\naflame with love,\nMary, too, cradled him.",
        'author' => 'Saint Ephrem (c.306-373), deacon in Syria',
        'source' => "Hymns 5 and 6 on the Nativity; the people's hymns",
    ]);
});

test('the readings show without a reflection that fails, and it looks for it again an hour later', function (\Closure $author) {
    Exceptions::fake();
    $isBroken = true;
    fakeReadingsFeed(author: function () use ($author, &$isBroken) {
        return $isBroken ? $author() : Http::response('<font>Saint Ephrem</font>');
    });
    $reflection = fn () => $this->getJson(route('readings', ['date' => '2026-12-31']))->assertOk()->assertJsonCount(3, 'data.readings')->json('data.reflection');

    expect($reflection())->toBeNull();

    $isBroken = false;
    expect($reflection())->toBeNull();

    $this->travel(61)->minutes();
    expect($reflection()['author'])->toBe('Saint Ephrem');
})->with([
    'an error' => [fn () => Http::response('', 500)],
    'no connection' => [fn () => throw new ConnectionException],
    'an error page with status 200' => [fn () => Http::response('<!DOCTYPE html><html><body><font color=red>Error</font></body></html>')],
    'no author' => [fn () => Http::response('<font> </font>')],
]);

test('it downloads each day only once', function () {
    fakeReadingsFeed();

    $first = $this->getJson(route('readings', ['date' => '2026-12-31']))->assertOk()->json();
    $second = $this->getJson(route('readings', ['date' => '2026-12-31']))->assertOk()->json();

    expect($second)->toBe($first);
    Http::assertSentCount(3);
});

test('it tries again when the connection fails once', function () {
    fakeReadingsFeed(Http::sequence()->pushFailedConnection()->push(readingsFeed()));

    $this->getJson(route('readings', ['date' => '2026-12-31']))->assertOk();
});

test('it explains when the feed is not available, and tries again next time', function (\Closure $response) {
    Exceptions::fake();
    $isBroken = true;
    fakeReadingsFeed(function () use ($response, &$isBroken) {
        return $isBroken ? $response() : Http::response(readingsFeed());
    });

    $this->getJson(route('readings', ['date' => '2026-12-31']))
        ->assertStatus(502)
        ->assertJsonPath('message', 'The readings can\'t be loaded right now. Please try again later.');
    Exceptions::assertReportedCount(1);

    $isBroken = false;
    $this->getJson(route('readings', ['date' => '2026-12-31']))->assertOk();
})->with([
    'an error' => [fn () => Http::response('', 500)],
    'no connection' => [fn () => throw new ConnectionException],
    'an error page with status 200' => [fn () => Http::response('<!DOCTYPE html><html><body>Error : wrong param<br></body></html>')],
    'another day' => [fn () => Http::response(str_replace('20261231', '20261230', readingsFeed()))],
    'no Gospel' => [fn () => Http::response(preg_replace('/<reading_gospel>.*<\/reading_gospel>/s', '<reading_gospel/>', readingsFeed()))],
]);

test('it only asks for days that the feed has', function (string $date, int $status) {
    fakeReadingsFeed(Http::response(str_replace('20261231', str_replace('-', '', $date), readingsFeed())));

    $this->getJson(route('readings', ['date' => $date]))->assertStatus($status);

    // The readings, and the author and source of the reflection.
    Http::assertSentCount($status === 200 ? 3 : 0);
})->with([
    'too long ago' => ['2026-11-30', 422],
    'the first day' => ['2026-12-01', 200],
    'the last day' => ['2027-01-30', 200],
    'too far ahead' => ['2027-01-31', 422],
    'not a date' => ['tomorrow', 422],
]);

test('it says which days have readings', function () {
    $this->getJson(route('readings', ['date' => '2026-06-03']))
        ->assertJsonPath('errors.date.0', 'We only have readings up to 30 days before and after today. Please choose another day.');
});

test('other websites cannot use it', function () {
    $this->withHeader('Sec-Fetch-Site', 'cross-site')->getJson(route('readings', ['date' => '2026-12-31']))->assertForbidden();
});
