<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Console\Scheduling\Schedule;

test('a backup holds the database and the uploads, and nothing else', function () {
    Storage::fake('backups');
    $database = tempnam(sys_get_temp_dir(), 'backup-test');
    (new \SQLite3($database))->exec("create table churches (name text); insert into churches values ('Rubaga');");
    config(['database.connections.sqlite.database' => $database]);
    config(['backup.notifications.notifications' => []]);

    $this->artisan('backup:run')->assertSuccessful();

    $zip = new \ZipArchive;
    $zip->open(Storage::disk('backups')->path(Storage::disk('backups')->allFiles()[0]));
    $names = collect(range(0, $zip->count() - 1))->map(fn (int $index) => $zip->getNameIndex($index));
    $dump = $names->first(fn (string $name) => str_ends_with($name, '.sql'));

    expect($zip->getFromName($dump))->toContain('Rubaga')
        ->and($names->reject(fn (string $name) => $name === $dump || str_starts_with($name, 'public/')))->toBeEmpty();
});

test('backups run every night in production only', function () {
    $this->artisan('schedule:list'); // Loads the schedule.

    $backup = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command ?? '', 'backup:run'));

    expect($backup->getExpression())->toBe('30 1 * * *')
        ->and($backup->runsInEnvironment('production'))->toBeTrue()
        ->and($backup->runsInEnvironment('staging'))->toBeFalse();
});
