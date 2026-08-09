<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            $host = request()->getHost();
            $centralDomains = ['localhost', '127.0.0.1', config('app.central_domain', 'localhost')];
            $isCentral = in_array($host, $centralDomains);

            if ($isCentral) {
                // Central Admin routes
                Route::middleware(['web'])
                    ->prefix('admin')
                    ->name('admin.')
                    ->group(base_path('routes/admin.php'));

                // Central Marketing routes
                Route::middleware(['web'])
                    ->group(base_path('routes/web.php'));
            } else {
                // Tenant Client Dashboard routes (now prefixed with admin)
                Route::middleware(['web', 'identify.tenant', 'check.subscription'])
                    ->prefix('admin')
                    ->name('client.')
                    ->group(base_path('routes/client.php'));

                // Tenant Storefront routes
                Route::middleware(['web', 'identify.tenant', 'check.subscription'])
                    ->name('storefront.')
                    ->group(base_path('routes/storefront.php'));
            }
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'identify.tenant' => \App\Http\Middleware\IdentifyTenantMiddleware::class,
            'check.subscription' => \App\Http\Middleware\CheckSubscriptionStatus::class,
            'client.owner' => \App\Http\Middleware\EnsureClientOwner::class,
        ]);

        // Without this, Laravel's default middleware priority runs the 'auth' guard
        // before these, so a guest on a suspended tenant's /admin route gets bounced
        // straight to the login page instead of the intended billing/suspension redirect.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\IdentifyTenantMiddleware::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\CheckSubscriptionStatus::class,
        );

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            $host = $request->getHost();
            $centralDomains = ['localhost', '127.0.0.1', config('app.central_domain', 'shopyze.test')];
            $isCentral = in_array($host, $centralDomains);

            if ($request->is('admin') || $request->is('admin/*')) {
                return $isCentral ? route('admin.login') : route('client.login');
            }

            return route('storefront.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
