<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\Schedule;
use App\Models\SubParish;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;

beforeEach(fn () => $this->actingAsMember('data.import'));

function importRows(string $type, array $rows, array $data = []): TestResponse
{
    $lines = array_map(fn (array $row) => '"'.implode('","', $row).'"', [array_keys($rows[0]), ...$rows]);
    $file = UploadedFile::fake()->createWithContent('import.csv', implode("\n", $lines));

    return test()->postJson(route('imports.store', $type), ['file' => $file, ...$data]);
}

function churchRow(array $row = []): array
{
    return [
        'diocese_name' => 'Kampala', 'parish_name' => 'Ntinda', 'sub_parish_name' => '', 'church_name' => 'St Charles',
        'town' => 'Ntinda', 'district' => 'Kampala', ...$row,
    ];
}

function scheduleRow(array $row = []): array
{
    return [
        'diocese_name' => 'Kampala', 'parish_name' => 'Ntinda', 'sub_parish_name' => '', 'church_name' => 'St Charles',
        'day_of_week' => 'Sunday', 'language' => 'English', 'start_time' => '07:00', 'end_time' => '', 'activity_type' => 'Mass', ...$row,
    ];
}

function addChurch(): Church
{
    $parish = Parish::factory()->for(Diocese::factory()->create(['name' => 'Kampala']))->create(['name' => 'Ntinda']);

    return Church::factory()->for($parish, 'parishable')->create(['name' => 'St Charles']);
}

test('the templates can be imported as they are, more than once', function () {
    $import = fn (string $type) => $this->postJson(route('imports.store', $type), [
        'file' => UploadedFile::fake()->createWithContent('import.csv', $this->get(route('import-templates.show', $type))->assertOk()->streamedContent()),
    ])->assertOk();

    $import('churches')->assertExactJson(['added' => 2, 'updated' => 0, 'existing' => 0]);
    $import('schedules')->assertExactJson(['added' => 5, 'updated' => 0, 'existing' => 0]);
    $import('churches')->assertExactJson(['added' => 0, 'updated' => 0, 'existing' => 2]);
    $import('schedules')->assertExactJson(['added' => 0, 'updated' => 0, 'existing' => 5]);

    expect([Diocese::count(), Parish::count(), SubParish::count()])->toBe([1, 1, 1]);
});

test('it adds churches with what they belong to', function () {
    importRows('churches', [
        churchRow(['church_type' => 'Minor Basilica', 'church_contact_phone' => '+256700000000', 'latitude' => '0.35411234']),
        churchRow(['church_type' => '', 'sub_parish_name' => 'Bukoto', 'church_name' => 'St Jude', 'church_contact_phone' => '', 'latitude' => '']),
    ])->assertOk();

    [$church, $subParishChurch] = Church::with('parishable')->orderBy('id')->get();

    expect($church)->type->toBe('minor-basilica')->contact_phone->toBe('+256700000000')->latitude->toBe(0.35411234)
        ->team_id->toBe(auth()->user()->current_team_id)
        ->and(Diocese::sole()->type)->toBe('diocese')
        ->and($subParishChurch)->type->toBe('sub-parish')
        ->and($subParishChurch->parishable->parish()->value('name'))->toBe('Ntinda');
});

test('it adds schedules', function () {
    $church = addChurch();

    importRows('schedules', [
        scheduleRow(['day_of_week' => 'monday, FRIDAY', 'start_time' => '7:00']),
        scheduleRow(['day_of_week' => 'Monday, Tuesday, Wednesday, Thursday, Friday', 'start_time' => '5:30 PM']),
        scheduleRow(['day_of_week' => 'daily', 'activity_type' => 'Benediction', 'end_time' => '08:00:00']),
        scheduleRow(['church_name' => 'st charles', 'activity_type' => 'Anticipation Mass', 'day_of_week' => 'Saturday']),
    ])->assertOk()->assertJson(['added' => 4]);

    expect($church->schedules()->orderBy('id')->get()->map(fn (Schedule $schedule) => [
        $schedule->day_pattern->value, $schedule->days_of_week, $schedule->start_time, $schedule->end_time, $schedule->type->value, $schedule->activity_type_description->value,
    ])->all())->toBe([
        ['specific', ['Monday', 'Friday'], '07:00', null, 'mass', 'mass'],
        ['weekdays', null, '17:30', null, 'mass', 'mass'],
        ['daily', null, '07:00', '08:00', 'adoration', 'benediction'],
        ['saturday', null, '07:00', null, 'mass', 'anticipation-mass'],
    ]);
});

