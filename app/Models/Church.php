<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use App\Models\Concerns\HasCodeName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Church extends BaseModel
{
    use ClearsDaySchedules;
    use HasCodeName;
    use HasFactory;
    use Searchable;

    protected $casts = [
        'priest_id' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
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
     * Get the parish it belongs to, directly or through its sub-parish.
     *
     * @return Attribute<?Parish, never>
     */
    protected function parish(): Attribute
    {
        return Attribute::get(fn (): ?Parish => match (true) {
            $this->parishable instanceof SubParish => $this->parishable->parish,
            $this->parishable instanceof Parish => $this->parishable,
            default => null,
        });
    }

    /**
     * @return Attribute<non-negative-int|null, never>
     */
    protected function dioceseId(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->parish?->diocese_id);
    }

    /**
     * Get the parish or sub-parish it belongs to.
     *
     * @return MorphTo<Model, $this>
     */
    public function parishable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Load what "parish" and "diocese_id" need.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withParish(Builder $query): void
    {
        $query->with(['parishable' => fn (MorphTo $parishable) => $parishable->morphWith([SubParish::class => ['parish']])]);
    }

    /**
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
