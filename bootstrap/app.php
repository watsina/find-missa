<?php

use Illuminate\Http\Request;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Application;
use App\Http\Middleware\JsonMiddleware;
use App\Http\Middleware\SetCurrentTeam;
use App\Http\Middleware\AllowOnlyOurPages;
use App\Http\Middleware\IsAdminMiddleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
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
                'our-pages' => AllowOnlyOurPages::class,
            ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $heartbeatUrl = config('backup.backup.heartbeat_url');

        $schedule->command('backup:clean')->dailyAt('01:00')->environments('production');
        $schedule->command('backup:run')->dailyAt('01:30')->environments('production')
            ->pingOnSuccessIf((bool) $heartbeatUrl, $heartbeatUrl ?? '');
        $schedule->command('backup:monitor')->dailyAt('03:00')->environments('production');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation']);

        // Laravel's own message has the name of the PHP class in it.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->expectsJson() && $exception->getPrevious() instanceof ModelNotFoundException) {
                return response()->json(['message' => "We couldn't find that. It may have been deleted."], 404);
            }
        });
    })->create();
