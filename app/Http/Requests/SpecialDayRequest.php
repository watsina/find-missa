<?php

namespace App\Http\Requests;

use Closure;
use App\Models\Team;
use App\Models\Holiday;
use App\Enums\DayPattern;
use App\Enums\ActivityType;
use App\Rules\ExistsInTeam;
use App\Enums\ScheduleScope;
use App\Enums\SpecialDayKind;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use App\Enums\ActivityTypeDescription;
use Illuminate\Foundation\Http\FormRequest;

class SpecialDayRequest extends FormRequest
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
            'reason' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],

            // The model clears the fields that the kind doesn't use.
            'kind' => ['required', Rule::enum(SpecialDayKind::class)],
            'holiday_slugs' => ['required_if:kind,feasts', 'nullable', 'array'],
            'holiday_slugs.*' => [Rule::in(Holiday::availableTo(Team::currentId())->pluck('slug'))],
            'periods' => ['required_if:kind,periods', 'nullable', 'array'],
            'periods.*.start' => ['required_if:kind,periods', 'nullable', 'date_format:Y-m-d'],
            'periods.*.end' => ['required_if:kind,periods', 'nullable', 'date_format:Y-m-d', 'after_or_equal:periods.*.start'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => [Rule::in(DayPattern::DAYS)],

            'activity_type' => ['nullable', Rule::enum(ActivityType::class)],
            'replaces_usual' => ['required', 'boolean'],
            'cancelled_times' => ['nullable', 'array'],
            'cancelled_times.*' => ['date_format:H:i'],
            // The churches of a diocese all have their own times.
            'moved_times' => ['nullable', 'array', 'prohibited_if:scope_type,diocese'],
            'moved_times.*.from' => ['required', 'date_format:H:i'],
            'moved_times.*.to' => ['required', 'date_format:H:i'],

            'added_times' => ['nullable', 'array', 'prohibited_if:scope_type,diocese'],
            'added_times.*.activity_type_description' => ['required', Rule::enum(ActivityTypeDescription::class), $this->isOfTheActivityType(...)],
            'added_times.*.start_time' => ['required', 'date_format:H:i'],
            'added_times.*.end_time' => ['required_if:added_times.*.activity_type_description,adoration-chapel', 'nullable', 'date_format:H:i', 'after:added_times.*.start_time'],
            'added_times.*.language' => ['nullable', 'string', 'max:255'],
            'added_times.*.note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function isOfTheActivityType(string $attribute, mixed $value, Closure $fail): void
    {
        $type = $this->enum('activity_type', ActivityType::class);

        if ($type && ActivityTypeDescription::tryFrom($value)?->type() !== $type) {
            $fail("Choose a kind of {$type->value}.");
        }
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $changesNothing = ! $this->boolean('replaces_usual')
                    && ! $this->input('cancelled_times') && ! $this->input('moved_times') && ! $this->input('added_times');

                if ($changesNothing) {
                    $validator->errors()->add('replaces_usual', 'Nothing is different yet. Cancel, move or add at least one time.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'This field is required.',
            'required_if' => 'This field is required.',
            'holiday_slugs.required_if' => 'Choose at least one feast.',
            'periods.required_if' => 'Add at least one period.',
            'periods.*.end.after_or_equal' => 'The last day can\'t be before the first day.',
            'added_times.*.end_time.after' => 'The end time must be after the start time.',
        ];
    }
}
