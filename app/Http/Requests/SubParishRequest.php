<?php

namespace App\Http\Requests;

use App\Models\Parish;
use App\Rules\ExistsInTeam;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class SubParishRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'parish_id' => ['required', 'integer', new ExistsInTeam(Parish::class)],
            'name' => [
                'required',
                'string',
                Rule::unique('sub_parishes', 'name')
                    ->where('parish_id', $this->parish_id)
                    ->ignore($this->sub_parish ?? ''),
            ],
            'website_url' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'city' => ['required', 'string'],
            'district' => ['required', 'string'],
            'office_address' => ['nullable', 'string'],
        ];
    }
}
