<?php

namespace App\Models;

use App\Enums\DayPattern;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use App\Enums\ScheduleScope;
use App\Enums\SpecialDayKind;
use App\Calendar\CountryCalendar;
use Illuminate\Support\Collection;
use App\Enums\ActivityTypeDescription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Days on which a church, or a whole diocese, doesn't follow its usual times.
 * For example "no Mass at 13:00 on public holidays".
 *
 * The kind says which days, and which of these fields it uses:
 * - public-holidays: none. From Monday to Friday, unless days_of_week is set
 * - feasts: holiday_slugs, every year
 * - periods: periods, each with a start and an end date
 *
 * What changes:
 * - replaces_usual: none of the usual times take place. Otherwise only the
 *   cancelled_times don't, and the moved_times have another time.
 * - added_times take place as well, in both cases.
 *
 * All of this is only about one type of activity, or about all if it's empty.
 *
 * @phpstan-type AddedTime array{activity_type_description: string, start_time: string, end_time?: ?string, language?: ?string, note?: ?string}
 *
 * @property ?array<int, array{start: string, end: string}> $periods
 * @property ?array<int, string> $cancelled_times
 * @property ?array<int, array{from: string, to: string}> $moved_times
 * @property ?array<int, AddedTime> $added_times
 */
class SpecialDay extends BaseModel
{
    use ClearsDaySchedules;

    /** @use HasFactory<\Database\Factories\SpecialDayFactory> */
    use HasFactory;

    protected $casts = [
        'scope_type' => ScheduleScope::class,
        'activity_type' => ActivityType::class,
        'kind' => SpecialDayKind::class,
        'holiday_slugs' => 'array',
        'periods' => 'array',
        'days_of_week' => 'array',
        'replaces_usual' => 'boolean',
        'cancelled_times' => 'array',
        'moved_times' => 'array',
        'added_times' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Keep only the fields that the choices use, and the periods in order.
        static::saving(function (self $specialDay) {
            if ($specialDay->kind !== SpecialDayKind::Feasts) {
                $specialDay->holiday_slugs = null;
            }

            $specialDay->periods = $specialDay->kind === SpecialDayKind::Periods
                ? collect($specialDay->periods)->sortBy('start')->values()->all()
                : null;

            if ($specialDay->replaces_usual) {
                $specialDay->fill(['cancelled_times' => null, 'moved_times' => null]);
            }
        });
    }

    /**
     * The church or diocese that it's for.
     *
     * @return MorphTo<Model, $this>
     */
    public function place(): MorphTo
    {
        return $this->morphTo(type: 'scope_type', id: 'scope_id');
    }

    /**
     * Get the ones of a church, and of its diocese.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forChurch(Builder $query, Church $church): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where('scope_type', ScheduleScope::Church)->where('scope_id', $church->id))
            ->orWhere(fn (Builder $query) => $query->where('scope_type', ScheduleScope::Diocese)->where('scope_id', $church->diocese_id)));
    }

    public function coversDay(CarbonImmutable $date, CountryCalendar $calendar): bool
    {
        // Otherwise "no Mass at 07:00" would also cancel it on a Sunday that is a public holiday.
        $days = $this->days_of_week ?: ($this->kind === SpecialDayKind::PublicHolidays ? DayPattern::WORKING_DAYS : DayPattern::DAYS);

        return in_array($date->dayName, $days) && match ($this->kind) {
            SpecialDayKind::PublicHolidays => $calendar->publicHolidayOn($date) !== null,
            SpecialDayKind::Feasts => $calendar->holidaysOn($date)->pluck('slug')->intersect($this->holiday_slugs)->isNotEmpty(),
            SpecialDayKind::Periods => $this->periodOn($date) !== null,
        };
    }

    public function isAbout(Church $church, ActivityType $type): bool
    {
        return $this->scope_id === ($this->scope_type === ScheduleScope::Church ? $church->id : $church->diocese_id)
            && in_array($this->activity_type, [null, $type]);
    }

    /**
     * For sorting, when several cover the same day. The last one has the last
     * word: longer periods come first, then public holidays, then feasts, then
     * single dates. For the same days, new times come after cancelled ones.
     *
     * @return array<int, int|bool>
     */
    public function priority(CarbonImmutable $date): array
    {
        $length = $this->kind === SpecialDayKind::Periods ? $this->lengthOf($this->periodOn($date)) : 0;

        $rank = match (true) {
            $this->kind === SpecialDayKind::PublicHolidays => 1,
            $this->kind === SpecialDayKind::Feasts => 2,
            $length === 1 => 3,
            default => 0,
        };

        return [$rank, -$length, (bool) $this->added_times];
    }

    /**
     * Whether it says what happens on the holiday on this date. Longer periods,
     * such as student holidays, don't.
     */
    public function isForHoliday(CarbonImmutable $date): bool
    {
        return $this->priority($date)[0] >= 1;
    }

    public function isCloserThanFeast(CarbonImmutable $date): bool
    {
        return $this->priority($date)[0] >= 2;
    }

    /**
     * Cancel or move the usual times.
     *
     * @param  Collection<int, non-empty-array<string, mixed>>  $times
     * @return Collection<int, non-empty-array<string, mixed>>
     */
    public function changeUsualTimes(Collection $times): Collection
    {
        if ($this->replaces_usual) {
            return new Collection;
        }

        $moves = array_column($this->moved_times ?? [], 'to', 'from');

        return $times
            ->whereNotIn('usual_time', $this->cancelled_times ?? [])
            ->map(fn (array $time) => isset($moves[$time['usual_time']]) ? $this->move($time, $moves[$time['usual_time']]) : $time);
    }

