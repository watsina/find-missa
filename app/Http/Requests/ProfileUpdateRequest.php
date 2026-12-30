<?php

namespace App\Http\Requests;

use App\Models\User;

class ProfileUpdateRequest extends UserRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'photo' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    protected function editedUser(): User
    {
        return $this->user();
    }
}
