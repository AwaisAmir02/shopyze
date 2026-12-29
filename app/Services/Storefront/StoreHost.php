<?php

namespace App\Services\Storefront;

use App\Models\Domain;
use App\Models\Tenant;
use App\Support\TenantUrl;

/** The store a host name belongs to, and the domain row it was found by. */
final class StoreHost
{
    private function __construct(public readonly ?Tenant $tenant, public readonly ?Domain $domain)
    {
    }

    public static function find(string $host): self
    {
        $host = strtolower($host);

        // Resolve domain from the domains table. Only VERIFIED rows count: a
        // custom domain stays pending until its owner proves DNS control with a
        // TXT record, so nobody can point someone else's domain at a store (or
        // claim a domain they don't own). A pending domain is treated exactly
        // like an unknown host (404).
        $domain = Domain::with('tenant.plan')->verified()->where('domain', $host)->first();
        if ($domain && $domain->tenant) {
            return new self($domain->tenant, $domain);
        }

        // Fallback: "<slug>.<central domain>" resolves by tenant slug even when
        // its domain row is missing/stale (e.g. provisioned before
        // CENTRAL_DOMAIN was set correctly).
        $tenant = null;
        $suffix = '.' . TenantUrl::centralDomain();
        if (str_ends_with($host, $suffix)) {
            $slug = substr($host, 0, -strlen($suffix));
            if ($slug !== '' && ! str_contains($slug, '.')) {
                $tenant = Tenant::with('plan')->where('slug', $slug)->first();
            }
        }

        return new self($tenant, $domain);
    }

    /** False for a custom domain on a plan that doesn't include one. */
    public function isAllowed(): bool
    {
        return $this->domain?->type !== Domain::TYPE_CUSTOM || (bool) $this->tenant?->plan?->custom_domain_allowed;
    }
}
