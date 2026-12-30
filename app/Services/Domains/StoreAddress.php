<?php

namespace App\Services\Domains;

use App\Models\ActivityLog;
use App\Models\Domain;
use App\Models\Tenant;
use App\Support\TenantUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The address a store gets from us, "<slug>.<central domain>": made from its
 * name at signup, and changed by the owner when they like. A former address
 * stays the store's: it leads visitors on (IdentifyTenantMiddleware) and no
 * other store can take it, along with everyone who still has the old links.
 */
final class StoreAddress
{
    /** How many former addresses a store can hold. */
    public const MAX_FORMER = 3;

    /** What an owner can choose: 3 to 50 letters, digits and single hyphens. */
    public const PATTERN = '/^(?=.{3,50}\z)[a-z0-9]+(-[a-z0-9]+)*\z/';

    /** Ours, or made to look like ours. */
    private const RESERVED = [
        'www', 'admin', 'api', 'app', 'mail', 'email', 'smtp', 'imap', 'pop', 'ftp', 'webmail', 'cpanel', 'autodiscover', 'autoconfig', 'ns1', 'ns2',
        'support', 'help', 'status', 'blog', 'docs', 'developers', 'login', 'signup', 'account', 'billing', 'payments', 'pay', 'checkout', 'security',
        'shopyze', 'getshopyze', 'cdn', 'static', 'assets', 'dev', 'staging', 'test',
    ];

    /** The first free one for a store of this name: "my-store", "my-store-2" and so on. */
    public static function suggest(string $name): string
    {
        $base = rtrim(Str::limit(Str::slug($name), 45, ''), '-') ?: 'store';
        $slug = $base;
        for ($n = 2; self::isTaken($slug); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    /** By us, or by another store than this one, also as a former address. */
    public static function isTaken(string $slug, ?Tenant $store = null): bool
    {
        return in_array($slug, self::RESERVED, true)
            || Tenant::where('slug', $slug)->when($store, fn ($q) => $q->whereKeyNot($store->id))->exists()
            || Domain::where('domain', TenantUrl::subdomainFor($slug))->when($store, fn ($q) => $q->where('tenant_id', '!=', $store->id))->exists();
    }

    /** False when the store already holds as many former addresses as it can. Going back to one of them is always possible. */
    public static function change(Tenant $store, string $slug): bool
    {
        $isChanged = DB::transaction(function () use ($store, $slug) {
            $current = Tenant::lockForUpdate()->findOrFail($store->id);
            // The first one of a store from before CENTRAL_DOMAIN was set may not be written down.
            self::row($current, $current->slug);
            $addresses = Domain::where('tenant_id', $current->id)->where('type', Domain::TYPE_SUBDOMAIN)->get();
            $host = TenantUrl::subdomainFor($slug);
            if (! $addresses->contains('domain', $host) && $addresses->count() > self::MAX_FORMER) {
                return false;
            }
            Domain::whereKey($addresses->modelKeys())->update(['is_primary' => false]);
            self::row($current, $slug)->update(['is_primary' => true]);
            $current->update(['slug' => $slug]);
            ActivityLog::log('settings.address', "Changed the store address to {$host}", $current);

            return true;
        });
        $store->refresh();

        return $isChanged;
    }

    private static function row(Tenant $store, string $slug): Domain
    {
        $domain = Domain::firstOrCreate(['domain' => TenantUrl::subdomainFor($slug)], ['tenant_id' => $store->id, 'type' => Domain::TYPE_SUBDOMAIN, 'is_primary' => false]);
        $domain->verified_at ?? $domain->forceFill(['verified_at' => now()])->save();

        return $domain;
    }
}
