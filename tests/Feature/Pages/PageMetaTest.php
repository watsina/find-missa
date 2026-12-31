<?php

use App\Models\Team;
use App\Models\User;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Schedule;
use App\Enums\DayPattern;

beforeEach(function () {
    $this->travelTo('2026-12-20 10:00');
    config(['app.url' => 'https://findmissa.test', 'app.name' => 'Find Missa']);

    $team = Team::factory()->create(['country' => 'Uganda']);
    $this->church = Church::factory()->for($team)->for(Parish::factory()->for($team), 'parishable')->create([
        'name' => 'Christ the "King"', 'city' => 'Kampala', 'district' => 'Central', 'contact_phone' => '+256700', 'latitude' => 0.31, 'longitude' => 32.58,
        'website_url' => null,
    ]);
});

/**
 * Read what a page says about itself, without running its JavaScript.
 */
function pageMeta(string $path, int $status = 200): array
{
    $page = new \DOMDocument;
    @$page->loadHTML('<?xml encoding="utf-8" ?>'.test()->get($path)->assertStatus($status)->getContent());
    $xpath = new \DOMXPath($page);
    $read = fn (string $query) => $xpath->evaluate("string({$query})");

    expect($read('//meta[@property="og:title"]/@content'))->toBe($read('//title'))
        ->and($read('//meta[@property="og:description"]/@content'))->toBe($read('//meta[@name="description"]/@content'))
        ->and($read('//meta[@property="og:image"]/@content'))->toBe('https://findmissa.test/android-chrome-512x512.png');

    return [
        'title' => $read('//title'),
        'description' => $read('//meta[@name="description"]/@content'),
        'canonical' => $read('//link[@rel="canonical"]/@href'),
        'preview_url' => $read('//meta[@property="og:url"]/@content'),
        'robots' => $read('//meta[@name="robots"]/@content'),
        'data' => json_decode($read('//script[@type="application/ld+json"]'), true),
    ];
}

test('the home page', function () {
    expect(pageMeta('/'))->toMatchArray([
        'title' => 'Find Catholic Mass Times in Uganda | Mass, Confession & Adoration',
        'canonical' => 'https://findmissa.test/',
        'preview_url' => 'https://findmissa.test/',
    ])->description->toStartWith('Find Catholic Mass times')
        ->data->toMatchArray(['@type' => 'WebSite', 'url' => 'https://findmissa.test/']);
});

test('a shared search describes the search', function (string $query, string $title) {
    $meta = pageMeta("/?{$query}");

    expect($meta['title'])->toBe($title)
        ->and($meta['description'])->toStartWith($title)
        ->and($meta['canonical'])->toBe('https://findmissa.test/')
        ->and($meta['preview_url'])->toContain('/?date=2026-12-25', 'type=');
})->with([
    ['type=confession&date=2026-12-25&fromTime=15:00&location=Kampala', 'Confession times in Kampala, Friday 25 December 2026'],
    ['type=mass&date=2026-12-25&name=<b>King</b>', 'Mass times at <b>King</b>, Friday 25 December 2026'],
]);

test('an old or wrong search gets the description of the home page', function (string $query) {
    expect(pageMeta("/?{$query}"))->title->toStartWith('Find Catholic Mass Times')->preview_url->toBe('https://findmissa.test/');
})->with(['type=mass&date=2026-12-19', 'type=vespers&date=2026-12-25', 'type=mass&date=tomorrow', 'type[]=mass&date[]=2026-12-25']);

