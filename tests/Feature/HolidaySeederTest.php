<?php

use App\Models\Holiday;
use Database\Seeders\HolidaySeeder;

test('it adds the shared holidays, each with a date', function () {
    $this->seed(HolidaySeeder::class);

    expect(Holiday::whereNull('team_id')->count())->toBe(34)->toBe(Holiday::count());

    Holiday::all()->each(fn (Holiday $holiday) => expect($holiday->dateIn(2027))->not->toBeNull());
});

test('only the days before Easter hide the regular schedules', function () {
    $this->seed(HolidaySeeder::class);

    expect(Holiday::where('suppresses_regular_schedule', true)->pluck('slug')->all())
        ->toBe(['holy-thursday', 'good-friday', 'holy-saturday']);
});

test('running it again keeps changes and adds what is missing', function () {
    $this->seed(HolidaySeeder::class);
    Holiday::firstWhere('slug', 'epiphany')->update(['name' => 'Three Kings']);
    Holiday::firstWhere('slug', 'ascension')->delete();

    $this->seed(HolidaySeeder::class);

    expect(Holiday::count())->toBe(34)
        ->and(Holiday::firstWhere('slug', 'epiphany')->name)->toBe('Three Kings');
});
