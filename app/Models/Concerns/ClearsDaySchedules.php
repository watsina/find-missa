<?php

namespace App\Models\Concerns;

use App\Calendar\DaySchedule;

/**
 * Public search results are cached per day. Changing a record with this trait
 * clears them, so that visitors see the change in their next search.
 */
trait ClearsDaySchedules
{
    protected static function bootClearsDaySchedules(): void
    {
        static::saved(fn () => DaySchedule::clearCache());
        static::deleted(fn () => DaySchedule::clearCache());
    }
}
