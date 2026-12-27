<?php

use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\SpecialDay;
use App\Enums\ActivityType;
use App\Enums\SpecialDayKind;
use Illuminate\Support\Facades\DB;

/*
 * Can be deleted together with the old tables.
 */

beforeEach(function () {
    $this->church = Church::factory()->create();
});

function insertOld(string $table, array $row): int
{
    $owner = in_array($table, ['schedule_day_details', 'liturgical_schedule_times', 'adoration_chapel_schedules', 'adoration_chapel_schedule_details'])
        ? []
        : ['team_id' => test()->church->team_id];

    if (in_array($table, ['activity_schedules', 'one_time_activities', 'liturgical_schedules', 'adoration_chapels'])) {
        $owner['church_id'] = test()->church->id;
    }

    return DB::table($table)->insertGetId([...$owner, ...$row]);
}

function oldSchedule(array $attributes = []): int
{
    return insertOld('activity_schedules', ['type' => 'mass', 'start_time' => '07:00', 'language' => 'English', 'day_pattern' => 'weekdays', ...$attributes]);
}

function migrateSchedules(): void
{
    (require database_path('migrations/2026_12_26_000002_move_everything_into_schedules.php'))->up();
}

function moved(string ...$columns): array
{
    return Schedule::orderBy('id')->toBase()->get($columns)->map(fn ($row) => array_values((array) $row))->all();
}

test('regular schedules are copied', function () {
    oldSchedule(['language' => 'English ', 'end_time' => '07:45', 'effective_until' => '2026-12-31 00:00:00', 'created_at' => '2026-01-02 03:04:05']);
    oldSchedule(['day_pattern' => 'monthly-nth', 'week_of_month' => 1, 'day_of_week' => 'Friday']);

    migrateSchedules();

    expect(moved('day_pattern', 'days_of_week', 'week_of_month', 'start_time', 'end_time', 'language', 'effective_until', 'created_at'))->toBe([
        ['weekdays', null, null, '07:00', '07:45', 'English', '2026-12-31', '2026-01-02 03:04:05'],
        ['monthly-nth', '["Friday"]', 1, '07:00', null, 'English', null, null],
    ]);
});

test('types that search never found are corrected', function (string $oldType, string $type) {
    oldSchedule(['type' => $oldType]);

    migrateSchedules();

    expect(moved('type', 'activity_type_description'))->toBe([[$type, $oldType]]);
})->with([
    ['traditional-latin-mass', 'mass'],
    ['anticipation-mass', 'mass'],
    ['benediction', 'adoration'],
]);

test('a schedule that differs by day becomes one schedule per time', function () {
    $id = oldSchedule();
    insertOld('schedule_day_details', ['activity_schedule_id' => $id, 'day_of_week' => 'Tuesday', 'language' => 'Luganda']);
    insertOld('schedule_day_details', ['activity_schedule_id' => $id, 'day_of_week' => 'thursday', 'language' => 'Luganda']);
    insertOld('schedule_day_details', ['activity_schedule_id' => $id, 'day_of_week' => 'Friday', 'start_time' => '17:00']);
    insertOld('schedule_day_details', ['activity_schedule_id' => $id, 'day_of_week' => 'Monday', 'is_skipped' => true]);
    insertOld('schedule_day_details', ['activity_schedule_id' => $id, 'day_of_week' => 'Sunday', 'start_time' => '10:00']);

    migrateSchedules();

    expect(moved('day_pattern', 'days_of_week', 'start_time', 'language'))->toBe([
        ['specific', '["Wednesday"]', '07:00', 'English'],
        ['specific', '["Tuesday","Thursday"]', '07:00', 'Luganda'],
        ['specific', '["Friday"]', '17:00', 'English'],
    ]);
});

test('seasons return every year, and other periods become dates', function () {
    $period = fn (string $slug, ?int $teamId) => DB::table('schedule_periods')->insertGetId([
        'name' => $slug, 'slug' => $slug, 'team_id' => $teamId, 'start_date' => '2026-02-18', 'end_date' => '2026-04-02',
    ]);

    oldSchedule(['schedule_period_id' => $period('lent-2026', null)]);
    oldSchedule(['schedule_period_id' => $period('ordinary-time-ii-2026', null)]);
    oldSchedule(['schedule_period_id' => $period('school-holidays', $this->church->team_id), 'effective_from' => '2026-03-01']);

    migrateSchedules();

    expect(moved('season', 'effective_from', 'effective_until'))->toBe([
        ['lent', null, null],
        ['ordinary-time', null, null],
        [null, '2026-03-01', '2026-04-02'],
    ]);
});

