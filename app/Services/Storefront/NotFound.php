<?php

namespace App\Services\Storefront;

use App\Plugins\StorePlugins;
use App\Support\TenantUrl;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a store's plugins answer for an address that has no page, before the
 * 404 page is shown. Called from bootstrap/app.php for every 404, because an
 * address that matches no route never reaches the tenant middleware.
 */
class NotFound
{
    /** Null: show the 404 page as usual. */
    public function answer(Request $request): ?Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true) || $request->expectsJson()
            || $request->is('admin', 'admin/*') || TenantUrl::isCentralHost($request->getHost())) {
            return null;
        }

        // Whatever goes wrong here, the visitor still gets the 404 page.
        return rescue(fn () => $this->askPlugins($request));
    }

    private function askPlugins(Request $request): ?Response
    {
        $host = StoreHost::find($request->getHost());
        if (! $host->tenant || ! $host->isAllowed() || ! $host->tenant->isOperational()) {
            return null;
        }
        app()->instance('tenant', $host->tenant);

        foreach (app(StorePlugins::class)->on() as $plugin) {
            if ($response = $plugin->notFound($request)) {
                return $response;
            }
        }

        return null;
    }
}
