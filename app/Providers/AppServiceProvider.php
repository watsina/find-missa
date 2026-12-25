<?php

namespace App\Providers;

use App\Models\User;
use PostHog\PostHog;
use App\Models\Permission;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Database\Eloquent\Relations\Relation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    final public const HOME = '/backoffice/dashboard';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Relation::enforceMorphMap(config('morph'));

        Model::preventLazyLoading(! app()->isProduction());

        if (config('services.posthog.enabled') && config('services.posthog.key')) {
            PostHog::init(
                config('services.posthog.key'),
                [
                    'host' => config('services.posthog.host'),
                ]
            );
        }

        // The health check at /up fails when the database or the cache doesn't answer.
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::select('select 1');
            Cache::get('health');
        });

        Gate::before(function (User $user, string $ability) {
            if ($user->is_admin) {
                return true;
            }

            // Returning null leaves every other ability to its policy.
            return Permission::exists($ability) ? $user->hasPermissionTo($ability) : null;
        });

        Gate::define('viewPulse', fn (User $user) => $user->is_admin);

        Gate::define('viewLogViewer', fn (User $user) => $user->is_admin);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // People on one mobile network often share an IP address, so each visitor
        // has a limit of their own and the one for the address is much higher.
        RateLimiter::for('public', fn (Request $request) => [
            Limit::perMinute(30)->by('visitor:'.($request->hasSession() ? $request->session()->getId() : $request->ip())),
            Limit::perMinute(300)->by('address:'.$request->ip()),
        ]);

        Password::defaults(function () {
            $rule = Password::min(8);

            return App::isProduction()
                ? $rule->mixedCase()->numbers()->uncompromised()
                : $rule;
        });

        $this->defineMacros();
    }

    protected function defineMacros()
    {
        Collection::macro('toLower', function () {
            /** @var \Illuminate\Support\Collection $this */
            return $this->map(function (string $value) {
                return Str::lower($value);
            });
        });
    }
}
