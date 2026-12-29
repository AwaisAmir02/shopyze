<?php

namespace Tests\Feature\Sales;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\PluginListing;
use App\Models\PluginPurchase;
use App\Models\Purchase;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\ThemePurchase;
use App\Plugins\PluginRegistry;
use App\Plugins\PluginSales;
use App\Plugins\SeoTools\SeoToolsPlugin;
use App\Plugins\StorePlugins;
use App\Services\Payments\PaymentStatus;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Tests\Support\PaidPlugin;
use Tests\Support\StoreTestCase;

/** Super admin: what themes and plugins cost and earned, on one Sales screen. */
class SalesScreenTest extends StoreTestCase
{
    private const SALES = 'http://localhost/admin/sales';
    private const PLUGINS = 'http://localhost/admin/plugins';

    protected function setUp(): void
    {
        parent::setUp();
        app()->instance(PluginRegistry::class, new PluginRegistry([SeoToolsPlugin::class, PaidPlugin::class]));
    }

    /** A request to the central host, where no store is bound. */
    private function central(string $method, string $url, array $data = [])
    {
        app()->forgetInstance('tenant');
        app()->forgetScopedInstances();
        $admin = Admin::firstOrCreate(['email' => 'super@example.test'], ['name' => 'Super', 'password' => 'password']);
        $response = $this->actingAs($admin, 'admin')->call($method, $url, $data);
        app()->instance('tenant', $this->tenant);

        return $response;
    }

    private function bought(string $class, string $key, array $attrs = []): Purchase
    {
        return $class::create($attrs + [
            'tenant_id' => $this->tenant->id, 'tenant_slug' => 'acme', 'product_key' => $key, 'price_paid' => 1500, 'currency' => 'PKR',
            'status' => 'paid', 'gateway' => 'fake', 'gateway_reference' => uniqid('fake_'),
        ]);
    }

    private function isOn(): bool
    {
        app()->forgetScopedInstances();

        return app(StorePlugins::class)->isOn(app(PluginRegistry::class)->find('gift-notes'));
    }

    public function test_one_screen_for_themes_and_plugins_with_a_tab_each(): void
    {
        $this->central('GET', self::SALES)->assertOk()->assertSee('Nothing has been bought yet.');
        $this->bought(ThemePurchase::class, 'bold', ['price_paid' => 2222]);
        $this->bought(PluginPurchase::class, 'gift-notes', ['price_paid' => 1111]);
        $this->bought(PluginPurchase::class, 'gone', ['price_paid' => 5, 'currency' => 'USD']);

        $this->central('GET', self::SALES)->assertSee('Rs 2,222.00')->assertSee('Rs 1,111.00')->assertSee('$5.00')
            ->assertSee('data-total="theme:bold"', false)->assertSee('data-total="plugin:gift-notes"', false)->assertDontSee('data-total="plugin:seo-tools"', false);
        $this->central('GET', self::SALES . '?type=theme')->assertSee('Rs 2,222.00')->assertDontSee('Rs 1,111.00')->assertDontSee('data-total="plugin', false);
        $this->central('GET', self::SALES . '?type=plugin')->assertSee('Rs 1,111.00')->assertDontSee('Rs 2,222.00')->assertDontSee('data-total="theme', false);
        $this->central('GET', self::SALES . '?type=nonsense')->assertOk()->assertSee('Rs 1,111.00');
    }

    public function test_a_plugin_is_refunded_and_given_for_free(): void
    {
        $purchase = $this->bought(PluginPurchase::class, 'gift-notes');
        app(StorePlugins::class)->turn(app(PluginRegistry::class)->find('gift-notes'), true);
        $refund = self::SALES . "/{$purchase->id}/refund";
        $this->central('POST', $refund)->assertRedirect(self::SALES)->assertSessionHas('success', 'Refunded Rs 1,500.00 for Gift Notes to acme. The plugin is off now.');
        $this->assertFalse($this->isOn());
        $this->central('POST', $refund)->assertSessionHas('error');

        // Not for sale yet, but it can be given. The owner turns it on.
        $this->central('POST', self::SALES . '/grant', ['store' => 'acme', 'product' => 'plugin:gift-notes'])->assertSessionHas('success');
        $this->assertFalse($this->isOn());
        $this->asOwner()->get($this->url('admin/plugins'))->assertSee('Gift Notes')->assertDontSee('Buy for');
        $this->asOwner()->patch($this->url('admin/plugins/gift-notes'), ['on' => 1])->assertSessionHas('success');
        $this->assertTrue($this->isOn());
        $this->assertSame($this->tenant->id, ActivityLog::withoutGlobalScopes()->where('action', 'plugin.granted')->sole()->tenant_id);

        $this->central('POST', self::SALES . '/grant', ['store' => 'acme', 'product' => 'plugin:gift-notes'])->assertSessionHas('error');
        foreach (['plugin:seo-tools', 'plugin:nope', 'theme:nope', 'coupon:x', 'bold'] as $product) {
            $this->central('POST', self::SALES . '/grant', ['store' => 'acme', 'product' => $product])->assertNotFound();
        }
        $this->assertDatabaseCount('purchases', 2);

        // What was given for free still allows the plugin after a refund.
        $this->central('POST', self::SALES . '/' . $this->bought(PluginPurchase::class, 'gift-notes')->id . '/refund')->assertSessionHas('success', 'Refunded Rs 1,500.00 for Gift Notes to acme.');
        $this->assertTrue($this->isOn());
    }

