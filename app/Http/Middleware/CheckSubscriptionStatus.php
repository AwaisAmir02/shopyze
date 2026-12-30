<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionStatus
{
    /** How long search engines are asked to wait before trying a paused store again: a day. */
    private const RETRY_AFTER_SECONDS = 86400;

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->bound('tenant')) {
            $tenant = app('tenant');

            // If tenant is suspended or has no active subscription
            if (! $tenant->isOperational()) {
                // Scoping client panel paths
                if ($request->is('admin') || $request->is('admin/*')) {
                    $routeName = $request->route() ? $request->route()->getName() : null;

                    // Allow login, logout and the billing page, and coming from
                    // or going to another store of the same owner. The billing
                    // page is open to staff too (read-only notice), otherwise staff
                    // were redirected to a page that 403'd - a dead end.
                    $allowedRoutes = [
                        'client.login',
                        'client.login.submit',
                        'client.logout',
                        'client.sign-in',
                        'client.stores.open',
                        'client.billing',
                    ];

                    if ($routeName && (in_array($routeName, $allowedRoutes) || str_starts_with($routeName, 'client.password.'))) {
                        return $next($request);
                    }

                    return redirect()->route('client.billing')
                        ->with('error', 'Your store is not active right now. Contact us to choose a plan and switch it back on.');
                }

                // Customer storefront paths. Always a 503, "unavailable for now":
                // search engines drop pages that answer 403 from their results.
                $headers = ['Retry-After' => self::RETRY_AFTER_SECONDS];

                if ($request->routeIs('storefront.robots', 'storefront.sitemap')) {
                    return response("This store is temporarily unavailable.\n", 503, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
                }

                $error = $tenant->status === 'suspended'
                    ? __('This store has been suspended and is currently unavailable.')
                    : __('This store\'s subscription has expired and is currently unavailable.');

                return response()->view('storefront.suspended', ['tenant' => $tenant, 'error' => $error], 503, $headers);
            }
        }

        return $next($request);
    }
}
