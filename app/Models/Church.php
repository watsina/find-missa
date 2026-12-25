<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use App\Models\Concerns\HasCodeName;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Church extends BaseModel
{
    use ClearsDaySchedules;
    use HasCodeName;
    use HasFactory;
    use Searchable;

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'priest_id' => 'integer',
        'latitude' => 'decimal:4',
        'longitude' => 'decimal:4',
    ];

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return $this->only('name', 'city', 'district');
    }

    /**
     * Get the ID of the diocese it belongs to, through its parish or sub-parish.
     *
     * @return Attribute<?int, never>
     */
    protected function dioceseId(): Attribute
    {
        return Attribute::get(function (): ?int {
            $parish = $this->parishable instanceof SubParish ? $this->parishable->parish : $this->parishable;

            return $parish?->diocese_id;
        });
    }

    /**
     * Get the parent parishable model (parish or sub-parish).
     */
    public function parishable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function activitySchedules(): HasMany
    {
        return $this->hasMany(ActivitySchedule::class);
    }

    public function liturgicalSchedules(): HasMany
    {
        return $this->hasMany(LiturgicalSchedule::class);
    }

    public function oneTimeActivities(): HasMany
    {
        return $this->hasMany(OneTimeActivity::class);
    }

    /**
     * Get the adoration chapel for this church.
     */
    public function adorationChapel(): HasOne
    {
        return $this->hasOne(AdorationChapel::class);
    }
}
