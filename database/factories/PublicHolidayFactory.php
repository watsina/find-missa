<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\PublicHoliday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicHoliday>
 */
class PublicHolidayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'date' => now()->year.'-10-09',
            'name' => 'Independence Day',
        ];
    }
}
