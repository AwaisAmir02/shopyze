<?php

namespace App\Plugins;

use App\Models\StorefrontSection;
use App\Services\Builder\Blocks\Block;

/**
 * A page builder block that comes with a plugin (Plugin::blocks()). It is like
 * the app's own blocks, except that it can only be added, and only shows on
 * the store, while the plugin is on. Turning the plugin off leaves the block
 * where it is, so it is back when the plugin is turned on again.
 *
 * Its view belongs in resources/views/plugins/<key>.
 */
abstract class PluginBlock extends Block
{
    final public function __construct(protected readonly Plugin $plugin)
    {
    }

    /** What sets it apart from the plugin's other blocks: small letters and "_". Never change it once used. */
    abstract protected function name(): string;

    /**
     * Its view's data, or null when there is nothing to show. Called only
     * while the plugin is on.
     *
     * @param array $settings the plugin's settings
     */
    abstract protected function show(StorefrontSection $section, array $settings): ?array;

    /** Begins with the plugin's key, so two plugins never use the same type. */
    final public function type(): string
    {
        return str_replace('-', '_', $this->plugin->key()) . '_' . $this->name();
    }

    /** One that fails is reported and left out; the rest of the page is still shown. */
    final public function resolve(StorefrontSection $section): ?array
    {
        return $this->isOn() ? rescue(fn () => $this->show($section, app(StorePlugins::class)->settings($this->plugin))) : null;
    }

    final public function allowedIn(?string $region): bool
    {
        return $this->fits($region) && $this->isOn();
    }

    /** Whether the block is meant for a page (null), the header or the footer. */
    protected function fits(?string $region): bool
    {
        return $region === null;
    }

    public function hasForm(): bool
    {
        return false;
    }

    public function hiddenBecause(): ?string
    {
        return $this->isOn() ? null : "Not shown: the {$this->plugin->name()} plugin is off. Turn it on under Plugins to use this block.";
    }

    private function isOn(): bool
    {
        return app(StorePlugins::class)->isOn($this->plugin);
    }
}
