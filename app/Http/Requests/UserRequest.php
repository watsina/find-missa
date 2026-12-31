<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;
use App\Rules\CurrentTwoFactorCode;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whoever controls an email address can choose a new password for the account.
 * So changing one takes a code from the authenticator app of the person who
 * changes it, also when that's a super admin.
 */
class UserRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $cannotChangeEmail = $this->changesEmail() && ! $this->user()->hasEnabledTwoFactorAuthentication();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($this->editedUser()),
                Rule::prohibitedIf($cannotChangeEmail),
            ],
            'code' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.prohibited' => 'Turn on two-factor authentication in your profile to change an email address.'];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return $this->changesEmail() ? [new CurrentTwoFactorCode($this->user())] : [];
    }

    /**
     * Get the user whose details these are, or null for a new one.
     */
    protected function editedUser(): ?User
    {
        return $this->route('user');
    }

    protected function changesEmail(): bool
    {
        $user = $this->editedUser();

        return $user && $this->input('email') !== $user->email;
    }
}
