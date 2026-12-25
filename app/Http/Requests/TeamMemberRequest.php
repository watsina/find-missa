<?php

namespace App\Http\Requests;

use App\Rules\GrantableRole;
use Illuminate\Foundation\Http\FormRequest;

class TeamMemberRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role_ids' => ['present', 'array'],
            'role_ids.*' => ['integer', new GrantableRole($this->user())],
        ];
    }
}
