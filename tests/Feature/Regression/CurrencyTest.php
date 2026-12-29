<?php

namespace Tests\Feature\Regression;

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Support\Currency;
use Illuminate\Support\Js;
use Tests\Support\StoreTestCase;

class CurrencyTest extends StoreTestCase
{
    public function test_store_currency_shows_on_the_storefront(): void
    {
        $this->shop('/')->assertSee('$59.99');
        $this->asOwner()->put($this->url('admin/settings/currency'), ['currency_code' => 'PKR'])->assertSessionHasNoErrors();
        $this->shop('/')->assertSee('Rs 59.99');
        $this->shop('/product/classic-sport-sneaker')->assertSee("moneyPrefix = 'Rs '", false);
        $this->asOwner()->put($this->url('admin/settings/currency'), ['currency_code' => 'XYZ'])->assertSessionHasErrors('currency_code');
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/settings/currency'), ['currency_code' => 'USD'])->assertForbidden();
    }

    private function others(array $rows)
    {
        return $this->asOwner()->put($this->url('admin/settings/currencies'), ['currencies' => $rows]);
    }

    public function test_the_owner_sets_other_currencies(): void
    {
        $this->others(['PKR' => ['on' => 1, 'rate' => '']])->assertSessionHasErrors('currencies.PKR.rate');
        $this->others(['USD' => ['on' => 1, 'rate' => 2]])->assertSessionHasErrors('currencies');
        $this->others(['PKR' => ['on' => 1, 'rate' => '278.5', 'round' => '10'], 'GBP' => ['rate' => '0.8', 'round' => '0.01']])->assertSessionHasNoErrors();
        $this->assertEquals(['PKR' => ['rate' => 278.5, 'round' => 10]], $this->tenant->fresh()->currencies);
        $this->get($this->url('admin/settings'))->assertOk()->assertSee('value="278.5"', false);

        // The rates belong to the currency they were set for.
        $this->put($this->url('admin/settings/currency'), ['currency_code' => 'EUR'])->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->currencies);
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/settings/currencies'), ['currencies' => ['PKR' => []]])->assertForbidden();
    }

    public function test_a_shopper_reads_prices_in_their_currency_and_pays_in_the_stores(): void
    {
        $this->shop('/')->assertDontSee('Show prices in');
        $this->tenant->update(['currencies' => ['PKR' => ['rate' => 280, 'round' => 100], 'GBP' => ['rate' => 0.5, 'round' => 0.01]]]);
        $product = Product::where('slug', 'classic-sport-sneaker')->firstOrFail();
        $product->update(['price' => 59.99, 'stock_qty' => 20]);
        $product->variants()->delete();
        $variant = $product->variants()->create(['name' => 'Size', 'value' => 'XL', 'price_adjustment' => 5, 'stock_qty' => 9]);

        $this->shop('/')->assertSee('$59.99')->assertSee('Show prices in');
        $this->post($this->url('currency'), ['currency' => 'EUR'])->assertSessionHasErrors('currency');
        $this->post($this->url('currency'), ['currency' => 'PKR'])->assertRedirect();
        // 59.99 x 280 = 16,797.20; with the option 64.99 x 280 = 18,197.20
        $this->get($this->url('product/classic-sport-sneaker'))->assertSee('16,800.00')
            ->assertSee('data-adjustment="1400"', false)
            ->assertSee('+Rs 1,400.00')
            ->assertSee("moneyPrefix = 'Rs '", false)
            ->assertSee('"priceCurrency": "USD"', false);
        $this->postJson($this->url('cart/add'), ['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 2])
            ->assertJsonPath('items.0.line_total', 36400)->assertJsonPath('subtotal', 36400);
        $this->get($this->url('cart'))->assertSee('Rs 36,400.00')->assertSee('You pay in USD: $129.98');

        $method = ShippingMethod::firstOrCreate(['name' => 'Standard'], ['cost' => 5, 'estimated_days' => '3 days']);
        $method->update(['cost' => 5]);
        TaxSetting::query()->delete();
        $this->get($this->url('checkout'))->assertSee('$129.98')->assertSee('You pay in USD. That is about');
        $this->getJson($this->url("checkout/total?country_code=US&shipping_method_id={$method->id}"))->assertJsonPath('total', '$134.98')->assertJsonPath('about', 'Rs 37,800.00');
        $this->post($this->url('checkout/place'), ['email' => 'a@shopper.test', 'name' => 'A', 'phone' => '1', 'address' => 'x', 'country_code' => 'US', 'shipping_method_id' => $method->id])->assertSessionHasNoErrors();
        $this->assertSame(['USD', '134.98'], [Order::sole()->currency_code, Order::sole()->total]);
    }

    public function test_the_country_decides_until_the_shopper_does(): void
    {
        $this->tenant->update(['currencies' => ['PKR' => ['rate' => 280, 'round' => 1], 'EUR' => ['rate' => 0.9, 'round' => 0.01]]]);
        foreach (['PK' => 'Rs ', 'FR' => '€', 'US' => '$', 'JP' => '$', 'XX' => '$'] as $country => $prefix) {
            $this->flushSession();
            $this->withHeader('CF-IPCountry', $country)->get($this->url('/'))->assertSee("moneyPrefix = " . Js::from($prefix), false);
        }
        $this->post($this->url('currency'), ['currency' => 'USD']);
        $this->withHeader('CF-IPCountry', 'PK')->get($this->url('/'))->assertSee("moneyPrefix = '$'", false);
    }

    public function test_price_filter_and_sorting_work_in_the_shown_currency(): void
    {
        foreach (['a', 'b'] as $slug) {
            Product::firstOrFail()->replicate()->fill(['slug' => $slug, 'sku' => $slug])->save();
        }
        Product::query()->update(['price' => 500, 'compare_at_price' => null]);
        [$cheap, $middle] = Product::orderBy('id')->limit(2)->get()->all();
        $cheap->update(['name' => 'Cheap thing', 'price' => 10]);
        $middle->update(['name' => 'Middle thing', 'price' => 20]);
        $this->shop('/?price_max=20&sort=price_high')->assertSeeInOrder(['Middle thing', 'Cheap thing'])->assertDontSee('$500.00');
        $this->shop('/?price_max=20&sort=price_low')->assertSeeInOrder(['Cheap thing', 'Middle thing']);
        $this->tenant->update(['currencies' => ['PKR' => ['rate' => 100, 'round' => 1]]]);
        $this->post($this->url('currency'), ['currency' => 'PKR']);
        $this->get($this->url('/?price_min=1500&price_max=2500'))->assertSee('Rs 2,000.00')->assertDontSee('Cheap thing')->assertDontSee('Rs 50,000.00');
    }

    public function test_rounding_makes_nothing_free(): void
    {
        $this->tenant->update(['currencies' => ['PKR' => ['rate' => 2, 'round' => 100]]]);
        app()->instance('tenant', $this->tenant->fresh());
        request()->headers->set('CF-IPCountry', 'PK');
        $this->assertSame(['Rs 6.00', 'Rs 200.00', 'Rs 0.00'], [Currency::price(3), Currency::price(90), Currency::price(0)]);
    }

    public function test_format(): void
    {
        $this->assertSame('$1,500.00', Currency::format(1500, 'USD'));
        $this->assertSame('-Rs 50.00', Currency::format(-50, 'PKR'));
    }
}
