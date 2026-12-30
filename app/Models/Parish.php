<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use App\Models\Concerns\HasCodeName;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Parish extends BaseModel
{
    use ClearsDaySchedules;
    use HasCodeName;
    use HasFactory;
    use Searchable;

    protected $casts = [
        'diocese_id' => 'integer',
    ];

    /**
     * Get what people can search for.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return $this->only('name');
    }

    /**
     * @return HasMany<SubParish, $this>
     */
    public function subParishes(): HasMany
    {
        return $this->hasMany(SubParish::class);
    }

    /**
     * @return BelongsTo<Diocese, $this>
     */
    public function diocese(): BelongsTo
    {
        return $this->belongsTo(Diocese::class);
    }

    /**
     * @return MorphMany<Church, $this>
     */
    public function churches(): MorphMany
    {
        return $this->morphMany(Church::class, 'parishable');
    }

    /**
     * @return HasMany<Priest, $this>
     */
    public function priests(): HasMany
    {
        return $this->hasMany(Priest::class);
    }
}
