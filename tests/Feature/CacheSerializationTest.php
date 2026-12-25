<?php

use App\Models\User;
use App\Models\Church;
use Livewire\Livewire;
use App\Models\Schedule;
use App\Enums\DayPattern;
use Carbon\CarbonImmutable;
use App\Calendar\DaySchedule;
use Laravel\Pulse\Facades\Pulse;
use Illuminate\Support\Facades\Cache;
use Laravel\Pulse\Livewire as PulseLivewire;

beforeEach(function () {
    Cache::flush();
});

test('a calculated day can be cached and retrieved with strict serializable_classes', function () {
    $schedule = Schedule::factory()->at(Church::factory()->create())->on(DayPattern::Daily)->create();

    $first = DaySchedule::get($schedule->team, CarbonImmutable::today());
    $second = DaySchedule::get($schedule->team, CarbonImmutable::today());

    expect($second)->toBe($first)
        ->and($second['activities'])->toHaveCount(1);
});

test('user info and permissions can be cached and retrieved with strict serializable_classes', function () {
    $user = User::factory()->withTeam()->create();
    session(['current_team_id' => $user->current_team_id]);

    $first = $user->info();
    $second = $user->info();

    expect($second['user']['id'])->toBe($user->id);
    expect($second['current_team']['id'])->toBe($user->current_team_id);
    expect($second['permissions'])->toBe($first['permissions']);
});

test('pulse dashboard cards render from cache with strict serializable_classes', function (string $card) {
    Pulse::record(
        type: 'exception',
        key: json_encode([\RuntimeException::class, 'app/Services/HolidayService.php:25']),
        timestamp: now()->timestamp,
        value: now()->timestamp,
    )->max()->count();
    Pulse::ingest();

    Livewire::withoutLazyLoading()->test($card)->assertOk();

    // The second render reads the card data back from the cache.
    Livewire::withoutLazyLoading()->test($card)->assertOk();
})->with([
    PulseLivewire\Exceptions::class,
    PulseLivewire\Usage::class,
    PulseLivewire\Servers::class,
    PulseLivewire\Queues::class,
    PulseLivewire\SlowQueries::class,
    PulseLivewire\Cache::class,
]);

test('disallowed classes cannot be unserialized from cache', function () {
    Cache::put('arbitrary-object', new \ArrayObject(['foo' => 'bar']), 60);

    $value = Cache::get('arbitrary-object');

    expect($value)->toBeInstanceOf(\__PHP_Incomplete_Class::class);
});
