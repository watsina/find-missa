<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Diocese;
use Faker\Provider\en_US\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Parish>
 */
class ParishFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => $this->faker->name(),
            'diocese_id' => fn (array $parish) => Diocese::factory()->state(['team_id' => $parish['team_id']]),
            'office_address' => $this->faker->word(),
            'contact_email' => $this->faker->safeEmail(),
            'website_url' => $this->faker->url(),
            'city' => $this->faker->city,
            'district' => Address::state(),
        ];
    }
}
