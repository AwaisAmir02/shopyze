<?php

namespace App\Plugins;

use App\Services\Storefront\Seo;
use App\Services\Storefront\ShopEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An optional feature that a store's owner turns on or off. Plugins are part
 * of the app's own code; which stores use them, and their settings, are in
 * tenant_plugins (see StorePlugins).
 *
 * A paid plugin is bought once per store before it can be turned on. Its price
 * is not here: the super admin sets it (see PluginSales).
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
     * Whether stores have to buy the plugin. Never change this once stores use
     * it: a free plugin that became paid would be locked for them.
     */
    public function isPaid(): bool
    {
        return false;
    }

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
     * plugin is on, or null. It receives $plugin and $settings.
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

    /**
     * The plugin's own dashboard screens, route name => label. Their routes
     * are in routes/plugins/<key>.php, behind the "plugin:<key>" middleware.
     */
    public function screens(): array
    {
        return [];
    }

    /**
     * The blocks it adds to the page builder: new MyBlock($this). They are
     * offered, and shown on the store, while the plugin is on.
     *
     * @return list<PluginBlock>
     */
    public function blocks(): array
    {
        return [];
    }

    /**
     * Change the <head> data of the page being shown. $subject is the record
     * the page is about (the store itself for the homepage), if any.
     */
    public function seo(Seo $seo, ?Model $subject): void
    {
    }

    /** Whether to leave this record's page out of the store's sitemap. */
    public function hidesFromSearch(Model $subject): bool
    {
        return false;
    }

    /**
     * Answer for an address of the store that has no page, instead of the
     * 404 page. Null leaves it to the next plugin.
     */
    public function notFound(Request $request): ?Response
    {
        return null;
    }

    /**
     * A shopper added something to the cart, or placed an order. It has
     * already gone through, and nothing done here can stop it.
     *
     * What this returns, if anything, goes to the plugin's own script on the
     * page (see headView()), as the "detail" of the event "plugin:<key>" on
     * document. The shopper can read it.
     */
    public function shopEvent(ShopEvent $event): ?array
    {
        return null;
    }

    /**
     * An order was placed or got another status, or a customer was added,
     * whoever did it. It is saved already, and nothing done here can stop it.
     * There may be no current store: read the settings of $event->store. Slow
     * work belongs in a queued job.
     */
    public function storeEvent(StoreEvent $event): void
    {
    }

    /** Tidy what the owner typed, before it is validated. */
    public function prepare(array $input): array
    {
        return $input;
    }
}
