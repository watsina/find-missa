<?php

use Illuminate\Http\Request;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Middleware\JsonMiddleware;
use App\Http\Middleware\SetCurrentTeam;
use App\Http\Middleware\IsAdminMiddleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function () {
            Route::middleware('api')
                ->prefix('api/v1/')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware
            // The app only receives traffic through our own nginx. X-Forwarded-Host
            // stays untrusted, because links in emails are built from the host.
            ->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO)
            // Health checks call the app on localhost.
            ->trustHosts(at: ['^localhost$', '^127\.0\.0\.1$'])
            ->statefulApi()
            ->throttleApi()
            ->api(['auth.session', 'json'])
            // The team has to be known before records are looked up by their ID.
            ->prependToPriorityList(before: SubstituteBindings::class, prepend: SetCurrentTeam::class)
            ->redirectUsersTo(AppServiceProvider::HOME)
            ->alias([
                'json' => JsonMiddleware::class,
                'admin' => IsAdminMiddleware::class,
                'team' => SetCurrentTeam::class,
            ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('backup:clean')->daily()->at('01:00');
        $schedule->command('backup:run')->daily()->at('01:30');
        $schedule->command('backup:monitor')->daily()->at('03:00');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation']);
    })->create();