test('one-time activities on the same date become one special day', function () {
    foreach (['09:00', '11:00'] as $time) {
        insertOld('one_time_activities', ['type' => 'mass', 'activity_type_description' => 'easter-mass', 'start_time' => $time, 'language' => 'English', 'date' => '2026-04-05', 'reason' => 'Easter']);
    }

    migrateSchedules();

    expect(SpecialDay::sole())
        ->scope_id->toBe($this->church->id)
        ->kind->toBe(SpecialDayKind::Periods)
        ->periods->toBe([['start' => '2026-04-05', 'end' => '2026-04-05']])
        ->activity_type->toBe(ActivityType::Mass)
        ->replaces_usual->toBeFalse()
        ->added_times->toBe([
            ['activity_type_description' => 'easter-mass', 'start_time' => '09:00', 'end_time' => null, 'language' => 'English', 'note' => 'Easter'],
            ['activity_type_description' => 'easter-mass', 'start_time' => '11:00', 'end_time' => null, 'language' => 'English', 'note' => 'Easter'],
        ]);
});

test('holiday schedules become one special day per activity, or a date if they were for one year', function () {
    $holiday = Holiday::factory()->create(['slug' => 'christmas']);
    DB::table('holiday_instances')->insert(['holiday_id' => $holiday->id, 'year' => 2026, 'date' => '2026-12-25']);
    $everyYear = insertOld('liturgical_schedules', ['holiday_id' => $holiday->id, 'replaces_regular_schedule' => true]);
    $oneYear = insertOld('liturgical_schedules', ['holiday_id' => $holiday->id, 'year' => 2026, 'replaces_regular_schedule' => false]);

    foreach ([[$everyYear, 'mass', '08:00'], [$everyYear, 'mass', '10:00'], [$everyYear, 'confession', '07:00'], [$oneYear, 'mass', '12:00']] as [$id, $type, $time]) {
        insertOld('liturgical_schedule_times', ['liturgical_schedule_id' => $id, 'type' => $type, 'start_time' => $time, 'language' => 'English']);
    }

    migrateSchedules();

    expect(SpecialDay::all()->map(fn (SpecialDay $day) => [$day->holiday_slugs, $day->periods, $day->activity_type->value, $day->replaces_usual, array_column($day->added_times, 'start_time')])->all())->toBe([
        [['christmas'], null, 'mass', true, ['08:00', '10:00']],
        [['christmas'], null, 'confession', true, ['07:00']],
        [null, [['start' => '2026-12-25', 'end' => '2026-12-25']], 'mass', false, ['12:00']],
    ]);
});

test('an adoration chapel becomes adoration schedules', function () {
    $chapel = insertOld('adoration_chapels', ['name' => 'Adoration Chapel', 'notes' => 'Ring the bell']);
    $weekdays = insertOld('adoration_chapel_schedules', ['adoration_chapel_id' => $chapel, 'day_pattern' => 'weekdays', 'opens_at' => '06:00', 'closes_at' => '21:00']);
    insertOld('adoration_chapel_schedule_details', ['adoration_chapel_schedule_id' => $weekdays, 'day_of_week' => 'Friday', 'is_open_24_hours' => true]);
    insertOld('adoration_chapel_schedule_details', ['adoration_chapel_schedule_id' => $weekdays, 'day_of_week' => 'Monday', 'is_closed' => true]);
    insertOld('adoration_chapel_schedules', ['adoration_chapel_id' => $chapel, 'day_pattern' => 'daily', 'opens_at' => '08:00', 'closes_at' => '12:00']);

    migrateSchedules();

    expect(moved('activity_type_description', 'day_pattern', 'days_of_week', 'start_time', 'end_time', 'language', 'note'))->toBe([
        ['adoration-chapel', 'specific', '["Tuesday","Wednesday","Thursday"]', '06:00', '21:00', null, 'Ring the bell'],
        ['adoration-chapel', 'specific', '["Friday"]', '00:00', '23:59', null, 'Ring the bell'],
        ['adoration-chapel', 'specific', '["Saturday","Sunday"]', '08:00', '12:00', null, 'Ring the bell'],
    ]);
});

