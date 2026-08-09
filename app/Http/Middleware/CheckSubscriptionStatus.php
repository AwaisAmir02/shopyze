<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionStatus
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->bound('tenant')) {
            $tenant = app('tenant');

            // Load active subscription
            $activeSubscription = $tenant->subscriptions()
                ->where('status', 'active')
                ->where('ends_at', '>=', now())
                ->first();

            // If tenant is suspended or has no active subscription
            if ($tenant->status === 'suspended' || !$activeSubscription) {
                // Scoping client panel paths
                if ($request->is('admin') || $request->is('admin/*')) {
                    $routeName = $request->route() ? $request->route()->getName() : null;

                    // Allow login, logout, billing, and payment/callback paths
                    $allowedRoutes = [
                        'client.login',
                        'client.login.submit',
                        'client.logout',
                        'client.billing',
                        'client.billing.pay',
                        'client.billing.callback',
                    ];

                    if ($routeName && in_array($routeName, $allowedRoutes)) {
                        return $next($request);
                    }

                    return redirect()->route('client.billing')
                        ->with('error', 'Your store subscription is currently inactive or suspended. Please pay or select a plan to activate.');
                }

                // Customer storefront paths
                $error = $tenant->status === 'suspended'
                    ? 'This store has been suspended and is currently unavailable.'
                    : 'This store\'s subscription has expired and is currently unavailable.';

                return response()->view('storefront.suspended', ['tenant' => $tenant, 'error' => $error], 403);
            }
        }

        return $next($request);
    }
}
