<?php

namespace App\Calendar;

use App\Models\Team;
use App\Models\Church;
use App\Models\Schedule;
use App\Models\SpecialDay;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Finds the churches whose Mass times for the coming holidays aren't entered
 * yet, although they usually have Mass on that day of the week.
 *
 * - On feasts without usual activities, and on other feasts that are a day off,
 *   visitors see no times for them.
 * - On other public holidays, visitors see the usual times, which may be wrong.
 */
class MissingTimes
{
    protected const int MONTHS_AHEAD = 3;

    /**
     * @param  Collection<int, Church>  $churches
     * @param  Collection<int, Schedule>  $schedules
     * @param  Collection<int, SpecialDay>  $specialDays
     */
    private function __construct(
        protected CountryCalendar $calendar,
        protected Collection $churches,
        protected Collection $schedules,
        protected Collection $specialDays,
    ) {}

    /**
     * @return array<int, array{name: string, date: string, hides_usual_times: bool, churches: array<int, array<string, mixed>>}>
     */
    public static function for(Team $team): array
    {
        $missingTimes = new self(
            CountryCalendar::for($team),
            Church::whereBelongsTo($team)->withParish()->orderBy('name')->get()->toBase(),
            Schedule::whereBelongsTo($team)->where('type', ActivityType::Mass)->get()->toBase(),
            SpecialDay::whereBelongsTo($team)->where('is_active', true)->get()->toBase(),
        );

        return $missingTimes->comingHolidays()
            ->map(fn (CarbonImmutable $date) => [
                'name' => $missingTimes->nameOf($date),
                'date' => $date->toDateString(),
                'hides_usual_times' => $missingTimes->hidesUsualTimes($date),
                'churches' => $missingTimes->churchesWithoutTimes($date),
            ])
            ->filter(fn (array $holiday) => $holiday['churches'] !== [])
            ->values()
            ->all();
    }

    /**
     * Every feast on which visitors see nothing, and the next other public
     * holiday. One of those is enough, because a church enters its times for
     * all public holidays at once.
     *
     * @return Collection<int, CarbonImmutable>
     */
    protected function comingHolidays(): Collection
    {
        $today = CarbonImmutable::today();

        [$feasts, $others] = collect($today->daysUntil($today->addMonths(self::MONTHS_AHEAD)))
            ->partition($this->hidesUsualTimes(...));

        return $feasts
            ->concat($others->filter(fn (CarbonImmutable $date) => $date->isWeekday() && $this->calendar->publicHolidayOn($date))->take(1))
            ->sort()
            ->values();
    }

    protected function hidesUsualTimes(CarbonImmutable $date): bool
    {
        return $this->calendar->hasNoUsualTimes($date) || $this->calendar->isDayOffForFeast($date);
    }

    protected function nameOf(CarbonImmutable $date): string
    {
        return $this->calendar->publicHolidayOn($date)
            ?? $this->calendar->holidaysOn($date)->where('suppresses_regular_schedule', true)->pluck('name')->join(' and ');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function churchesWithoutTimes(CarbonImmutable $date): array
    {
        $usually = $this->schedules
            ->filter(fn (Schedule $schedule) => $schedule->occursOn($date, $this->calendar))
            ->pluck('church_id');

        // Times for public holidays don't count on Good Friday, for example.
        $specialDays = $this->specialDays->filter(fn (SpecialDay $specialDay) => $specialDay->coversDay($date, $this->calendar)
            && ($this->calendar->hasNoUsualTimes($date) ? $specialDay->isCloserThanFeast($date) : $specialDay->isForHoliday($date)));

        return $this->churches
            ->whereIn('id', $usually)
            ->reject(fn (Church $church) => $specialDays->contains(fn (SpecialDay $specialDay) => $specialDay->isAbout($church, ActivityType::Mass)))
            ->map(fn (Church $church) => $church->only('id', 'name', 'city'))
            ->values()
            ->all();
    }
}
