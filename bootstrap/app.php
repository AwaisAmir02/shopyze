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
            // Route registration must NOT depend on the current request's host:
            // `php artisan route:cache` runs in the CLI (host = APP_URL), so any
            // host-based if/else here bakes only one side into the cache and
            // breaks the other (tenant hosts served the super-admin login, /admin
            // 500'd with "Route [client.login] not defined").
            //
            // Instead, both sides are always registered. Central routes are bound
            // to the central domain and registered FIRST, so they win on that host;
            // tenant routes have no domain constraint and serve every other host.
            // IdentifyTenantMiddleware 404s tenant routes hit on the central host.
            $centralDomain = \App\Support\TenantUrl::centralDomain();

            Route::domain($centralDomain)->middleware(['web'])->group(function () {
                // Central super-admin panel
                Route::prefix('admin')
                    ->name('admin.')
                    ->group(base_path('routes/admin.php'));

                // Central marketing site + self-signup
                Route::group([], base_path('routes/web.php'));
            });

            // Payment gateway webhooks: no session, no CSRF token
            Route::domain($centralDomain)->group(base_path('routes/webhooks.php'));

            // Tenant store-admin portal (owner/staff)
            Route::middleware(['web', 'identify.tenant', 'check.subscription'])
                ->prefix('admin')
                ->name('client.')
                ->group(base_path('routes/client.php'));

            // Tenant storefront + end-customer portal
            Route::middleware(['web', 'identify.tenant', 'store.language', 'check.subscription', 'company.prices'])
                ->name('storefront.')
                ->group(base_path('routes/storefront.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hostinger/StackCP, Cloudflare and load balancers terminate TLS and
        // forward plain http. Trust the proxy's X-Forwarded-For/Proto/Port so
        // Laravel knows the original request was https. X-Forwarded-Host is
        // deliberately NOT trusted: the Host header drives tenant resolution
        // and password-reset links, so it must not be spoofable.
        $middleware->trustProxies(
            at: '*',
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->alias([
            'identify.tenant' => \App\Http\Middleware\IdentifyTenantMiddleware::class,
            'check.subscription' => \App\Http\Middleware\CheckSubscriptionStatus::class,
            'client.owner' => \App\Http\Middleware\EnsureClientOwner::class,
            'client.permission' => \App\Http\Middleware\EnsureClientMayUse::class,
            'company.prices' => \App\Http\Middleware\UseCompanyPrices::class,
            'store.language' => \App\Http\Middleware\UseStoreLanguage::class,
            'plugin' => \App\Http\Middleware\EnsurePluginIsOn::class,
        ]);

        // The second language of a store is in the address, and routes don't know it.
        $middleware->append(\App\Http\Middleware\ReadLanguagePrefix::class);

        // Without this, Laravel's default middleware priority runs the 'auth' guard
        // before these, so a guest on a suspended tenant's /admin route gets bounced
        // straight to the login page instead of the intended billing/suspension redirect.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\IdentifyTenantMiddleware::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\UseStoreLanguage::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\CheckSubscriptionStatus::class,
        );

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            $isCentral = \App\Support\TenantUrl::isCentralHost($request->getHost());

            if ($request->is('admin') || $request->is('admin/*')) {
                return $isCentral ? route('admin.login') : route('client.login');
            }

            return route('storefront.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Our own 404 page, on the platform's site only: stores keep the plain
        // one, so our branding never shows up on a merchant's domain.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if (\App\Support\TenantUrl::isCentralHost($request->getHost()) && ! $request->expectsJson() && ! $request->is('webhooks/*')) {
                return response()->view('marketing.404', [], 404);
            }
        });

        // A store's plugins may know where an old address leads now.
        $exceptions->render(fn (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) => app(\App\Services\Storefront\NotFound::class)->answer($request));
    })->create();
