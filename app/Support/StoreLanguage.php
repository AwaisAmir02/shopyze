<?php

namespace App\Support;

use App\Models\Market;
use App\Models\Tenant;

/**
 * The languages of a storefront. The first one has the plain addresses, the
 * second one the same addresses behind its code: /cart and /ur/cart. That code
 * is the base of the request then (ReadLanguagePrefix), so routes match without
 * it and every address that is generated has it.
 *
 * It is the storefront's own words that are translated (lang/ur.json). What the
 * store writes, such as product names, is shown as it was written.
 */
final class StoreLanguage
{
    /** Code => name in the language itself, which way it is written, name in the dashboard. */
    public const ALL = ['en' => ['English', 'ltr', 'English'], 'ur' => ['اردو', 'rtl', 'Urdu']];

    /** More tags for countries than this in every <head> say nothing more. */
    private const MAX_COUNTRIES = 25;

    /** @return list<string> the first one, and the second one if there is one */
    public static function of(Tenant $store): array
    {
        return array_values(array_unique(array_filter([$store->language ?: 'en', $store->second_language], fn ($code) => isset(self::ALL[$code]))));
    }

    /** The one of this page. */
    public static function current(): string
    {
        return isset(self::ALL[app()->getLocale()]) ? app()->getLocale() : 'en';
    }

    /** "ltr" or "rtl" */
    public static function direction(): string
    {
        return self::ALL[self::current()][1];
    }

    /** What the addresses in this language begin with: "" or "/ur". */
    public static function prefix(?string $code = null): string
    {
        $code ??= self::current();

        return app()->bound('tenant') && (self::of(app('tenant'))[1] ?? null) === $code ? "/{$code}" : '';
    }

    /** A page's path in a language: "/cart" => "/ur/cart". The home page is "/ur", without a slash at the end. */
    public static function path(string $path, ?string $code = null): string
    {
        $prefix = self::prefix($code);
        $path = '/' . ltrim($path, '/');

        return $prefix === '' ? $path : $prefix . (preg_match('#^/(?=$|\?)#', $path) ? substr($path, 1) : $path);
    }

    /** This page in every language of the store, on the host it is read on; empty when there is one. @return array<string, string> code => address */
    public static function choices(): array
    {
        $codes = app()->bound('tenant') ? self::of(app('tenant')) : [];
        $request = request();
        $page = $request->getPathInfo() . (($query = $request->getQueryString()) ? "?{$query}" : '');

        return count($codes) > 1 ? array_combine($codes, array_map(fn ($code) => TenantUrl::toHost($request->getHost(), self::path($page, $code)), $codes)) : [];
    }

    /**
     * What search engines are told about a page in two languages: hreflang =>
     * address on the canonical host. With markets also each country, because
     * a market is read at the same addresses.
     *
     * @return array<string, string>
     */
    public static function alternates(string $host, string $path): array
    {
        $codes = self::of(app('tenant'));
        if (count($codes) < 2) {
            return [];
        }
        $markets = Market::usable();
        $countries = $markets->isEmpty() ? [] : array_values(array_unique([Currency::country(), ...$markets->flatMap->countries]));
        if (count($countries) > self::MAX_COUNTRIES) {
            $countries = [];
        }
        $links = [];
        foreach ($codes as $code) {
            $url = TenantUrl::toHost($host, self::path($path, $code));
            $links[$code] = $url;
            foreach ($countries as $country) {
                $links["{$code}-{$country}"] = $url;
            }
        }

        return $links + ['x-default' => $links[$codes[0]]];
    }
}
