<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Church;
use App\Models\Diocese;
use App\Models\SpecialDay;
use App\Enums\ScheduleScope;
use App\Enums\SpecialDayKind;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Cancels everything for a week from today, unless you say otherwise.
 *
 * @extends Factory<SpecialDay>
 */
class SpecialDayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'scope_type' => ScheduleScope::Church,
            'scope_id' => fn (array $specialDay) => Church::factory()->state(['team_id' => $specialDay['team_id']]),
            'kind' => SpecialDayKind::Periods,
            'periods' => [['start' => now()->toDateString(), 'end' => now()->addWeek()->toDateString()]],
            'replaces_usual' => true,
        ];
    }

    public function at(Church|Diocese $place): static
    {
        return $this->state([
            'scope_type' => $place instanceof Church ? ScheduleScope::Church : ScheduleScope::Diocese,
            'scope_id' => $place->id,
            'team_id' => $place->team_id,
        ]);
    }

    public function onDates(string $start, ?string $end = null): static
    {
        return $this->state(['kind' => SpecialDayKind::Periods, 'periods' => [['start' => $start, 'end' => $end ?? $start]]]);
    }

    public function onFeasts(string ...$slugs): static
    {
        return $this->state(['kind' => SpecialDayKind::Feasts, 'holiday_slugs' => $slugs]);
    }

    public function onPublicHolidays(): static
    {
        return $this->state(['kind' => SpecialDayKind::PublicHolidays]);
    }

    public function cancelling(string ...$times): static
    {
        return $this->state(['replaces_usual' => false, 'cancelled_times' => $times]);
    }

    public function moving(string $from, string $to): static
    {
        return $this->state(['replaces_usual' => false, 'moved_times' => [['from' => $from, 'to' => $to]]]);
    }

    /**
     * Add these times next to the usual ones.
     */
    public function adding(string ...$times): static
    {
        return $this->replacedBy(...$times)->state(['replaces_usual' => false]);
    }

    /**
     * Have a Mass at these times instead of the usual ones.
     */
    public function replacedBy(string ...$times): static
    {
        return $this->state([
            'activity_type' => 'mass',
            'replaces_usual' => true,
            'added_times' => array_map(fn (string $time) => ['activity_type_description' => 'mass', 'start_time' => $time, 'language' => 'English'], $times),
        ]);
    }
}
