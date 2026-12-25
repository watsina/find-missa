<?php

namespace App\Calendar;

use App\Models\Team;
use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Models\SubParish;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use App\Models\ScheduleOverride;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Works out everything that happens in a country on one day.
 *
 * The whole day is calculated in memory from a few queries, then cached.
 * Searches only filter the result.
 */
class DaySchedule
{
    private const string VERSION_KEY = 'day-schedule:version';

    /**
     * @param  Collection<int, ScheduleOverride>  $overrides  The ones that apply on this day.
     */
    private function __construct(
        private CarbonImmutable $date,
        private CountryCalendar $calendar,
        private Collection $overrides,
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
    private static function calculate(Team $team, CarbonImmutable $date): array
    {
        $calendar = CountryCalendar::for($team);

        $overrides = ScheduleOverride::whereBelongsTo($team)
            ->where('is_active', true)
            ->get()
            ->filter(fn (ScheduleOverride $override) => $override->coversDay($date, $calendar));

        return [
            'holidays' => $calendar->holidaysOn($date)
                ->map->only('name', 'description', 'is_holy_day_of_obligation', 'liturgical_color')
                ->all(),
            'public_holiday' => $calendar->publicHolidayOn($date),
            'activities' => (new self($date, $calendar, $overrides))->activities($team),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activities(Team $team): array
    {
        $churches = Church::whereBelongsTo($team)
            ->with(['parishable' => fn (MorphTo $parishable) => $parishable->morphWith([SubParish::class => ['parish']])])
            ->get()
            ->keyBy('id');

        return Schedule::whereBelongsTo($team)
            ->where(fn ($query) => $query->whereNull('date')->orWhereDate('date', $this->date))
            ->get()
            ->filter(fn (Schedule $schedule) => $schedule->occursOn($this->date, $this->calendar))
            ->each(fn (Schedule $schedule) => $schedule->setRelation('church', $churches[$schedule->church_id]))
            ->groupBy(fn (Schedule $schedule) => implode('|', [$schedule->church_id, $schedule->type->value, $schedule->isAdorationChapel()]))
            ->flatMap($this->timetable(...))
            ->map($this->toActivity(...))
            ->sortBy([['start_time', 'asc'], ['church.name', 'asc']])
            ->values()
            ->all();
    }

    /**
     * Choose what happens from the schedules of one type at one church.
     *
     * The most specific timetable replaces the others: a feast, then a public
     * holiday, then a season, then the regular one. Feast schedules can also
     * be added next to the others, and single dates always are.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return Collection<int, Schedule>
     */
    private function timetable(Collection $schedules): Collection
    {
        // Feast schedules for one year replace the ones for every year.
        $feasts = $schedules->where('day_pattern', DayPattern::Feast)
            ->groupBy('holiday_slug')
            ->flatMap(fn (Collection $feast) => $this->mostSpecific($feast));

        $regular = $feasts->contains('replaces_regular', true) || $this->isHiddenByFeast($schedules->first())
            ? new Collection
            : $this->mostSpecific($schedules->filter->isRegular())
                ->map($this->applyOverrides(...))
                ->filter();

        return $schedules->where('day_pattern', DayPattern::Date)
            ->concat($feasts)
            ->concat($regular)
            ->groupBy('start_time')
            // At the same time, a more specific entry replaces the usual one.
            ->flatMap(fn (Collection $sameTime) => $this->mostSpecific($sameTime)->unique(
                fn (Schedule $schedule) => [$schedule->language, $schedule->activity_type_description]
            ));
    }

    /**
     * @param  Collection<int, Schedule>  $schedules
     * @return Collection<int, Schedule>
     */
    private function mostSpecific(Collection $schedules): Collection
    {
        return $schedules
            ->groupBy(fn (Schedule $schedule) => $schedule->specificity())
            ->sortKeysDesc()
            ->first() ?? new Collection;
    }

    /**
     * Some feasts, such as Good Friday, have no regular activities at all.
     * Adoration chapels stay open, unless the feast closes them too.
     */
    private function isHiddenByFeast(Schedule $schedule): bool
    {
        return $this->calendar->holidaysOn($this->date)->contains(
            fn (Holiday $holiday) => $schedule->isAdorationChapel()
                ? $holiday->closes_adoration_chapels
                : $holiday->suppresses_regular_schedule
        );
    }

    /**
     * Cancel or move a schedule. Returns null when it's cancelled.
     */
    private function applyOverrides(Schedule $schedule): ?Schedule
    {
        $overrides = $this->overrides->filter(fn (ScheduleOverride $override) => $override->affects($schedule));

        if ($overrides->contains(fn (ScheduleOverride $override) => $override->cancels())) {
            return null;
        }

        return $overrides->reduce(fn (Schedule $schedule, ScheduleOverride $override) => $override->move($schedule), $schedule);
    }

    /**
     * @return array<string, mixed>
     */
    private function toActivity(Schedule $schedule): array
    {
        return [
            'church' => $schedule->church->only('name', 'code_name', 'city', 'district'),
            'type' => $schedule->type->value,
            'description' => $schedule->activity_type_description->label(),
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->type === ActivityType::Mass ? null : $schedule->end_time,
            'language' => $schedule->language,
            'note' => $schedule->note,
            'occasion' => match ($schedule->day_pattern) {
                DayPattern::Feast => $this->calendar->nameOf($schedule->holiday_slug),
                DayPattern::PublicHoliday => $this->calendar->publicHolidayOn($this->date),
                default => null,
            },
            'is_unconfirmed' => $this->isUnconfirmed($schedule),
        ];
    }

    /**
     * On a public holiday, a church that hasn't entered times for public
     * holidays may not follow its usual ones.
     */
    private function isUnconfirmed(Schedule $schedule): bool
    {
        return $this->calendar->publicHolidayOn($this->date) !== null
            && $this->date->isWeekday()
            && $schedule->isRegular()
            && $schedule->day_pattern !== DayPattern::PublicHoliday;
    }
}
