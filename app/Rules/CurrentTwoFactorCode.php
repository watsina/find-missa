<?php

namespace App\Rules;

use App\Models\User;
use Laravel\Fortify\Fortify;
use Illuminate\Validation\Validator;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Checks that "code" is what the user's authenticator app shows now. Return it
 * from after() in a form request, because each code works once: it's only used
 * when everything else is right.
 */
class CurrentTwoFactorCode
{
    public function __construct(protected User $user) {}

    public function __invoke(Validator $validator): void
    {
        if ($validator->errors()->isEmpty() && ! $this->isCurrent((string) $validator->getValue('code'))) {
            $validator->errors()->add('code', 'This code is wrong or already used. Enter the one that your app shows now.');
        }
    }

    protected function isCurrent(string $code): bool
    {
        $secret = Fortify::currentEncrypter()->decrypt($this->user->two_factor_secret);

        return app(TwoFactorAuthenticationProvider::class)->verify($secret, $code);
    }
}
