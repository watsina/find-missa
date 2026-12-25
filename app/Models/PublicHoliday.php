<?php

namespace App\Models;

use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * A day off work in one country and one year, such as Independence Day 2026.
 * Feasts of the Church are holidays instead (see Holiday).
 */
class PublicHoliday extends BaseModel
{
    use ClearsDaySchedules;

    /** @use HasFactory<\Database\Factories\PublicHolidayFactory> */
    use HasFactory;

    protected $casts = [
        'date' => 'immutable_date:Y-m-d',
        'is_tentative' => 'boolean',
        'is_cancelled' => 'boolean',
    ];
}
