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

    protected function paid(Purchase $purchase): void
    {
        $plugin = $this->plugins->find($purchase->product_key);
        $name = $plugin?->name() ?? $purchase->product_key;
        ActivityLog::log('plugin.purchased', "{$purchase->tenant_slug} bought the {$name} plugin for {$purchase->formattedPrice()}", $purchase, null, $purchase->tenant_id);

        // Paid for twice, e.g. in two tabs: the owner may have turned it off since the first one.
        $store = Tenant::find($purchase->tenant_id);
        if ($plugin && $store && ! $this->ownedBefore($purchase) && ! $this->stores->isOn($plugin, $store)) {
            $this->stores->turn($plugin, true, $store);
            ActivityLog::log('plugin.enabled', "Turned {$name} on: it was bought", $store, null, $store->id);
        }
    }

    /** The plugin goes off, unless the store may still use it. Its settings stay, should they buy it again. */
    protected function refunded(Purchase $purchase): void
    {
        $plugin = $this->plugins->find($purchase->product_key);
        $name = $plugin?->name() ?? $purchase->product_key;
        ActivityLog::log('plugin.refunded', "Refunded {$purchase->formattedPrice()} for the {$name} plugin to {$purchase->tenant_slug}", $purchase, null, $purchase->tenant_id);

        $store = Tenant::find($purchase->tenant_id);
        if ($plugin && $store && ! $this->sales->mayUse($store, $plugin) && $this->stores->isOn($plugin, $store)) {
            $this->stores->turn($plugin, false, $store);
            ActivityLog::log('plugin.disabled', "Turned {$name} off: it was refunded", $store, null, $store->id);
        }
    }

    private function ownedBefore(Purchase $purchase): bool
    {
        return PluginPurchase::withoutGlobalScope(TenantScope::class)
            ->where($purchase->only('tenant_id', 'product_key'))->where('status', PaymentStatus::Paid)
            ->whereKeyNot($purchase->id)->exists();
    }
}
