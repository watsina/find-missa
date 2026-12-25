<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicHolidayRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
            'is_tentative' => ['boolean'],
            'is_cancelled' => ['boolean'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
