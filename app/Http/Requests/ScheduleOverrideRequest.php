<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Models\Holiday;
use App\Enums\DayPattern;
use App\Enums\ActivityType;
use App\Rules\ExistsInTeam;
use App\Enums\ScheduleScope;
use App\Enums\ScheduleAction;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleOverrideRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $scope = $this->enum('scope_type', ScheduleScope::class) ?? ScheduleScope::Church;

        return [
            'scope_type' => ['required', Rule::enum(ScheduleScope::class)],
            'scope_id' => ['required', 'integer', new ExistsInTeam($scope->modelClass())],
            'name' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],

            // Either from one date to another, or on some feasts every year.
            'start_date' => ['required_without:holiday_slugs', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['required_without:holiday_slugs', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'holiday_slugs' => ['nullable', 'array', 'prohibits:start_date,end_date'],
            'holiday_slugs.*' => [Rule::in(Holiday::availableTo(Team::currentId())->pluck('slug'))],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => [Rule::in(DayPattern::DAYS)],

            'action' => ['required', Rule::enum(ScheduleAction::class)],
            'activity_type' => ['nullable', Rule::enum(ActivityType::class)],
            'target_times' => ['nullable', 'array', 'prohibited_if:action,modify'],
            'target_times.*' => ['date_format:H:i'],
            'replacement_times' => ['required_if:action,modify', 'nullable', 'array', 'prohibited_if:action,exclude'],
            'replacement_times.*.original' => ['required', 'date_format:H:i'],
            'replacement_times.*.replacement' => ['required', 'date_format:H:i'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required_without' => 'Choose dates or holidays.',
            'end_date.required_without' => 'Choose dates or holidays.',
            'end_date.after_or_equal' => 'The last day can\'t be before the first day.',
            'replacement_times.required_if' => 'Add at least one time to move.',
        ];
    }
}
