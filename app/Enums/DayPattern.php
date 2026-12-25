<?php

namespace App\Enums;

use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use App\Calendar\CountryCalendar;

/**
 * When a schedule happens. This is the only place that decides it.
 */
enum DayPattern: string
{
    case Weekdays = 'weekdays';
    case Saturday = 'saturday';
    case Sunday = 'sunday';
    case Daily = 'daily';
    case Specific = 'specific';
    case MonthlyNth = 'monthly-nth';
    case PublicHoliday = 'public-holiday';
    case Feast = 'feast';
    case Date = 'date';

    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public const WORKING_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    public const WEEKS = [1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', self::LAST_WEEK => 'Last'];

    private const LAST_WEEK = 5;

    /**
     * Find the simplest pattern for a list of days.
     *
     * @param  array<int, string>  $days
     */
    public static function forDays(array $days): self
    {
        return match (self::sortDays($days)) {
            self::DAYS => self::Daily,
            self::WORKING_DAYS => self::Weekdays,
            ['Saturday'] => self::Saturday,
            ['Sunday'] => self::Sunday,
            default => self::Specific,
        };
    }

    /**
     * @param  array<int, string>  $days
     * @return array<int, string>
     */
    public static function sortDays(array $days): array
    {
        return array_values(array_intersect(self::DAYS, $days));
    }

    public function occursOn(CarbonImmutable $date, Schedule $schedule, CountryCalendar $calendar): bool
    {
        return match ($this) {
            self::Daily => true,
            self::Weekdays => $date->isWeekday(),
            self::Saturday => $date->isSaturday(),
            self::Sunday => $date->isSunday(),
            self::Specific => in_array($date->dayName, $schedule->days_of_week ?? []),
            self::MonthlyNth => in_array($date->dayName, $schedule->days_of_week ?? [])
                && $this->isInWeek($date, $schedule->week_of_month),
            self::PublicHoliday => in_array($date->dayName, $schedule->days_of_week ?? self::WORKING_DAYS)
                && $calendar->publicHolidayOn($date) !== null,
            self::Feast => in_array($schedule->year, [null, $date->year])
                && $calendar->holidaysOn($date)->contains('slug', $schedule->holiday_slug),
            self::Date => $date->isSameDay($schedule->date),
        };
    }

    /**
     * Get the fields of a schedule that say when it happens, for this pattern.
     *
     * @return array<int, string>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Specific, self::PublicHoliday => ['days_of_week'],
            self::MonthlyNth => ['days_of_week', 'week_of_month'],
            self::Feast => ['holiday_slug', 'year'],
            self::Date => ['date'],
            default => [],
        };
    }

    /**
     * Describe when a schedule happens, such as "First Friday of the month".
     */
    public function describe(Schedule $schedule, CountryCalendar $calendar): string
    {
        return match ($this) {
            self::Daily => 'Every day',
            self::Weekdays => 'Weekdays',
            self::Saturday => 'Saturday',
            self::Sunday => 'Sunday',
            self::Specific => self::joinDays($schedule->days_of_week ?? []),
            self::MonthlyNth => self::WEEKS[$schedule->week_of_month].' '.self::joinDays($schedule->days_of_week ?? []).' of the month',
            self::PublicHoliday => $schedule->days_of_week
                ? 'Public holidays ('.self::joinDays($schedule->days_of_week).')'
                : 'Public holidays',
            self::Feast => $calendar->nameOf($schedule->holiday_slug).($schedule->year ? " {$schedule->year}" : ''),
            self::Date => $schedule->date->format('l j F Y'),
        };
    }

    /**
     * The order in which a timetable lists them, from the start of the week.
     */
    public function order(): int
    {
        return array_search($this, [
            self::Daily, self::Weekdays, self::Specific, self::Saturday, self::Sunday,
            self::MonthlyNth, self::PublicHoliday, self::Feast, self::Date,
        ]);
    }

    private function isInWeek(CarbonImmutable $date, int $week): bool
    {
        return $week === self::LAST_WEEK
            ? ! $date->addWeek()->isSameMonth($date)
            : $date->weekOfMonth === $week;
    }

    /**
     * Join days, such as "Monday to Thursday" or "Tuesday and Friday".
     *
     * @param  array<int, string>  $days
     */
    public static function joinDays(array $days): string
    {
        $days = self::sortDays($days);
        $firstDay = array_search($days[0] ?? null, self::DAYS);

        return count($days) > 2 && $days === array_slice(self::DAYS, $firstDay, count($days))
            ? "{$days[0]} to ".end($days)
            : Arr::join($days, ', ', ' and ');
    }

    /**
     * Used by the old schedule classes only.
     */
    public function label(): string
    {
        return match ($this) {
            self::Weekdays => 'Weekdays (Mon-Fri)',
            self::Specific => 'Specific Days',
            default => $this->name,
        };
    }
}
