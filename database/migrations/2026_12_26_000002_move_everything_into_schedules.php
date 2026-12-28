<?php

use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

/**
 * Copies the usual times, and the hours of adoration chapels, into "schedules".
 * Holiday schedules, one-time activities, overrides, rules and the exceptions
 * of chapels become "special_days".
 *
 * The old tables aren't changed. If something can't be converted, nothing is
 * saved and the message says what to correct.
 */
return new class extends Migration
{
    private const array DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    private const array PATTERN_DAYS = [
        'daily' => self::DAYS,
        'weekdays' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
        'saturday' => ['Saturday'],
        'sunday' => ['Sunday'],
    ];

    /**
     * Imports used to save these as types, so search didn't find them.
     */
    private const array TYPES = [
        'mass' => 'mass',
        'anticipation-mass' => 'mass',
        'traditional-latin-mass' => 'mass',
        'confession' => 'confession',
        'adoration' => 'adoration',
        'benediction' => 'adoration',
        'exposition' => 'adoration',
    ];

    private const array OLD_TABLES = [
        'activity_schedules', 'schedule_day_details', 'schedule_periods', 'one_time_activities',
        'liturgical_schedules', 'liturgical_schedule_times', 'holidays', 'holiday_instances',
        'adoration_chapels', 'adoration_chapel_schedules', 'adoration_chapel_schedule_details', 'adoration_chapel_exceptions',
        'schedule_rules', 'schedule_overrides',
    ];

    /** @var array<string, Collection<int, stdClass>> The old rows, by table and in the order of their IDs. */
    private array $old;

    /** @var array{schedules: array<int, array<string, mixed>>, special_days: array<int, array<string, mixed>>} */
    private array $new;

    public function up(): void
    {
        DB::transaction(function () {
            $old = collect(self::OLD_TABLES)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->orderBy('id')->get()]);

            foreach ($this->convert($old->all()) as $table => $rows) {
                foreach ($rows as $row) {
                    DB::table($table)->insert($row);
                }
            }
        });
    }

    /**
     * Also used to import a file of the old version (see OldCountryData).
     *
     * @param  array<string, Collection<int, stdClass>>  $old  The old rows, by table and in the order of their IDs.
     * @return array{schedules: array<int, array<string, mixed>>, special_days: array<int, array<string, mixed>>}
     */
    public function convert(array $old): array
    {
        $this->old = $old;
        $this->new = ['schedules' => [], 'special_days' => []];

        $this->moveRegularSchedules();
        $this->moveOneTimeActivities();
        $this->moveHolidaySchedules();
        $this->moveAdorationChapels();
        $this->moveRules();
        $this->moveOverrides();

        return $this->new;
    }

    private function moveRegularSchedules(): void
    {
        $variations = $this->old['schedule_day_details']->groupBy('activity_schedule_id');
        $periods = $this->old['schedule_periods']->keyBy('id');

        foreach ($this->old['activity_schedules'] as $schedule) {
            $shared = [
                ...$this->activity($schedule, "schedule {$schedule->id}"),
                ...$this->period($schedule, $periods->get($schedule->schedule_period_id)),
            ];

            foreach ($this->timetable($schedule, $variations->get($schedule->id, collect())) as $row) {
                $this->insert([...$shared, ...$row]);
            }
        }
    }

    /**
     * Split a schedule that differs by day into one schedule for each time,
     * such as Monday to Thursday at 07:00 and Friday at 17:00.
     *
     * @return array<int, array<string, mixed>>
     */
    private function timetable(object $schedule, Collection $variations): array
    {
        if ($schedule->day_pattern === 'monthly-nth') {
            $variation = $variations->first(fn ($variation) => $this->day($variation->day_of_week) === $schedule->day_of_week);

            return $variation?->is_skipped ? [] : [[
                ...($variation ? $this->differences($schedule, $variation) : []),
                'day_pattern' => 'monthly-nth',
                'week_of_month' => $schedule->week_of_month,
                'days_of_week' => json_encode([$schedule->day_of_week]),
            ]];
        }

        $days = self::PATTERN_DAYS[$schedule->day_pattern]
            ?? array_map($this->day(...), json_decode($schedule->days_of_week ?? '[]'));

        if (! $days || array_diff($days, self::DAYS)) {
            $this->fail("schedule {$schedule->id} has no valid days");
        }

        $variations = $variations->filter(fn ($variation) => in_array($this->day($variation->day_of_week), $days));

        return $variations
            ->reject(fn ($variation) => $variation->is_skipped)
            ->groupBy(fn ($variation) => json_encode($this->differences($schedule, $variation)))
            ->map(fn (Collection $same) => [
                ...$this->differences($schedule, $same->first()),
                ...$this->days($same->map(fn ($variation) => $this->day($variation->day_of_week))->all()),
            ])
            ->when(
                array_diff($days, $variations->map(fn ($variation) => $this->day($variation->day_of_week))->all()),
                fn (Collection $rows, array $unchangedDays) => $rows->prepend($this->days($unchangedDays))
            )
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function differences(object $schedule, object $variation): array
    {
        return array_filter([
            'start_time' => $this->time($variation->start_time),
            'end_time' => $this->time($variation->end_time),
            'language' => $variation->language,
            'activity_type_description' => $variation->activity_type_description,
        ]);
    }

    /**
     * Seasons used to be saved for each year, such as "Lent 2026". They are now
     * calculated. A team's own periods become start and end dates.
     *
     * @return array<string, mixed>
     */
    private function period(object $schedule, ?object $period): array
    {
        $from = $schedule->effective_from;
        $until = $schedule->effective_until;
        $season = null;

        if ($period && $period->team_id === null) {
            $season = Str::of($period->slug)->beforeLast('-')->toString();
            $season = [
                'christmas-season' => 'christmas',
                'easter-season' => 'easter',
                'ordinary-time-i' => 'ordinary-time',
                'ordinary-time-ii' => 'ordinary-time',
            ][$season] ?? $season;

            if (! in_array($season, ['advent', 'christmas', 'lent', 'holy-week', 'easter', 'ordinary-time'])) {
                $this->fail("schedule {$schedule->id} belongs to an unknown season, {$period->slug}");
            }
        } elseif ($period) {
            $from = max($from, $period->start_date);
            $until = min(array_filter([$until, $period->end_date]));
        }

        return [
            'season' => $season,
            'effective_from' => $this->date($from),
            'effective_until' => $this->date($until),
        ];
    }

    /**
     * Activities on the same date at one church become one special day.
     */
    private function moveOneTimeActivities(): void
    {
        $this->old['one_time_activities']
            ->groupBy(fn ($activity) => implode('|', [$activity->church_id, $this->date($activity->date), $this->type($activity, "one-time activity {$activity->id}")]))
            ->each(fn (Collection $activities) => $this->insertSpecialDay($activities->first(), [
                ...$this->on($activities->first()->date),
                'activity_type' => $this->type($activities->first(), ''),
                'added_times' => $activities->map(fn ($activity) => $this->addedTime($activity, $activity->reason)),
            ]));
    }

    /**
     * The times of one church on one feast become one special day.
     */
    private function moveHolidaySchedules(): void
    {
        $times = $this->old['liturgical_schedule_times']->groupBy('liturgical_schedule_id');
        $holidays = $this->old['holidays']->pluck('slug', 'id');

        foreach ($this->old['liturgical_schedules'] as $schedule) {
            $holiday = $holidays[$schedule->holiday_id] ?? $this->fail("holiday schedule {$schedule->id} is for an unknown holiday, {$schedule->holiday_id}");

            foreach ($times->get($schedule->id, collect())->groupBy(fn ($time) => $this->type($time, "holiday schedule time {$time->id}")) as $type => $sameType) {
                $this->insertSpecialDay($schedule, [
                    ...$schedule->year
                        ? $this->on($this->dateOfHoliday($schedule))
                        : ['kind' => 'feasts', 'holiday_slugs' => [$holiday]],
                    'activity_type' => $type,
                    'replaces_usual' => $schedule->replaces_regular_schedule,
                    'added_times' => $sameType->map(fn ($time) => $this->addedTime($time, $schedule->notes)),
                ]);
            }
        }
    }

    private function dateOfHoliday(object $schedule): string
    {
        return $this->old['holiday_instances']->where('holiday_id', $schedule->holiday_id)->where('year', $schedule->year)->first()->date
            ?? $this->fail("holiday schedule {$schedule->id} is for {$schedule->year}, but its holiday has no date in that year");
    }

    /**
     * A chapel's hours become adoration schedules. For each day, the old app
     * used the first schedule that covers it.
     */
    private function moveAdorationChapels(): void
    {
        foreach ($this->old['adoration_chapels'] as $chapel) {
            $schedules = $this->old['adoration_chapel_schedules']->where('adoration_chapel_id', $chapel->id);
            $details = $this->old['adoration_chapel_schedule_details']->groupBy('adoration_chapel_schedule_id');

            $hours = collect(self::DAYS)
                ->mapWithKeys(function (string $day) use ($schedules, $details) {
                    $schedule = $schedules->first(fn ($schedule) => $this->covers($schedule, $day));
                    $detail = $details->get($schedule?->id)?->first(fn ($detail) => $this->day($detail->day_of_week) === $day);

                    return [$day => $schedule ? $this->openingHours($detail ?? $schedule, $schedule) : null];
                })
                ->filter();

            foreach ($hours->keys()->groupBy(fn (string $day) => json_encode($hours[$day])) as $days) {
                $this->insert([...$this->chapelActivity($chapel), ...$hours[$days->first()], ...$this->days($days->all())]);
            }

            $this->moveChapelExceptions($chapel, $hours);
        }
    }

    /**
     * Cancel the usual hours for those days, and add the different ones.
     */
    private function moveChapelExceptions(object $chapel, Collection $usualHours): void
    {
        foreach ($this->old['adoration_chapel_exceptions']->where('adoration_chapel_id', $chapel->id) as $exception) {
            $days = array_values(array_filter(self::DAYS, fn (string $day) => $this->covers($exception, $day)));
            $hours = $this->openingHours($exception, $exception);

            $this->insertSpecialDay($chapel, [
                ...$this->on($exception->start_date, $exception->end_date),
                'days_of_week' => $days === self::DAYS ? null : $days,
                'activity_type' => 'adoration',
                'cancelled_times' => $usualHours->pluck('start_time')->unique()->values(),
                'added_times' => $hours ? [['activity_type_description' => 'adoration-chapel', ...$hours, 'language' => null, 'note' => null]] : null,
                'reason' => $exception->reason,
                'created_at' => $exception->created_at,
                'updated_at' => $exception->updated_at,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function chapelActivity(object $chapel): array
    {
        $name = in_array(Str::lower($chapel->name ?? ''), ['', 'adoration chapel']) ? null : $chapel->name;

        return [
            'team_id' => $chapel->team_id,
            'church_id' => $chapel->church_id,
            'type' => 'adoration',
            'activity_type_description' => 'adoration-chapel',
            'note' => implode('. ', array_filter([$name, $chapel->notes])) ?: null,
            'created_at' => $chapel->created_at,
            'updated_at' => $chapel->updated_at,
        ];
    }

    /**
     * @return array{start_time: string, end_time: ?string}|null
     */
    private function openingHours(object $hours, object $default): ?array
    {
        return match (true) {
            (bool) ($hours->is_closed || $default->is_closed) => null,
            (bool) $hours->is_open_24_hours => ['start_time' => '00:00', 'end_time' => '23:59'],
            default => [
                'start_time' => $this->time($hours->opens_at ?? $default->opens_at) ?? '00:00',
                'end_time' => $this->time($hours->closes_at ?? $default->closes_at),
            ],
        };
    }

    /**
     * Rules cancelled times on certain feasts. Only that action ever worked.
     */
    private function moveRules(): void
    {
        $allHolidays = $this->old['holidays']->pluck('slug')->unique()->values();

        foreach ($this->old['schedule_rules']->where('action', 'exclude') as $rule) {
            if ($rule->condition_type !== 'liturgical_day') {
                $this->fail("rule {$rule->id} ({$rule->name}) applies to \"public holidays\", which meant every feast. Choose its feasts, or delete it");
            }

            $this->insertSpecialDay($rule, [
                ...$this->whatItCancels($rule),
                'kind' => 'feasts',
                'holiday_slugs' => json_decode($rule->condition_holidays ?? '') ?: $allHolidays,
                'reason' => $rule->description,
            ]);
        }
    }

    private function moveOverrides(): void
    {
        foreach ($this->old['schedule_overrides'] as $override) {
            $targets = json_decode($override->target_times ?? '[]');

            $moves = collect(json_decode($override->replacement_times ?? '[]'))
                ->filter(fn ($move) => ! $targets || in_array($move->original, $targets))
                ->map(fn ($move) => ['from' => $this->time($move->original), 'to' => $this->time($move->replacement)])
                ->values();

            $this->insertSpecialDay($override, [
                ...$this->whatItCancels($override),
                ...$this->on($override->start_date, $override->end_date),
                ...$override->action === 'modify' ? ['replaces_usual' => false, 'cancelled_times' => null, 'moved_times' => $moves] : [],
                'reason' => $override->reason,
            ]);
        }
    }

    /**
     * Rules and overrides without times cancelled everything.
     *
     * @return array<string, mixed>
     */
    private function whatItCancels(object $row): array
    {
        $times = array_map($this->time(...), json_decode($row->target_times ?? '[]') ?: []);

        return [
            'scope_type' => $row->scope_type,
            'scope_id' => $row->scope_id,
            'activity_type' => $row->activity_type,
            'days_of_week' => $this->daysOfPatterns(json_decode($row->target_day_patterns ?? '[]') ?: []),
            'replaces_usual' => $times === [],
            'cancelled_times' => $times ?: null,
            'is_active' => $row->is_active,
        ];
    }

    /**
     * @param  array<int, string>  $patterns
     * @return ?array<int, string>
     */
    private function daysOfPatterns(array $patterns): ?array
    {
        $days = array_intersect(self::DAYS, array_merge(...array_map(fn (string $pattern) => self::PATTERN_DAYS[$pattern] ?? self::DAYS, $patterns)));

        return in_array(count($days), [0, 7]) ? null : array_values($days);
    }

    /**
     * @return array<string, mixed>
     */
    private function on(string $start, ?string $end = null): array
    {
        return ['kind' => 'periods', 'periods' => [['start' => $this->date($start), 'end' => $this->date($end ?? $start)]]];
    }

    /**
     * @return array<string, mixed>
     */
    private function addedTime(object $row, ?string $note): array
    {
        return [
            'activity_type_description' => $row->activity_type_description ?: $row->type,
            'start_time' => $this->time($row->start_time),
            'end_time' => $this->time($row->end_time),
            'language' => trim($row->language) ?: null,
            'note' => $note,
        ];
    }

    private function type(object $row, string $name): string
    {
        return self::TYPES[$row->type] ?? $this->fail("{$name} has an unknown type, {$row->type}");
    }

    /**
     * @param  object  $source  The old record, which has the team and usually the church.
     * @param  array<string, mixed>  $specialDay
     */
    private function insertSpecialDay(object $source, array $specialDay): void
    {
        $this->new['special_days'][] = array_map(fn ($value) => is_iterable($value) ? collect($value)->toJson(JSON_UNESCAPED_UNICODE) : $value, [
            'team_id' => $source->team_id,
            'scope_type' => 'church',
            'scope_id' => $source->church_id ?? null,
            'created_at' => $source->created_at,
            'updated_at' => $source->updated_at,
            ...$specialDay,
        ]);
    }

    /**
     * Get what all kinds of schedules have in common.
     *
     * @return array<string, mixed>
     */
    private function activity(object $row, string $name): array
    {
        return [
            'team_id' => $row->team_id,
            'church_id' => $row->church_id,
            'type' => $this->type($row, $name),
            'activity_type_description' => $row->activity_type_description ?: $row->type,
            'start_time' => $this->time($row->start_time),
            'end_time' => $this->time($row->end_time),
            'language' => trim($row->language),
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
        ];
    }

    /**
     * @param  array<int, string>  $days
     * @return array{day_pattern: string, days_of_week: ?string}
     */
    private function days(array $days): array
    {
        $days = array_values(array_intersect(self::DAYS, $days));
        $pattern = array_search($days, self::PATTERN_DAYS);

        return [
            'day_pattern' => $pattern ?: 'specific',
            'days_of_week' => $pattern ? null : json_encode($days),
        ];
    }

    private function covers(object $schedule, string $day): bool
    {
        $days = self::PATTERN_DAYS[$schedule->day_pattern] ?? json_decode($schedule->days_of_week ?? '[]');

        return in_array($day, array_map($this->day(...), $days));
    }

    private function day(?string $day): string
    {
        return ucfirst(strtolower(trim($day ?? '')));
    }

    private function time(?string $time): ?string
    {
        return $time ? substr($time, 0, 5) : null;
    }

    private function date(?string $date): ?string
    {
        return $date ? substr($date, 0, 10) : null;
    }

    /**
     * @param  array<string, mixed>  $schedule
     */
    private function insert(array $schedule): void
    {
        $this->new['schedules'][] = $schedule;
    }

    private function fail(string $problem): never
    {
        throw new \RuntimeException("Can't move the schedules: {$problem}. Nothing was changed.");
    }
};
