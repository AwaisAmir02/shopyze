<?php

namespace Tests\Feature\Regression;

use App\Models\Market;
use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingMethod;
use Tests\Support\StoreTestCase;

/** What a product's page says, and where. */
class ProductPageTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::first();
        $this->product->update(['price' => 1500, 'compare_at_price' => 2000, 'stock_qty' => 30, 'short_description' => 'In short', 'description' => "<div>Line one<br>Line <strong>two</strong></div><script>alert(1)</script>"]);
        ShippingMethod::query()->delete();
    }

    private function page()
    {
        return $this->shop("product/{$this->product->slug}")->assertOk();
    }

    public function test_the_parts_come_in_this_order(): void
    {
        $this->product->forceFill(['rating_avg' => 4.2, 'rating_count' => 12, 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->save();
        $this->tenant->update(['return_days' => 7]);
        ShippingMethod::create(['name' => 'Standard', 'cost' => 0, 'estimated_days' => '3-5 days']);

        $this->page()->assertSeeInOrder(['</h1>', '(12 reviews)', 'id="final-price">1,500.00', 'id="compare-price">2,000.00', '-25%', 'Availability:', 'In Stock (30)', 'In short', 'Add to Shopping Bag',
            'Add to Wishlist', 'Free delivery in 3-5 days', '7-day returns', 'data-tab="Description"', '<div>Line one<br />Line <strong>two</strong></div>', 'data-tab="Reviews (12)"', 'data-tab="Video"', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'], false);
    }

    public function test_hurry_only_when_on_sale_and_nearly_gone(): void
    {
        $hurry = fn (int $stock, ?int $was) => tap($this->product)->update(['stock_qty' => $stock, 'compare_at_price' => $was]);
        $isHidden = '/id="stock-few"[^>]*hidden/';

        $hurry(5, 2000);
        $this->page()->assertSee('Only 5 left! Hurry up');
        $this->assertDoesNotMatchRegularExpression($isHidden, $this->page()->getContent());
        $hurry(6, 2000);
        $this->assertMatchesRegularExpression($isHidden, $this->page()->getContent());
        $hurry(0, 2000);
        $this->assertMatchesRegularExpression($isHidden, $this->page()->assertSee('Out of Stock')->getContent());
        // Few left, but no sale.
        $hurry(3, null);
        $this->page()->assertSee('In Stock (3)')->assertDontSee('id="stock-few"', false);
    }

    public function test_the_stock_is_that_of_the_first_option_that_can_be_bought(): void
    {
        $this->product->variants()->create(['name' => 'Size', 'value' => 'S', 'price_adjustment' => 0, 'stock_qty' => 0]);
        $large = $this->product->variants()->create(['name' => 'Size', 'value' => 'L', 'price_adjustment' => 0, 'stock_qty' => 4]);
        $this->page()->assertSee('In Stock (4)')->assertSee('Only 4 left! Hurry up')->assertSee('id="variant_id" value="' . $large->id . '"', false)->assertSee('"' . $large->id . '":4', false);
    }

    public function test_delivery_is_what_the_store_charges(): void
    {
        $this->page()->assertDontSee('data-delivery-promise', false);

        $method = ShippingMethod::create(['name' => 'Standard', 'cost' => 200, 'estimated_days' => '3-5 days']);
        $this->page()->assertSee('Delivery $200.00 in 3-5 days')->assertDontSee('Free delivery')->assertDontSee('-day returns');
        ShippingMethod::create(['name' => 'Express', 'cost' => 500, 'estimated_days' => '1 day']);
        // Fetching it yourself is no delivery.
        ShippingMethod::create(['name' => 'Store pickup', 'cost' => 0, 'estimated_days' => '1 day']);
        $this->page()->assertSee('Delivery from $200.00 in 3-5 days')->assertDontSee('Free delivery');
        $this->tenant->update(['second_language' => 'ur']);
        $this->shop("ur/product/{$this->product->slug}")->assertSee("\u{2068}3-5 days\u{2069} میں");
        $method->update(['cost' => 0, 'estimated_days' => 'Same day']);
        $this->page()->assertSee('Free delivery (Same day)');

        // In a market it is that of the market.
        Market::create(['name' => 'Gulf', 'countries' => ['KW'], 'currency_code' => 'USD', 'delivery' => [['name' => 'Air', 'cost' => 9, 'estimated_days' => '7 days']]]);
        $this->withHeader('CF-IPCountry', 'KW')->page()->assertSee('Delivery $9.00 in 7 days')->assertDontSee('Free delivery');
    }

    public function test_returns_link_to_the_page_about_them(): void
    {
        $this->tenant->update(['return_days' => 7]);
        $page = Page::where('slug', 'returns')->firstOrFail();
        $page->update(['status' => 'published']);
        $this->page()->assertSee('/pages/returns" class="underline hover:no-underline">7-day returns</a>', false);
        $page->update(['status' => 'draft']);
        $this->page()->assertSee('<span>7-day returns</span>', false);
    }

    public function test_the_buy_bar_sends_the_products_own_form(): void
    {
        $page = $this->page()->assertSee('id="buy-form"', false)->getContent();
        $this->assertMatchesRegularExpression('/id="buy-bar" hidden.*<button type="submit" form="buy-form" data-buy/s', $page);
        // Quantity, but nothing to choose yet.
        $this->assertStringContainsString('data-bar-qty', $page);
        $this->assertStringNotContainsString('<select data-variant-select', $page);
        $this->product->variants()->create(['name' => 'Color', 'option_type' => 'color', 'value' => '#ff0000', 'price_adjustment' => 0, 'stock_qty' => 4]);
        $large = $this->product->variants()->create(['name' => 'Size', 'value' => 'L', 'price_adjustment' => 50, 'stock_qty' => 4]);
        $bar = explode('id="buy-bar"', $this->page()->getContent())[1];
        $this->assertMatchesRegularExpression('/data-variant-swatch.*<select data-variant-select.*<option value="' . $large->id . '" data-adjustment="50[.0]*"/s', $bar);
        $this->product->variants()->delete();
        $this->product->update(['stock_qty' => 0]);
        $this->page()->assertDontSee('id="buy-bar"', false);
    }

    public function test_specifications_and_shipping_have_tabs_of_their_own(): void
    {
        $this->page()->assertDontSee('data-tab="Specifications"', false)->assertDontSee('data-tab="Shipping &amp; Returns"', false);
        $this->product->update(['specifications' => [['name' => 'Voltage', 'value' => '12 V <b>']]]);
        $this->tenant->update(['shipping_info' => '<div>By <strong>courier</strong><script>x()</script></div>']);
        $this->page()->assertSeeInOrder(['data-tab="Description"', 'data-tab="Specifications"', '<bdi>Voltage</bdi>', '<bdi>12 V &lt;b&gt;</bdi>', 'data-tab="Shipping &amp; Returns"', 'By <strong>courier</strong></div>'], false);
        // Nothing is sent for a service.
        $this->product->update(['product_type' => Product::SERVICE, 'duration_minutes' => 30]);
        $this->page()->assertSee('data-tab="Specifications"', false)->assertDontSee('data-tab="Shipping &amp; Returns"', false);
        $this->tenant->update(['shipping_info' => null]);
    }

    public function test_only_tabs_with_something_in_them(): void
    {
        $this->page()->assertSee('data-tab="Description"', false)->assertDontSee('data-tab="Reviews', false)->assertDontSee('data-tab="Video"', false);
        $this->product->update(['description' => null, 'video_path' => $path = "/storage/uploads/{$this->tenant->id}/videos/a.mp4"]);
        $this->page()->assertDontSee('data-tab="Description"', false)->assertSee('<video src="' . $path . '" controls', false)->assertDontSee('<iframe', false);
        $this->product->update(['video_path' => null]);
        $this->page()->assertDontSee('data-tabs', false);
    }
}
