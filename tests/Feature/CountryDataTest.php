<?php

use App\Models\Team;
use App\Models\User;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\SubParish;
use Laravel\Fortify\Fortify;
use App\Models\PublicHoliday;
use App\Models\UserActionLog;
use App\Models\ScheduleOverride;
use Illuminate\Http\UploadedFile;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\DB;
use App\Mail\CountryDataBackupEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    Mail::fake();
    $this->admin = User::factory()->withTwoFactor()->create(['is_super_admin' => true]);
    $this->uganda = Team::factory()->create(['name' => 'Uganda']);
    $this->kenya = Team::factory()->create(['name' => 'Kenya']);

    Holiday::factory()->christmas()->create();
    workIn($this->uganda);
});

function workIn(Team $team): void
{
    test()->admin->update(['current_team_id' => $team->id]);
    test()->actingAs(test()->admin->fresh());
    $team->makeCurrent();
}

/**
 * Add at least one row to every table that is copied.
 */
function fillCountry(): void
{
    $diocese = Diocese::factory()->create();
    $parish = Parish::factory()->for($diocese)->create();
    $subParish = SubParish::factory()->for($parish)->create();
    $priest = Priest::factory()->for($parish)->create();
    $church = Church::factory()->for($parish, 'parishable')->create(['name' => 'Main', 'priest_id' => $priest->id, 'latitude' => 0.35411234]);
    $chapel = Church::factory()->for($subParish, 'parishable')->create(['name' => 'Chapel', 'priest_id' => null]);

    Holiday::factory()->create(['name' => 'Saint Kizito', 'slug' => 'saint-kizito', 'team_id' => $diocese->team_id]);
    PublicHoliday::factory()->create();
    Schedule::factory()->at($church)->create(['note' => 'Outside', 'days_of_week' => ['Monday', 'Friday'], 'day_pattern' => 'specific']);
    Schedule::factory()->at($chapel)->onFeast('christmas', 2026)->create();
    Schedule::factory()->at($chapel)->onFeast('saint-kizito')->create();
    ScheduleOverride::factory()->forChurch($chapel)->create(['target_times' => ['07:00']]);
    ScheduleOverride::factory()->forDiocese($diocese->id)->create(['holiday_slugs' => ['christmas']]);
}

function exportedData(): array
{
    return json_decode(test()->get(route('country-data.show'))->assertOk()->streamedContent(), true);
}

function importData(array $data, ?string $code = null): TestResponse
{
    $file = UploadedFile::fake()->createWithContent('data.json', json_encode($data));

    return test()->postJson(route('country-data.update'), ['file' => $file, 'code' => $code ?? currentCode()]);
}

/**
 * Get what the authenticator app of the admin shows now.
 */
function currentCode(): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt(test()->admin->two_factor_secret));
}

/**
 * Replace every ID with the name or position of the record, to compare two
 * exports.
 */
function withoutIds(array $data): array
{
    $positions = array_map(fn (array $rows) => array_flip(array_column($rows, 'id')), $data['tables']);

    $references = [
        'diocese_id' => 'dioceses', 'parish_id' => 'parishes', 'priest_id' => 'priests', 'church_id' => 'churches',
        'parish' => 'parishes', 'subParish' => 'sub_parishes', 'church' => 'churches', 'diocese' => 'dioceses',
    ];

    return array_map(fn (array $rows) => array_map(function (array $row) use ($positions, $references) {
        foreach (['diocese_id', 'parish_id', 'priest_id', 'church_id', 'parishable_id', 'scope_id'] as $column) {
            if (isset($row[$column])) {
                $table = $references[$row['parishable_type'] ?? null] ?? $references[$row['scope_type'] ?? null] ?? null;
                $table = str_ends_with($column, 'able_id') || $column === 'scope_id' ? $table : $references[$column];
                $row[$column] = "{$table} #{$positions[$table][$row[$column]]}";
            }
        }

        unset($row['id'], $row['team_id'], $row['code_name']);

        return $row;
    }, $rows), $data['tables']);
}

test('an export has everything of the country, and nothing of another one', function () {
    fillCountry();
    workIn($this->kenya);
    fillCountry();

    $data = exportedData();

    foreach ($data['tables'] as $table => $rows) {
        expect($rows)->not->toBeEmpty("{$table} is empty")
            ->and(array_unique(array_column($rows, 'team_id')))->toBe([$this->kenya->id]);
    }

    // Every table of a country is either copied, or left out on purpose.
    $teamTables = collect(Schema::getTableListing(schemaQualified: false))->filter(fn (string $table) => Schema::hasColumn($table, 'team_id'));
    expect($teamTables->diff(array_keys($data['tables']))->values()->all())->toEqualCanonicalizing([
        'roles', 'team_invitations', 'team_members', 'user_action_logs',
        // Nothing uses these any more. A later release removes them.
        'activity_schedules', 'activity_time_exceptions', 'activity_times', 'adoration_chapel_exceptions', 'adoration_chapels',
        'global_activity_time_exceptions', 'liturgical_schedules', 'one_time_activities', 'schedule_periods', 'schedule_rules',
    ]);
});

