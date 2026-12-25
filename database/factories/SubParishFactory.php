<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Parish;
use Faker\Provider\en_US\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\SubParish>
 */
class SubParishFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => $this->faker->name(),
            'parish_id' => fn (array $subParish) => Parish::factory()->state(['team_id' => $subParish['team_id']]),
            'city' => $this->faker->city,
            'district' => Address::state(),
            'contact_email' => $this->faker->safeEmail(),
            'website_url' => $this->faker->url(),
            'office_address' => $this->faker->word(),
        ];
    }
}
