<?php

use Tests\TestCase;
use App\Models\User;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

pest()->extends(TestCase::class)->in('Feature', 'Unit');

/**
 * Get what the user's authenticator app shows now.
 */
function currentCode(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
}
