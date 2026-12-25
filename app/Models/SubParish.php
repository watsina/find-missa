<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use App\Models\Concerns\HasCodeName;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubParish extends BaseModel
{
    use ClearsDaySchedules;
    use HasCodeName;
    use HasFactory;
    use Searchable;

    protected $casts = [
        'parish_id' => 'integer',
    ];

    /**
     * Get what people can search for.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return $this->only('name', 'city', 'district');
    }

    /**
     * @return BelongsTo<Parish, $this>
     */
    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class);
    }

    /**
     * @return MorphMany<Church, $this>
     */
    public function churches(): MorphMany
    {
        return $this->morphMany(Church::class, 'parishable');
    }
}
