<?php

namespace App\Providers;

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
    }
}
