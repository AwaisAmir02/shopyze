<?php

namespace App\Plugins;

use App\Models\ActivityLog;
use App\Models\PluginListing;
use App\Models\PluginPurchase;
use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\Payments\PaymentGateways;
use App\Services\Payments\PaymentStatus;
use App\Services\Sales\ProductCheckout;

/** Buying a plugin. It turns itself on once it is paid for, and off when it is refunded. */
class PluginCheckout extends ProductCheckout
{
    public function __construct(
        PaymentGateways $gateways,
        private PluginRegistry $plugins,
        private PluginSales $sales,
        private StorePlugins $stores,
    ) {
        parent::__construct($gateways);
    }

    /**
     * Start a purchase at the listed price.
     *
     * @param callable(PluginPurchase): string $returnUrl where the owner comes back to
     * @return string the gateway's page to send the owner to
     */
    public function start(Tenant $tenant, Plugin $plugin, PluginListing $listing, callable $returnUrl): string
    {
        return $this->begin($tenant, $listing, "{$plugin->name()} plugin", $returnUrl);
    }

    protected function purchases(): string
    {
        return PluginPurchase::class;
    }

    protected function got(Tenant $store, Purchase $purchase): void
    {
        // Paid for twice, e.g. in two tabs: the owner may have turned it off since the first one.
        $plugin = $this->plugins->find($purchase->product_key);
        if ($plugin && ! $this->ownedBefore($purchase) && ! $this->sales->isInUse($store, $plugin->key())) {
            $this->stores->turn($plugin, true, $store);
            ActivityLog::log('plugin.enabled', "Turned {$plugin->name()} on: it was bought", $store, null, $store->id);
        }
    }

    /** The plugin goes off. Its settings stay, should they buy it again. */
    protected function lost(Tenant $store, Purchase $purchase, string $because): void
    {
        $plugin = $this->plugins->find($purchase->product_key);
        if ($plugin && ! $this->sales->mayUse($store, $plugin) && $this->sales->isInUse($store, $plugin->key())) {
            $this->stores->turn($plugin, false, $store);
            ActivityLog::log('plugin.disabled', "Turned {$plugin->name()} off: it {$because}", $store, null, $store->id);
        }
    }

    private function ownedBefore(Purchase $purchase): bool
    {
        return PluginPurchase::withoutGlobalScope(TenantScope::class)
            ->where($purchase->only('tenant_id', 'product_key'))->where('status', PaymentStatus::Paid)
            ->whereKeyNot($purchase->id)->exists();
    }
}
