<?php

namespace App\Plugins;

use App\Models\PluginListing;
use App\Models\PluginPurchase;
use App\Models\Tenant;
use App\Models\TenantPlugin;
use App\Services\Sales\ProductSales;

/**
 * Prices and owners of the paid plugins (Plugin::isPaid()).
 *
 * Unlike a theme, a paid plugin is never free because it has no price yet:
 * until the super admin puts it on sale, only stores that own it can see it.
 */
class PluginSales extends ProductSales
{
    public function __construct(private PluginRegistry $plugins)
    {
    }

    /** Whether a store may turn this plugin on. */
    public function mayUse(Tenant $tenant, Plugin $plugin): bool
    {
        return ! $plugin->isPaid() || in_array($plugin->key(), $this->ownedBy($tenant), true);
    }

    /** The plugins this store would have to buy first. @return array<string, PluginListing> key => listing */
    public function locked(Tenant $tenant): array
    {
        return array_diff_key($this->listings(), array_flip($this->ownedBy($tenant)));
    }

    /** Taking a plugin off sale only hides it from stores that don't own it. */
    public function list(Plugin $plugin, string $price, bool $forSale): void
    {
        PluginListing::updateOrCreate(['product_key' => $plugin->key()], ['price' => $price, 'is_for_sale' => $forSale]);
    }

    public function isInUse(Tenant $tenant, string $key): bool
    {
        return TenantPlugin::where('tenant_id', $tenant->id)->where('plugin_key', $key)->where('is_enabled', true)->exists();
    }

    protected function names(): array
    {
        return array_map(fn (Plugin $plugin) => $plugin->name(), array_filter($this->plugins->all(), fn (Plugin $plugin) => $plugin->isPaid()));
    }

    /** A paid plugin can be given before it is for sale, e.g. to a store that tries it out. */
    protected function costs(string $key): bool
    {
        return true;
    }

    protected function listingModel(): string
    {
        return PluginListing::class;
    }

    protected function purchaseModel(): string
    {
        return PluginPurchase::class;
    }
}
