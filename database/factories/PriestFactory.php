<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Parish;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Priest>
 */
class PriestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'parish_id' => fn (array $priest) => Parish::factory()->state(['team_id' => $priest['team_id']]),
        ];
    }
}