test('importing a schedule again updates only its end time', function () {
    $church = addChurch();
    importRows('schedules', [scheduleRow(['end_time' => '08:00'])])->assertJson(['added' => 1]);
    importRows('schedules', [scheduleRow(['end_time' => '08:30'])])->assertJson(['added' => 0, 'updated' => 1]);
    importRows('schedules', [scheduleRow(['end_time' => ''])])->assertJson(['updated' => 0, 'existing' => 1]);

    expect($church->schedules()->sole()->end_time)->toBe('08:30');
});

test('it reads times from Excel cells', function () {
    $church = addChurch();
    $export = new class implements FromArray
    {
        public function array(): array
        {
            return [array_keys(scheduleRow()), array_values(scheduleRow(['start_time' => 7 / 24, 'end_time' => 0.5]))];
        }
    };
    $file = UploadedFile::fake()->createWithContent('import.xlsx', Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));

    $this->postJson(route('imports.store', 'schedules'), ['file' => $file])->assertOk();

    expect($church->schedules()->sole())->start_time->toBe('07:00')->end_time->toBe('12:00');
});

test('a wrong row is reported with its number, and nothing is saved', function (string $type, array $row, string $error) {
    addChurch();
    $empty = array_map(fn () => '', $type === 'churches' ? churchRow() : scheduleRow());
    $correct = $type === 'churches' ? churchRow(['church_name' => 'New']) : scheduleRow();
    $wrong = $type === 'churches' ? churchRow($row) : scheduleRow($row);

    // The extra columns must exist in every row.
    $rows = array_map(fn (array $cells) => [...array_fill_keys(array_keys($row), ''), ...$cells], [$correct, $empty, $wrong]);

    importRows($type, $rows)->assertJsonValidationErrors(['file' => "Row 4: {$error}"]);

    expect([Church::count(), Schedule::count()])->toBe([1, 0]);
})->with([
    'no town' => ['churches', ['town' => ''], 'The town field is required.'],
    'unknown church type' => ['churches', ['church_type' => 'Shrine'], 'The selected church_type is invalid.'],
    'impossible latitude' => ['churches', ['latitude' => '91'], 'The latitude field must be between -90 and 90.'],
    'no language' => ['schedules', ['language' => ''], 'The language field is required.'],
    'misspelt day' => ['schedules', ['day_of_week' => 'Monday, Firday'], 'Firday is not a day.'],
    'misspelt activity' => ['schedules', ['activity_type' => 'Mas'], 'mas is not an activity type.'],
    'wrong time' => ['schedules', ['start_time' => '25:00'], '25:00 is not a time.'],
    'end before start' => ['schedules', ['end_time' => '06:00'], 'The end_time must be after the start_time.'],
    'chapel without closing time' => ['schedules', ['activity_type' => 'Adoration Chapel'], 'An adoration chapel needs an end_time.'],
    'unknown church' => ['schedules', ['church_name' => 'St Carles'], 'There is no church named St Carles in Ntinda, Kampala.'],
]);

test('it can be limited to one diocese', function () {
    $church = addChurch();
    $data = ['diocese_id' => $church->diocese_id];
    $withoutDiocese = fn (array $row) => array_diff_key($row, ['diocese_name' => true]);

    importRows('churches', [$withoutDiocese(churchRow(['church_name' => 'New']))], $data)->assertOk();
    importRows('schedules', [$withoutDiocese(scheduleRow())], $data)->assertOk();
    importRows('schedules', [scheduleRow(['diocese_name' => 'Gulu'])], $data)
        ->assertJsonValidationErrors(['file' => 'Row 2: This file is for another diocese (Gulu).']);

    expect($church->parishable->churches()->pluck('name')->all())->toBe(['St Charles', 'New']);
});

test('it refuses other files and dioceses', function () {
    $this->postJson(route('imports.store', 'churches'), ['file' => UploadedFile::fake()->image('import.png')])
        ->assertJsonValidationErrors('file');
    importRows('churches', [churchRow()], ['diocese_id' => 999])->assertJsonValidationErrors('diocese_id');
    $this->postJson(route('imports.store', 'priests'))->assertNotFound();
});

test('it needs permission', function () {
    $this->actingAsMember('data.export', 'churches.write');

    importRows('churches', [churchRow()])->assertForbidden();
    $this->getJson(route('import-templates.show', 'churches'))->assertForbidden();
});
