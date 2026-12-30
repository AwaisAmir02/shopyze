<?php

namespace App\Plugins;

use App\Exceptions\PluginNotPurchased;
use App\Models\Tenant;
use App\Models\TenantPlugin;
use App\Services\Storefront\ShopEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Which plugins the current store has on, and their settings. A store's rows
 * are read once per request. Another store can be given where there is no
 * current one: a webhook or the scheduled payment check.
 */
class StorePlugins
{
    /** @var array<int, array<string, TenantPlugin>> tenant id => plugin key => row */
    private array $rows = [];

    public function __construct(private PluginRegistry $registry, private PluginSales $sales)
    {
    }

    /** @return array<string, Plugin> the plugins that are on, key => plugin */
    public function on(): array
    {
        return array_filter($this->registry->all(), fn (Plugin $plugin) => $this->isOn($plugin));
    }

    public function isOn(Plugin $plugin, ?Tenant $store = null): bool
    {
        return (bool) $this->row($plugin, $store ?? $this->tenant())?->is_enabled;
    }

    /** Whether a plugin that is on keeps this record's page out of search engines. */
    public function hideFromSearch(Model $subject): bool
    {
        foreach ($this->on() as $plugin) {
            if ($plugin->hidesFromSearch($subject)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tell the plugins that are on what a shopper just did. One that fails is
     * reported, and never gets in the shopper's way.
     *
     * @param callable(): ShopEvent $event made only when a plugin is on
     * @return array<string, array> what they have for their scripts in the browser, by plugin key
     */
    public function tell(callable $event): array
    {
        if (! $plugins = $this->on()) {
            return [];
        }

        try {
            $event = $event();
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        return array_filter(array_map(fn (Plugin $plugin) => rescue(fn () => $plugin->shopEvent($event)), $plugins));
    }

    /** Tell the plugins that the event's store has on about it (StoreEventObserver). One that fails is reported. */
    public function tellOf(StoreEvent $event): void
    {
        foreach ($this->registry->all() as $plugin) {
            if ($this->isOn($plugin, $event->store)) {
                rescue(fn () => $plugin->storeEvent($event));
            }
        }
    }

    /** The plugin's settings, whether it is on or off. */
    public function settings(Plugin $plugin, ?Tenant $store = null): array
    {
        $defaults = $plugin->defaults();

        return array_intersect_key($this->row($plugin, $store ?? $this->tenant())?->settings ?? [], $defaults) + $defaults;
    }

    /**
     * Turning a plugin off keeps its settings.
     *
     * @throws PluginNotPurchased when it is a paid plugin that the store doesn't own
     */
    public function turn(Plugin $plugin, bool $on, ?Tenant $store = null): void
    {
        $store ??= $this->tenant();

        DB::transaction(function () use ($plugin, $on, $store) {
            // A refund that comes in meanwhile waits, and then turns it off.
            Tenant::lockForUpdate()->findOrFail($store->id);
            if ($on && ! $this->sales->mayUse($store, $plugin)) {
                throw new PluginNotPurchased($plugin);
            }
            $this->save($plugin, $store, ['is_enabled' => $on]);
        });
    }

    public function saveSettings(Plugin $plugin, array $settings): void
    {
        $this->save($plugin, $this->tenant(), ['settings' => $settings]);
    }

    private function save(Plugin $plugin, Tenant $store, array $values): void
    {
        TenantPlugin::updateOrCreate(['tenant_id' => $store->id, 'plugin_key' => $plugin->key()], $values);
        unset($this->rows[$store->id]);
    }

    private function row(Plugin $plugin, Tenant $store): ?TenantPlugin
    {
        $this->rows[$store->id] ??= TenantPlugin::where('tenant_id', $store->id)->get()->keyBy('plugin_key')->all();

        return $this->rows[$store->id][$plugin->key()] ?? null;
    }

    private function tenant(): Tenant
    {
        return app('tenant');
    }
}
