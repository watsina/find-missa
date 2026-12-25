<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Team
 */
class TeamResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'country' => $this->country,
            'owner' => new UserResource($this->whenLoaded('owner')),
            'invitations' => TeamInvitationResource::collection($this->whenLoaded('invitations')),
            'members' => TeamMemberResource::collection($this->whenLoaded('memberships')),
        ];
    }
}
