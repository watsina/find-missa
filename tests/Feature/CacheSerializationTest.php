<?php

use App\Models\User;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\Holiday;
use App\Models\SubParish;
use App\Models\ActivitySchedule;
use App\Services\HolidayService;

use function Pest\Laravel\getJson;

use Illuminate\Support\Facades\Cache;
use App\Services\ActivityScheduleService;

beforeEach(function () {
    config(['cache.stores.array.serialize' => true]);
    Cache::purge('array');
    Cache::flush();
});

test('easter date can be cached and retrieved with strict serializable_classes', function () {
    $service = app(HolidayService::class);

    $first = $service->getEasterDate(2026);
    $second = $service->getEasterDate(2026);

    expect($first->toDateString())->toBe('2026-04-05');
    expect($second->toDateString())->toBe('2026-04-05');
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

test('holiday info endpoint can be cached and retrieved with strict serializable_classes', function () {
    Holiday::factory()->christmas()->create();

    $first = getJson(route('holiday-info', ['date' => '2026-12-25']))->assertOk()->json();
    $second = getJson(route('holiday-info', ['date' => '2026-12-25']))->assertOk()->json();

    expect($second)->toBe($first);
    expect($second['is_holiday'])->toBeTrue();
});

test('activity schedule search church query cache works with strict serializable_classes', function () {
    $diocese = Diocese::factory()->create(['name' => 'Kampala Archdiocese']);
    $parish = Parish::factory()->create(['name' => 'Ntinda Parish', 'diocese_id' => $diocese->id]);
    $subParish = SubParish::factory()->create(['name' => 'Bukoto Sub-Parish', 'parish_id' => $parish->id]);

    $parishChurch = Church::factory()->create([
        'parishable_type' => $parish->getMorphClass(),
        'parishable_id' => $parish->id,
        'team_id' => $diocese->team_id,
    ]);

    $subParishChurch = Church::factory()->create([
        'parishable_type' => $subParish->getMorphClass(),
        'parishable_id' => $subParish->id,
        'team_id' => $diocese->team_id,
    ]);

    ActivitySchedule::factory()->recycle($parishChurch)->sunday()->create(['type' => 'mass', 'start_time' => '09:00']);
    ActivitySchedule::factory()->recycle($subParishChurch)->sunday()->create(['type' => 'mass', 'start_time' => '11:00']);

    $service = app(ActivityScheduleService::class);
    $sunday = now()->next('Sunday');

    $first = $service->searchActivities($sunday, ['mass']);
    $second = $service->searchActivities($sunday, ['mass']);

    expect($first)->toHaveCount(2);
    expect($second)->toHaveCount(2);
});

test('disallowed classes cannot be unserialized from cache', function () {
    Cache::put('arbitrary-object', (object) ['foo' => 'bar'], 60);

    $value = Cache::get('arbitrary-object');

    expect($value)->toBeInstanceOf(\__PHP_Incomplete_Class::class);
});
