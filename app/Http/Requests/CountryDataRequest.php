<?php

namespace App\Http\Requests;

use Laravel\Fortify\Fortify;
use App\Services\OldCountryData;
use Illuminate\Auth\Access\Response;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rules\File;
use Illuminate\Foundation\Http\FormRequest;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Replacing a country's data deletes what is there, so it takes a code from
 * the user's authenticator app.
 */
class CountryDataRequest extends FormRequest
{
    public function authorize(): Response
    {
        return $this->user()->hasEnabledTwoFactorAuthentication()
            ? Response::allow()
            : Response::deny('Turn on two-factor authentication in your profile first.');
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['json', 'txt'])->max('100mb')],
            'code' => ['required', 'string'],
        ];
    }

    /**
     * Each code works once, so it's only checked when everything else is right.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isEmpty() && ! $this->hasValidCode()) {
                    $validator->errors()->add('code', 'This code is wrong or already used. Enter the one that your app shows now.');
                }
            },
        ];
    }

    /**
     * Get the contents of the file. They're checked by CountryData.
     *
     * @return array<string, mixed>
     */
    public function contents(): array
    {
        $data = json_decode($this->file('file')->get(), true);

        if (! is_array($data)) {
            return [];
        }

        // Temporary: see OldCountryData.
        return OldCountryData::isOld($data) ? (new OldCountryData)->convert($data) : $data;
    }

    private function hasValidCode(): bool
    {
        $secret = Fortify::currentEncrypter()->decrypt($this->user()->two_factor_secret);

        return app(TwoFactorAuthenticationProvider::class)->verify($secret, $this->string('code')->toString());
    }
}
