<?php

use App\Http\Controllers;
use App\Http\Controllers\AppUsers;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

// Only our own pages may use these. They have their own limits instead of the usual one.
Route::middleware(['our-pages', 'throttle:public'])->withoutMiddleware('throttle:api')->group(function () {
    Route::get('search', AppUsers\SearchActivitiesController::class)->name('search');
    Route::get('church-details/{church}', AppUsers\ShowChurchController::class)->name('church-details');
});

Route::middleware('auth')->group(function () {
    // These work without a team, so people can always get to one.
    Route::post('teams', [Controllers\TeamController::class, 'store'])->name('teams.store');
    Route::put('switch-team', Controllers\SwitchTeamController::class)->name('switch-team');

    Route::middleware('admin')->group(function () {
        Route::apiResource('users', Controllers\UserController::class)->only('index', 'store', 'update');
    });
});

// Everything below is limited to the user's current team.
Route::middleware('auth', 'team')->group(function () {
    Route::get('dashboard', Controllers\DashboardController::class)->name('dashboard.index');
    Route::get('action-logs', Controllers\UserActionLogController::class)->name('action-logs.index');

    Route::singleton('team', Controllers\TeamController::class)->only('show', 'update');
    Route::apiResource('team-members', Controllers\TeamMemberController::class)->only('update', 'destroy');
    Route::apiResource('team-invitations', Controllers\TeamInvitationController::class)->only('store', 'destroy');

    Route::get('import-templates/{type}', Controllers\DownloadImportTemplateController::class)->name('import-templates.download');
    Route::post('import-data', Controllers\ImportDataController::class)->name('import-data');
    Route::post('import-churches/{diocese}', Controllers\ImportDioceseChurchesController::class)->name('import-churches');
    Route::post('import-activities/{diocese}', Controllers\ImportActivitiesController::class)->name('import-activities');
    Route::post('export-data', Controllers\ExportDataController::class)->name('export-data');

    // An import replaces a whole country's data, so only super admins may run one.
    Route::middleware('admin')->group(function () {
        Route::get('full-export', Controllers\FullDataExportController::class)->name('full-export');
        Route::post('full-import', Controllers\FullDataImportController::class)->name('full-import');
        Route::get('import-status/{importId}', Controllers\ImportStatusController::class)->name('import-status');
    });

    // Sync Code Name Routes
    Route::post('churches/{church}/sync-codename', [Controllers\ChurchController::class, 'syncCodeName'])->name('churches.sync-codename');
    Route::post('parishes/{parish}/sync-codename', [Controllers\ParishController::class, 'syncCodeName'])->name('parishes.sync-codename');
    Route::post('sub-parishes/{sub_parish}/sync-codename', [Controllers\SubParishController::class, 'syncCodeName'])->name('sub-parishes.sync-codename');
    Route::post('dioceses/{diocese}/sync-codename', [Controllers\DioceseController::class, 'syncCodeName'])->name('dioceses.sync-codename');

    Route::apiResource('churches', Controllers\ChurchController::class)->except('destroy');
    Route::apiResource('dioceses', Controllers\DioceseController::class)->except('destroy');
    Route::apiResource('parishes', Controllers\ParishController::class)->except('destroy');
    Route::apiResource('priests', Controllers\PriestController::class)->except('show', 'destroy');
    Route::apiResource('sub-parishes', Controllers\SubParishController::class)->except('destroy');

    Route::post('holidays/{holiday}/customise', Controllers\CustomiseHolidayController::class)->name('holidays.customise');
    Route::apiResource('holidays', Controllers\HolidayController::class);
    Route::get('public-holidays/review/{year}', [Controllers\PublicHolidayReviewController::class, 'show'])->whereNumber('year')->name('public-holidays.review');
    Route::post('public-holidays/review', [Controllers\PublicHolidayReviewController::class, 'store'])->name('public-holidays.review.store');
    Route::apiResource('public-holidays', Controllers\PublicHolidayController::class)->except('show');

    Route::apiResource('churches.schedules', Controllers\ScheduleController::class)->shallow()->except('show');
    Route::apiResource('schedule-overrides', Controllers\ScheduleOverrideController::class)->except('show');

    Route::apiResource('roles', Controllers\Acl\RolesController::class)->except('show');
    Route::get('permissions/categories', [Controllers\Acl\PermissionsController::class, 'categories'])->name('permissions.categories');
});
