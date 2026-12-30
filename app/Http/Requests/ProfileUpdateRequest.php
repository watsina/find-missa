<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;
use App\Rules\CurrentTwoFactorCode;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whoever controls the email address can choose a new password, so changing it
 * takes a code from the user's authenticator app.
 */
class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($user->id),
                Rule::when(! $user->hasEnabledTwoFactorAuthentication(), [Rule::in([$user->email])]),
            ],
            'code' => ['nullable', 'string'],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.in' => 'Turn on two-factor authentication to change your email address.'];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return $this->input('email') === $this->user()->email ? [] : [new CurrentTwoFactorCode($this->user())];
    }
}
