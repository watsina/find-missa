<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Priest extends BaseModel
{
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
        return $this->only('name', 'email');
    }

    /**
     * @return BelongsTo<Parish, $this>
     */
    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class);
    }
}
