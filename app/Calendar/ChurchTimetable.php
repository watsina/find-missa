<?php

namespace App\Calendar;

use App\Models\Church;
use App\Models\Schedule;
use App\Models\SpecialDay;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use App\Models\PublicHoliday;
use Illuminate\Support\Collection;

/**
 * Everything the public page of a church says about its times, as ready text.
 * Times that have passed are left out.
 */
class ChurchTimetable
{
    /** How soon a special day has to be, to show it above the usual times. */
    protected const int DAYS_COMING_UP = 14;

    private function __construct(
        protected Church $church,
        protected CountryCalendar $calendar,
        protected CarbonImmutable $today,
    ) {}

    /**
     * @return array{timetable: array<int, mixed>, coming_up: array<int, mixed>, special_days: array<int, mixed>, public_holidays: array<int, mixed>}
     */
    public static function for(Church $church): array
    {
        return (new self($church, CountryCalendar::for($church->team), CarbonImmutable::today()))->toArray();
    }

    /**
     * @return array{timetable: array<int, mixed>, coming_up: array<int, mixed>, special_days: array<int, mixed>, public_holidays: array<int, mixed>}
     */
    protected function toArray(): array
    {
        $schedules = $this->church->schedules
            ->reject(fn (Schedule $schedule) => $schedule->hasPassed($this->today))
            ->sortBy(fn (Schedule $schedule) => $schedule->timetableOrder());

        [$comingUp, $later] = collect($this->specialDays())->partition('is_coming_up');

        return [
            'timetable' => collect(ActivityType::cases())
                ->map(fn (ActivityType $type) => [
                    'type' => $type->value,
                    'days' => $this->byDay($schedules->where('type', $type)),
                ])
                ->all(),
            'coming_up' => $comingUp->values()->all(),
            'special_days' => $later->values()->all(),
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
    protected function byDay(Collection $schedules): array
    {
        return $schedules
            ->groupBy(fn (Schedule $schedule) => $schedule->describeDays())
            ->map(fn (Collection $sameDays, string $label) => [
                'label' => $label,
                'schedules' => $sameDays
                    ->map(fn (Schedule $schedule) => [...$schedule->toActivity(), 'period' => $this->period($schedule)])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Say when a schedule starts or ends, such as "until 31 January 2027".
     */
    protected function period(Schedule $schedule): ?string
    {
        return collect([
            $schedule->effective_from?->gt($this->today) ? "from {$schedule->effective_from->format('j F Y')}" : null,
            $schedule->effective_until ? "until {$schedule->effective_until->format('j F Y')}" : null,
        ])->filter()->join(' ') ?: null;
    }

    /**
     * List the special days by when they are next. Mass and confession on the
     * same day are two special days, but visitors see them as one.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function specialDays(): array
    {
        return SpecialDay::forChurch($this->church)
            ->where('is_active', true)
            ->get()
            ->flatMap(fn (SpecialDay $specialDay) => array_map(
                fn (array $day) => [...$day, 'special_day' => $specialDay],
                $specialDay->comingDays($this->today, $this->calendar),
            ))
            ->groupBy('label')
            ->map(fn (Collection $sameDays) => [
                ...Arr::except($sameDays->first(), 'special_day'),
                'is_coming_up' => (bool) $sameDays->first()['starts']?->lte($this->today->addDays(self::DAYS_COMING_UP)),
                'changes' => $sameDays->pluck('special_day')->map(fn (SpecialDay $specialDay) => [
                    'usual_times' => $specialDay->describeUsualTimes(),
                    'reason' => $specialDay->reason,
                    'schedules' => $specialDay->addedActivities()->all(),
                ])->all(),
            ])
            ->sortBy(fn (array $day) => $day['starts'] ?? CarbonImmutable::endOfTime())
            ->map(fn (array $day) => Arr::except($day, 'starts'))
            ->values()
            ->all();
    }
}