test("a chapel's exceptions cancel its hours and add the different ones", function () {
    $chapel = insertOld('adoration_chapels', ['name' => null]);
    insertOld('adoration_chapel_schedules', ['adoration_chapel_id' => $chapel, 'day_pattern' => 'daily', 'opens_at' => '06:00', 'closes_at' => '21:00']);
    insertOld('adoration_chapel_exceptions', ['adoration_chapel_id' => $chapel, 'start_date' => '2026-06-01', 'end_date' => '2026-06-07', 'day_pattern' => 'weekdays', 'is_closed' => true, 'reason' => 'Retreat']);
    insertOld('adoration_chapel_exceptions', ['adoration_chapel_id' => $chapel, 'start_date' => '2026-06-13', 'end_date' => '2026-06-14', 'day_pattern' => 'daily', 'opens_at' => '09:00', 'closes_at' => '10:00']);

    migrateSchedules();

    expect(moved('day_pattern', 'start_time'))->toBe([['daily', '06:00']]);

    [$closed, $different] = SpecialDay::all()->all();
    expect($closed)
        ->periods->toBe([['start' => '2026-06-01', 'end' => '2026-06-07']])
        ->days_of_week->toBe(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'])
        ->cancelled_times->toBe(['06:00'])
        ->added_times->toBeNull()
        ->reason->toBe('Retreat');
    expect($different)
        ->days_of_week->toBeNull()
        ->cancelled_times->toBe(['06:00'])
        ->added_times->toBe([['activity_type_description' => 'adoration-chapel', 'start_time' => '09:00', 'end_time' => '10:00', 'language' => null, 'note' => null]]);
});

test('rules cancel times on the same feasts', function () {
    insertOld('schedule_rules', [
        'name' => 'No confession at Christmas', 'scope_type' => 'church', 'scope_id' => $this->church->id, 'activity_type' => 'confession',
        'condition_type' => 'liturgical_day', 'condition_holidays' => '["christmas"]', 'action' => 'exclude', 'target_day_patterns' => '["weekdays","saturday"]',
    ]);

    migrateSchedules();

    expect(SpecialDay::sole())
        ->kind->toBe(SpecialDayKind::Feasts)
        ->holiday_slugs->toBe(['christmas'])
        ->replaces_usual->toBeTrue()
        ->activity_type->toBe(ActivityType::Confession)
        ->days_of_week->toBe(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
});

test('overrides cancel or move the same times', function () {
    $override = ['name' => 'Holidays', 'scope_type' => 'church', 'scope_id' => $this->church->id, 'start_date' => '2026-06-01', 'end_date' => '2026-08-23', 'reason' => 'Holidays'];
    insertOld('schedule_overrides', [...$override, 'action' => 'exclude', 'target_times' => '["13:00:00"]']);
    insertOld('schedule_overrides', [...$override, 'action' => 'exclude']);
    insertOld('schedule_overrides', [...$override, 'action' => 'modify', 'replacement_times' => '[{"original":"19:00","replacement":"18:00"}]']);

    migrateSchedules();

    expect(SpecialDay::all()->map->only('periods', 'replaces_usual', 'cancelled_times', 'moved_times', 'reason')->all())->toEqual(array_map(
        fn (array $change) => ['periods' => [['start' => '2026-06-01', 'end' => '2026-08-23']], 'cancelled_times' => null, 'moved_times' => null, 'reason' => 'Holidays', ...$change],
        [
            ['replaces_usual' => false, 'cancelled_times' => ['13:00']],
            ['replaces_usual' => true],
            ['replaces_usual' => false, 'moved_times' => [['from' => '19:00', 'to' => '18:00']]],
        ],
    ));
});

test('it saves nothing when something can\'t be converted', function () {
    oldSchedule();
    insertOld('schedule_rules', ['name' => 'Every holiday', 'scope_type' => 'church', 'scope_id' => 1, 'condition_type' => 'public_holiday', 'action' => 'exclude']);

    expect(fn () => migrateSchedules())->toThrow(\RuntimeException::class, 'Every holiday');
    expect(Schedule::count())->toBe(0);
});
