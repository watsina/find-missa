<?php

namespace App\Http\Requests;

use App\Models\Parish;
use App\Models\Priest;
use App\Enums\ChurchType;
use App\Models\SubParish;
use App\Rules\ExistsInTeam;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Database\Eloquent\Relations\Relation;

class ChurchRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'parishable_id' => ['required', 'integer', new ExistsInTeam($this->parishableClass())],
            'type' => ['required', Rule::enum(ChurchType::class)],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('churches', 'name')
                    ->where('parishable_id', $this->parishable_id)
                    ->where('parishable_type', Relation::getMorphAlias($this->parishableClass()))
                    ->ignore($this->church ?? ''),
            ],
            'latitude' => ['required', 'numeric', 'between:-90.9999999,90.9999999'],
            'longitude' => ['required', 'numeric', 'between:-180.9999999,180.9999999'],
            'street_address' => ['nullable', 'string'],
            'city' => ['required', 'string'],
            'district' => ['required', 'string'],
            'postal_address' => ['nullable', 'string'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'google_maps_link' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string'],
            'priest_id' => ['nullable', 'integer', new ExistsInTeam(Priest::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['parishable_id' => 'parish'];
    }

    /**
     * Get what the church belongs to: a sub-parish, or else a parish.
     *
     * @return class-string<Parish|SubParish>
     */
    public function parishableClass(): string
    {
        return $this->input('type') === ChurchType::SubParish->value ? SubParish::class : Parish::class;
    }
}
