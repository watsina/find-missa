<?php

namespace App\Calendar;

use App\Models\Team;
use App\Models\Holiday;
use Carbon\CarbonImmutable;
use App\Models\PublicHoliday;
use Illuminate\Support\Collection;

/**
 * The feasts and public holidays of one country.
 *
 * Feasts ("holidays") return every year and their dates are calculated.
 * Public holidays are days off work, saved for each year.
 */
class CountryCalendar
{
    /**
     * @var array<int, Collection<string, Collection<int, Holiday>>> The feasts of each year, by date.
     */
    private array $years = [];

    /**
     * @param  Collection<string, Holiday>  $holidays  By slug.
     * @param  Collection<array-key, Collection<int, PublicHoliday>>  $publicHolidays  By date.
     */
    private function __construct(
        private Collection $holidays,
        private Collection $publicHolidays,
    ) {}

    public static function for(Team $team): self
    {
        return new self(
            Holiday::availableTo($team->id)->get()->keyBy('slug'),
            PublicHoliday::whereBelongsTo($team)
                ->where('is_cancelled', false)
                ->orderBy('date')
                ->get()
                ->toBase()
                ->groupBy(fn (PublicHoliday $holiday) => $holiday->date->toDateString()),
        );
    }

    /**
     * Get the calendar of the country the user works in, once per request.
     */
    public static function current(): self
    {
        return once(fn () => self::for(Team::findOrFail(Team::currentId())));
    }

    /**
     * @return Collection<int, Holiday>
     */
    public function holidaysOn(CarbonImmutable $date): Collection
    {
        $this->years[$date->year] ??= $this->holidays
            ->where('is_observed', true)
            ->groupBy(fn (Holiday $holiday) => $holiday->dateIn($date->year)?->toDateString() ?? '')
            ->map->values();

        return $this->years[$date->year]->get($date->toDateString()) ?? new Collection;
    }

    /**
     * Get the public holiday on a date, such as "Independence Day".
     */
    public function publicHolidayOn(CarbonImmutable $date): ?string
    {
        return $this->publicHolidays->get($date->toDateString())?->pluck('name')->join(', ', ' and ');
    }

    /**
     * @return Collection<int, PublicHoliday>
     */
    public function publicHolidaysFrom(CarbonImmutable $date): Collection
    {
        return $this->publicHolidays->flatten()->filter(fn (PublicHoliday $holiday) => $holiday->date->gte($date))->values();
    }

    public function dateOf(string $holidaySlug, int $year): ?CarbonImmutable
    {
        $holiday = $this->holidays->get($holidaySlug);

        return $holiday?->is_observed ? $holiday->dateIn($year) : null;
    }

    /**
     * Get the date of a feast from a day on. Null if this country doesn't
     * observe it.
     */
    public function nextDateOf(string $holidaySlug, CarbonImmutable $today): ?CarbonImmutable
    {
        $thisYear = $this->dateOf($holidaySlug, $today->year);

        return $thisYear?->gte($today) ? $thisYear : $this->dateOf($holidaySlug, $today->year + 1);
    }

    public function nameOf(string $holidaySlug): string
    {
        return $this->holidays->get($holidaySlug)->name ?? $holidaySlug;
    }
}
