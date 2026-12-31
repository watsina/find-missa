<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\Church;
use App\Models\Diocese;
use App\Enums\DayPattern;
use Illuminate\Support\Arr;
use Illuminate\Database\Seeder;
use App\Enums\ActivityTypeDescription;

/**
 * Adds a few churches in Kampala with their real schedules, to try the app with.
 */
class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        // Everything that is added belongs to the current team.
        Team::where('country', 'Uganda')->firstOrFail()->makeCurrent();

        foreach (require __DIR__.'/activity_data.php' as $dioceseData) {
            $diocese = Diocese::create($dioceseData['diocese_details']);

            foreach ($dioceseData['parishes'] as $parishData) {
                $parish = $diocese->parishes()->create($parishData['details']);

                foreach ($parishData['church_details'] as $churchData) {
                    $church = $parish->churches()->create($churchData['details']);
                    $this->addSchedules($church, $churchData['activity_details'] ?? []);
                }
            }
        }
    }

    /**
     * The data has one row for each day. Days with the same times become one
     * schedule.
     *
     * @param  array<int, array<string, string>>  $activities
     */
    protected function addSchedules(Church $church, array $activities): void
    {
        collect($activities)
            ->groupBy(fn (array $activity) => implode('|', Arr::except($activity, 'day_of_week')))
            ->each(function ($sameTime) use ($church) {
                $activity = $sameTime->first();
                $description = ActivityTypeDescription::from($activity['type']);

                $church->schedules()->create([
                    ...Arr::only($activity, ['start_time', 'end_time', 'language']),
                    'type' => $description->type(),
                    'activity_type_description' => $description,
                    'day_pattern' => DayPattern::Specific,
                    'days_of_week' => $sameTime->pluck('day_of_week')->all(),
                ]);
            });
    }
}
