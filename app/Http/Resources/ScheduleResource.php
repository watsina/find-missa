<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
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
        return [
            ...$this->resource->only(
                'id', 'type', 'activity_type_description', 'start_time', 'end_time', 'language', 'note',
                'day_pattern', 'days_of_week', 'week_of_month', 'season',
            ),
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_until' => $this->effective_until?->toDateString(),

            // To show it in a list.
            'days_label' => $this->describeDays(),
            'activity_label' => $this->activity_type_description->label(),
            'has_passed' => $this->hasPassed(CarbonImmutable::today()),
        ];
    }
}
