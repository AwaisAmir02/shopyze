<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Domain;
use App\Models\Tenant;
use App\Services\Storefront\StoreHost;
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

        $store = StoreHost::find($host);
        $tenant = $store->tenant ?? abort(404, 'Store not found.');
        $domainRecord = $store->domain;
        abort_unless($store->isAllowed(), 403, 'Custom domains are not allowed on your subscription plan.');

        // A former address of the store leads on to the present one. Only for
        // pages: a payment webhook may still be set to the old address. Not
        // to be remembered: the store can go back to it.
        if ($domainRecord && ! $domainRecord->is_primary && ! $domainRecord->isCustom() && $request->isMethodSafe()) {
            $present = TenantUrl::primaryHost($tenant);
            if ($present !== $host) {
                return redirect()->away(TenantUrl::toHost($present, $request->getRequestUri()), 301, ['Cache-Control' => 'no-cache']);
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
