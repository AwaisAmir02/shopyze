<?php

namespace App\Plugins;

/**
 * An optional feature that a store's owner turns on or off. Plugins are part
 * of the app's own code; which stores use them, and their settings, are in
 * tenant_plugins (see StorePlugins).
 *
 * To add one, extend this class and list it in PluginRegistry::PLUGINS. Its
 * views live in resources/views/plugins/<key>.
 */
abstract class Plugin
{
    /** Stored in tenant_plugins.plugin_key and used in URLs; never change it once used. */
    abstract public function key(): string;

    abstract public function name(): string;

    /** One or two sentences for the Plugins screen. */
    abstract public function description(): string;

    /**
     * The Blade view with the fields of the settings screen, or null when
     * there is nothing to set. It receives $settings.
     */
    public function settingsView(): ?string
    {
        return null;
    }

    /**
     * The Blade view added to the <head> of every storefront page while the
     * plugin is on, or null. It receives $settings.
     */
    public function headView(): ?string
    {
        return null;
    }

    /** Every setting with its value before the owner saves any. */
    public function defaults(): array
    {
        return [];
    }

    /** Validation rules for the settings, keyed by setting. */
    public function rules(): array
    {
        return [];
    }

    /** Messages for rules(). */
    public function messages(): array
    {
        return [];
    }

    /** Tidy what the owner typed, before it is validated. */
    public function prepare(array $input): array
    {
        return $input;
    }
}
