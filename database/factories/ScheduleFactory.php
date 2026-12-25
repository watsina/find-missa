<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Church;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Enums\ActivityType;
use App\Enums\ActivityTypeDescription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates a Mass on Sundays at 07:00, unless you say otherwise.
 *
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'church_id' => fn (array $schedule) => Church::factory()->state(['team_id' => $schedule['team_id']]),
            'type' => ActivityType::Mass,
            'activity_type_description' => fn (array $attributes) => ActivityTypeDescription::from(
                $attributes['type'] instanceof ActivityType ? $attributes['type']->value : $attributes['type']
            ),
            'start_time' => '07:00',
            'language' => 'English',
            'day_pattern' => DayPattern::Sunday,
        ];
    }

    public function at(Church $church): static
    {
        return $this->state(['church_id' => $church->id, 'team_id' => $church->team_id]);
    }

    public function on(DayPattern $pattern): static
    {
        return $this->state(['day_pattern' => $pattern]);
    }

    /**
     * @param  array<int, string>  $days
     */
    public function onDays(array $days): static
    {
        return $this->state(['day_pattern' => DayPattern::Specific, 'days_of_week' => $days]);
    }

    public function onDate(string $date): static
    {
        return $this->state(['day_pattern' => DayPattern::Date, 'date' => $date]);
    }

    public function onFeast(string $holidaySlug, ?int $year = null): static
    {
        return $this->state(['day_pattern' => DayPattern::Feast, 'holiday_slug' => $holidaySlug, 'year' => $year]);
    }

    public function adorationChapel(): static
    {
        return $this->state([
            'type' => ActivityType::Adoration,
            'activity_type_description' => ActivityTypeDescription::AdorationChapel,
            'start_time' => '06:00',
            'end_time' => '21:00',
            'language' => null,
            'day_pattern' => DayPattern::Daily,
        ]);
    }
}
