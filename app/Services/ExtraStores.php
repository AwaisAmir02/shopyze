<?php

namespace App\Services;

use App\Exceptions\CentralDomainNotConfigured;
use App\Exceptions\ExtraStoreRefused;
use App\Models\ClientUser;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/** An owner adds one more store, next to the one they are in. The first time, that makes them an Organization. */
class ExtraStores
{
    public function __construct(private TenantProvisioner $provisioner)
    {
    }

    /** Why the owner of $store can't add another one now, in words for them; null when they can. */
    public static function refusal(Tenant $store): ?string
    {
        $stores = self::storesWith($store);
        if ($stores->count() >= Organization::MAX_STORES) {
            return 'You have ' . Organization::MAX_STORES . ' stores, and that is the most one owner can have.';
        }
        $entitled = $stores->filter(fn (Tenant $one) => $one->plan->allows_extra_stores && $one->isOperational());
        if ($entitled->isEmpty()) {
            return 'Your plan does not include more stores. Contact us to change it.';
        }

        return $entitled->contains(fn (Tenant $one) => ! $one->activeSubscription()->is_trial)
            ? null
            : 'You can add another store once your plan is paid. During the free trial there is one.';
    }

    /**
     * @return array{0: Tenant, 1: ClientUser} the new store and the owner's account in it, with the password they have now
     *
     * @throws ExtraStoreRefused
     * @throws CentralDomainNotConfigured
     */
    public function add(Tenant $store, ClientUser $owner, string $name, Plan $plan): array
    {
        // One at a time: the number of stores is counted first.
        return Cache::lock('extra-store:' . ($store->organization_id ? "organization-{$store->organization_id}" : "store-{$store->id}"), 60)->block(20, function () use ($store, $owner, $name, $plan) {
            $store->refresh();
            if ($same = $this->justAdded($store, $name)) {
                return $same;
            }
            if ($refusal = self::refusal($store)) {
                throw new ExtraStoreRefused($refusal);
            }

            $isFirst = $store->organization === null;
            $organization = $store->organization ?? $this->organizationOf($store, $owner);
            try {
                [$new, $account] = $this->provisioner->provision($name, null, $plan, $owner->name, $owner->email, Str::random(40), PlatformSetting::trialDays(), $organization);
            } catch (Throwable $e) {
                if ($isFirst) {
                    $organization->delete();
                }
                throw $e;
            }
            // Their password, which only its hash is known of; the model would hash that again or refuse it.
            ClientUser::withoutGlobalScopes()->whereKey($account->id)->update(['password' => $owner->password]);

            return [$new, $account];
        });
    }

    /** The same name again within two minutes is a second click. @return array{0: Tenant, 1: ClientUser}|null */
    private function justAdded(Tenant $store, string $name): ?array
    {
        $same = $store->organization?->tenants()->whereKeyNot($store->id)->where('name', $name)->where('created_at', '>=', now()->subMinutes(2))->first();
        $account = $same ? $store->organization->owners()->where('tenant_id', $same->id)->first() : null;

        return $account ? [$same, $account] : null;
    }

    private function organizationOf(Tenant $store, ClientUser $owner): Organization
    {
        $organization = Organization::create(['name' => $store->name, 'owner_name' => $owner->name, 'owner_email' => $owner->email, 'primary_tenant_id' => $store->id]);
        $store->update(['organization_id' => $organization->id]);

        return $organization;
    }

    /** @return \Illuminate\Support\Collection<int, Tenant> all stores of its owner, oldest first */
    private static function storesWith(Tenant $store): \Illuminate\Support\Collection
    {
        return $store->organization ? $store->organization->tenants()->with('plan')->get() : collect([$store]);
    }
}