test('a church page', function () {
    $schedule = Schedule::factory()->at($this->church);
    $schedule->on(DayPattern::Weekdays)->create(['start_time' => '06:30']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '07:00']);
    $schedule->on(DayPattern::Sunday)->create(['start_time' => '09:00']);

    $url = "https://findmissa.test/church-details/{$this->church->code_name}";

    // The address with the ID keeps working, but isn't the main one.
    expect(pageMeta("/church-details/{$this->church->id}"))->toMatchArray([
        'title' => 'Christ the "King", Kampala: Mass, Confession & Adoration times',
        'description' => 'Mass at Christ the "King", Kampala: Sunday 07:00, 09:00 · Weekdays 06:30',
        'canonical' => $url,
        'preview_url' => $url,
    ])->data->toMatchArray([
        '@type' => 'CatholicChurch',
        'name' => 'Christ the "King"',
        'telephone' => '+256700',
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => 0.31, 'longitude' => 32.58],
    ])->data->not->toHaveKey('sameAs')
        ->data->address->toMatchArray(['addressLocality' => 'Kampala', 'addressCountry' => 'Uganda']);

    // Vue shows the same title when visitors come from another page.
    $this->withHeader('Sec-Fetch-Site', 'same-origin')
        ->getJson("/api/v1/church-details/{$this->church->id}")
        ->assertJsonPath('title', 'Christ the "King", Kampala: Mass, Confession & Adoration times');
});

test('a church without times', function () {
    expect(pageMeta("/church-details/{$this->church->code_name}")['description'])->toEndWith('of Christ the "King" in Kampala, Central.');
});

test('the FAQs', function () {
    expect(pageMeta('/faqs'))->title->toBe('Frequently asked questions | Find Missa')->canonical->toBe('https://findmissa.test/faqs');
});

test('the readings of the day', function () {
    expect(pageMeta('/word-of-the-day'))->toMatchArray([
        'title' => 'Mass readings of the day | Find Missa',
        'preview_url' => 'https://findmissa.test/word-of-the-day',
    ]);
});

test('a shared link to readings says which day they are for', function () {
    expect(pageMeta('/word-of-the-day?date=2026-12-25'))->toMatchArray([
        'title' => 'Mass readings for Friday 25 December 2026 | Find Missa',
        'canonical' => 'https://findmissa.test/word-of-the-day',
        'preview_url' => 'https://findmissa.test/word-of-the-day?date=2026-12-25',
    ]);
});

test('readings for a wrong date get the title of the page', function (string $query) {
    expect(pageMeta("/word-of-the-day?{$query}")['title'])->toBe('Mass readings of the day | Find Missa');
})->with(['date=tomorrow', 'date[]=2026-12-25']);

test('unknown pages and churches return 404', function (string $path) {
    expect(pageMeta($path, 404))->title->toBe('Page not found | Find Missa')->robots->toBe('noindex');
})->with(['/nothing', '/church-details/nothing', '/faqs/nothing']);

test('the 404 page knows who is signed in', function () {
    $this->actingAs(User::factory()->create(['name' => 'Jane']))->get('/nothing')->assertNotFound()->assertSee('window.Auth', escape: false);
    $this->get('/')->assertSee('Jane');
});

test('search engines only find the public pages of the real site', function (string $environment, string $path, string $robots) {
    app()->detectEnvironment(fn () => $environment);

    expect(pageMeta($path)['robots'])->toBe($robots);
})->with([
    ['production', '/', ''],
    ['production', '/faqs', ''],
    ['production', '/word-of-the-day', ''],
    ['production', '/backoffice/dashboard', 'noindex'],
    ['production', '/auth/login', 'noindex'],
    ['production', '/auth/reset-password/token', 'noindex'],
    ['production', '/invitations/1', 'noindex'],
    ['staging', '/', 'noindex'],
]);

test('the sitemap lists every church', function () {
    $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent());

    expect(array_map(fn ($url) => (string) $url->loc, iterator_to_array($sitemap->url, false)))->toBe([
        'https://findmissa.test/', 'https://findmissa.test/faqs', 'https://findmissa.test/word-of-the-day', "https://findmissa.test/church-details/{$this->church->code_name}",
    ]);

    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://findmissa.test/sitemap.xml');
});

test('it runs few queries', function () {
    Schedule::factory()->at($this->church)->count(20)->create();
    \DB::enableQueryLog();

    $this->get("/church-details/{$this->church->code_name}")->assertOk();

    expect(count(\DB::getQueryLog()))->toBeLessThan(15);
});
