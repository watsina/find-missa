<?php

namespace App\Http\Requests;

use App\Models\Parish;
use App\Rules\ExistsInTeam;
use Illuminate\Foundation\Http\FormRequest;

class PriestRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'parish_id' => ['nullable', 'integer', new ExistsInTeam(Parish::class)],
        ];
    }
}
