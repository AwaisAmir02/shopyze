<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // Behind a TLS-terminating proxy the app may see plain-http requests;
        // without this, route() would emit http:// form actions on an https
        // page and the login POST loses its session (419 Page Expired).
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Guest auth forms (register, forgot/reset password): 6 attempts per
        // minute per IP, counted separately for each form and each store host.
        // Plain `throttle:6,1` would key on IP only for domain-less tenant
        // routes, so every auth form across every store would share one bucket.
        RateLimiter::for('auth-forms', function (Request $request) {
            return Limit::perMinute(6)->by(implode('|', [
                $request->ip(),
                $request->getHost(),
                $request->route()?->getName(),
            ]));
        });
    }
}
