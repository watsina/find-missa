<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Attributes\Scope;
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

    /**
     * Get the years that nobody added public holidays for yet. Next year counts
     * from October, when most countries have announced their dates.
     *
     * @return array<int, int>
     */
    public static function missingYears(): array
    {
        return collect([today()->year, today()->addMonths(3)->year])
            ->unique()
            ->reject(fn (int $year) => self::whereYear('date', $year)->exists())
            ->values()
            ->all();
    }

    /**
     * Holidays of the next 30 days whose date can still change, such as Eid.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unconfirmedSoon(Builder $query): void
    {
        $query->where('is_tentative', true)
            ->where('is_cancelled', false)
            ->whereBetween('date', [today()->toDateString(), today()->addDays(30)->toDateString()])
            ->orderBy('date');
    }
}
