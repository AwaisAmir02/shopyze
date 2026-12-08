<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Domain;
use App\Models\Tenant;
use App\Support\TenantUrl;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        // Tenant routes are registered for every host (see bootstrap/app.php), so
        // a tenant-only path requested on the central host lands here. Never run
        // a tenant controller without a tenant bound - TenantScope would be off
        // and queries would span every store.
        if (TenantUrl::isCentralHost($host)) {
            abort(404);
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
            // Fallback: "<slug>.<central domain>" resolves by tenant slug even when
            // its domain row is missing/stale (e.g. provisioned before
            // CENTRAL_DOMAIN was set correctly).
            $suffix = '.' . TenantUrl::centralDomain();
            if (str_ends_with($host, $suffix)) {
                $slug = substr($host, 0, -strlen($suffix));
                if ($slug !== '' && ! str_contains($slug, '.')) {
                    $tenant = Tenant::with('plan')->where('slug', $slug)->first();
                }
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
