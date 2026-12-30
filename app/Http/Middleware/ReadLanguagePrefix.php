<?php

namespace App\Http\Middleware;

use App\Services\Storefront\StoreHost;
use App\Support\StoreLanguage;
use App\Support\TenantUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Makes the "/ur" of a store's second language the base of the request, as if
 * the app was installed there. It has to run before the route is looked up. In
 * any other store "/ur" is an address like every other.
 */
class ReadLanguagePrefix
{
    /** Request attribute: the language of the address. */
    public const LANGUAGE = 'store_language';

    public function handle(Request $request, Closure $next)
    {
        $path = parse_url('http://x' . $request->server('REQUEST_URI'), PHP_URL_PATH);
        $isPrefixed = is_string($path) && preg_match('#^/(' . implode('|', array_keys(StoreLanguage::ALL)) . ')(/(?!admin(/|$))|$)#', $path, $match)
            && ! TenantUrl::isCentralHost($request->getHost())
            && ($store = StoreHost::find($request->getHost())->tenant)
            && (StoreLanguage::of($store)[1] ?? null) === $match[1];

        if ($isPrefixed) {
            $file = basename((string) $request->server('SCRIPT_FILENAME')) ?: 'index.php';
            $request->server->add(['SCRIPT_FILENAME' => $request->server('SCRIPT_FILENAME') ?: $file, 'SCRIPT_NAME' => "/{$match[1]}/{$file}", 'PHP_SELF' => "/{$match[1]}/{$file}"]);
            // Set here, because it would not be found for "/ur" itself; the path is worked out again.
            (function (string $base) {
                $this->baseUrl = $this->basePath = $base;
                $this->pathInfo = null;
            })->call($request, "/{$match[1]}");
            $request->attributes->set(self::LANGUAGE, $match[1]);
        }
        // Scripts, styles and images are not in a language.
        URL::useAssetOrigin($isPrefixed && ! config('app.asset_url') ? TenantUrl::scheme() . '://' . $request->getHttpHost() : config('app.asset_url'));

        return $next($request);
    }
}
