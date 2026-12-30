<?php

namespace App\Http\Requests;

use App\Rules\ExistsInTeam;
use App\Models\PublicHoliday;
use Illuminate\Foundation\Http\FormRequest;

class PublicHolidayReviewRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'holidays' => ['required', 'array', 'max:100'],
            // The saved holiday to update, if there is one.
            'holidays.*.id' => ['nullable', 'integer', new ExistsInTeam(PublicHoliday::class)],
            'holidays.*.source_uid' => ['required', 'string', 'max:255'],
            'holidays.*.date' => ['required', 'date_format:Y-m-d'],
            'holidays.*.name' => ['required', 'string', 'max:255'],
            'holidays.*.is_tentative' => ['required', 'boolean'],
        ];
    }
}
