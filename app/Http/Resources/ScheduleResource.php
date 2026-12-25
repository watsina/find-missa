<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use App\Calendar\CountryCalendar;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Schedule
 */
class ScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $calendar = CountryCalendar::current();

        return [
            ...$this->resource->only(
                'id', 'type', 'activity_type_description', 'start_time', 'end_time', 'language', 'note',
                'day_pattern', 'days_of_week', 'week_of_month', 'holiday_slug', 'year', 'replaces_regular', 'season',
            ),
            'date' => $this->date?->toDateString(),
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_until' => $this->effective_until?->toDateString(),

            // To show it in a list.
            'days_label' => $this->describeDays($calendar),
            'activity_label' => $this->activity_type_description->label(),
            'has_passed' => $this->hasPassed(CarbonImmutable::today(), $calendar),
        ];
    }
}
