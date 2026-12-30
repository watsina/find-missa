<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use App\Calendar\CountryCalendar;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SpecialDay
 */
class SpecialDayResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $calendar = CountryCalendar::current();

        return [
            ...$this->resource->only(
                'id', 'scope_type', 'scope_id', 'kind', 'holiday_slugs', 'periods', 'days_of_week', 'activity_type',
                'replaces_usual', 'cancelled_times', 'moved_times', 'added_times', 'reason', 'is_active',
            ),

            // To show it in a list.
            'days_label' => $this->describeDays($calendar),
            'usual_times_label' => $this->describeUsualTimes(),
            'activities' => $this->addedActivities(),
            'has_passed' => $this->comingDays(CarbonImmutable::today(), $calendar) === [],
        ];
    }
}
