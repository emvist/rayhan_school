<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
        // Permission codes (students.view, fees.collect, ...) come from role_permissions.
        // The Super Admin passes every check. Any other ability with a dot is a permission code:
        // allowed only if the user's role has it (an unknown code is denied).
        // Abilities without a dot fall through to policies, if any are added later.
        // No Gate::define per code: that would query the database on every boot, even before migrations.
        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }

            if (str_contains($ability, '.')) {
                return in_array($ability, $user->permissionCodes(), true);
            }

            return null;
        });

        // Named limiters keep separate counters. Plain throttle:x,y middleware shares one key per IP,
        // so page reads would use up the form allowance.
        RateLimiter::for('public-read', fn (Request $request) => Limit::perMinute(60)->by('read|'.$request->ip()));
        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinutes(10, 5)->by('forms|'.$request->ip()));
    }
}
