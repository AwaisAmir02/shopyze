<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Single source of truth for building absolute URLs to a tenant's store/admin
 * portal, and for displaying tenant hostnames.
 *
 * Never hardcode "http://", ".localhost" or ":8000" in views/controllers -
 * go through this class so scheme, central domain and port always match the
 * environment the app is actually running in.
 */
final class TenantUrl
{
    /**
     * The platform's central domain (marketing site + super-admin), e.g.
     * "shop.example.com". Falls back to the APP_URL host when CENTRAL_DOMAIN
     * is not configured, which is fine for display/routing; code that
     * provisions tenant domains must use requireCentralDomain() instead.
     */
    public static function centralDomain(): string
    {
        $configured = self::configuredCentralDomain();

        if ($configured !== null) {
            return $configured;
        }

        return strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'));
    }

    /**
     * The explicitly configured CENTRAL_DOMAIN, or null when it is missing.
     */
    public static function configuredCentralDomain(): ?string
    {
        $domain = strtolower(trim((string) config('app.central_domain')));

        return $domain === '' ? null : $domain;
    }

    /**
     * Default subdomain hostname for a tenant slug, e.g. "acme.shop.example.com".
     */
    public static function subdomainFor(string $slug): string
    {
        return strtolower($slug) . '.' . self::centralDomain();
    }

    /**
     * The hostname a tenant is primarily reached on (its primary domain record,
     * falling back to its default subdomain).
     */
    public static function primaryHost(Tenant $tenant): string
    {
        $primary = $tenant->relationLoaded('domains')
            ? $tenant->domains->firstWhere('is_primary', true)
            : $tenant->domains()->where('is_primary', true)->first();

        return $primary?->domain ?? self::subdomainFor($tenant->slug);
    }

    /**
     * Absolute URL on an arbitrary host, using the current scheme and port.
     */
    public static function toHost(string $host, string $path = '/'): string
    {
        return self::scheme() . '://' . $host . self::portSuffix() . '/' . ltrim($path, '/');
    }

    /**
     * Absolute URL into a tenant's storefront (path "/") or admin ("admin/...").
     */
    public static function forTenant(Tenant $tenant, string $path = '/'): string
    {
        return self::toHost(self::primaryHost($tenant), $path);
    }

    /**
     * The tenant admin portal login page.
     */
    public static function adminLogin(Tenant $tenant): string
    {
        return self::forTenant($tenant, 'admin/login');
    }

    /**
     * Scheme of the current request (correct behind a proxy once TrustProxies
     * is configured). In console/queue contexts Laravel builds the request from
     * APP_URL, so this follows APP_URL's scheme there.
     */
    public static function scheme(): string
    {
        return request()->getScheme();
    }

    /**
     * ":port" when the current request is on a non-standard port (e.g. the
     * local `php artisan serve` on :8000), otherwise empty.
     */
    public static function portSuffix(): string
    {
        $port = (int) request()->getPort();

        return ($port && ! in_array($port, [80, 443], true)) ? ':' . $port : '';
    }
}
