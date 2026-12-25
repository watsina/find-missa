<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SubParish
 */
class SubParishResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code_name' => $this->code_name,
            'parish' => new ParishResource($this->whenLoaded('parish')),
            'churches_count' => $this->whenCounted('churches'),
            'churches' => ChurchResource::collection($this->whenLoaded('churches')),
            'contact_email' => $this->contact_email,
            'website_url' => $this->website_url,
            'parish_id' => $this->parish_id,
            'city' => $this->city,
            'district' => $this->district,
            'office_address' => $this->office_address,
        ];
    }
}
