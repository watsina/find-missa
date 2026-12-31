<?php

namespace App\Http\Requests;

use App\Services\DailyReadings;
use Illuminate\Foundation\Http\FormRequest;

class ReadingsRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.today()->subDays(DailyReadings::DAYS_AROUND_TODAY)->toDateString(),
                'before_or_equal:'.today()->addDays(DailyReadings::DAYS_AROUND_TODAY)->toDateString(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = 'We only have readings up to '.DailyReadings::DAYS_AROUND_TODAY.' days before and after today. Please choose another day.';

        return ['date.after_or_equal' => $message, 'date.before_or_equal' => $message];
    }
}
