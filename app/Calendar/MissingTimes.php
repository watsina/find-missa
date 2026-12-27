<?php

namespace App\Calendar;

use App\Models\Team;
use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\SpecialDay;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use App\Enums\SpecialDayKind;
use App\Models\PublicHoliday;
use Illuminate\Support\Collection;

/**
 * Finds the churches whose Mass times for the coming holidays aren't entered
 * yet, although they usually have Mass on that day of the week.
 *
 * - On feasts without usual activities, visitors see no times for them.
 * - On public holidays, visitors see the usual times, which are often wrong.
 */
class MissingTimes
{
    private const int MONTHS_AHEAD = 3;

    /**
     * @param  Collection<int, Church>  $churches
     * @param  Collection<int, Schedule>  $schedules
     * @param  Collection<int, SpecialDay>  $specialDays
     */
    private function __construct(
        private CountryCalendar $calendar,
        private Collection $churches,
        private Collection $schedules,
        private Collection $specialDays,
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
            ->map(fn (array $holiday) => [
                'name' => $holiday['name'],
                'date' => $holiday['date']->toDateString(),
                'hides_usual_times' => $holiday['hides_usual_times'],
                'churches' => $missingTimes->churchesWithoutTimes($holiday['date'], $holiday['hides_usual_times']),
            ])
            ->filter(fn (array $holiday) => $holiday['churches'] !== [])
            ->values()
            ->all();
    }

    /**
     * Every feast that hides the usual times, and the next public holiday. One
     * is enough, because a church enters its times for all public holidays at once.
     *
     * @return Collection<int, array{name: string, date: CarbonImmutable, hides_usual_times: bool}>
     */
    private function comingHolidays(): Collection
    {
        $today = CarbonImmutable::today();
        $lastDay = $today->addMonths(self::MONTHS_AHEAD);

        $feasts = collect($today->daysUntil($lastDay))->flatMap(fn (CarbonImmutable $date) => $this->feastsThatHideTimes($date)
            ->map(fn (Holiday $feast) => ['name' => $feast->name, 'date' => $date, 'hides_usual_times' => true]));

        $publicHoliday = $this->calendar->publicHolidaysFrom($today)->first(fn (PublicHoliday $holiday) => $holiday->date->lte($lastDay)
            && $holiday->date->isWeekday()
            && $this->feastsThatHideTimes($holiday->date)->isEmpty());

        return $feasts
            ->when($publicHoliday, fn (Collection $holidays) => $holidays->push([
                'name' => $publicHoliday->name, 'date' => $publicHoliday->date, 'hides_usual_times' => false,
            ]))
            ->sortBy('date')
            ->values();
    }

    /**
     * @return Collection<int, Holiday>
     */
    private function feastsThatHideTimes(CarbonImmutable $date): Collection
    {
        return $this->calendar->holidaysOn($date)->where('suppresses_regular_schedule', true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function churchesWithoutTimes(CarbonImmutable $date, bool $hidesUsualTimes): array
    {
        $usually = $this->schedules
            ->filter(fn (Schedule $schedule) => $schedule->occursOn($date, $this->calendar))
            ->pluck('church_id');

        // Student holidays, for example, say nothing about a public holiday in them.
        $specialDays = $this->specialDays->filter(fn (SpecialDay $specialDay) => $specialDay->coversDay($date, $this->calendar)
            && ($specialDay->isCloserThanFeast($date) || (! $hidesUsualTimes && $specialDay->kind === SpecialDayKind::PublicHolidays)));

        return $this->churches
            ->whereIn('id', $usually)
            ->reject(fn (Church $church) => $specialDays->contains(fn (SpecialDay $specialDay) => $specialDay->isAbout($church, ActivityType::Mass)))
            ->map(fn (Church $church) => $church->only('id', 'name', 'city'))
            ->values()
            ->all();
    }
}
