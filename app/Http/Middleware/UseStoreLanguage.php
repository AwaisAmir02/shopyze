<?php

namespace App\Http\Middleware;

use App\Support\StoreLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Shows the storefront in the language of its address. The dashboard stays in English. */
class UseStoreLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $before = app()->getLocale();
        app()->setLocale($request->attributes->get(ReadLanguagePrefix::LANGUAGE) ?? StoreLanguage::of(app('tenant'))[0]);
        try {
            $response = $next($request);

            return ($prefix = StoreLanguage::prefix()) ? $this->keep($response, $request->getSchemeAndHttpHost(), $prefix) : $response;
        } finally {
            app()->setLocale($before);
        }
    }

    /** Links that the store typed itself, such as "/pages/about", stay in the language; files have none. */
    private function keep(mixed $response, string $host, string $prefix): mixed
    {
        if ($response instanceof Response && str_starts_with((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            $html = preg_replace_callback('#(<a\b[^>]*?\shref=")/(?!/|storage/|admin\b|build/|' . trim($prefix, '/') . '(?:[/"?\#]))("?)#', fn ($m) => $m[1] . $prefix . ($m[2] ? '"' : '/'), $response->getContent());
            $original = $response->original;
            $response->setContent(str_replace("{$host}{$prefix}/storage/", "{$host}/storage/", $html ?? $response->getContent()));
            $response->original = $original;
        }

        return $response;
    }
}
