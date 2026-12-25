<?php

use App\Models;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;

/*
 * Every back-office resource follows the same rules, so they are tested the
 * same way. Add new resources to this list.
 */
dataset('team resources', [
    'activity schedules' => ['activity-schedules', Models\ActivitySchedule::class, 'activity-times'],
    'activity times' => ['activity-times', Models\ActivityTime::class, 'activity-times'],
    'activity time exceptions' => ['activity-time-exceptions', Models\ActivityTimeException::class, 'activity-times'],
    'churches' => ['churches', Models\Church::class, 'churches'],
    'dioceses' => ['dioceses', Models\Diocese::class, 'dioceses'],
    'global exceptions' => ['global-activity-time-exceptions', Models\GlobalActivityTimeException::class, 'global-exceptions'],
    'holidays' => ['holidays', Models\Holiday::class, 'holidays'],
    'liturgical schedules' => ['liturgical-schedules', Models\LiturgicalSchedule::class, 'activity-times'],
    'one-time activities' => ['one-time-activities', Models\OneTimeActivity::class, 'activity-times'],
    'parishes' => ['parishes', Models\Parish::class, 'parishes'],
    'priests' => ['priests', Models\Priest::class, 'priests'],
    'roles' => ['roles', Models\Role::class, 'roles'],
    'schedule overrides' => ['schedule-overrides', Models\ScheduleOverride::class, 'activity-times'],
    'schedule periods' => ['schedule-periods', Models\SchedulePeriod::class, 'schedule-periods'],
    'schedule rules' => ['schedule-rules', Models\ScheduleRule::class, 'activity-times'],
    'sub-parishes' => ['sub-parishes', Models\SubParish::class, 'sub-parishes'],
    'team invitations' => ['team-invitations', Models\TeamInvitation::class, 'team-members'],
]);

/**
 * @param  class-string<Model>  $model
 */
function recordOf(string $model, Team $team): Model
{
    return Context::scope(function () use ($model, $team) {
        $team->makeCurrent();

        return $model::factory()->create(['team_id' => $team->id]);
    });
}

/**
 * Call the resource's routes and return the status of those that exist.
 *
 * @return array<string, int>
 */
function statuses(string $resource, int|string $id, array $actions): array
{
    $verbs = ['index' => 'GET', 'store' => 'POST', 'show' => 'GET', 'update' => 'PUT', 'destroy' => 'DELETE'];

    return collect($actions)
        ->filter(fn (string $action) => \Route::has("{$resource}.{$action}"))
        ->mapWithKeys(fn (string $action) => [
            $action => test()->json(
                $verbs[$action],
                route("{$resource}.{$action}", in_array($action, ['index', 'store']) ? [] : $id)
            )->status(),
        ])
        ->all();
}

test('guests are asked to log in', function (string $resource, string $model) {
    $record = recordOf($model, Team::factory()->create());

    expect(statuses($resource, $record->id, ['index', 'store', 'show', 'update', 'destroy']))
        ->not->toBeEmpty()
        ->each->toBe(401);
})->with('team resources');

test('members without the permission are refused', function (string $resource, string $model, string $permission) {
    // They have every other permission, so only the right one can open the door.
    $others = Models\Permission::allNames()->reject(fn (string $name) => str_starts_with($name, "{$permission}."));

    // Managing members includes seeing the roles to choose from.
    if ($resource === 'roles') {
        $others = $others->reject('team-members.write');
    }

    $this->actingAsMember(...$others);
    $record = recordOf($model, auth()->user()->currentTeam);

    expect(statuses($resource, $record->id, ['index', 'store', 'show', 'update', 'destroy']))->each->toBe(403);
})->with('team resources');

test('members who can only read are refused changes', function (string $resource, string $model, string $permission) {
    $this->actingAsMember("{$permission}.read");
    $record = recordOf($model, auth()->user()->currentTeam);

    expect(statuses($resource, $record->id, ['index', 'show']))->each->toBe(200);
    expect(statuses($resource, $record->id, ['store', 'update', 'destroy']))->each->toBe(403);
})->with('team resources');

test('members who can write may delete', function (string $resource, string $model, string $permission) {
    if (! \Route::has("{$resource}.destroy")) {
        $this->markTestSkipped('This resource has no delete endpoint.');
    }

    $this->actingAsMember("{$permission}.write");
    $record = recordOf($model, auth()->user()->currentTeam);

    $this->deleteJson(route("{$resource}.destroy", $record->id))->assertSuccessful();

    $this->assertModelMissing($record);
})->with('team resources');

test('team owners need no roles', function (string $resource, string $model) {
    $this->actingAsUserWithTeam();
    $record = recordOf($model, auth()->user()->currentTeam);

    expect(statuses($resource, $record->id, ['index', 'show']))->each->toBe(200);
    expect(statuses($resource, $record->id, ['store', 'update']))->each->not->toBe(403);
})->with('team resources');

test("another team's records are out of reach, even for a team owner", function (string $resource, string $model) {
    $record = recordOf($model, Team::factory()->create());

    $this->actingAsUserWithTeam();

    // Holidays and periods can also be universal, so they are found and then refused.
    $refusal = in_array($resource, ['holidays', 'schedule-periods']) ? 403 : 404;

    expect(statuses($resource, $record->id, ['show', 'update', 'destroy']))->each->toBe($refusal);

    $this->assertModelExists($record);

    if (\Route::has("{$resource}.index")) {
        $this->getJson(route("{$resource}.index"))->assertOk()->assertJsonCount(0, 'data');
    }
})->with('team resources');

test('someone who left a team can no longer open its data', function () {
    $this->actingAsMember('churches.read');
    $user = auth()->user();

    $this->getJson(route('churches.index'))->assertOk();

    // As if they were removed by someone else, without going through the app.
    \DB::table('team_members')->where('user_id', $user->id)->delete();

    $this->getJson(route('churches.index'))->assertForbidden();
});

test('a role in one team gives no access in another', function () {
    $user = User::factory()->memberOf(Team::factory()->create(), ['churches.read'])->create();
    $otherTeam = Team::factory()->create();
    $otherTeam->members()->attach($user);

    $this->actingAsUser($user)->getJson(route('churches.index'))->assertOk();

    $user->switchTeam($otherTeam);

    $this->getJson(route('churches.index'))->assertForbidden();
});

test('universal holidays can be read by every team but changed only by super admins', function () {
    $holiday = Models\Holiday::factory()->create();

    $this->actingAsUserWithTeam();
    expect(statuses('holidays', $holiday->id, ['show', 'update', 'destroy']))
        ->toBe(['show' => 200, 'update' => 403, 'destroy' => 403]);

    $this->actingAsSuperAdminWithTeam();
    $this->deleteJson(route('holidays.destroy', $holiday))->assertNoContent();
});

test("a team can't make its own holiday universal", function () {
    $this->actingAsUserWithTeam();

    $this->postJson(route('holidays.store'), ['name' => 'Ours', 'type' => 'fixed', 'fixed_month' => 1, 'fixed_day' => 2, 'is_universal' => true])
        ->assertJsonValidationErrors('is_universal');
});

test("a schedule override can't target another team's church", function () {
    $otherChurch = recordOf(Models\Church::class, Team::factory()->create());

    $this->actingAsUserWithTeam();

    $this->postJson(route('schedule-overrides.store'), [
        'scope_type' => 'church',
        'scope_id' => $otherChurch->id,
        'start_date' => '2026-12-25',
        'end_date' => '2026-12-25',
        'action' => 'cancel',
    ])->assertJsonValidationErrors('scope_id');
});
