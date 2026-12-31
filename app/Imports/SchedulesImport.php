<?php

namespace App\Imports;

use Closure;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Schedule;
use App\Enums\DayPattern;
use App\Models\SubParish;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;
use App\Enums\ActivityTypeDescription;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Imports the usual times of churches. Importing one again with another end time
 * updates it. The churches must exist, because adding
 * one for every misspelt name would leave duplicates on the public pages.
 */
class SchedulesImport extends SheetImport
{
    protected const array GROUPS_OF_DAYS = [
        'daily' => DayPattern::DAYS,
        'weekdays' => DayPattern::WORKING_DAYS,
    ];

    /**
     * @param  Collection<int, Collection<string, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        $churches = $this->churches();
        $unknown = $rows->reject(fn (Collection $row) => $churches->has($this->churchKey(...$this->names($row))));

        if ($unknown->isNotEmpty()) {
            $this->fail($unknown->map(fn (Collection $row) => sprintf(
                'Row %d: There is no church named %s in %s. Check the names, or add the church first.',
                $row['row'],
                $row['church_name'],
                collect($this->names($row))->slice(0, -1)->filter()->reverse()->join(', '),
            ))->values()->all());
        }

        foreach ($rows as $row) {
            $this->add($churches[$this->churchKey(...$this->names($row))], $row);
        }
    }

    /**
     * @param  Collection<string, mixed>  $row
     */
    protected function add(Church $church, Collection $row): void
    {
        $description = ActivityTypeDescription::from($row['activity_type']);
        $days = $this->days($row['day_of_week']);
        $pattern = DayPattern::forDays($days);

        $schedule = new Schedule([
            'type' => $description->type(),
            'activity_type_description' => $description,
            'day_pattern' => $pattern,
            'days_of_week' => $pattern === DayPattern::Specific ? $days : null,
            ...$row->only('language', 'start_time', 'end_time'),
        ]);

        $existing = $church->schedules->first(fn (Schedule $existing) => $existing->isSameAs($schedule));

        if ($existing) {
            $this->updateEndTime($existing, $schedule->end_time);

            return;
        }

        $church->schedules()->save($schedule);
        $church->schedules->push($schedule);
        $this->added++;
    }

    /**
     * An empty end time in the file keeps the current one.
     */
    protected function updateEndTime(Schedule $schedule, ?string $endTime): void
    {
        if ($endTime === null || $endTime === $schedule->end_time) {
            $this->existing++;

            return;
        }

        $schedule->update(['end_time' => $endTime]);
        $this->updated++;
    }

    /**
     * Get every church, by its name and what it belongs to.
     *
     * @return Collection<string, Church>
     */
    protected function churches(): Collection
    {
        return Church::with([
            'schedules',
            'parishable' => fn (MorphTo $parishable) => $parishable->morphWith([
                Parish::class => ['diocese'],
                SubParish::class => ['parish.diocese'],
            ]),
        ])->get()->keyBy(fn (Church $church) => $this->churchKey(
            $church->parish?->diocese?->name,
            $church->parish?->name,
            $church->parishable instanceof SubParish ? $church->parishable->name : null,
            $church->name,
        ));
    }

    protected function churchKey(?string ...$names): string
    {
        return Str::lower(implode('|', $names));
    }

    /**
     * @param  Collection<string, mixed>  $row
     * @return array<int, ?string>
     */
    protected function names(Collection $row): array
    {
        return [$row['diocese_name'], $row['parish_name'], $row['sub_parish_name'], $row['church_name']];
    }

    /**
     * Read "Daily", "Weekdays" or a list such as "Monday, Friday".
     *
     * @return array<int, string>
     */
    protected function days(string $text): array
    {
        return self::GROUPS_OF_DAYS[Str::lower($text)]
            ?? array_map(fn (string $day) => Str::title(trim($day)), explode(',', $text));
    }

    public function prepareForValidation(array $data, int $index): array
    {
        $data = parent::prepareForValidation($data, $index);

        return [
            'sub_parish_name' => null,
            ...$data,
            // "Anticipation Mass" becomes "anticipation-mass".
            'activity_type' => Str::slug($data['activity_type'] ?? ''),
            'start_time' => $this->time($data['start_time'] ?? null),
            'end_time' => $this->time($data['end_time'] ?? null),
        ];
    }

    /**
     * Write a time as "07:00". Excel saves it as a part of the day, so 0.5 is
     * noon, or as text such as "7:00:00" or "7:00 AM".
     */
    protected function time(?string $time): ?string
    {
        return match (true) {
            is_numeric($time) && $time < 1 => Date::excelToDateTimeObject((float) $time)->format('H:i'),
            (bool) preg_match('/^\d{1,2}:\d{2}(:\d{2})?( ?[ap]m)?$/i', $time ?? '') && strtotime($time) => date('H:i', strtotime($time)),
            default => $time,
        };
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'activity_type' => ['required', Rule::enum(ActivityTypeDescription::class)],
            'day_of_week' => ['required', function (string $attribute, string $value, Closure $fail) {
                if ($unknown = array_diff($this->days($value), DayPattern::DAYS)) {
                    $fail(implode(', ', $unknown).' is not a day. Use Daily, Weekdays, or days such as "Monday, Friday".');
                }
            }],
            'language' => ['required', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required_if:activity_type,adoration-chapel', 'nullable', 'date_format:H:i', 'after:*.start_time'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            ...parent::customValidationMessages(),
            'activity_type.enum' => ':input is not an activity type. Use one such as Mass, Confession or Adoration.',
            'start_time.date_format' => ':input is not a time. Write it like 07:00 or 17:30.',
            'end_time.date_format' => ':input is not a time. Write it like 07:00 or 17:30.',
            'end_time.after' => 'The end_time must be after the start_time.',
            'end_time.required_if' => 'An adoration chapel needs an end_time.',
        ];
    }
}
