<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserActionLog extends Model
{
    use BelongsToTeam;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    protected $casts = ['before' => 'array', 'after' => 'array', 'occurred_at' => 'datetime'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * What was changed. It's gone when it was deleted later, or when the app no
     * longer has this kind of record.
     *
     * @return MorphTo<Model, $this>
     */
    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the name of what was changed, such as "Christ the King". A schedule
     * has no name, so it uses the name of its church.
     *
     * @return Attribute<?string, never>
     */
    protected function subject(): Attribute
    {
        return Attribute::get(function (): ?string {
            $entity = $this->relationLoaded('entity') ? $this->entity : null;

            return $entity->name ?? $entity->church->name ?? $this->before['name'] ?? $this->after['name'] ?? null;
        });
    }
}
