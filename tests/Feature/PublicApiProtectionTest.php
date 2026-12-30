<?php

use App\Models\Team;

beforeEach(function () {
    Team::factory()->create();
    $this->url = route('search', ['type' => 'mass', 'date' => today()->toDateString()]);
});

test('only our own pages may use the public API', function (array $headers, int $status) {
    $this->getJson($this->url, $headers)->assertStatus($status);
})->with([
    'our pages' => [['Sec-Fetch-Site' => 'same-origin'], 200],
    'another site' => [['Sec-Fetch-Site' => 'cross-site', 'Referer' => 'http://localhost/'], 403],
    'typed in the address bar' => [['Sec-Fetch-Site' => 'none'], 403],
    'a script' => [[], 403],
    'our pages in an older Safari' => [['Referer' => 'http://localhost/church-details/x'], 200],
    'another site in an older Safari' => [['Referer' => 'https://example.com/'], 403],
]);

test('it can only log requests from elsewhere, to try it out first', function () {
    config(['app.block_other_sites' => false]);
    \Log::shouldReceive('info')->once()->withArgs(fn (string $message) => $message === 'Public API request from elsewhere');

    $this->getJson($this->url)->assertOk();
});

test('each visitor can search 30 times a minute', function () {
    $this->withHeader('Sec-Fetch-Site', 'same-origin');

    foreach (range(1, 30) as $_) {
        $this->getJson($this->url)->assertOk();
    }

    $this->getJson($this->url)->assertTooManyRequests();
});

test('visitors who share an address have a limit each', function () {
    // The referer makes Laravel start a session, and each request here has a new one.
    $this->withHeaders(['Sec-Fetch-Site' => 'same-origin', 'Referer' => 'http://localhost/']);

    foreach (range(1, 300) as $_) {
        $this->getJson($this->url)->assertOk();
    }

    $this->getJson($this->url)->assertTooManyRequests();
});
