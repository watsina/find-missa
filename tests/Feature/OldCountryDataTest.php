<?php

use App\Models\Team;
use App\Models\User;
use App\Models\Church;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\SpecialDay;
use Laravel\Fortify\Fortify;
use App\Models\PublicHoliday;
use Illuminate\Http\UploadedFile;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

/*
 * Temporary: can be deleted together with OldCountryData. The migration tests
 * cover how each kind of schedule is converted.
 */

beforeEach(function () {
    Mail::fake();
    $this->admin = User::factory()->withTwoFactor()->create(['is_super_admin' => true]);
    $team = Team::factory()->create();
    $this->admin->update(['current_team_id' => $team->id]);
    $this->actingAs($this->admin->fresh());
    $team->makeCurrent();
});

/**
 * A small file of the old version, with IDs that are something else here.
 *
 * @param  array<string, array<int, array<string, mixed>>>  $tables  Tables to replace.
 */
function oldExport(array $tables = []): array
{
    $times = ['created_at' => '2026-02-12T02:54:32.000000Z', 'updated_at' => '2026-02-12T02:54:32.000000Z'];
    $mass = ['type' => 'mass', 'activity_type_description' => 'mass', 'start_time' => '07:00', 'end_time' => null, 'language' => 'English', ...$times];
    $owned = ['church_id' => 93, 'team_id' => 1];

    return ['exported_at' => '2026-12-25T17:00:08+03:00', 'version' => '1.0', 'team_id' => 1, 'tables' => [
        ...array_fill_keys([
            'sub_parishes', 'priests', 'schedule_periods', 'activity_times', 'activity_time_exceptions', 'one_time_activities',
            'global_activity_time_exceptions', 'schedule_rules', 'adoration_chapels', 'adoration_chapel_schedules',
            'adoration_chapel_schedule_details', 'adoration_chapel_exceptions',
        ], []),
        'dioceses' => [['id' => 51, 'name' => 'Kampala', 'type' => 'archdiocese', 'code_name' => 'kampala', 'team_id' => 1, ...$times]],
        'parishes' => [['id' => 52, 'name' => 'Christ the King', 'code_name' => 'christ-the-king-parish', 'diocese_id' => 51, 'team_id' => 1, ...$times]],
        'churches' => [['id' => 93, 'name' => 'Christ  the King ', 'city' => 'Kampala', 'code_name' => 'christ-the-king', 'parishable_type' => 'parish', 'parishable_id' => 52, 'priest_id' => null, 'team_id' => 1, ...$times]],
        'activity_schedules' => [[
            'id' => 7, ...$mass, ...$owned, 'day_pattern' => 'specific', 'days_of_week' => ['Tuesday', 'Friday'], 'week_of_month' => null, 'day_of_week' => null,
            'has_day_variations' => true, 'schedule_period_id' => null, 'effective_from' => null, 'effective_until' => null,
        ]],
        'holidays' => [[
            'id' => 35, 'name' => 'Martyrs Day', 'slug' => 'martyrs-day', 'type' => 'fixed', 'fixed_month' => 6, 'fixed_day' => 3, 'computation_rule' => null,
            'is_holy_day_of_obligation' => true, 'is_universal' => false, 'liturgical_color' => 'red', 'suppresses_regular_schedule' => true, 'team_id' => 1, ...$times,
        ]],
        // Midnight of 3 June in Uganda.
        'holiday_instances' => [['id' => 618, 'holiday_id' => 35, 'year' => 2026, 'date' => '2026-06-02T21:00:00.000000Z']],
        'liturgical_schedules' => [
            ['id' => 1, 'holiday_id' => 1, 'year' => null, 'replaces_regular_schedule' => true, 'notes' => null, ...$owned, ...$times],
            ['id' => 2, 'holiday_id' => 35, 'year' => 2026, 'replaces_regular_schedule' => true, 'notes' => null, ...$owned, ...$times],
        ],
        'liturgical_schedule_times' => [
            ['id' => 1, 'liturgical_schedule_id' => 1, ...$mass],
            ['id' => 2, 'liturgical_schedule_id' => 2, ...$mass],
        ],
        'schedule_overrides' => [[
            'id' => 2, 'name' => 'Parish Day', 'reason' => 'Parish Day', 'scope_type' => 'church', 'scope_id' => 93, 'team_id' => 1, 'activity_type' => 'mass',
            'target_times' => ['07:00'], 'target_day_patterns' => null, 'start_date' => '2025-06-22', 'end_date' => '2025-06-22', 'action' => 'exclude',
            'replacement_times' => null, 'is_active' => true, ...$times,
        ]],
        ...$tables,
    ]];
}

