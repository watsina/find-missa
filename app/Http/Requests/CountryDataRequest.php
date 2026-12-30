<?php

namespace App\Http\Requests;

use App\Services\OldCountryData;
use App\Rules\CurrentTwoFactorCode;
use Illuminate\Auth\Access\Response;
use Illuminate\Validation\Rules\File;
use Illuminate\Foundation\Http\FormRequest;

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
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [new CurrentTwoFactorCode($this->user())];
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
}
