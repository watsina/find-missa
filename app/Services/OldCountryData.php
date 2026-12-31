<?php

namespace App\Services;

use stdClass;
use RuntimeException;
use App\Enums\DayPattern;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Models\PublicHoliday;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Temporary: turns a file from "Export" of the old version of Find Missa into
 * one that CountryData can import.
 *
 * To remove it, delete this class and its test, and what refers to it. Do that
 * before the migration that it uses, or the old tables, are removed.
 */
class OldCountryData
{
    protected const string VERSION = '1.0';

    protected const string MIGRATION = 'migrations/2026_12_26_000002_move_everything_into_schedules.php';

    protected const array TABLES = [
        'dioceses', 'parishes', 'sub_parishes', 'priests', 'churches', 'holidays', 'holiday_instances',
        'activity_schedules', 'schedule_periods', 'one_time_activities', 'liturgical_schedules', 'liturgical_schedule_times',
        'adoration_chapels', 'adoration_chapel_schedules', 'adoration_chapel_schedule_details', 'adoration_chapel_exceptions',
        'schedule_rules', 'schedule_overrides',
    ];

    /**
     * The file refers to the shared holidays by their ID, but doesn't have
     * them. This is the order in which the old version added them, from 1.
     */
    protected const array SHARED_HOLIDAYS = [
        'christmas', 'mary-mother-of-god', 'assumption', 'all-saints', 'immaculate-conception', 'epiphany',
        'presentation-of-the-lord', 'saint-joseph', 'annunciation', 'nativity-of-john-the-baptist', 'saints-peter-and-paul',
        'transfiguration', 'nativity-of-mary', 'exaltation-of-the-holy-cross', 'all-souls', 'christmas-eve', 'saint-stephen',
        'saint-john-apostle', 'holy-innocents', 'holy-family', 'ash-wednesday', 'first-sunday-of-lent', 'palm-sunday',
        'holy-thursday', 'good-friday', 'holy-saturday', 'easter-sunday', 'easter-monday', 'divine-mercy-sunday', 'ascension',
        'pentecost', 'trinity-sunday', 'corpus-christi', 'sacred-heart',
    ];

    /**
     * @param  array<string, mixed>  $data
     */
    public static function isOld(array $data): bool
    {
        return ($data['version'] ?? null) === self::VERSION;
    }

    /**
     * @param  array<string, mixed>  $data  The contents of the old file.
     * @return array<string, mixed> The same as a new file, with "notes" about what the old file doesn't say.
     *
     * @throws ValidationException
     */
    public function convert(array $data): array
    {
        $old = $this->rows($data);

        return [
            'version' => CountryData::VERSION,
            'tables' => [
                ...Arr::map(
                    Arr::only($old, ['dioceses', 'parishes', 'sub_parishes', 'priests', 'churches', 'holidays']),
                    fn (Collection $rows) => $rows->map(fn (stdClass $row) => (array) $row)->all(),
                ),
                ...$this->schedules($old),
                // The old version didn't have these, so keep the current ones.
                'public_holidays' => PublicHoliday::toBase()->get()->map(fn (stdClass $row) => (array) $row)->all(),
            ],
            'notes' => $this->notes($old),
        ];
    }

    /**
     * Get the rows as the old version stored them in its database.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, Collection<int, stdClass>>
     */
    protected function rows(array $data): array
    {
        $tables = $data['tables'] ?? [];

        if (array_diff(self::TABLES, array_keys($tables))) {
            $this->fail('This is not a complete export of the old version. Export the data again.');
        }

        // Dates are in UTC, which can be the day before. The export has the timezone.
        $timezone = CarbonImmutable::parse($data['exported_at'] ?? null)->getTimezone();

        return Arr::map($tables, fn (array $rows) => collect($rows)->sortBy('id')->values()->map(
            fn (array $row) => (object) array_map(fn (mixed $value) => match (true) {
                is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
                is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T[\d:.]+Z$/', $value) => CarbonImmutable::parse($value)->setTimezone($timezone)->toDateTimeString(),
                default => $value,
            }, $row)
        ));
    }

    /**
     * @param  array<string, Collection<int, stdClass>>  $old
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function schedules(array $old): array
    {
        $sharedHolidays = collect(self::SHARED_HOLIDAYS)->map(fn (string $slug, int $index) => (object) ['id' => $index + 1, 'slug' => $slug]);

        try {
            $new = (require database_path(self::MIGRATION))->convert([
                ...$old,
                'holidays' => $sharedHolidays->concat($old['holidays']),
                'schedule_day_details' => collect(),
            ]);
        } catch (RuntimeException $exception) {
            $this->fail($exception->getMessage());
        }

        return array_map(fn (array $rows) => Arr::map($rows, fn (array $row, int $index) => ['id' => $index + 1, ...$row]), $new);
    }

    /**
     * Some schedules differed by day, such as another language on Tuesdays. The
     * old export says which ones, but not how.
     *
     * @param  array<string, Collection<int, stdClass>>  $old
     * @return array<int, string> Such as "Christ the King (Kampala): mass at 07:00, weekdays".
     */
    protected function notes(array $old): array
    {
        $churches = $old['churches']->keyBy('id');

        return $old['activity_schedules']
            ->where('has_day_variations', true)
            ->map(fn (stdClass $schedule) => Str::squish("{$churches[$schedule->church_id]->name} ({$churches[$schedule->church_id]->city}): {$schedule->type} at {$schedule->start_time}, {$this->days($schedule)}"))
            ->sort()
            ->values()
            ->all();
    }

    protected function days(stdClass $schedule): string
    {
        return match ($schedule->day_pattern) {
            'daily' => 'every day',
            'specific' => DayPattern::joinDays(json_decode($schedule->days_of_week)),
            default => $schedule->day_pattern,
        };
    }

    protected function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
