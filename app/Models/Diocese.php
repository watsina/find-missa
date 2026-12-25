<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use App\Models\Concerns\HasCodeName;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Diocese extends BaseModel
{
    use HasCodeName;
    use HasFactory;
    use Searchable;

    /**
     * Get what people can search for.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return $this->only('name', 'code_name');
    }

    /**
     * @return HasMany<Parish, $this>
     */
    public function parishes(): HasMany
    {
        return $this->hasMany(Parish::class);
    }
}
