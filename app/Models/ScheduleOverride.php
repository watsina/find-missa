<?php

namespace App\Models;

use App\Enums\DayPattern;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use App\Enums\ScheduleScope;
use App\Enums\ScheduleAction;
use Illuminate\Support\Carbon;
use App\Calendar\CountryCalendar;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ScheduleOverride extends BaseModel
{
    use ClearsDaySchedules;
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'scope_id' => 'integer',
        'team_id' => 'integer',
        'scope_type' => ScheduleScope::class,
        'action' => ScheduleAction::class,
        'target_times' => 'array',
        'target_day_patterns' => 'array',
        'replacement_times' => 'array',
        'days_of_week' => 'array',
        'holiday_slugs' => 'array',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'is_active' => 'boolean',
    ];

    /**
     * Scope to get only active overrides.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Scope to get overrides that cover a specific date.
     */
    public function scopeCoversDate(Builder $query, Carbon|string $date): void
    {
        $dateString = $date instanceof Carbon ? $date->toDateString() : $date;

        $query->whereDate('start_date', '<=', $dateString)
            ->whereDate('end_date', '>=', $dateString);
    }

    /**
     * Scope to get overrides for a specific church.
     */
    public function scopeForChurch(Builder $query, int|Church $church): void
    {
        $churchId = $church instanceof Church ? $church->id : $church;

        $query->where('scope_type', ScheduleScope::Church->value)
            ->where('scope_id', $churchId);
    }

    /**
     * Scope to get overrides for a specific diocese.
     */
    public function scopeForDiocese(Builder $query, int|Diocese $diocese): void
    {
        $dioceseId = $diocese instanceof Diocese ? $diocese->id : $diocese;

        $query->where('scope_type', ScheduleScope::Diocese->value)
            ->where('scope_id', $dioceseId);
    }

    /**
     * Scope to get overrides applicable to a church (church-level + diocese-level).
     */
    public function scopeApplicableToChurch(Builder $query, Church $church, ?int $dioceseId = null): void
    {
        $query->where(function (Builder $q) use ($church, $dioceseId) {
            $q->where(function (Builder $inner) use ($church) {
                $inner->where('scope_type', ScheduleScope::Church->value)
                    ->where('scope_id', $church->id);
            });

            if ($dioceseId) {
                $q->orWhere(function (Builder $inner) use ($dioceseId) {
                    $inner->where('scope_type', ScheduleScope::Diocese->value)
                        ->where('scope_id', $dioceseId);
                });
            }
        });
    }

    /**
     * Get the owning scope model (Church or Diocese).
     */
    public function scope(): MorphTo
    {
        return $this->morphTo('scope', 'scope_type', 'scope_id');
    }

    /**
     * Get the team this override belongs to.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Check if a time matches this override's target times.
     */
    public function matchesTime(string $time): bool
    {
        if (empty($this->target_times)) {
            return true;
        }

        $normalizedTime = substr($time, 0, 5);

        return in_array($normalizedTime, $this->target_times);
    }

    /**
     * Check if a day pattern matches this override's target day patterns.
     */
    public function matchesDayPattern(string $dayPattern): bool
    {
        if (empty($this->target_day_patterns)) {
            return true;
        }

        return in_array($dayPattern, $this->target_day_patterns);
    }

    /**
     * Check if an activity type matches this override.
     */
    public function matchesActivityType(string $activityType): bool
    {
        if (empty($this->activity_type)) {
            return true;
        }

        return $this->activity_type === $activityType;
    }

    /**
     * Get the replacement time for an original time, if this is a modify action.
     */
    public function getReplacementTime(string $originalTime): ?string
    {
        if ($this->action !== ScheduleAction::Modify || empty($this->replacement_times)) {
            return null;
        }

        $normalizedTime = substr($originalTime, 0, 5);

        foreach ($this->replacement_times as $replacement) {
            if (($replacement['original'] ?? null) === $normalizedTime) {
                return $replacement['replacement'] ?? null;
            }
        }

        return null;
    }

    /**
     * Check if this override covers a specific date.
     */
    public function coversDate(Carbon $date): bool
    {
        return $date->between($this->start_date, $this->end_date);
    }

    /**
     * Whether it applies on a day, either between its dates or on its feasts.
     */
    public function coversDay(CarbonImmutable $date, CountryCalendar $calendar): bool
    {
        if ($this->days_of_week && ! in_array($date->dayName, $this->days_of_week)) {
            return false;
        }

        return $this->holiday_slugs
            ? $calendar->holidaysOn($date)->pluck('slug')->intersect($this->holiday_slugs)->isNotEmpty()
            : $date->between($this->start_date, $this->end_date);
    }

    public function affects(Schedule $schedule): bool
    {
        $scopeId = $this->scope_type === ScheduleScope::Church
            ? $schedule->church_id
            : $schedule->church->diocese_id;

        return $this->scope_id === $scopeId
            && in_array($this->activity_type, [null, $schedule->type->value])
            && (! $this->target_times || in_array($schedule->start_time, $this->target_times));
    }

    public function cancels(): bool
    {
        return $this->action === ScheduleAction::Exclude;
    }

    /**
     * Give a schedule its new start time, and move its end by just as much.
     */
    public function move(Schedule $schedule): Schedule
    {
        $newStart = collect($this->replacement_times)->firstWhere('original', $schedule->start_time)['replacement'] ?? null;

        if (! $newStart) {
            return $schedule;
        }

        $start = CarbonImmutable::parse($schedule->start_time);
        $end = $schedule->end_time
            ? CarbonImmutable::parse($schedule->end_time)->add($start->diff($newStart))->format('H:i')
            : null;

        return $schedule->fill(['start_time' => $newStart, 'end_time' => $end]);
    }

    /**
     * Describe what changes, such as "No Mass at 07:00 and 09:00".
     */
    public function describeChange(): string
    {
        $activity = $this->activity_type ? ucfirst($this->activity_type) : 'regular activities';

        if (! $this->cancels()) {
            return collect($this->replacement_times)
                ->map(fn (array $time) => ucfirst($activity)." moves from {$time['original']} to {$time['replacement']}")
                ->join(', ', ' and ');
        }

        return "No {$activity}".($this->target_times ? ' at '.Arr::join($this->target_times, ', ', ' and ') : '');
    }

    /**
     * Describe when it applies, such as "1 January 2027 to 14 January 2027".
     */
    public function describeDays(CountryCalendar $calendar): string
    {
        $days = $this->holiday_slugs
            ? collect($this->holiday_slugs)->map($calendar->nameOf(...))->join(', ', ' and ')
            : collect([$this->start_date?->format('j F Y'), $this->end_date?->format('j F Y')])->unique()->join(' to ');

        return $days.($this->days_of_week ? ' ('.DayPattern::joinDays($this->days_of_week).')' : '');
    }
}
