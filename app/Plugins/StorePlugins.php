<?php

namespace App\Plugins;

use App\Models\Tenant;
use App\Models\TenantPlugin;
use Illuminate\Database\Eloquent\Model;

/**
 * Which plugins the current store has on, and their settings. A store's rows
 * are read once per request.
 */
class StorePlugins
{
    /** @var array<int, array<string, TenantPlugin>> tenant id => plugin key => row */
    private array $rows = [];

    public function __construct(private PluginRegistry $registry)
    {
    }

    /** @return array<string, Plugin> the plugins that are on, key => plugin */
    public function on(): array
    {
        return array_filter($this->registry->all(), fn (Plugin $plugin) => $this->isOn($plugin));
    }

    public function isOn(Plugin $plugin): bool
    {
        return (bool) $this->row($plugin)?->is_enabled;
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

    /** The plugin's settings, whether it is on or off. */
    public function settings(Plugin $plugin): array
    {
        $defaults = $plugin->defaults();

        return array_intersect_key($this->row($plugin)?->settings ?? [], $defaults) + $defaults;
    }

    /** Turning a plugin off keeps its settings. */
    public function turn(Plugin $plugin, bool $on): void
    {
        $this->save($plugin, ['is_enabled' => $on]);
    }

    public function saveSettings(Plugin $plugin, array $settings): void
    {
        $this->save($plugin, ['settings' => $settings]);
    }

    private function save(Plugin $plugin, array $values): void
    {
        $tenant = $this->tenant();
        TenantPlugin::updateOrCreate(['tenant_id' => $tenant->id, 'plugin_key' => $plugin->key()], $values);
        unset($this->rows[$tenant->id]);
    }

    private function row(Plugin $plugin): ?TenantPlugin
    {
        $id = $this->tenant()->id;
        $this->rows[$id] ??= TenantPlugin::where('tenant_id', $id)->get()->keyBy('plugin_key')->all();

        return $this->rows[$id][$plugin->key()] ?? null;
    }

    private function tenant(): Tenant
    {
        return app('tenant');
    }
}
