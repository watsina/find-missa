<?php

namespace App\Models;

use App\Enums\Season;
use App\Casts\Timecast;
use App\Enums\DayPattern;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use App\Calendar\CountryCalendar;
use App\Enums\ActivityTypeDescription;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Something that happens at a church, such as "Mass on weekdays at 07:00".
 *
 * The day pattern says when it happens, and which of these fields it uses:
 * - specific and monthly-nth: days_of_week, and week_of_month
 * - public-holiday: days_of_week, or Monday to Friday if that's empty
 * - feast: holiday_slug, and year if it's for one year only
 * - date: date
 *
 * Everything except a single date can also be limited to a season, or to the
 * time between effective_from and effective_until.
 */
class Schedule extends BaseModel
{
    use ClearsDaySchedules;

    /** @use HasFactory<\Database\Factories\ScheduleFactory> */
    use HasFactory;

    protected $attributes = [
        'replaces_regular' => true,
    ];

    protected $casts = [
        'type' => ActivityType::class,
        'activity_type_description' => ActivityTypeDescription::class,
        'start_time' => Timecast::class,
        'end_time' => Timecast::class,
        'day_pattern' => DayPattern::class,
        'days_of_week' => 'array',
        'date' => 'immutable_date:Y-m-d',
        'replaces_regular' => 'boolean',
        'season' => Season::class,
        'effective_from' => 'immutable_date:Y-m-d',
        'effective_until' => 'immutable_date:Y-m-d',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $schedule) {
            // Monday to Friday is the same as weekdays, for example.
            if ($schedule->day_pattern === DayPattern::Specific) {
                $schedule->day_pattern = DayPattern::forDays($schedule->days_of_week);
            }

            $schedule->clearUnusedFields();
        });
    }

    /**
     * Keep only the fields that the day pattern uses.
     */
    private function clearUnusedFields(): void
    {
        foreach (['days_of_week', 'week_of_month', 'holiday_slug', 'year', 'date'] as $field) {
            if (! in_array($field, $this->day_pattern->fields())) {
                $this->{$field} = null;
            }
        }

        if ($this->day_pattern === DayPattern::Date) {
            $this->fill(['season' => null, 'effective_from' => null, 'effective_until' => null]);
        }
    }

    /**
     * @return BelongsTo<Church, $this>
     */
    public function church(): BelongsTo
    {
        return $this->belongsTo(Church::class);
    }

    public function occursOn(CarbonImmutable $date, CountryCalendar $calendar): bool
    {
        return ! $this->effective_from?->gt($date)
            && ! $this->effective_until?->lt($date)
            && $this->day_pattern->occursOn($date, $this, $calendar)
            && ($this->season === null || $this->season->includes($date, $calendar));
    }

    /**
     * Whether it will never happen again.
     */
    public function hasPassed(CarbonImmutable $today, CountryCalendar $calendar): bool
    {
        $lastDay = $this->date
            ?? ($this->year ? $calendar->dateOf($this->holiday_slug, $this->year) : null)
            ?? $this->effective_until;

        return $lastDay !== null && $lastDay->lt($today);
    }

    /**
     * Get the next date of a feast, or the date of a schedule for a single date.
     */
    public function nextDate(CarbonImmutable $today, CountryCalendar $calendar): ?CarbonImmutable
    {
        if ($this->holiday_slug === null || $this->year) {
            return $this->year ? $calendar->dateOf($this->holiday_slug, $this->year) : $this->date;
        }

        $thisYear = $calendar->dateOf($this->holiday_slug, $today->year);

        return $thisYear?->lt($today) ? $calendar->dateOf($this->holiday_slug, $today->year + 1) : $thisYear;
    }

    /**
     * Whether another schedule of the same church would be a duplicate.
     */
    public function isSameAs(self $other): bool
    {
        $identity = fn (self $schedule) => [
            ...$schedule->only(
                'activity_type_description', 'start_time', 'language', 'day_pattern', 'week_of_month',
                'date', 'holiday_slug', 'year', 'season', 'effective_from', 'effective_until',
            ),
            'days_of_week' => DayPattern::sortDays($schedule->days_of_week ?? []),
        ];

        return $identity($this) == $identity($other);
    }

    /**
     * Describe when it happens, such as "Friday in Lent".
     */
    public function describeDays(CountryCalendar $calendar): string
    {
        return $this->day_pattern->describe($this, $calendar)
            .($this->season ? " in {$this->season->label()}" : '');
    }

    /**
     * Its place in a timetable, for sorting: from general to special, then by
     * day and time. Feasts are in the order of this year's calendar.
     *
     * @return array<int, mixed>
     */
    public function timetableOrder(CountryCalendar $calendar): array
    {
        $date = $this->holiday_slug ? $calendar->dateOf($this->holiday_slug, $this->year ?? now()->year) : $this->date;
        $firstDay = DayPattern::sortDays($this->days_of_week ?? [])[0] ?? null;

        return [
            $this->specificity(),
            $this->day_pattern->order(),
            $date?->toDateString() ?? '',
            array_search($firstDay, DayPattern::DAYS),
            // Keeps the times of the same days together.
            $this->describeDays($calendar),
            $this->start_time,
        ];
    }

    public function isAdorationChapel(): bool
    {
        return $this->activity_type_description === ActivityTypeDescription::AdorationChapel;
    }

    /**
     * Feasts and single dates are entered on purpose for that day, so nothing
     * cancels or moves them. Everything else is part of the usual timetable.
     */
    public function isRegular(): bool
    {
        return ! in_array($this->day_pattern, [DayPattern::Feast, DayPattern::Date]);
    }

    /**
     * How specific a schedule is. On any day, the most specific timetable
     * replaces the others (see DaySchedule).
     */
    public function specificity(): int
    {
        return match ($this->day_pattern) {
            DayPattern::Date => 6,
            DayPattern::Feast => $this->year ? 5 : 4,
            DayPattern::PublicHoliday => 3,
            default => match ($this->season) {
                Season::HolyWeek => 2,
                null => 0,
                default => 1,
            },
        };
    }
}
