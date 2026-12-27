<?php

namespace App\Calendar;

use App\Models\Church;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use App\Models\PublicHoliday;
use App\Models\ScheduleOverride;
use Illuminate\Support\Collection;

/**
 * Everything the public page of a church says about its times, as ready text.
 * Times that have passed are left out.
 */
class ChurchTimetable
{
    /** How soon a holiday or single date has to be, to show it above the usual times. */
    private const int DAYS_COMING_UP = 14;

    private const int DAYS_AHEAD = 60;

    private function __construct(
        private Church $church,
        private CountryCalendar $calendar,
        private CarbonImmutable $today,
    ) {}

    /**
     * @return array{timetable: array<int, mixed>, coming_up: array<int, mixed>, holidays: array<int, mixed>, changes: array<int, mixed>, public_holidays: array<int, mixed>}
     */
    public static function for(Church $church): array
    {
        return (new self($church, CountryCalendar::for($church->team), CarbonImmutable::today()))->toArray();
    }

    /**
     * @return array{timetable: array<int, mixed>, coming_up: array<int, mixed>, holidays: array<int, mixed>, changes: array<int, mixed>, public_holidays: array<int, mixed>}
     */
    private function toArray(): array
    {
        [$usual, $special] = $this->church->schedules
            ->sortBy(fn (Schedule $schedule) => $schedule->timetableOrder($this->calendar))
            ->reject(fn (Schedule $schedule) => $schedule->hasPassed($this->today, $this->calendar))
            ->partition(fn (Schedule $schedule) => $schedule->isRegular());

        [$comingUp, $holidays] = $this->byNextDate($special)
            ->partition(fn (Schedule $schedule) => $this->nextDate($schedule)->lte($this->today->addDays(self::DAYS_COMING_UP)));

        return [
            'timetable' => collect(ActivityType::cases())
                ->map(fn (ActivityType $type) => [
                    'type' => $type->value,
                    'days' => $this->byDay($usual->where('type', $type)),
                ])
                ->all(),
            'coming_up' => $this->byDay($comingUp),
            'holidays' => $this->byDay($holidays),
            'changes' => $this->changes(),
            'public_holidays' => $this->calendar->publicHolidaysFrom($this->today)
                ->take(3)
                ->map(fn (PublicHoliday $holiday) => [
                    'name' => $holiday->name,
                    'date' => $holiday->date->format('l j F Y'),
                    'is_tentative' => $holiday->is_tentative,
                ])
                ->all(),
        ];
    }

    /**
     * Sort feasts and single dates by when they are next. As on the day itself,
     * the times for one year replace the ones for every year.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return Collection<int, Schedule>
     */
    private function byNextDate(Collection $schedules): Collection
    {
        return $schedules
            ->filter(fn (Schedule $schedule) => ($date = $this->nextDate($schedule)) && $schedule->occursOn($date, $this->calendar))
            ->reject(fn (Schedule $schedule) => $schedule->day_pattern === DayPattern::Feast
                && $schedule->year === null
                && $schedules->contains(fn (Schedule $other) => $other->holiday_slug === $schedule->holiday_slug
                    && $other->type === $schedule->type
                    && $other->year === $this->nextDate($schedule)->year))
            ->sortBy(fn (Schedule $schedule) => $this->nextDate($schedule)->toDateString());
    }

    private function nextDate(Schedule $schedule): ?CarbonImmutable
    {
        return $schedule->nextDate($this->today, $this->calendar);
    }

    /**
     * @param  Collection<int, Schedule>  $schedules
     * @return array<int, array{label: string, date: ?string, schedules: array<int, array<string, mixed>>}>
     */
    private function byDay(Collection $schedules): array
    {
        return $schedules
            ->groupBy(fn (Schedule $schedule) => $schedule->describeDays($this->calendar))
            ->map(fn (Collection $sameDays, string $label) => [
                'label' => $label,
                // The label of a single date already says it.
                'date' => $sameDays->first()->holiday_slug ? $this->nextDate($sameDays->first())->format('l j F Y') : null,
                'schedules' => $sameDays->map(fn (Schedule $schedule) => [
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->type === ActivityType::Mass ? null : $schedule->end_time,
                    'description' => $schedule->activity_type_description->label(),
                    'language' => $schedule->language,
                    'note' => $schedule->note,
                    'period' => $this->period($schedule),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Say when a schedule starts or ends, such as "until 31 January 2027".
     */
    private function period(Schedule $schedule): ?string
    {
        return collect([
            $schedule->effective_from?->gt($this->today) ? "from {$schedule->effective_from->format('j F Y')}" : null,
            $schedule->effective_until ? "until {$schedule->effective_until->format('j F Y')}" : null,
        ])->filter()->join(' ') ?: null;
    }

    /**
     * @return array<int, array{days: string, change: string, reason: ?string}>
     */
    private function changes(): array
    {
        return ScheduleOverride::query()
            ->where('is_active', true)
            ->applicableToChurch($this->church, $this->church->diocese_id)
            ->where(fn ($query) => $query
                ->whereNotNull('holiday_slugs')
                ->orWhere(fn ($query) => $query
                    ->whereDate('end_date', '>=', $this->today)
                    ->whereDate('start_date', '<=', $this->today->addDays(self::DAYS_AHEAD))))
            ->orderBy('start_date')
            ->get()
            ->map(fn (ScheduleOverride $override) => [
                'days' => $override->describeDays($this->calendar),
                'change' => $override->describeChange(),
                'reason' => $override->reason,
            ])
            ->all();
    }
}
