<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;

class AcceptInvitationRequest extends FormRequest
{
    /**
     * People who already have an account only confirm that they want to join.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->route('invitation')->user) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ];
    }
}