    /**
     * Give a time its new start, and move its end by just as much.
     *
     * @param  non-empty-array<string, mixed>  $time
     * @return non-empty-array<string, mixed>
     */
    protected function move(array $time, string $newStart): array
    {
        $difference = CarbonImmutable::parse($time['start_time'])->diff($newStart);

        return [
            ...$time,
            'start_time' => $newStart,
            'end_time' => $time['end_time'] ? CarbonImmutable::parse($time['end_time'])->add($difference)->format('H:i') : null,
        ];
    }

    /**
     * Get the times that are only for these days, like the ones of a schedule.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function addedActivities(?ActivityType $type = null): Collection
    {
        return collect($this->added_times)
            ->map(fn (array $time) => new Schedule([
                ...$time,
                'type' => ActivityTypeDescription::from($time['activity_type_description'])->type(),
            ]))
            ->when($type, fn (Collection $schedules) => $schedules->where('type', $type))
            ->sortBy('start_time')
            ->map(fn (Schedule $schedule) => $schedule->toActivity())
            ->values();
    }

    /**
     * Describe which days, such as "4 January 2027 to 15 January 2027 (Monday)".
     */
    public function describeDays(CountryCalendar $calendar): string
    {
        $days = match ($this->kind) {
            SpecialDayKind::PublicHolidays => 'Public holidays',
            SpecialDayKind::Feasts => collect($this->holiday_slugs)->map($calendar->nameOf(...))->join(', ', ' and '),
            SpecialDayKind::Periods => collect($this->periods)->map($this->describePeriod(...))->join(', ', ' and '),
        };

        return $days.$this->describeDaysOfWeek();
    }

    /**
     * Describe what happens to the usual times, such as "No Mass at 13:00".
     */
    public function describeUsualTimes(): string
    {
        $activity = $this->activity_type ? ucfirst($this->activity_type->value) : null;

        if ($this->replaces_usual) {
            return match (true) {
                (bool) $this->added_times => 'Instead of the usual '.($activity ? "{$activity} times" : 'times'),
                default => $activity ? "No {$activity}" : 'Nothing takes place',
            };
        }

        $changes = collect($this->moved_times)->map(fn (array $move) => ($activity ? "{$activity} at " : '')."{$move['from']} moves to {$move['to']}");

        if ($this->cancelled_times) {
            $changes->prepend(($activity ? "No {$activity}" : 'Nothing').' at '.Arr::join($this->cancelled_times, ', ', ' and '));
        }

        return $changes->join(', ') ?: 'Next to the usual times';
    }

    /**
     * List when it is next: each period or feast, or the next public holiday.
     * Empty if it's over.
     *
     * @return array<int, array{label: string, date: ?string, starts: ?CarbonImmutable}>
     */
    public function comingDays(CarbonImmutable $today, CountryCalendar $calendar): array
    {
        $next = match ($this->kind) {
            SpecialDayKind::PublicHolidays => collect([$calendar->publicHolidaysFrom($today)->pluck('date')->first(fn (CarbonImmutable $date) => $this->coversDay($date, $calendar))])
                ->map(fn (?CarbonImmutable $date) => ['label' => 'Public holidays', 'date' => $date ? "Next: {$date->format('l j F Y')}" : null, 'starts' => $date]),

            SpecialDayKind::Feasts => collect($this->holiday_slugs)
                ->map(fn (string $slug) => ['label' => $calendar->nameOf($slug), 'starts' => $calendar->nextDateOf($slug, $today)])
                ->filter(fn (array $feast) => $feast['starts'] && $this->coversDay($feast['starts'], $calendar))
                ->map(fn (array $feast) => [...$feast, 'date' => $feast['starts']->format('l j F Y')]),

            SpecialDayKind::Periods => collect($this->periods)
                ->filter(fn (array $period) => $period['end'] >= $today->toDateString())
                ->map(fn (array $period) => [
                    'label' => $this->describePeriod($period),
                    'date' => null,
                    'starts' => $today->max($period['start']),
                ]),
        };

        return $next
            ->map(fn (array $day) => [...$day, 'label' => $day['label'].$this->describeDaysOfWeek()])
            ->sortBy('starts')
            ->values()
            ->all();
    }

    /**
     * @return ?array{start: string, end: string}
     */
    protected function periodOn(CarbonImmutable $date): ?array
    {
        return collect($this->periods)
            ->filter(fn (array $period) => $period['start'] <= $date->toDateString() && $period['end'] >= $date->toDateString())
            ->sortBy($this->lengthOf(...))
            ->first();
    }

    /**
     * @param  array{start: string, end: string}  $period
     */
    protected function lengthOf(array $period): int
    {
        return (int) CarbonImmutable::parse($period['start'])->diffInDays($period['end']) + 1;
    }

    /**
     * @param  array{start: string, end: string}  $period
     */
    protected function describePeriod(array $period): string
    {
        $start = CarbonImmutable::parse($period['start']);

        return $period['start'] === $period['end']
            ? $start->format('l j F Y')
            : "{$start->format('j F Y')} to ".CarbonImmutable::parse($period['end'])->format('j F Y');
    }

    protected function describeDaysOfWeek(): string
    {
        return $this->days_of_week ? ' ('.DayPattern::joinDays($this->days_of_week).')' : '';
    }
}
