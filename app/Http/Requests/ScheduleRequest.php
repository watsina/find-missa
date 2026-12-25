<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Enums\Season;
use App\Models\Holiday;
use App\Enums\DayPattern;
use Illuminate\Validation\Rule;
use App\Enums\ActivityTypeDescription;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            // This also decides whether it's Mass, confession or adoration.
            'activity_type_description' => ['required', Rule::enum(ActivityTypeDescription::class)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required_if:activity_type_description,adoration-chapel', 'nullable', 'date_format:H:i', 'after:start_time'],
            'language' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],

            // The model clears the fields that the day pattern doesn't use.
            'day_pattern' => ['required', Rule::enum(DayPattern::class)],
            'days_of_week' => ['required_if:day_pattern,specific,monthly-nth', 'nullable', 'array'],
            'days_of_week.*' => [Rule::in(DayPattern::DAYS)],
            'week_of_month' => ['required_if:day_pattern,monthly-nth', 'nullable', Rule::in(array_keys(DayPattern::WEEKS))],
            'date' => ['required_if:day_pattern,date', 'nullable', 'date_format:Y-m-d'],
            'holiday_slug' => ['required_if:day_pattern,feast', 'nullable', Rule::in(Holiday::availableTo(Team::currentId())->pluck('slug'))],
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'replaces_regular' => ['boolean'],

            'season' => ['nullable', Rule::enum(Season::class)],
            'effective_from' => ['nullable', 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required_if' => 'This field is required.',
            'end_time.after' => 'The end time must be after the start time.',
            'effective_until.after_or_equal' => 'The last day can\'t be before the first day.',
        ];
    }

    /**
     * Get the values to save.
     *
     * @return array<string, mixed>
     */
    public function schedule(): array
    {
        $description = $this->enum('activity_type_description', ActivityTypeDescription::class);

        return [...$this->validated(), 'type' => $description->type()];
    }
}
