<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a model a readable name for its web address, such as
 * "christ-the-king-kampala". It stays the same when the record is renamed, so
 * that links keep working. "Update web address" in the app changes it on purpose.
 */
trait HasCodeName
{
    protected static function bootHasCodeName(): void
    {
        static::creating(fn (self $model) => $model->generateCodeName());
    }

    public function generateCodeName(): void
    {
        $base = Str::slug($this->name.' '.($this->getAttribute('city') ?? $this->getAttribute('type')));
        $codeName = $base;

        for ($suffix = 2; $this->codeNameIsTaken($codeName); $suffix++) {
            $codeName = "{$base}-{$suffix}";
        }

        $this->code_name = $codeName;
    }

    /**
     * Find a record by its code name or its ID.
     */
    public function resolveRouteBinding($value, $field = null): Model
    {
        return $this->newQuery()
            ->where('code_name', $value)
            ->when(is_numeric($value), fn ($query) => $query->orWhere('id', $value))
            ->firstOrFail();
    }

    /**
     * Code names are unique across all teams, because public pages use them.
     */
    protected function codeNameIsTaken(string $codeName): bool
    {
        return static::withoutGlobalScopes()
            ->where('code_name', $codeName)
            ->whereKeyNot($this->getKey())
            ->exists();
    }
}
