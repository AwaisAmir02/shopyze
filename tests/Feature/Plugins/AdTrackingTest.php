<?php

namespace Tests\Feature\Plugins;

use App\Models\Order;
use App\Models\PluginPurchase;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Plugins\Plugin;
use App\Plugins\PluginRegistry;
use App\Plugins\PluginSales;
use App\Plugins\StorePlugins;
use App\Services\Storefront\ShopEvent;
use RuntimeException;
use Tests\Support\StoreTestCase;

/** What the Ad Tracking plugin puts on the storefront, and tells about carts and orders. */
class AdTrackingTest extends StoreTestCase
{
    private const META = '1234567890123456';
    private const GOOGLE = 'G-ABCDE12345';
    private const TIKTOK = 'C4ABCDEFGHIJ12345678';
    private const ALL = ['meta_pixel_id' => self::META, 'google_analytics_id' => self::GOOGLE, 'tiktok_pixel_id' => self::TIKTOK];
    private const SETTINGS = 'admin/plugins/ad-tracking/settings';

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant->update(['currency_code' => 'PKR']);
        $this->product = Product::create(['name' => 'Wool <b>Shawl</b>', 'slug' => 'wool-shawl', 'sku' => 'WS-1', 'price' => 1500, 'stock_qty' => 10, 'status' => 'active']);
    }

    private function plugin(): Plugin
    {
        return app(PluginRegistry::class)->find('ad-tracking');
    }

    private function turnOn(array $settings = self::ALL): void
    {
        PluginPurchase::create(['tenant_id' => $this->tenant->id, 'tenant_slug' => 'acme', 'product_key' => 'ad-tracking', 'price_paid' => 1, 'currency' => 'PKR', 'status' => 'paid', 'gateway' => 'fake']);
        app(StorePlugins::class)->turn($this->plugin(), true);
        app(StorePlugins::class)->saveSettings($this->plugin(), $settings);
    }

    private function addToCart(array $data = [], bool $json = true)
    {
        auth('client')->forgetUser();

        return $this->post($this->url('cart/add'), $data + ['product_id' => $this->product->id, 'qty' => 2], $json ? ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'] : []);
    }

    private function placeOrder()
    {
        $shipping = ShippingMethod::firstOrCreate(['name' => 'Courier'], ['cost' => 200]);

        return $this->post($this->url('checkout/place'), [
            'email' => 'sana@example.test', 'name' => 'Sana Khan', 'phone' => '0300 1234567', 'address' => '12 Mall Road',
            'country_code' => 'PK', 'shipping_method_id' => $shipping->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_it_is_a_paid_plugin_whose_price_is_not_in_the_code(): void
    {
        $this->assertTrue($this->plugin()->isPaid());
        $this->assertFalse(app(PluginSales::class)->listings()['ad-tracking']->is_for_sale);
        $this->asOwner()->get($this->url('admin/plugins'))->assertDontSee('Ad Tracking');
        app(PluginSales::class)->list($this->plugin(), '3000', true);
        $this->asOwner()->get($this->url('admin/plugins'))->assertSee('Ad Tracking')->assertSee('Buy for Rs 3,000.00');
    }

    public function test_page_views_are_counted_by_the_services_filled_in_only(): void
    {
        $this->shop('/')->assertDontSee('fbq(')->assertDontSee('gtag(')->assertDontSee('ttq.');

        $this->turnOn([]);
        $this->shop('/')->assertDontSee('fbq(')->assertDontSee('gtag(')->assertDontSee('ttq.');

        $this->turnOn();
        foreach (['/', '/product/wool-shawl', '/cart', '/pages/about', '/login'] as $path) {
            $this->shop($path)->assertOk()->assertSeeInOrder(["fbq('init', '" . self::META, "'PageView'", 'gtag/js?id=' . self::GOOGLE, "gtag('config', '" . self::GOOGLE, "ttq.load('" . self::TIKTOK, 'ttq.page()', '</head>'], false);
        }

        app(StorePlugins::class)->saveSettings($this->plugin(), ['google_analytics_id' => self::GOOGLE]);
        $this->shop('/')->assertSee(self::GOOGLE)->assertDontSee('fbq(')->assertDontSee('ttq.');
        app(StorePlugins::class)->turn($this->plugin(), false);
        $this->shop('/')->assertDontSee('gtag(');
    }

    public function test_previews_and_password_pages_are_not_counted(): void
    {
        $this->turnOn();
        $this->asOwner()->get($this->url('admin/appearance/themes/classic/preview/home'))->assertOk()->assertDontSee('fbq(')->assertDontSee('gtag(')->assertDontSee('ttq.');
        foreach (['/reset-password/secret?email=sana@example.test', '/forgot-password'] as $path) {
            $this->shop($path)->assertOk()->assertDontSee('fbq(')->assertDontSee('gtag(')->assertDontSee('ttq.');
        }
        $this->withHeader('Referer', $this->url('/reset-password/secret'))->get($this->url('/'))->assertOk()->assertDontSee('fbq(');
        $this->withHeader('Referer', $this->url('/cart'))->get($this->url('/'))->assertSee('fbq');
    }

    public function test_adding_to_the_cart_is_told_with_what_was_added(): void
    {
        $this->assertArrayNotHasKey('plugin_events', $this->addToCart()->assertOk()->json());

        $this->turnOn();
        $variant = ProductVariant::create(['product_id' => $this->product->id, 'name' => 'Size', 'value' => 'Large', 'price_adjustment' => 250.5, 'stock_qty' => 5, 'sku' => 'WS-L']);
        $id = (string) $this->product->id;
        $events = $this->addToCart(['variant_id' => $variant->id])->assertOk()->json('plugin_events.ad-tracking');
        $this->assertEquals(['AddToCart', ['content_type' => 'product', 'content_ids' => [$id], 'contents' => [['id' => $id, 'quantity' => 2]], 'currency' => 'PKR', 'value' => 3501]], $events['meta']);
        $this->assertEquals(['add_to_cart', ['currency' => 'PKR', 'value' => 3501, 'items' => [['item_id' => $id, 'item_name' => 'Wool <b>Shawl</b>', 'item_variant' => 'Large', 'price' => 1750.5, 'quantity' => 2]]]], $events['google']);
        $this->assertEquals(['AddToCart', ['content_type' => 'product', 'contents' => [['content_id' => $id, 'content_name' => 'Wool <b>Shawl</b>', 'price' => 1750.5, 'quantity' => 2]], 'currency' => 'PKR', 'value' => 3501]], $events['tiktok']);

        // Refused: nothing was added.
        $this->assertArrayNotHasKey('plugin_events', $this->addToCart(['variant_id' => $variant->id, 'qty' => 99])->json());

        // Without JavaScript's fetch, the next page tells it, once.
        $this->addToCart([], false)->assertRedirect($this->url('cart'));
        $this->get($this->url('cart'))->assertSee("CustomEvent('plugin:ad-tracking'", false)->assertSee('AddToCart')->assertDontSee('<b>Shawl</b>', false);
        $this->get($this->url('cart'))->assertDontSee('CustomEvent(\'plugin:ad-tracking\'', false);
    }

    public function test_an_order_is_told_once_and_without_the_shoppers_details(): void
    {
        $this->turnOn();
        $this->addToCart();
        $response = $this->placeOrder();
        $order = Order::sole();
        $events = session('plugin_events')['ad-tracking'];
        $response->assertRedirect($this->url("checkout/confirmation/{$order->order_number}"));

        $this->assertSame(['Purchase', 'purchase', 'Purchase'], [$events['meta'][0], $events['google'][0], $events['tiktok'][0]]);
        $this->assertSame([$order->order_number, $order->order_number, $order->order_number], [$events['meta'][2], $events['google'][1]['transaction_id'], $events['tiktok'][2]]);
        // Google wants the goods alone, the others what the shopper pays.
        $this->assertEquals([3200, 3000, 200, 0, 3200], [$events['meta'][1]['value'], $events['google'][1]['value'], $events['google'][1]['shipping'], $events['google'][1]['tax'], $events['tiktok'][1]['value']]);
        $this->assertSame(['PKR', 'PKR', 'PKR', 2], [$events['meta'][1]['currency'], $events['google'][1]['currency'], $events['tiktok'][1]['currency'], $events['meta'][1]['num_items']]);
        foreach (['sana', 'khan', '0300', 'mall road'] as $private) {
            $this->assertStringNotContainsStringIgnoringCase($private, json_encode($events));
        }

        $page = $this->url("checkout/confirmation/{$order->order_number}");
        $head = strstr($this->get($page)->assertOk()->getContent(), '</head>', true);
        $this->assertStringContainsString('Purchase', $head);
        $this->assertGreaterThan(strpos($head, 'ttq.page()'), strpos($head, "CustomEvent('plugin:ad-tracking'"));
        $this->get($page)->assertOk()->assertDontSee('Purchase');
    }

    public function test_a_plugin_that_fails_does_not_stop_an_order(): void
    {
        $broken = new class extends Plugin {
            public function key(): string { return 'broken'; }
            public function name(): string { return 'Broken'; }
            public function description(): string { return 'Always fails.'; }
            public function shopEvent(ShopEvent $event): ?array { throw new RuntimeException('no'); }
        };
        app()->instance(PluginRegistry::class, new PluginRegistry([$broken::class]));
        app()->forgetScopedInstances();
        app(StorePlugins::class)->turn($broken, true);
        $this->addToCart()->assertOk()->assertJson(['item_count' => 2]);
        $this->placeOrder()->assertSessionHas('success');
        $this->assertSame(1, Order::count());
    }

    public function test_only_ids_are_accepted(): void
    {
        $this->turnOn([]);
        $save = fn (array $settings) => $this->asOwner()->put($this->url(self::SETTINGS), $settings);
        foreach ([
            'meta_pixel_id' => ['12345', 'abc', "1234567890');alert(1)//", '<script>', ['1234567890123456']],
            'google_analytics_id' => ['UA-12345-1', 'GTM-ABC123', self::META, "G-ABC'123456"],
            'tiktok_pixel_id' => ['short', 'C4ABCDEFGHIJ-12345678', '"><script>alert(1)</script>'],
        ] as $setting => $values) {
            foreach ($values as $value) {
                $save([$setting => $value])->assertSessionHasErrors($setting);
            }
        }
        $save(['meta_pixel_id' => ' ' . self::META . ' ', 'google_analytics_id' => 'g-abcde12345', 'tiktok_pixel_id' => ''])->assertSessionHasNoErrors();
        $this->asOwner()->get($this->url(self::SETTINGS))->assertOk()->assertSee('value="' . self::META . '"', false)->assertSee('value="G-ABCDE12345"', false);
        $this->shop('/')->assertSee(self::GOOGLE)->assertDontSee('ttq.');
    }
}
