<?php

namespace App\View;

use App\Models\Team;
use App\Models\Church;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Calendar\ChurchTimetable;
use App\Http\Resources\PublicChurchResource;

/**
 * What a page says about itself to search engines and link previews.
 *
 * Tools such as WhatsApp only read the HTML from the server. That's why this
 * is written here, and not by the Vue pages.
 */
final readonly class PageMeta
{
    protected const int LONGEST_DESCRIPTION = 160;

    /**
     * @param  string  $canonicalUrl  The main address of the page. Search engines show this one.
     * @param  ?string  $shareUrl  The address that previews belong to, if it's another one.
     * @param  array<string, mixed>  $structuredData  See https://schema.org.
     */
    private function __construct(
        public string $title,
        public string $description,
        public string $canonicalUrl,
        public ?string $shareUrl = null,
        public array $structuredData = [],
        public bool $isIndexed = true,
    ) {}

    /**
     * The home page. A shared search describes what it searches for.
     */
    public static function home(Request $request): self
    {
        $place = self::country() ? ' in '.self::country() : '';
        $title = "Find Catholic Mass Times{$place} | Mass, Confession & Adoration";
        $description = "Find Catholic Mass times, Confession schedules and Adoration hours at parishes{$place}. Search by location, time or church name.";
        $search = self::describeSearch($request);

        return new self(
            title: $search ?? $title,
            description: $search ? "{$search}. {$description}" : $description,
            canonicalUrl: self::url('/'),
            shareUrl: $search ? self::url('/?'.$request->getQueryString()) : null,
            structuredData: ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => config('app.name'), 'url' => self::url('/'), 'description' => $description],
        );
    }

    public static function faqs(): self
    {
        return new self(
            title: self::titled('Frequently asked questions'),
            description: 'How to find Mass, Confession and Adoration times, how up to date they are, and how to add or correct a parish.',
            canonicalUrl: self::url('/faqs'),
        );
    }

    /**
     * The readings at Mass. A shared link can be for another day than today,
     * but search engines only need the page itself.
     */
    public static function wordOfTheDay(Request $request): self
    {
        $date = $request->string('date')->value();
        $day = Carbon::hasFormat($date, 'Y-m-d') ? CarbonImmutable::parse($date)->format('l j F Y') : null;

        return new self(
            title: self::titled($day ? "Mass readings for {$day}" : 'Mass readings of the day'),
            description: 'The first reading, psalm and Gospel at Catholic Mass '.($day ? "on {$day}." : 'today, and on the days before and after.'),
            canonicalUrl: self::url('/word-of-the-day'),
            shareUrl: $day ? self::url("/word-of-the-day?date={$date}") : null,
        );
    }

    public static function church(Church $church): self
    {
        $details = PublicChurchResource::make($church)->resolve();
        $address = collect([$church->city, $church->district])->filter()->unique()->join(', ');
        $url = self::url("/church-details/{$church->code_name}");

        return new self(
            title: self::churchTitle($church),
            description: self::massTimes($church)
                ?? 'Mass, Confession and Adoration times, directions and contact details of '.trim($church->name).($address ? " in {$address}." : '.'),
            canonicalUrl: $url,
            structuredData: self::withoutEmpty([
                '@context' => 'https://schema.org',
                '@type' => 'CatholicChurch',
                'name' => $church->name,
                'url' => $url,
                'telephone' => $details['contact_phone'],
                'email' => $details['contact_email'],
                'sameAs' => $details['website_url'],
                'hasMap' => $details['google_maps_link'],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $details['street_address'],
                    'addressLocality' => $details['city'],
                    'addressRegion' => $details['district'],
                    'addressCountry' => $church->team->country,
                ],
                'geo' => $church->latitude && $church->longitude
                    ? ['@type' => 'GeoCoordinates', 'latitude' => $church->latitude, 'longitude' => $church->longitude]
                    : null,
            ]),
        );
    }

    /**
     * The church page also uses this, when visitors open it from another page.
     */
    public static function churchTitle(Church $church): string
    {
        $town = $church->city ?: $church->district;

        return trim($church->name).($town ? ", {$town}" : '').': Mass, Confession & Adoration times';
    }

    /**
     * A page that search engines leave out, such as the back office.
     */
    public static function private(string $title = ''): self
    {
        return new self(
            title: self::titled($title),
            description: '',
            canonicalUrl: self::url('/'.request()->path()),
            isIndexed: false,
        );
    }

    /**
     * Describe a search from its address, such as "Confession times in Kampala,
     * Friday 25 December 2026". Returns null when it isn't a search, or when
     * the date has passed, because the page then shows today.
     */
    protected static function describeSearch(Request $request): ?string
    {
        $type = ActivityType::tryFrom($request->string('type')->value());
        $date = $request->string('date')->value();

        if (! $type || ! Carbon::hasFormat($date, 'Y-m-d') || $date < today()->toDateString()) {
            return null;
        }

        $church = $request->string('name')->trim()->limit(60);
        $area = $request->string('location')->trim()->limit(60);

        return ucfirst($type->value).' times'
            .($church->isNotEmpty() ? " at {$church}" : '')
            .($area->isNotEmpty() ? " in {$area}" : '')
            .CarbonImmutable::parse($date)->format(', l j F Y');
    }

    /**
     * Describe when Mass is, such as "Mass at Christ the King, Kampala: Sunday
     * 07:00, 09:00 · Weekdays 06:30". Returns null when there are no times.
     */
    protected static function massTimes(Church $church): ?string
    {
        $mass = collect(ChurchTimetable::for($church)['timetable'])->firstWhere('type', ActivityType::Mass->value);

        $times = collect($mass['days'])
            // Most people look for a Sunday Mass.
            ->sortByDesc(fn (array $day) => $day['label'] === 'Sunday')
            ->map(fn (array $day) => "{$day['label']} ".collect($day['schedules'])->pluck('start_time')->unique()->join(', '));

        return $times->isEmpty() ? null : Str::limit(
            'Mass at '.trim($church->name).($church->city ? ", {$church->city}" : '').": {$times->join(' · ')}",
            self::LONGEST_DESCRIPTION,
            '…',
            preserveWords: true,
        );
    }

    protected static function country(): ?string
    {
        return once(fn () => Team::oldest('id')->value('country'));
    }

    protected static function titled(string $title): string
    {
        return $title ? "{$title} | ".config('app.name') : config('app.name');
    }

    /**
     * Get the address on the main site, whatever address the visitor used.
     */
    protected static function url(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function withoutEmpty(array $data): array
    {
        return array_filter(array_map(fn ($value) => is_array($value) ? array_filter($value) : $value, $data));
    }
}
