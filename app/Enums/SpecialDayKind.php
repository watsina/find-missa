<?php

namespace App\Enums;

/**
 * Which days a special day is about.
 */
enum SpecialDayKind: string
{
    case PublicHolidays = 'public-holidays';
    case Feasts = 'feasts';
    case Periods = 'periods';
}
