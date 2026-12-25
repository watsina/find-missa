<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Models\UserActionLog;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UserActionLog
 */
class UserActionLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->name,
            'entity_type' => $this->entity_type,
            'subject' => $this->subject,
            'user' => $this->user?->only('id', 'name', 'profile_photo_url'),
            'occurred_at' => $this->occurred_at,
        ];
    }
}
