<?php

namespace Database\Factories;

use App\Enums\HolidayType;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => $this->faker->optional()->sentence(),
            'type' => HolidayType::Fixed,
            'fixed_month' => $this->faker->numberBetween(1, 12),
            'fixed_day' => $this->faker->numberBetween(1, 28),
            'easter_offset_days' => null,
            'computation_rule' => null,
            'is_holy_day_of_obligation' => false,
            'liturgical_color' => null,
            'team_id' => null,
        ];
    }

    /**
     * Create a fixed date holiday.
     */
    public function fixed(?int $month = null, ?int $day = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => HolidayType::Fixed,
            'fixed_month' => $month ?? $this->faker->numberBetween(1, 12),
            'fixed_day' => $day ?? $this->faker->numberBetween(1, 28),
            'easter_offset_days' => null,
            'computation_rule' => null,
        ]);
    }

    /**
     * Set the team for this holiday.
     */
    public function forTeam(int $teamId): static
    {
        return $this->state(fn (array $attributes) => [
            'team_id' => $teamId,
        ]);
    }

    /**
     * Create Christmas holiday.
     */
    public function christmas(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Christmas',
            'slug' => 'christmas',
            'type' => HolidayType::Fixed,
            'fixed_month' => 12,
            'fixed_day' => 25,
            'is_holy_day_of_obligation' => true,
            'liturgical_color' => 'white',
        ]);
    }

    /**
     * Create Easter Sunday holiday.
     */
    public function easter(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Easter Sunday',
            'slug' => 'easter-sunday',
            'type' => HolidayType::EasterRelative,
            'fixed_month' => null,
            'fixed_day' => null,
            'easter_offset_days' => 0,
            'is_holy_day_of_obligation' => true,
            'liturgical_color' => 'white',
        ]);
    }

    /**
     * Create Good Friday holiday.
     */
    public function goodFriday(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Good Friday',
            'slug' => 'good-friday',
            'type' => HolidayType::EasterRelative,
            'fixed_month' => null,
            'fixed_day' => null,
            'easter_offset_days' => -2,
            'is_holy_day_of_obligation' => false,
            'suppresses_regular_schedule' => true,
            'liturgical_color' => 'red',
        ]);
    }

    /**
     * Mark as suppressing regular schedules.
     */
    public function suppressesRegularSchedule(): static
    {
        return $this->state(fn (array $attributes) => [
            'suppresses_regular_schedule' => true,
        ]);
    }
}