test('importing an export into another country gives the same data', function () {
    fillCountry();
    $exported = exportedData();

    workIn($this->kenya);
    Church::factory()->create(['name' => 'Replaced']);
    importData($exported)->assertOk()->assertJsonPath('imported.churches', 2);

    expect(withoutIds(exportedData()))->toBe(withoutIds($exported))
        // The code name is taken by the church in Uganda.
        ->and(Church::where('name', 'Main')->value('code_name'))->toBe($exported['tables']['churches'][0]['code_name'].'-2')
        ->and(UserActionLog::where('name', 'imported')->sole()->after['churches'])->toBe(2);

    workIn($this->uganda);
    expect(exportedData()['tables'])->toBe($exported['tables']);
});

test('importing into the same country restores it', function () {
    fillCountry();
    $exported = exportedData();
    Church::query()->update(['name' => 'Changed']);

    importData($exported)->assertOk();

    expect(withoutIds(exportedData()))->toBe(withoutIds($exported))
        ->and(array_column(exportedData()['tables']['churches'], 'code_name'))->toBe(array_column($exported['tables']['churches'], 'code_name'));
});

test('a file with a problem is refused before anything is deleted', function (\Closure $change, string $error) {
    fillCountry();
    $before = exportedData();

    importData($change($before))->assertJsonValidationErrors(['file' => $error]);

    expect(exportedData()['tables'])->toBe($before['tables']);
    Mail::assertNothingSent();
})->with([
    'no tables' => [fn (array $data) => ['version' => 2, 'tables' => []], 'not a complete export'],
    'a missing table' => [fn (array $data) => array_replace($data, ['tables' => array_diff_key($data['tables'], ['schedules' => true])]), 'not a complete export'],
    'an older version' => [fn (array $data) => [...$data, 'version' => '1.0'], 'not a complete export'],
    'something else' => [fn (array $data) => ['name' => 'find-missa'], 'not a complete export'],
    'an unknown column' => [fn (array $data) => data_set($data, 'tables.churches.0.colour', 'red'), 'these columns of churches: colour'],
    'a missing parent' => [fn (array $data) => data_set($data, 'tables.schedules.0.church_id', 999), 'Row 1 of schedules belongs to a record that isn\'t in the file (church_id 999).'],
    'an unknown holiday' => [fn (array $data) => data_set($data, 'tables.schedules.1.holiday_slug', 'martyrs'), 'These holidays don\'t exist here: martyrs.'],
]);

test('a failure while saving leaves the country as it was', function () {
    fillCountry();
    $before = exportedData();

    // The name can't be empty in the database.
    $this->withoutExceptionHandling();
    expect(fn () => importData(data_set($before, 'tables.schedules.0.start_time', null)))->toThrow(QueryException::class);

    data_set($before, 'tables.schedules.0.start_time', DB::table('schedules')->value('start_time'));
    expect(exportedData()['tables'])->toBe($before['tables']);
});

test('the current data is emailed to the admin before it is replaced', function () {
    $this->freezeTime();
    fillCountry();
    $current = $this->get(route('country-data.show'))->streamedContent();
    $emptyCountry = array_replace(exportedData(), ['tables' => array_map(fn () => [], exportedData()['tables'])]);

    importData($emptyCountry)->assertOk();

    expect(Church::count())->toBe(0);
    Mail::assertSent(CountryDataBackupEmail::class, function (CountryDataBackupEmail $mail) use ($current) {
        $mail->assertSeeInHtml('all data of Uganda');
        $mail->assertHasAttachedData(
            $current,
            'uganda-'.now()->format('Y-m-d-His').'.json',
            ['mime' => 'application/json'],
        );

        return $mail->hasTo($this->admin->email);
    });
});

test('nothing is deleted when the email cannot be sent', function () {
    fillCountry();
    $before = exportedData();
    Mail::shouldReceive('to')->andThrow(new TransportException);

    importData($before)->assertJsonValidationErrors(['file' => 'nothing was deleted']);

    // An import gives the records new IDs, so these are still the old ones.
    expect(exportedData()['tables'])->toBe($before['tables']);
});

test('nothing is deleted without the current code of the authenticator app', function () {
    fillCountry();
    $before = exportedData();
    $code = currentCode();
    $wrongCode = str_pad((string) ((intval($code) + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    importData($before, '')->assertJsonValidationErrorFor('code');
    importData($before, $wrongCode)->assertJsonValidationErrors(['code' => 'This code is wrong']);

    expect(exportedData()['tables'])->toBe($before['tables']);
    Mail::assertNothingSent();

    importData($before, $code)->assertOk();
    importData($before, $code)->assertJsonValidationErrors(['code' => 'already used']);
});

test('codes cannot be guessed by trying many', function () {
    foreach (range(1, 5) as $attempt) {
        importData([], '')->assertUnprocessable();
    }

    importData([], '')->assertTooManyRequests();
});

test('an admin without two-factor authentication can download, but not replace', function () {
    $code = currentCode();
    $this->admin->update(['two_factor_confirmed_at' => null]);
    workIn($this->uganda);

    $this->get(route('country-data.show'))->assertOk();
    importData([], $code)->assertForbidden()->assertJsonPath('message', 'Turn on two-factor authentication in your profile first.');
});

test('it is for super admins only', function () {
    $this->actingAsMember('data.import', 'data.export');

    $this->getJson(route('country-data.show'))->assertForbidden();
    importData([])->assertForbidden();
});
