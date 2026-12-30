<?php

namespace App\Http\Requests;

use App\Models\Diocese;
use App\Rules\ExistsInTeam;
use Illuminate\Validation\Rules\File;
use Illuminate\Foundation\Http\FormRequest;

class ImportRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['csv', 'xls', 'xlsx'])->max('10mb')],
            'diocese_id' => ['nullable', 'integer', new ExistsInTeam(Diocese::class)],
        ];
    }
}