function importOldData(array $data): TestResponse
{
    $file = UploadedFile::fake()->createWithContent('uganda-full-export.json', json_encode($data));
    $code = app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt(test()->admin->two_factor_secret));

    return test()->postJson(route('country-data.update'), ['file' => $file, 'code' => $code]);
}

test('a file of the old version replaces the data', function () {
    // The first shared holiday of the old version was Christmas. Here it's another one.
    Holiday::factory()->easter()->create();
    Holiday::factory()->christmas()->create();
    Church::factory()->create(['name' => 'Replaced']);

    importOldData(oldExport())->assertOk()->assertJson(['imported' => ['churches' => 1, 'schedules' => 1, 'special_days' => 3]]);

    $church = Church::sole();
    expect($church->parish->diocese->name)->toBe('Kampala')
        ->and($church->created_at->toDateTimeString())->toBe('2026-02-12 05:54:32')
        ->and(Schedule::sole()->only('church_id', 'days_of_week', 'start_time'))->toBe(['church_id' => $church->id, 'days_of_week' => ['Tuesday', 'Friday'], 'start_time' => '07:00'])
        ->and(SpecialDay::orderBy('id')->get()->map->only('scope_id', 'holiday_slugs', 'periods', 'cancelled_times')->all())->toBe([
            ['scope_id' => $church->id, 'holiday_slugs' => ['christmas'], 'periods' => null, 'cancelled_times' => null],
            ['scope_id' => $church->id, 'holiday_slugs' => null, 'periods' => [['start' => '2026-06-03', 'end' => '2026-06-03']], 'cancelled_times' => null],
            ['scope_id' => $church->id, 'holiday_slugs' => null, 'periods' => [['start' => '2025-06-22', 'end' => '2025-06-22']], 'cancelled_times' => ['07:00']],
        ]);
});

test('it says which schedules to check, because the file does not have their differences by day', function () {
    Holiday::factory()->christmas()->create();

    importOldData(oldExport())->assertJsonPath('notes', ['Christ the King (Kampala): mass at 07:00, Tuesday and Friday']);
});

test('public holidays stay, because the old version did not have them', function () {
    Holiday::factory()->christmas()->create();
    PublicHoliday::factory()->create(['date' => '2027-01-26']);

    importOldData(oldExport())->assertOk();

    expect(PublicHoliday::sole()->date->toDateString())->toBe('2027-01-26');
});

test('a file with a problem changes nothing', function (\Closure $data, string $error) {
    Holiday::factory()->christmas()->create();
    $church = Church::factory()->create();

    importOldData($data())->assertJsonValidationErrors(['file' => $error]);

    $this->assertModelExists($church);
    Mail::assertNothingSent();
})->with([
    'a missing table' => [fn () => tap(oldExport(), function (array &$data) {
        unset($data['tables']['churches']);
    }), 'not a complete export of the old version'],
    'something that cannot be converted' => [fn () => oldExport(['schedule_rules' => [
        ['id' => 1, 'name' => 'Every holiday', 'action' => 'exclude', 'condition_type' => 'public_holiday'],
    ]]), 'Every holiday'],
    'an unknown holiday' => [fn () => oldExport(['liturgical_schedules' => [
        ['id' => 1, 'holiday_id' => 99, 'church_id' => 93, 'team_id' => 1, 'year' => null],
    ]]), 'unknown holiday, 99'],
]);
