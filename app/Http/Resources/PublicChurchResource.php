<?php

namespace App\Http\Resources;

use App\Models\SubParish;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What visitors see of a church.
 */
class PublicChurchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(
                'name', 'code_name', 'street_address', 'city', 'district', 'postal_address', 'contact_email',
                'contact_phone', 'website_url', 'google_maps_link', 'latitude', 'longitude',
            ),
            ...$this->parishAndDiocese(),
        ];
    }

    /**
     * A church belongs to a parish, or to a sub-parish of one.
     *
     * @return array{sub_parish: ?string, parish: ?string, diocese: ?string}
     */
    private function parishAndDiocese(): array
    {
        $parishable = $this->resource->parishable;
        $parish = $parishable instanceof SubParish ? $parishable->parish : $parishable;

        return [
            'sub_parish' => $parishable instanceof SubParish ? $parishable->name : null,
            'parish' => $parish?->name,
            'diocese' => $parish?->diocese?->name,
        ];
    }
}
