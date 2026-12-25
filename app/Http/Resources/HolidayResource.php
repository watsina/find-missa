<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Holiday
 */
class HolidayResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(
                'id', 'name', 'slug', 'description', 'type', 'fixed_month', 'fixed_day', 'easter_offset_days', 'computation_rule',
                'liturgical_color', 'is_holy_day_of_obligation', 'is_observed', 'suppresses_regular_schedule', 'closes_adoration_chapels',
            ),
            'is_shared' => $this->isShared(),
            'is_customised' => $this->isCustomised(),
            'date' => $this->dateIn($request->integer('year', now()->year))?->toDateString(),
        ];
    }
}
