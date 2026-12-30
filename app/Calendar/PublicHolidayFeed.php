<?php

namespace App\Calendar;

use Sabre\VObject\Reader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Sabre\VObject\Component\VCalendar;

/**
 * Reads a country's public holidays from Google Calendar.
 *
 * This is a public calendar and not a documented API, so it can change without
 * notice. It's only used while someone reviews a year (see
 * PublicHolidayReviewController).
 */
class PublicHolidayFeed
{
    public function hasCountry(string $country): bool
    {
        return config("services.public_holidays.calendars.{$country}") !== null;
    }

    /**
     * @return Collection<int, array{source_uid: string, date: string, name: string, is_tentative: bool}>
     *
     * @throws \Illuminate\Http\Client\RequestException
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Sabre\VObject\ParseException
     */
    public function forYear(string $country, int $year): Collection
    {
        $calendar = rawurlencode(config("services.public_holidays.calendars.{$country}"));

        $feed = Http::timeout(10)
            ->get("https://calendar.google.com/calendar/ical/{$calendar}/public/basic.ics")
            ->throw()
            ->body();

        /** @var VCalendar $events */
        $events = Reader::read($feed);

        return collect($events->select('VEVENT'))
            ->filter(fn ($event) => str_starts_with((string) $event->DTSTART, (string) $year))
            // The others are observances, such as Mother's Day, which aren't days off.
            ->filter(fn ($event) => str_starts_with((string) $event->DESCRIPTION, 'Public holiday'))
            ->map(fn ($event) => [
                'source_uid' => (string) $event->UID,
                'date' => CarbonImmutable::parse((string) $event->DTSTART)->toDateString(),
                'name' => Str::before((string) $event->SUMMARY, ' (tentative)'),
                'is_tentative' => Str::contains((string) $event->DESCRIPTION, 'tentative'),
            ])
            ->sortBy('date')
            ->values();
    }
}
