<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\File;
use Illuminate\Foundation\Http\FormRequest;

class CountryDataRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['json', 'txt'])->max('100mb')],
        ];
    }

    /**
     * Get the contents of the file. They're checked by CountryData.
     *
     * @return array<string, mixed>
     */
    public function contents(): array
    {
        $data = json_decode($this->file('file')->get(), true);

        return is_array($data) ? $data : [];
    }
}
