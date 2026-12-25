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
    private const int DAYS_AHEAD = 60;

    private function __construct(
        private Church $church,
        private CountryCalendar $calendar,
        private CarbonImmutable $today,
    ) {}

    /**
     * @return array{timetable: array<int, mixed>, special_dates: array<int, mixed>, changes: array<int, mixed>, public_holidays: array<int, mixed>}
     */
    public static function for(Church $church): array
    {
        return (new self($church, CountryCalendar::for($church->team), CarbonImmutable::today()))->toArray();
    }

    /**
     * @return array{timetable: array<int, mixed>, special_dates: array<int, mixed>, changes: array<int, mixed>, public_holidays: array<int, mixed>}
     */
    private function toArray(): array
    {
        [$singleDates, $recurring] = $this->church->schedules()
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->reject(fn (Schedule $schedule) => $schedule->hasPassed($this->today, $this->calendar))
            ->partition(fn (Schedule $schedule) => $schedule->day_pattern === DayPattern::Date);

        return [
            'timetable' => collect(ActivityType::cases())
                ->map(fn (ActivityType $type) => [
                    'type' => $type->value,
                    'days' => $this->byDay($recurring->where('type', $type)->sortBy(
                        fn (Schedule $schedule) => [$schedule->specificity(), $schedule->day_pattern->order()]
                    )),
                ])
                ->all(),
            'special_dates' => $this->byDay($singleDates),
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
     * @param  Collection<int, Schedule>  $schedules
     * @return array<int, array{label: string, schedules: array<int, array<string, mixed>>}>
     */
    private function byDay(Collection $schedules): array
    {
        return $schedules
            ->groupBy(fn (Schedule $schedule) => $schedule->describeDays($this->calendar))
            ->map(fn (Collection $sameDays, string $label) => [
                'label' => $label,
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
