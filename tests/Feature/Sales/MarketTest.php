<?php

namespace Tests\Feature\Sales;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Market;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Services\Customers\CustomerFilters;
use App\Services\Reports\SalesReport;
use Tests\Support\StoreTestCase;

class MarketTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant->update(['currencies' => ['AED' => ['rate' => 3.67, 'round' => 1], 'GBP' => ['rate' => 0.8, 'round' => 0.01]]]);
        app()->instance('tenant', $this->tenant->fresh());
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 9, 'price' => 100, 'compare_at_price' => null]);
        ShippingMethod::query()->update(['cost' => 5]);
        TaxSetting::query()->delete();
    }

    private function fields(array $change = []): array
    {
        return $change + ['name' => 'Gulf', 'currency_code' => 'AED', 'countries' => ['AE', 'KW'], 'rows' => [['name' => 'Air', 'cost' => '20', 'estimated_days' => '4 days']]];
    }

    private function market(array $change = []): Market
    {
        return Market::create($change + ['name' => 'Gulf', 'currency_code' => 'AED', 'countries' => ['AE', 'KW'], 'delivery' => [['name' => 'Air', 'cost' => 20, 'estimated_days' => '4 days']]]);
    }

    private function place(string $country, int|string $method)
    {
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 2]);

        return $this->post($this->url('checkout/place'), ['email' => 'omar@shopper.test', 'name' => 'Omar', 'phone' => '1', 'address' => 'x', 'country_code' => $country, 'shipping_method_id' => $method]);
    }

    public function test_the_owner_makes_and_changes_a_market(): void
    {
        $url = $this->url('admin/settings/markets');
        $this->actingAs($this->makeStaff(), 'client')->post($url, $this->fields())->assertForbidden();
        $this->asOwner()->post($url, $this->fields(['currency_code' => 'EUR', 'countries' => [], 'rows' => []]))->assertSessionHasErrors(['currency_code', 'countries', 'rows']);
        $this->post($url, $this->fields(['countries' => ['XX']]))->assertSessionHasErrors('countries.0');
        $this->post($url, $this->fields())->assertSessionHasNoErrors();
        $this->post($url, $this->fields(['name' => 'Emirates', 'countries' => ['AE']]))->assertSessionHasErrors(['countries.0' => 'United Arab Emirates is in the market Gulf already.']);
        $market = Market::sole();
        $this->get($this->url('admin/settings/markets'))->assertOk()->assertSee('Kuwait')->assertSee('Air AED 20.00');
        $this->get("{$url}/{$market->id}/edit")->assertOk()->assertSee('value="Air"', false)->assertSee('value="KW" checked', false);
        $this->get("{$url}/create")->assertOk()->assertDontSee('value="KW"', false)->assertSee('they are in another market: United Arab Emirates, Kuwait');
        $this->put("{$url}/{$market->id}", $this->fields(['countries' => ['KW'], 'currency_code' => 'USD']))->assertSessionHasNoErrors();
        $this->assertSame([['KW'], 'USD'], [$market->fresh()->countries, $market->fresh()->currency_code]);
        $this->delete("{$url}/{$market->id}")->assertSessionHas('success');
        $this->assertSame(0, Market::count());
    }

    public function test_a_rate_that_a_market_needs_stays(): void
    {
        $this->market();
        $this->asOwner()->put($this->url('admin/settings/currencies'), ['currencies' => ['GBP' => ['on' => 1, 'rate' => 1]]])->assertSessionHasErrors('currencies');
        $this->put($this->url('admin/settings/currencies'), ['currencies' => ['AED' => ['on' => 1, 'rate' => 4]]])->assertSessionHasNoErrors();
        // Another currency for the store takes the rates away: the market waits for a new one.
        $this->put($this->url('admin/settings/currency'), ['currency_code' => 'EUR']);
        $this->get($this->url('admin/settings/markets'))->assertSee('AED has no rate');
        auth('client')->forgetUser();
        $this->place('AE', ShippingMethod::first()->id)->assertSessionHasNoErrors();
        $this->assertSame('EUR', Order::sole()->currency_code);
    }

    public function test_an_order_is_in_the_currency_of_the_country_it_goes_to(): void
    {
        $market = $this->market();
        $method = $market->methods()->keys()->first();
        $own = ShippingMethod::first()->id;
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 2]);
        $this->get($this->url('cart'))->assertSee('The currency you pay in depends');
        $this->get($this->url('checkout'))->assertOk()->assertSee('$205.00')->assertSee('AED 20.00')->assertSee('"KW":"' . $market->id . '"', false);
        $this->withHeader('CF-IPCountry', 'KW')->get($this->url('checkout'))->assertSee('AED 754.00')->assertSee('value="KW"', false);
        $this->withoutHeader('CF-IPCountry');

        $total = fn ($country, $method) => $this->getJson($this->url("checkout/total?country_code={$country}&shipping_method_id={$method}"));
        $total('ae', $method)->assertJsonPath('total', 'AED 754.00')->assertJsonPath('line-0', 'AED 734.00')->assertJsonPath('pay-note', 'You pay in AED. That is about $205.45.');
        $total('US', $own)->assertJsonPath('total', '$205.00')->assertJsonPath('pay-note', '');
        $total('AE', $own)->assertJsonValidationErrorFor('shipping_method_id');
        $total('US', $method)->assertJsonValidationErrorFor('shipping_method_id');

        $this->place('AE', $own)->assertSessionHasErrors(['shipping_method_id' => 'Choose how to deliver to this country.']);
        session()->forget('cart');
        $this->place('AE', $method)->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(['AED', 'USD', '3.670000', '754.00', '20.00', 'Air', '367.00'],
            [$order->currency_code, $order->base_currency, $order->exchange_rate, $order->total, $order->shipping_cost, $order->shipping_method, $order->items->first()->price]);
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertSee('AED 754.00');
        $this->asOwner()->get($this->url("admin/orders/{$order->id}"))->assertSee('AED 754.00')->assertSee('1 USD = 3.67 AED');
    }

    public function test_a_changed_delivery_option_has_to_be_chosen_again(): void
    {
        $market = $this->market();
        $old = $market->methods()->keys()->first();
        $market->update(['delivery' => [['name' => 'Air', 'cost' => 60, 'estimated_days' => '4 days']]]);
        $this->place('AE', $old)->assertSessionHasErrors('shipping_method_id');
    }

    public function test_coupons_are_converted_and_gift_cards_stay_with_the_stores_currency(): void
    {
        $method = $this->market()->methods()->keys()->first();
        Coupon::create(['code' => 'TEN', 'discount_type' => 'fixed', 'value' => 10, 'min_purchase_amount' => 150]);
        $card = GiftCard::create(['code' => 'CARD', 'currency_code' => 'USD', 'initial_balance' => 50, 'remaining_balance' => 50, 'is_active' => true]);
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 2]);
        $this->post($this->url('checkout/coupon'), ['coupon_code' => 'TEN'])->assertSessionHas('success');
        $this->withSession(['gift_card' => ['id' => $card->id, 'balance' => '50.00']]);
        $this->getJson($this->url("checkout/total?country_code=AE&shipping_method_id={$method}"))
            ->assertJsonPath('discount', 'AED 36.70')->assertJsonPath('due', 'AED 717.30')->assertJsonPath('card-note', "Your gift card is in USD, so it can't pay for an order in AED. It stays as it is.");
        $this->post($this->url('checkout/place'), ['email' => 'omar@shopper.test', 'name' => 'Omar', 'phone' => '1', 'address' => 'x', 'country_code' => 'AE', 'shipping_method_id' => $method])->assertSessionHasNoErrors();
        $this->assertSame(['717.30', '0.00', '50.00'], [Order::sole()->total, Order::sole()->gift_card_amount, $card->fresh()->remaining_balance]);
    }

    public function test_the_stores_figures_count_it_at_its_rate(): void
    {
        $method = $this->market()->methods()->keys()->first();
        $this->place('AE', $method);
        $this->place('US', ShippingMethod::first()->id);
        Order::query()->update(['payment_status' => 'paid']);
        app()->instance('tenant', $this->tenant->fresh());
        $report = SalesReport::fromInput(30, null, null);
        // 754 / 3.67 + 205
        $this->assertEqualsWithDelta(410.45, $report->totals()['revenue'], 0.01);
        $this->assertEqualsWithDelta(400, $report->topProducts()->first()->revenue, 0.01);
        $this->assertEqualsWithDelta(400, $report->topCategories()->first()->revenue, 0.01);
        $spent = fn ($min) => CustomerFilters::from(['min_spent' => $min])->customers()->count();
        $this->assertSame([1, 0], [$spent(410), $spent(411)]);
        $this->assertStringContainsString('410.45', $this->asOwner()->get($this->url('admin/customers/export'))->streamedContent());
    }
}
