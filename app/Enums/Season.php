<?php

namespace App\Enums;

use App\Calendar\Easter;
use Carbon\CarbonImmutable;
use App\Calendar\CountryCalendar;

/**
 * A season of the Church's year. The dates are calculated for any year, so a
 * schedule added for Lent applies every Lent.
 */
enum Season: string
{
    case Advent = 'advent';
    case Christmas = 'christmas';
    case Lent = 'lent';
    case HolyWeek = 'holy-week';
    case Easter = 'easter';
    case OrdinaryTime = 'ordinary-time';

    public function label(): string
    {
        return match ($this) {
            self::Advent => 'Advent',
            self::Christmas => 'the Christmas season',
            self::Lent => 'Lent',
            self::HolyWeek => 'Holy Week',
            self::Easter => 'the Easter season',
            self::OrdinaryTime => 'Ordinary Time',
        };
    }

    /**
     * Holy Week overlaps with Lent. Every other day is in exactly one season.
     */
    public function includes(CarbonImmutable $date, CountryCalendar $calendar): bool
    {
        $easter = Easter::sunday($date->year);
        $christmas = CarbonImmutable::create($date->year, 12, 25);

        return match ($this) {
            // Advent starts on the fourth Sunday before Christmas.
            self::Advent => $date->between($christmas->previous('Sunday')->subWeeks(3), $christmas->subDay()),
            self::Christmas => $date->gte($christmas) || $date->lte($this->baptismOfTheLord($calendar, $date->year)),
            self::Lent => $date->between($easter->subDays(46), $easter->subDays(3)),
            self::HolyWeek => $date->between($easter->subDays(7), $easter->subDay()),
            self::Easter => $date->between($easter, $easter->addDays(49)),
            self::OrdinaryTime => collect(self::cases())
                ->reject(fn (self $season) => $season === self::OrdinaryTime)
                ->doesntContain(fn (self $season) => $season->includes($date, $calendar)),
        };
    }

    /**
     * The Christmas season ends on the Sunday after Epiphany. Where Epiphany
     * itself is on Sunday 7 or 8 January, it ends on the next day instead.
     */
    protected function baptismOfTheLord(CountryCalendar $calendar, int $year): CarbonImmutable
    {
        $epiphany = $calendar->dateOf('epiphany', $year) ?? CarbonImmutable::create($year, 1, 6);

        return $epiphany->isSunday() && $epiphany->day >= 7
            ? $epiphany->addDay()
            : $epiphany->next('Sunday');
    }
}
