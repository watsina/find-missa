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
 * One of the usual times of a church, such as "Mass on weekdays at 07:00".
 * Other times on holidays or certain dates are special days instead.
 *
 * The day pattern says on which days it happens. Some patterns also use
 * days_of_week and week_of_month. It can be limited to a season, or to the
 * time between effective_from and effective_until.
 */
class Schedule extends BaseModel
{
    use ClearsDaySchedules;

    /** @use HasFactory<\Database\Factories\ScheduleFactory> */
    use HasFactory;

    protected $casts = [
        'type' => ActivityType::class,
        'activity_type_description' => ActivityTypeDescription::class,
        'start_time' => Timecast::class,
        'end_time' => Timecast::class,
        'day_pattern' => DayPattern::class,
        'days_of_week' => 'array',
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
    protected function clearUnusedFields(): void
    {
        foreach (['days_of_week', 'week_of_month'] as $field) {
            if (! in_array($field, $this->day_pattern->fields())) {
                $this->{$field} = null;
            }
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
            && $this->day_pattern->occursOn($date, $this)
            && ($this->season === null || $this->season->includes($date, $calendar));
    }

    /**
     * Whether it will never happen again.
     */
    public function hasPassed(CarbonImmutable $today): bool
    {
        return (bool) $this->effective_until?->lt($today);
    }

    /**
     * Whether another schedule of the same church would be a duplicate.
     */
    public function isSameAs(self $other): bool
    {
        $identity = fn (self $schedule) => [
            ...$schedule->only(
                'activity_type_description', 'start_time', 'language', 'day_pattern', 'week_of_month',
                'season', 'effective_from', 'effective_until',
            ),
            'days_of_week' => DayPattern::sortDays($schedule->days_of_week ?? []),
        ];

        return $identity($this) == $identity($other);
    }

    /**
     * Describe when it happens, such as "Friday in Lent".
     */
    public function describeDays(): string
    {
        return $this->day_pattern->describe($this)
            .($this->season ? " in {$this->season->label()}" : '');
    }

    /**
     * Its place in a timetable, for sorting: the usual times before the ones
     * for a season, then by day and time.
     *
     * @return array<int, mixed>
     */
    public function timetableOrder(): array
    {
        $firstDay = DayPattern::sortDays($this->days_of_week ?? [])[0] ?? null;

        return [
            $this->specificity(),
            $this->day_pattern->order(),
            array_search($firstDay, DayPattern::DAYS),
            // Keeps the times of the same days together.
            $this->describeDays(),
            $this->start_time,
        ];
    }

    /**
     * How specific a schedule is. On any day, the most specific ones replace
     * the others (see DaySchedule).
     */
    public function specificity(): int
    {
        return match ($this->season) {
            Season::HolyWeek => 2,
            null => 0,
            default => 1,
        };
    }

    public function isAdorationChapel(): bool
    {
        return $this->activity_type_description === ActivityTypeDescription::AdorationChapel;
    }

    /**
     * Get what visitors see.
     *
     * @return array<string, mixed>
     */
    public function toActivity(): array
    {
        return [
            'type' => $this->type->value,
            'description' => $this->activity_type_description->label(),
            'start_time' => $this->start_time,
            // Nobody needs to know when a Mass ends.
            'end_time' => $this->type === ActivityType::Mass ? null : $this->end_time,
            'language' => $this->language,
            'note' => $this->note,
        ];
    }
}
