<?php

namespace App\Exports;

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\SubParish;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * An Excel file with a list of dioceses, and every church on a sheet for its
 * diocese. The sheets have the same columns as a file for ChurchesImport.
 */
class ChurchesExport implements WithMultipleSheets
{
    protected const array HEADINGS = [
        'diocese_name', 'diocese_type', 'parish_name', 'sub_parish_name', 'church_name', 'church_type', 'town', 'district',
        'office_address', 'contact_email', 'website_url', 'google_maps_link', 'church_contact_phone', 'postal_address',
        'latitude', 'longitude',
    ];

    /**
     * @return array<int, Sheet>
     */
    public function sheets(): array
    {
        $dioceses = Diocese::with([
            'parishes' => fn ($query) => $query->orderBy('name'),
            'parishes.churches',
            'parishes.subParishes' => fn ($query) => $query->orderBy('name'),
            'parishes.subParishes.churches',
        ])->orderBy('name')->get();

        $fields = ['name', 'type', 'website_url', 'contact_email', 'office_address', 'postal_address'];

        return [
            new Sheet('Dioceses', $fields, $dioceses->map(fn (Diocese $diocese) => array_values($diocese->only($fields)))->all()),
            ...$dioceses->map(fn (Diocese $diocese) => new Sheet($diocese->name, self::HEADINGS, $this->rows($diocese))),
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function rows(Diocese $diocese): array
    {
        return $diocese->parishes->flatMap(fn (Parish $parish) => [
            ...$this->churchRows([$diocese->name, $diocese->type, $parish->name, null], $parish),
            ...$parish->subParishes->flatMap(
                fn (SubParish $subParish) => $this->churchRows([$diocese->name, $diocese->type, $parish->name, $subParish->name], $subParish)
            ),
        ])->all();
    }

    /**
     * List the churches of a parish or sub-parish. One without a church still
     * gets a row, so that it isn't missing from the file.
     *
     * @param  array<int, ?string>  $names
     * @return array<int, array<int, mixed>>
     */
    protected function churchRows(array $names, Parish|SubParish $parishable): array
    {
        /** @var Collection<int, Church> $churches */
        $churches = $parishable->churches->isEmpty()
            ? new Collection([new Church($parishable->only('city', 'district', 'contact_email', 'website_url'))])
            : $parishable->churches->sortBy('name');

        return $churches->map(fn (Church $church) => [
            ...$names,
            $church->name,
            $church->type,
            $church->city,
            $church->district,
            $church->street_address,
            $church->contact_email,
            $church->website_url,
            $church->google_maps_link,
            $church->contact_phone,
            $church->postal_address,
            $church->latitude,
            $church->longitude,
        ])->values()->all();
    }
}
