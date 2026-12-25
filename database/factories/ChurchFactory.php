<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Parish;
use Faker\Provider\en_US\Address;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * @extends Factory<\App\Models\Church>
 */
class ChurchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => $this->faker->name(),
            'type' => 'parish',
            'latitude' => $this->faker->latitude(),
            'longitude' => $this->faker->longitude(),
            'street_address' => $this->faker->streetAddress(),
            'postal_address' => $this->faker->postcode(),
            'contact_email' => $this->faker->safeEmail(),
            'website_url' => $this->faker->url(),
            'google_maps_link' => $this->faker->url(),
            'city' => $this->faker->city,
            'district' => Address::state(),
            'contact_phone' => $this->faker->phoneNumber(),
            'parishable_id' => fn (array $church) => Parish::factory()->state(['team_id' => $church['team_id']]),
            'parishable_type' => Relation::getMorphAlias(Parish::class),
        ];
    }
}
