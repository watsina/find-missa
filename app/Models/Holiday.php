<?php

namespace App\Models;

use App\Calendar\Easter;
use App\Enums\HolidayType;
use Carbon\CarbonImmutable;
use Laravel\Scout\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\ClearsDaySchedules;
use App\Models\Concerns\RecordsUserActions;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * A feast or holy day, which returns every year. Its date is calculated from
 * its type (see HolidayType). Days off work are public holidays instead.
 *
 * Universal holidays have no team and every country uses them. A country can
 * have its own version of one, with the same slug. That's why this model
 * doesn't use TeamScope.
 *
 * @property HolidayType $type
 */
class Holiday extends Model
{
    use ClearsDaySchedules;

    /** @use HasFactory<\Database\Factories\HolidayFactory> */
    use HasFactory;

    use RecordsUserActions;
    use Searchable;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    protected static function booted(): void
    {
        // Keep only the fields that the type uses to find its date.
        static::saving(function (self $holiday) {
            if ($holiday->type !== HolidayType::Fixed) {
                $holiday->fixed_month = null;
                $holiday->fixed_day = null;
            }

            if ($holiday->type !== HolidayType::EasterRelative) {
                $holiday->easter_offset_days = null;
            }

            if ($holiday->type !== HolidayType::Computed) {
                $holiday->computation_rule = null;
            }
        });
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'liturgical_color' => $this->liturgical_color,
        ];
    }

    protected $casts = [
        'type' => HolidayType::class,
        'fixed_month' => 'integer',
        'fixed_day' => 'integer',
        'easter_offset_days' => 'integer',
        'computation_rule' => 'array',
        'is_holy_day_of_obligation' => 'boolean',
        'is_universal' => 'boolean',
        'is_moveable' => 'boolean',
        'is_observed' => 'boolean',
        'closes_adoration_chapels' => 'boolean',
        'suppresses_regular_schedule' => 'boolean',
    ];

    /**
     * Get the holidays of one country: its own, and the universal ones that it
     * doesn't have its own version of.
     */
    public function scopeAvailableTo(Builder $query, int $teamId): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('team_id', $teamId)
            ->orWhere(fn (Builder $query) => $query
                ->whereNull('team_id')
                ->whereNotIn('slug', self::select('slug')->where('team_id', $teamId))));
    }

    /**
     * Get its date in a year. Some don't happen every year, such as 29 February.
     */
    public function dateIn(int $year): ?CarbonImmutable
    {
        return match ($this->type) {
            HolidayType::Fixed => checkdate($this->fixed_month, $this->fixed_day, $year)
                ? CarbonImmutable::create($year, $this->fixed_month, $this->fixed_day)
                : null,
            HolidayType::EasterRelative => Easter::sunday($year)->addDays($this->easter_offset_days),
            HolidayType::Computed => $this->dateFromRule($year),
        };
    }

    /**
     * The rule is one of these, where a day is the name of a weekday:
     * - special: "sunday_in_octave_of_christmas"
     * - month, day and last: the last Sunday in October
     * - month, day and nth: the fourth Thursday in November
     * - month, day and on_or_after: the first Sunday on or after 2 January
     */
    private function dateFromRule(int $year): ?CarbonImmutable
    {
        $rule = $this->computation_rule;

        if (($rule['special'] ?? null) === 'sunday_in_octave_of_christmas') {
            $christmas = CarbonImmutable::create($year, 12, 25);

            return $christmas->isSunday() ? $christmas->addDays(5) : $christmas->next('Sunday');
        }

        $monthStart = CarbonImmutable::create($year, $rule['month'], 1);
        $weekday = $rule['day'];

        if ($rule['last'] ?? false) {
            return $monthStart->endOfMonth()->addDay()->previous($weekday);
        }

        if (isset($rule['on_or_after'])) {
            return $monthStart->addDays($rule['on_or_after'] - 2)->next($weekday);
        }

        $date = $monthStart->subDay()->next($weekday)->addWeeks(($rule['nth'] ?? 1) - 1);

        return $date->isSameMonth($monthStart) ? $date : null;
    }

    /**
     * Get the team that owns this holiday (if any).
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get computed instances of this holiday.
     */
    public function instances(): HasMany
    {
        return $this->hasMany(HolidayInstance::class);
    }

    /**
     * Scope to get only universal holidays.
     */
    public function scopeUniversal(Builder $query): void
    {
        $query->where('is_universal', true);
    }

    /**
     * Scope to get only team-specific holidays.
     */
    public function scopeTeamSpecific(Builder $query): void
    {
        $query->where('is_universal', false);
    }

    /**
     * Scope to get holidays that are holy days of obligation.
     */
    public function scopeHolyDaysOfObligation(Builder $query): void
    {
        $query->where('is_holy_day_of_obligation', true);
    }

    /**
     * Scope to get holidays of a specific type.
     */
    public function scopeOfType(Builder $query, HolidayType $type): void
    {
        $query->where('type', $type);
    }

    /**
     * Scope to get holidays available for a team (universal + team-specific).
     */
    public function scopeAvailableForTeam(Builder $query, ?int $teamId): void
    {
        $query->where(function (Builder $q) use ($teamId) {
            $q->whereNull('team_id');
            if ($teamId) {
                $q->orWhere('team_id', $teamId);
            }
        });
    }

    /**
     * Scope to get moveable feasts (Easter-based).
     */
    public function scopeMoveable(Builder $query): void
    {
        $query->where('is_moveable', true);
    }

    /**
     * Scope to get holidays that suppress regular schedules.
     */
    public function scopeSuppressesRegularSchedule(Builder $query): void
    {
        $query->where('suppresses_regular_schedule', true);
    }

    /**
     * Get the instance for a specific year.
     */
    public function getInstanceForYear(int $year): ?HolidayInstance
    {
        return $this->instances()
            ->where('year', $year)
            ->first();
    }
}
