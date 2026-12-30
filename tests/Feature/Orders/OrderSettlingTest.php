<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\ReorderReminder;
use App\Models\Coupon;
use App\Models\Location;
use App\Models\Market;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSubscription;
use App\Models\ShippingMethod;
use App\Models\StockLevel;
use App\Models\TaxSetting;
use App\Services\Orders\OrderStatus;
use App\Services\Orders\OrderWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

/** What hangs on an order when it is cancelled, and where orders can go. */
class OrderSettlingTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant->update(['timezone' => 'UTC']);
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 50, 'price' => 20, 'repeat_months' => 1]);
        $this->travelTo('2027-01-10 08:00:00');
        $this->tenant->subscriptions()->update(['ends_at' => '2030-01-01']);
    }

    private function buy(int $qty = 2, string $country = 'US', ?string $coupon = null)
    {
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => $qty]);
        if ($coupon) {
            $this->post($this->url('checkout/coupon'), ['coupon_code' => $coupon])->assertSessionHas('success');
        }

        return $this->post($this->url('checkout/place'), ['email' => 'omar@shopper.test', 'name' => 'Omar', 'phone' => '1', 'address' => 'x', 'country_code' => $country, 'shipping_method_id' => ShippingMethod::first()->id]);
    }

    public function test_a_subscription_goes_back_to_the_order_before_a_cancelled_one(): void
    {
        $this->buy(2);
        $this->travelTo('2027-02-05 08:00:00');
        $this->buy(5);
        [$first, $second] = Order::orderBy('id')->get()->all();
        $now = fn () => ProductSubscription::sole()->only('last_order_id', 'qty') + ['next_on' => ProductSubscription::sole()->next_on->toDateString(), 'active' => ProductSubscription::sole()->isActive()];
        $this->assertSame(['last_order_id' => $second->id, 'qty' => 5, 'next_on' => '2027-03-05', 'active' => true], $now());

        OrderStatus::change($first, 'completed');
        OrderStatus::change($second, 'cancelled');
        $this->assertSame(['last_order_id' => $first->id, 'qty' => 2, 'next_on' => '2027-02-10', 'active' => true], $now());
        $this->travelTo('2027-02-10 06:00:00');
        app()->forgetInstance('tenant');
        $this->artisan('reorders:remind')->assertSuccessful();
        app()->instance('tenant', $this->tenant);
        Mail::assertQueued(ReorderReminder::class, 1);

        OrderStatus::change($second, 'processing');
        $this->assertSame(['last_order_id' => $second->id, 'qty' => 5, 'next_on' => '2027-03-05', 'active' => true], $now());
        // Cancelling the older one changes nothing, and with both gone it waits.
        OrderStatus::change($first, 'cancelled');
        $this->assertSame($second->id, $now()['last_order_id']);
        OrderStatus::change($second, 'cancelled');
        $this->assertFalse($now()['active']);
    }

    public function test_a_cancelled_order_gives_its_coupon_back_once(): void
    {
        $coupon = Coupon::create(['code' => 'ONCE', 'discount_type' => 'percentage', 'value' => 10, 'usage_limit' => 1, 'starts_at' => today(), 'ends_at' => today()]);
        $this->buy(coupon: 'ONCE')->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame([1, $coupon->id], [$coupon->fresh()->used_count, $order->coupon_id]);
        OrderStatus::change($order, 'cancelled');
        $order->settleCoupon();
        $this->assertSame(0, $coupon->fresh()->used_count);
        OrderStatus::change($order, 'pending');
        OrderStatus::change($order, 'shipped');
        $this->assertSame(1, $coupon->fresh()->used_count);
        $coupon->delete();
        OrderStatus::change($order->fresh(), 'cancelled');
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_goods_go_back_to_the_location_they_came_from(): void
    {
        $main = Location::sole();
        $new = Location::create(['name' => 'Warehouse']);
        $stock = fn () => array_map(fn ($at) => (int) StockLevel::where(['location_id' => $at->id, 'product_id' => $this->product->id])->value('qty'), [$main, $new]);
        $this->buy(4);
        $order = Order::sole();
        $this->assertSame([$main->id, [46, 0]], [$order->location_id, $stock()]);
        $this->asOwner()->patch($this->url("admin/locations/{$new->id}/default"));
        OrderStatus::change($order, 'cancelled');
        $this->assertSame([50, 0], $stock());
        // Also when it is taken up again, though nothing is for sale now.
        OrderStatus::change($order, 'completed');
        $this->assertSame([46, 0], $stock());

        $return = app(\App\Services\Orders\Returns::class)->open($order, [$order->items()->sole()->id => 1], 'x', 'store');
        app(\App\Services\Orders\Returns::class)->answer($return, true, null);
        app(\App\Services\Orders\Returns::class)->refund($return->fresh(), 0, true);
        $this->assertSame([47, 0], $stock());
        $main->stockLevels()->update(['qty' => 0]);
        $main->delete();
        OrderStatus::change($order->fresh(), 'cancelled');
        $this->assertSame([0, 3], $stock());
    }

    public function test_stock_is_locked_in_one_order(): void
    {
        $other = Product::create(['name' => 'Other', 'slug' => 'other', 'price' => 1, 'stock_qty' => 5, 'sku' => 'O', 'category_id' => $this->product->category_id, 'status' => 'active']);
        $locked = function (array $products) {
            DB::enableQueryLog();
            OrderWriter::lockStock(array_map(fn ($p) => ['product_id' => $p->id, 'variant_id' => null, 'qty' => 1, 'name' => 'x'], $products));
            $log = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'for update'))->pluck('bindings')->all();
            DB::flushQueryLog();

            return array_values($log);
        };
        $this->assertCount(2, $locked([$this->product, $other]));
        $this->assertSame($locked([$this->product, $other]), $locked([$other, $this->product]));
    }

    public function test_shoppers_choose_a_country_the_store_sells_to(): void
    {
        $options = fn () => preg_match_all('/<option value="([A-Z]{2})"/', $this->get($this->url('checkout'))->assertOk()->getContent(), $m) ? $m[1] : [];
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 1]);
        // Nothing set yet: everywhere, but no country that isn't there.
        $this->assertCount(count(\App\Support\Countries::NAMES), $options());
        $this->buy(country: 'ZZ')->assertSessionHasErrors('country_code');
        $this->getJson($this->url('checkout/total?country_code=??&shipping_method_id=' . ShippingMethod::first()->id))->assertJsonValidationErrorFor('country_code');

        $this->asOwner()->put($this->url('admin/settings/tax'), ['rows' => [['country_code' => 'PK', 'rate_percentage' => 17]]])->assertSessionHasNoErrors();
        $this->assertSame(['PK', 'US'], $options());
        Market::create(['name' => 'Gulf', 'currency_code' => 'USD', 'countries' => ['AE'], 'delivery' => [['name' => 'Air', 'cost' => 20, 'estimated_days' => '4 days']]]);
        $this->assertSame(['PK', 'AE', 'US'], $options());
        $this->buy(country: 'FR')->assertSessionHasErrors(['country_code' => 'This store does not deliver to this country.']);
        $this->buy(country: 'PK')->assertSessionHasNoErrors();
        $this->assertSame('PK', Order::sole()->addressParts()['country_code']);
        $this->assertGreaterThan(0, Order::sole()->tax_cost);
        $this->assertSame(1, TaxSetting::count());
    }
}
