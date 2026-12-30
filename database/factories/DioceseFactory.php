<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Diocese>
 */
class DioceseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'type' => $this->faker->randomElement(['diocese', 'archdiocese']),
            'office_address' => $this->faker->word(),
            'contact_email' => $this->faker->safeEmail(),
            'website_url' => $this->faker->url(),
            'postal_address' => $this->faker->word(),
            'team_id' => Team::factory(),
        ];
    }
}
