<?php

namespace App\Http\Requests;

use App\Enums\ActivityType;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class SearchActivitiesRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ActivityType::class)],
            // Yesterday, because visitors can be in another timezone.
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:+1 year'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'church_name' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', Rule::exists('teams', 'country')],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
