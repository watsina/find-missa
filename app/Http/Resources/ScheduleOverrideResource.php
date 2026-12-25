<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Calendar\CountryCalendar;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ScheduleOverride
 */
class ScheduleOverrideResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(
                'id', 'scope_type', 'scope_id', 'name', 'reason', 'holiday_slugs', 'days_of_week',
                'action', 'activity_type', 'target_times', 'replacement_times', 'is_active',
            ),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),

            // To show it in a list.
            'days_label' => $this->describeDays(CountryCalendar::current()),
            'change_label' => $this->describeChange(),
        ];
    }
}
