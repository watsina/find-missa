<?php

namespace App\Imports;

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Enums\ChurchType;
use App\Models\SubParish;
use App\Enums\DioceseType;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

/**
 * Imports churches, and adds the dioceses, parishes and sub-parishes that they
 * belong to.
 */
class ChurchesImport extends SheetImport
{
    /**
     * @param  Collection<int, Collection<string, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $church = $this->parishable($row)->churches()->firstOrCreate(['name' => $row['church_name']], [
                'type' => $row['church_type'] ?? ($row['sub_parish_name'] ? ChurchType::SubParish : ChurchType::Parish)->value,
                'city' => $row['town'],
                'street_address' => $row['office_address'] ?? null,
                'contact_phone' => $row['church_contact_phone'] ?? null,
                ...$row->only([
                    'district', 'postal_address', 'contact_email', 'website_url', 'google_maps_link', 'latitude', 'longitude',
                ]),
            ]);

            $church->wasRecentlyCreated ? $this->added++ : $this->existing++;
        }
    }

    /**
     * Find or add the parish or sub-parish of a church.
     *
     * @param  Collection<string, mixed>  $row
     */
    protected function parishable(Collection $row): Parish|SubParish
    {
        $details = ['city' => $row['town'], ...$row->only('district', 'office_address', 'contact_email', 'website_url')];

        $diocese = $this->diocese ?? Diocese::firstOrCreate(
            ['name' => $row['diocese_name']],
            ['type' => $row['diocese_type'] ?? DioceseType::DIOCESE->value],
        );
        $parish = $diocese->parishes()->firstOrCreate(['name' => $row['parish_name']], $details);

        return $row['sub_parish_name']
            ? $parish->subParishes()->firstOrCreate(['name' => $row['sub_parish_name']], $details)
            : $parish;
    }

    public function prepareForValidation(array $data, int $index): array
    {
        $data = parent::prepareForValidation($data, $index);

        // "Minor Basilica" becomes "minor-basilica".
        $types = array_map(Str::slug(...), array_filter(Arr::only($data, ['church_type', 'diocese_type'])));

        return ['sub_parish_name' => null, ...$data, ...$types];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'diocese_type' => ['nullable', Rule::enum(DioceseType::class)],
            'church_type' => ['nullable', Rule::enum(ChurchType::class)],
            'town' => ['required', 'max:255'],
            'district' => ['required', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'google_maps_link' => ['nullable', 'url', 'max:255'],
            'office_address' => ['nullable', 'max:255'],
            'postal_address' => ['nullable', 'max:255'],
            'church_contact_phone' => ['nullable', 'max:255'],
        ];
    }
}
