<?php

namespace App\Calendar;

use App\Models\Team;
use App\Models\Church;
use App\Models\Schedule;
use App\Models\SpecialDay;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Enums\SpecialDayKind;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Enums\ActivityTypeDescription;

/**
 * Works out everything that happens in a country on one day.
 *
 * The whole day is calculated in memory from a few queries, then cached.
 * Searches only filter the result.
 */
class DaySchedule
{
    protected const string VERSION_KEY = 'day-schedule:version';

    /**
     * @param  Collection<int, SpecialDay>  $specialDays  The ones that cover this day, the last word last.
     */
    private function __construct(
        protected CarbonImmutable $date,
        protected CountryCalendar $calendar,
        protected Collection $specialDays,
    ) {}

    /**
     * @return array{holidays: array<int, array<string, mixed>>, public_holiday: ?string, activities: array<int, array<string, mixed>>}
     */
    public static function get(Team $team, CarbonImmutable $date): array
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn () => (string) Str::ulid());

        return Cache::remember(
            "day-schedule:{$version}:{$team->id}:{$date->toDateString()}",
            now()->addDay(),
            fn () => self::calculate($team, $date->startOfDay())
        );
    }

    /**
     * Every cached day has the version in its key, so a new version clears them all.
     */
    public static function clearCache(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::VERSION_KEY));
    }

    /**
     * @return array{holidays: array<int, array<string, mixed>>, public_holiday: ?string, activities: array<int, array<string, mixed>>}
     */
    protected static function calculate(Team $team, CarbonImmutable $date): array
    {
        $calendar = CountryCalendar::for($team);

        $specialDays = SpecialDay::whereBelongsTo($team)
            ->where('is_active', true)
            ->get()
            ->filter(fn (SpecialDay $specialDay) => $specialDay->coversDay($date, $calendar))
            ->sortBy(fn (SpecialDay $specialDay) => $specialDay->priority($date));

        return [
            'holidays' => $calendar->holidaysOn($date)
                ->map->only('name', 'description', 'is_holy_day_of_obligation', 'liturgical_color')
                ->all(),
            'public_holiday' => $calendar->publicHolidayOn($date),
            'activities' => (new self($date, $calendar, $specialDays))->activities($team),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function activities(Team $team): array
    {
        $schedules = Schedule::whereBelongsTo($team)
            ->get()
            ->filter(fn (Schedule $schedule) => $schedule->occursOn($this->date, $this->calendar))
            ->groupBy(fn (Schedule $schedule) => "{$schedule->church_id}-{$schedule->type->value}");

        return Church::whereBelongsTo($team)
            ->withParish()
            ->get()
            ->flatMap(fn (Church $church) => collect(ActivityType::cases())->flatMap(
                fn (ActivityType $type) => $this->timetable($church, $type, $schedules->get("{$church->id}-{$type->value}", new Collection))
            ))
            ->sortBy([['start_time', 'asc'], ['church.name', 'asc']])
            ->values()
            ->all();
    }

    /**
     * Work out the times of one activity at one church. It starts with the
     * usual times, and then every special day changes them.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return array<int, array<string, mixed>>
     */
    protected function timetable(Church $church, ActivityType $type, Collection $schedules): array
    {
        $specialDays = $this->specialDays->filter(fn (SpecialDay $specialDay) => $specialDay->isAbout($church, $type));

        // Some feasts hide everything except what is entered for that feast or date.
        $isHidden = $this->calendar->hasNoUsualTimes($this->date) || $this->needsOtherTimes($church);
        [$general, $close] = $specialDays->partition(fn (SpecialDay $specialDay) => ! $specialDay->isCloserThanFeast($this->date));
        $change = fn (Collection $times, SpecialDay $specialDay) => $this->change($times, $specialDay, $type);
        $times = $general->reduce($change, $this->usualTimes($schedules))->reject(
            fn (array $time) => $time['description'] === ActivityTypeDescription::AdorationChapel->label() ? $this->closesAdorationChapels() : $isHidden
        );

        return $close->reduce($change, $times)->map(fn (array $time) => [
            'church' => $church->only('name', 'code_name', 'city', 'district'),
            'occasion' => null,
            ...Arr::except($time, 'usual_time'),
        ])->all();
    }

    /**
     * The ones for a season replace the others, and Holy Week replaces Lent.
     * Adoration chapels have their own hours, next to other adoration.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return Collection<int, non-empty-array<string, mixed>>
     */
    protected function usualTimes(Collection $schedules): Collection
    {
        return $schedules
            ->groupBy(fn (Schedule $schedule) => (int) $schedule->isAdorationChapel())
            ->flatMap(fn (Collection $schedules) => $schedules
                ->where(fn (Schedule $schedule) => $schedule->specificity() === $schedules->max->specificity())
                ->unique(fn (Schedule $schedule) => [$schedule->start_time, $schedule->language, $schedule->activity_type_description]))
            // Special days refer to a time by when it usually starts.
            ->map(fn (Schedule $schedule) => [...$schedule->toActivity(), 'usual_time' => $schedule->start_time]);
    }

    /**
     * @param  Collection<int, non-empty-array<string, mixed>>  $times
     * @return Collection<int, non-empty-array<string, mixed>>
     */
    protected function change(Collection $times, SpecialDay $specialDay, ActivityType $type): Collection
    {
        $added = $specialDay->addedActivities($type)->map(fn (array $time) => [
            ...$time,
            'usual_time' => $time['start_time'],
            'occasion' => match ($specialDay->kind) {
                SpecialDayKind::Feasts => $this->calendar->holidaysOn($this->date)->whereIn('slug', $specialDay->holiday_slugs)->first()?->name,
                SpecialDayKind::PublicHolidays => $this->calendar->publicHolidayOn($this->date),
                SpecialDayKind::Periods => null,
            },
        ]);

        return $specialDay->changeUsualTimes($times)
            // At the same time, the added one takes the place of the usual one.
            ->whereNotIn('start_time', $added->pluck('start_time'))
            ->concat($added);
    }

    /**
     * Whether visitors would see wrong times, because the church hasn't
     * entered its Mass times for this day off. No times are better.
     */
    protected function needsOtherTimes(Church $church): bool
    {
        return $this->calendar->isDayOffForFeast($this->date) && ! $this->specialDays->contains(
            fn (SpecialDay $specialDay) => $specialDay->isForHoliday($this->date) && $specialDay->isAbout($church, ActivityType::Mass)
        );
    }

    /**
     * Adoration chapels stay open on feasts, unless the feast closes them too.
     */
    protected function closesAdorationChapels(): bool
    {
        return $this->calendar->holidaysOn($this->date)->contains('closes_adoration_chapels', true);
    }
}
