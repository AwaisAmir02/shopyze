<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Domain;
use App\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $centralDomains = ['localhost', '127.0.0.1', config('app.central_domain', 'shopyze.test')];

        // If the host matches a central domain, we shouldn't attempt tenant resolution
        // unless it's a subdomain on localhost (e.g. store.localhost).
        if (in_array($host, $centralDomains)) {
            // Check if this is a route that requires tenant resolution.
            // If the route name is central, let it pass.
            return $next($request);
        }

        // Resolve domain from the domains table
        $domainRecord = Domain::with('tenant.plan')
            ->where('domain', $host)
            ->first();

        $tenant = null;

        if ($domainRecord && $domainRecord->tenant) {
            $tenant = $domainRecord->tenant;

            // Custom domain check
            if ($domainRecord->type === 'custom') {
                $plan = $tenant->plan;
                if (!$plan || !$plan->custom_domain_allowed) {
                    abort(403, 'Custom domains are not allowed on your subscription plan.');
                }
            }
        } else {
            // Developer helper: fallback subdomain lookup on .localhost
            // If request is store.localhost, and 'store.localhost' is not in domains table,
            // try to resolve by tenant slug 'store'.
            if (str_ends_with($host, '.localhost')) {
                $slug = explode('.', $host)[0];
                $tenant = Tenant::with('plan')->where('slug', $slug)->first();
            }

            if (!$tenant) {
                abort(404, 'Store not found.');
            }
        }

        // Bind tenant to service container
        app()->instance('tenant', $tenant);
        app()->instance(Tenant::class, $tenant);

        if ($domainRecord) {
            app()->instance(Domain::class, $domainRecord);
        }

        return $next($request);
    }
}
