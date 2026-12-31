<?php

namespace App\Services;

use SimpleXMLElement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use UnexpectedValueException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

/**
 * The readings at Mass and a reflection on them, from the feed that Evangelizo offers to other websites.
 * See https://feed.evangelizo.org/v2/reader.php for what it can do.
 */
class DailyReadings
{
    /**
     * The feed has no readings from longer ago, or further ahead.
     */
    public const int DAYS_AROUND_TODAY = 30;

    protected const int DAYS_IN_CACHE = 30;

    /**
     * What the feed calls each reading.
     */
    protected const array READINGS = [
        'First reading' => 'reading_text1',
        'Psalm' => 'reading_text2',
        'Second reading' => 'reading_text3',
        'Gospel' => 'reading_gospel',
    ];

    /**
     * Get the readings of a day. They hardly ever change, so they stay in the
     * cache for a while.
     *
     * @return array{date: string, name: string, readings: list<array{title: string, reference: string, text: string}>, reflection: ?array{title: string, text: string, author: string, source: string}}
     *
     * @throws \Illuminate\Http\Client\RequestException
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws UnexpectedValueException
     */
    public function on(CarbonImmutable $date): array
    {
        return Cache::remember(
            "daily-readings:{$date->toDateString()}",
            // Without a reflection, look again soon. The feed may only have failed for a moment.
            fn (array $day) => $day['reflection'] ? now()->addDays(self::DAYS_IN_CACHE) : now()->addHour(),
            fn () => $this->download($date)
        );
    }

    /**
     * @return array{date: string, name: string, readings: list<array{title: string, reference: string, text: string}>, reflection: ?array{title: string, text: string, author: string, source: string}}
     */
    protected function download(CarbonImmutable $date): array
    {
        $xml = @simplexml_load_string($this->request('xml', $date));
        $day = $xml ? $xml->evangelizo : null;

        // The feed also answers with status 200 when something is wrong. That must not be cached.
        if ((string) $day?->date !== $date->format('Ymd') || $this->text($day, 'reading_gospel') === '') {
            throw new UnexpectedValueException("The feed has no readings for {$date->toDateString()}.");
        }

        return [
            'date' => $date->toDateString(),
            // The feed really spells it like this.
            'name' => $this->text($day, 'litugic_t'),
            'readings' => collect(self::READINGS)
                ->map(fn (string $key, string $title) => [
                    'title' => $title,
                    'reference' => rtrim($this->text($day, "{$key}_lt"), '.'),
                    'text' => $this->text($day, $key),
                ])
                // Most weekdays have no second reading.
                ->where('text', '!=', '')
                ->values()
                ->all(),
            // People come for the readings, so those don't wait for a reflection that fails.
            'reflection' => rescue(fn () => $this->reflection($day, $date)),
        ];
    }

    /**
     * Get the reflection, which quotes a saint or a pope for example. It's left
     * out when the feed doesn't say who wrote it.
     *
     * @return ?array{title: string, text: string, author: string, source: string}
     */
    protected function reflection(SimpleXMLElement $day, CarbonImmutable $date): ?array
    {
        $text = $this->text($day, 'comment');
        $author = $text === '' ? '' : $this->attribution('comment_a', $date);

        return $author === '' ? null : [
            'title' => $this->text($day, 'comment_t'),
            'text' => $text,
            'author' => $author,
            'source' => $this->attribution('comment_s', $date),
        ];
    }

    /**
     * Get the author or the source of the reflection. The XML has a place for
     * them but leaves it empty, so they are requested on their own, as HTML.
     */
    protected function attribution(string $type, CarbonImmutable $date): string
    {
        $html = Str::match('/^\s*<font[^>]*>(.*?)<\/font>/s', $this->request($type, $date));

        return Str::trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
    }

    protected function request(string $type, CarbonImmutable $date): string
    {
        return Http::connectTimeout(3)
            ->timeout(5)
            ->retry(2)
            ->get('https://feed.evangelizo.org/v2/reader.php', ['date' => $date->format('Ymd'), 'type' => $type, 'lang' => 'AM'])
            ->throw()
            ->body();
    }

    protected function text(SimpleXMLElement $day, string $key): string
    {
        return Str::trim((string) $day->{$key});
    }
}
