<?php

namespace App\Models;

use App\Enums\DayPattern;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use App\Enums\ScheduleScope;
use App\Enums\ScheduleAction;
use App\Calendar\CountryCalendar;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\ClearsDaySchedules;
use Illuminate\Database\Eloquent\Relations\MorphTo;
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
        'replacement_times' => 'array',
        'days_of_week' => 'array',
        'holiday_slugs' => 'array',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'is_active' => 'boolean',
    ];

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
        $activity = ucfirst($this->activity_type ?? 'regular activities');

        if ($this->cancels()) {
            return 'No '.($this->activity_type ? $activity : 'regular activities')
                .($this->target_times ? ' at '.Arr::join($this->target_times, ', ', ' and ') : '');
        }

        $verb = $this->activity_type ? 'moves' : 'move';

        return collect($this->replacement_times)
            ->map(fn (array $time) => "{$activity} {$verb} from {$time['original']} to {$time['replacement']}")
            ->join(', ', ' and ');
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
