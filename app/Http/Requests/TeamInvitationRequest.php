<?php

namespace App\Http\Requests;

use App\Rules\GrantableRole;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class TeamInvitationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'lowercase', 'email', 'max:255', Rule::notIn($this->user()->currentTeam->members()->pluck('email'))],
            'role_id' => ['required', 'integer', new GrantableRole($this->user())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.not_in' => 'This person is already a member of the team.'];
    }
}