    public function test_the_super_admin_sets_plugin_prices(): void
    {
        $this->central('GET', self::PLUGINS)->assertOk()->assertSee('Always free for every store.')->assertSee('Not for sale')
            ->assertSee('admin/plugins/gift-notes', false)->assertDontSee('admin/plugins/seo-tools', false);
        foreach (['0', '-1', 'abc', ''] as $price) {
            $this->central('PUT', self::PLUGINS . '/gift-notes', ['price' => $price, 'is_for_sale' => '1'])->assertSessionHasErrorsIn('gift-notes', 'price');
        }
        $this->central('PUT', self::PLUGINS . '/seo-tools', ['price' => '10', 'is_for_sale' => '1'])->assertForbidden();
        $this->central('PUT', self::PLUGINS . '/nope', ['price' => '10', 'is_for_sale' => '1'])->assertNotFound();
        $this->assertDatabaseCount('product_listings', 0);

        $this->central('PUT', self::PLUGINS . '/gift-notes', ['price' => '1999.50', 'is_for_sale' => '1'])->assertRedirect(self::PLUGINS)->assertSessionHas('success');
        $this->assertSame(['gift-notes', '1999.50', true], array_values(PluginListing::sole()->only('product_key', 'price', 'is_for_sale')));
        $this->asOwner()->get($this->url('admin/plugins'))->assertSee('Buy for Rs 1,999.50');
        $this->central('PUT', self::PLUGINS . '/gift-notes', ['price' => '1999.50', 'is_for_sale' => '0'])->assertSessionHas('success');
        $this->flushSession(); // the message names the plugin
        $this->asOwner()->get($this->url('admin/plugins'))->assertDontSee('Gift Notes');
    }

    public function test_the_dashboards_revenue_has_themes_and_plugins_per_currency(): void
    {
        $this->central('GET', 'http://localhost/admin')->assertOk()->assertSee('$0.00')->assertDontSee('Rs ');

        $subscription = Subscription::where('tenant_id', $this->tenant->id)->firstOrFail();
        foreach ([['paid', 100], ['pending', 999]] as [$status, $amount]) {
            SubscriptionInvoice::create(['subscription_id' => $subscription->id, 'amount' => $amount, 'gateway' => 'manual', 'status' => $status]);
        }
        $this->bought(ThemePurchase::class, 'bold', ['price_paid' => 2500]);
        $this->bought(PluginPurchase::class, 'gift-notes', ['price_paid' => 1500.50]);
        $this->bought(PluginPurchase::class, 'gift-notes', ['price_paid' => 20, 'currency' => 'USD']);
        foreach (['refunded', 'pending', 'failed'] as $status) {
            $this->bought(PluginPurchase::class, 'gift-notes', ['price_paid' => 7777, 'status' => $status]);
        }

        $this->central('GET', 'http://localhost/admin')->assertSeeInOrder(['$120.00', 'Rs 4,000.50'])->assertDontSee('7,777');
    }

    public function test_only_the_super_admin_gets_in(): void
    {
        $purchase = $this->bought(PluginPurchase::class, 'gift-notes');
        foreach ([['GET', self::SALES], ['GET', self::PLUGINS], ['PUT', self::PLUGINS . '/gift-notes'], ['POST', self::SALES . '/grant'], ['POST', self::SALES . "/{$purchase->id}/refund"]] as [$method, $url]) {
            $this->call($method, $url)->assertRedirect('http://localhost/admin/login');
        }
        $this->asOwner()->post($this->url("admin/sales/{$purchase->id}/refund"))->assertNotFound();
        $this->asOwner()->put($this->url('admin/plugins/gift-notes'), ['price' => '1', 'is_for_sale' => '1'])->assertStatus(405);
        $this->assertSame(PaymentStatus::Paid, $purchase->fresh()->status);
    }
}
