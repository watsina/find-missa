<?php

use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

/**
 * Copies regular, one-time, holiday and adoration chapel schedules into the
 * "schedules" table, and turns rules and chapel exceptions into overrides.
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

    public function up(): void
    {
        DB::transaction(function () {
            $this->moveRegularSchedules();
            $this->moveOneTimeActivities();
            $this->moveHolidaySchedules();
            $this->moveAdorationChapels();
            $this->turnRulesIntoOverrides();
            $this->moveOverrideDays();
        });
    }

    private function moveRegularSchedules(): void
    {
        $variations = DB::table('schedule_day_details')->get()->groupBy('activity_schedule_id');
        $periods = DB::table('schedule_periods')->get()->keyBy('id');

        foreach (DB::table('activity_schedules')->orderBy('id')->get() as $schedule) {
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

    private function moveOneTimeActivities(): void
    {
        foreach (DB::table('one_time_activities')->orderBy('id')->get() as $activity) {
            $this->insert([
                ...$this->activity($activity, "one-time activity {$activity->id}"),
                'day_pattern' => 'date',
                'date' => $this->date($activity->date),
                'note' => $activity->reason,
            ]);
        }
    }

    private function moveHolidaySchedules(): void
    {
        $times = DB::table('liturgical_schedule_times')
            ->join('liturgical_schedules', 'liturgical_schedules.id', 'liturgical_schedule_id')
            ->join('holidays', 'holidays.id', 'holiday_id')
            ->orderBy('liturgical_schedule_times.id')
            ->get([
                'liturgical_schedule_times.*', 'liturgical_schedules.church_id', 'liturgical_schedules.team_id',
                'liturgical_schedules.year', 'replaces_regular_schedule', 'notes', 'holidays.slug',
            ]);

        foreach ($times as $time) {
            $this->insert([
                ...$this->activity($time, "holiday schedule time {$time->id}"),
                'day_pattern' => 'feast',
                'holiday_slug' => $time->slug,
                'year' => $time->year,
                'replaces_regular' => $time->replaces_regular_schedule,
                'note' => $time->notes,
            ]);
        }
    }

    /**
     * A chapel's hours become adoration schedules. For each day, the old app
     * used the first schedule that covers it.
     */
    private function moveAdorationChapels(): void
    {
        foreach (DB::table('adoration_chapels')->get() as $chapel) {
            $schedules = DB::table('adoration_chapel_schedules')->where('adoration_chapel_id', $chapel->id)->orderBy('id')->get();
            $details = DB::table('adoration_chapel_schedule_details')->get()->groupBy('adoration_chapel_schedule_id');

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
     * The usual hours are cancelled for those days. Different hours become
     * entries for single dates, which overrides don't affect.
     */
    private function moveChapelExceptions(object $chapel, Collection $usualHours): void
    {
        foreach (DB::table('adoration_chapel_exceptions')->where('adoration_chapel_id', $chapel->id)->get() as $exception) {
            $days = array_values(array_filter(self::DAYS, fn (string $day) => $this->covers($exception, $day)));

            if ($usualHours->isNotEmpty()) {
                DB::table('schedule_overrides')->insert([
                    'team_id' => $chapel->team_id,
                    'name' => Str::limit($exception->reason ?: 'Adoration chapel', 250),
                    'reason' => $exception->reason,
                    'scope_type' => 'church',
                    'scope_id' => $chapel->church_id,
                    'activity_type' => 'adoration',
                    'target_times' => $usualHours->pluck('start_time')->unique()->values()->toJson(),
                    'days_of_week' => $days === self::DAYS ? null : json_encode($days),
                    'start_date' => $this->date($exception->start_date),
                    'end_date' => $this->date($exception->end_date),
                    'action' => 'exclude',
                    'created_at' => $exception->created_at,
                    'updated_at' => $exception->updated_at,
                ]);
            }

            if ($hours = $this->openingHours($exception, $exception)) {
                foreach (now()->parse($exception->start_date)->daysUntil($exception->end_date) as $date) {
                    if (in_array($date->englishDayOfWeek, $days)) {
                        $this->insert([
                            ...$this->chapelActivity($chapel),
                            ...$hours,
                            'day_pattern' => 'date',
                            'date' => $date->toDateString(),
                            'note' => $exception->reason ?? $chapel->notes,
                        ]);
                    }
                }
            }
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
    private function turnRulesIntoOverrides(): void
    {
        $allHolidays = DB::table('holidays')->orderBy('id')->pluck('slug')->toJson();

        foreach (DB::table('schedule_rules')->where('action', 'exclude')->get() as $rule) {
            if ($rule->condition_type !== 'liturgical_day') {
                $this->fail("rule {$rule->id} ({$rule->name}) applies to \"public holidays\", which meant every feast. Choose its feasts, or delete it");
            }

            DB::table('schedule_overrides')->insert([
                'team_id' => $rule->team_id,
                'name' => $rule->name,
                'reason' => $rule->description,
                'scope_type' => $rule->scope_type,
                'scope_id' => $rule->scope_id,
                'activity_type' => $rule->activity_type,
                'target_times' => $rule->target_times,
                'target_day_patterns' => $rule->target_day_patterns,
                'holiday_slugs' => json_decode($rule->condition_holidays ?? '') ? $rule->condition_holidays : $allHolidays,
                'action' => 'exclude',
                'is_active' => $rule->is_active,
                'created_at' => $rule->created_at,
                'updated_at' => $rule->updated_at,
            ]);
        }
    }

    /**
     * Overrides chose day patterns, which had no effect. They now choose days.
     */
    private function moveOverrideDays(): void
    {
        foreach (DB::table('schedule_overrides')->whereNotNull('target_day_patterns')->get() as $override) {
            $patterns = json_decode($override->target_day_patterns) ?? [];
            $days = array_intersect(self::DAYS, array_merge(...array_map(fn ($pattern) => self::PATTERN_DAYS[$pattern] ?? self::DAYS, $patterns)));

            DB::table('schedule_overrides')->where('id', $override->id)->update([
                'days_of_week' => in_array(count($days), [0, 7]) ? null : json_encode(array_values($days)),
            ]);
        }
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
            'type' => self::TYPES[$row->type] ?? $this->fail("{$name} has an unknown type, {$row->type}"),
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
        DB::table('schedules')->insert($schedule);
    }

    private function fail(string $problem): never
    {
        throw new \RuntimeException("Can't move the schedules: {$problem}. Nothing was changed.");
    }
};
