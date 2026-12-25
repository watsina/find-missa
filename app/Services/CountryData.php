<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use App\Models\Holiday;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Calendar\DaySchedule;
use Illuminate\Support\Facades\DB;
use App\Mail\CountryDataBackupEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Copies all data of a country to a file, and back into this or another
 * installation. Users, roles and logs aren't included.
 *
 * Rows are copied as they're stored in the database. The IDs change, because
 * another country may use the same ones.
 */
class CountryData
{
    /** Change this when a file from before the change can't be imported any more. */
    private const int VERSION = 2;

    /**
     * Every table to copy, after the tables it refers to. For each column with
     * an ID, this has the table it refers to, or the column with the type.
     */
    private const array TABLES = [
        'dioceses' => [],
        'parishes' => ['diocese_id' => 'dioceses'],
        'sub_parishes' => ['parish_id' => 'parishes'],
        'priests' => ['parish_id' => 'parishes'],
        'churches' => ['parishable_id' => 'parishable_type', 'priest_id' => 'priests'],
        'holidays' => [],
        'public_holidays' => [],
        'schedules' => ['church_id' => 'churches'],
        'schedule_overrides' => ['scope_id' => 'scope_type'],
    ];

    private const array TABLES_BY_TYPE = [
        'diocese' => 'dioceses',
        'parish' => 'parishes',
        'subParish' => 'sub_parishes',
        'church' => 'churches',
    ];

    /**
     * Get all data of a country as JSON.
     */
    public function export(Team $team): string
    {
        return json_encode([
            'version' => self::VERSION,
            'country' => $team->country,
            'exported_at' => now()->toIso8601String(),
            'tables' => Arr::map(self::TABLES, fn (array $references, string $table) => DB::table($table)
                ->where('team_id', $team->id)
                ->orderBy('id')
                ->get()
                ->all()),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function fileName(Team $team): string
    {
        return Str::slug($team->name).'-'.now()->format('Y-m-d-His').'.json';
    }

    /**
     * Replace all data of the country that the user works in. The file is
     * checked and the current data is emailed to the user before anything is
     * deleted, and a failure leaves the country as it was.
     *
     * @param  array<string, mixed>  $data  The contents of an exported file.
     * @return array<string, int> The number of rows added to each table.
     *
     * @throws ValidationException
     */
    public function import(User $user, array $data): array
    {
        $team = $user->currentTeam;

        $this->check($data);
        $this->emailBackup($team, $user);

        DB::transaction(function () use ($team, $data) {
            foreach (array_reverse(array_keys(self::TABLES)) as $table) {
                DB::table($table)->where('team_id', $team->id)->delete();
            }

            $this->insert($team, $data['tables']);
        });

        DaySchedule::clearCache();

        $counts = array_map(count(...), $data['tables']);
        $team->recordAction('imported', after: $counts);

        return $counts;
    }

    /**
     * @throws ValidationException
     */
    private function emailBackup(Team $team, User $user): void
    {
        try {
            Mail::to($user)->send(new CountryDataBackupEmail($team->name, $this->fileName($team), $this->export($team)));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            $this->fail("The current data couldn't be emailed to you, so nothing was deleted. Try again later.");
        }
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    private function insert(Team $team, array $tables): void
    {
        $newIds = [];

        foreach (self::TABLES as $table => $references) {
            foreach ($tables[$table] as $row) {
                $values = [...Arr::except($row, 'id'), 'team_id' => $team->id];

                foreach ($references as $column => $reference) {
                    $values[$column] = $newIds[$this->referredTable($reference, $row)][$row[$column]] ?? null;
                }

                if (isset($row['code_name'])) {
                    $values['code_name'] = $this->freeCodeName($table, $row['code_name']);
                }

                $newIds[$table][$row['id']] = DB::table($table)->insertGetId($values);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function referredTable(string $reference, array $row): ?string
    {
        return isset(self::TABLES[$reference]) ? $reference : self::TABLES_BY_TYPE[$row[$reference]] ?? null;
    }

    /**
     * Code names are unique across all countries.
     */
    private function freeCodeName(string $table, string $codeName): string
    {
        $free = $codeName;

        for ($suffix = 2; DB::table($table)->where('code_name', $free)->exists(); $suffix++) {
            $free = "{$codeName}-{$suffix}";
        }

        return $free;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function check(array $data): void
    {
        $tables = $data['tables'] ?? [];

        if (($data['version'] ?? null) !== self::VERSION || array_diff_key(self::TABLES, $tables)) {
            $this->fail('This is not a complete export of this version of Find Missa. Export the data again.');
        }

        foreach (self::TABLES as $table => $references) {
            $unknownColumns = array_diff(array_keys($tables[$table][0] ?? []), Schema::getColumnListing($table));

            if ($unknownColumns) {
                $this->fail("This installation doesn't have these columns of {$table}: ".implode(', ', $unknownColumns).'. Update it first.');
            }

            foreach ($references as $column => $reference) {
                $this->checkReferences($tables, $table, $column, $reference);
            }
        }

        $this->checkHolidays($tables);
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    private function checkReferences(array $tables, string $table, string $column, string $reference): void
    {
        $ids = array_map(fn (array $rows) => array_flip(array_column($rows, 'id')), $tables);

        foreach ($tables[$table] as $row) {
            if ($row[$column] !== null && ! isset($ids[$this->referredTable($reference, $row)][$row[$column]])) {
                $this->fail("Row {$row['id']} of {$table} belongs to a record that isn't in the file ({$column} {$row[$column]}).");
            }
        }
    }

    /**
     * Holidays that all countries share aren't part of the file.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    private function checkHolidays(array $tables): void
    {
        $missing = collect($tables['schedule_overrides'])
            ->flatMap(fn (array $override) => json_decode($override['holiday_slugs'] ?? '[]'))
            ->concat(array_column($tables['schedules'], 'holiday_slug'))
            ->filter()
            ->unique()
            ->diff(array_column($tables['holidays'], 'slug'))
            ->diff(Holiday::withoutGlobalScopes()->whereNull('team_id')->pluck('slug'));

        if ($missing->isNotEmpty()) {
            $this->fail("These holidays don't exist here: {$missing->join(', ')}. Add them as shared holidays, or run \"php artisan db:seed --class=HolidaySeeder\".");
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
