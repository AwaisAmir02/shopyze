<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use Tests\Support\StoreTestCase;

/** The kinds of coupons, what they are for, and that the order gets what checkout showed. */
class CouponTest extends StoreTestCase
{
    private ShippingMethod $method;
    private Product $shirt;
    private Product $sock;

    protected function setUp(): void
    {
        parent::setUp();
        TaxSetting::query()->delete();
        TaxSetting::create(['name' => 'Tax', 'country_code' => 'US', 'rate_percentage' => 10, 'is_active' => true]);
        ShippingMethod::query()->delete();
        $this->method = ShippingMethod::create(['name' => 'Standard', 'cost' => 5, 'estimated_days' => '3 days']);

        $clothes = Category::create(['name' => 'Clothes']);
        $shirts = Category::create(['name' => 'Shirts', 'parent_id' => $clothes->id]);
        $socks = Category::create(['name' => 'Socks']);
        $this->shirt = $this->product('Shirt', 20, $shirts);
        $this->sock = $this->product('Sock', 4, $socks);
    }

    private function product(string $name, float $price, Category $category): Product
    {
        return Product::create(['name' => $name, 'slug' => strtolower($name), 'price' => $price, 'stock_qty' => 100, 'status' => 'active', 'category_id' => $category->id, 'sku' => $name]);
    }

    private function coupon(array $attrs): Coupon
    {
        return Coupon::create($attrs + ['code' => 'C' . strtoupper(uniqid()), 'discount_type' => 'percentage', 'value' => 10, 'starts_at' => today(), 'ends_at' => today()]);
    }

    /** @param array<int, array{0: Product, 1: int}> $lines */
    private function bag(array $lines): array
    {
        return array_map(fn ($line) => ['product_id' => $line[0]->id, 'variant_id' => null, 'name' => $line[0]->name, 'variant_name' => null, 'price' => $line[0]->price, 'qty' => $line[1], 'image' => '/x.png'], $lines);
    }

    private function place(array $session)
    {
        return $this->withSession($session)->post($this->url('checkout/place'), [
            'email' => 'sana@shopper.test', 'name' => 'Sana', 'phone' => '0300', 'address' => 'Mall Road', 'country_code' => 'US', 'shipping_method_id' => $this->method->id,
        ]);
    }

    /** Applies the coupon through the form, checks the shown total and orders. */
    private function order(Coupon $coupon, array $lines): Order
    {
        $this->flushSession();
        $this->withSession(['cart' => $this->bag($lines)])->post($this->url('checkout/coupon'), ['coupon_code' => strtolower($coupon->code)])->assertSessionHas('success');
        $session = ['cart' => $this->bag($lines), 'coupon' => session('coupon')];
        $shown = $this->withSession($session)->getJson($this->url("checkout/total?country_code=US&shipping_method_id={$this->method->id}"))->json('total');
        $this->withSession($session)->get($this->url('checkout'))->assertSee($coupon->summary())->assertSee($shown);
        $this->place($session)->assertSessionHasNoErrors()->assertSessionHas('success');

        $order = Order::latest('id')->first();
        $this->assertSame($shown, $order->money($order->total));
        $this->assertSame($coupon->code, $order->coupon_code);
        $this->assertSame(1, $coupon->fresh()->used_count);

        return $order;
    }

    public function test_free_shipping_takes_the_delivery_cost_off(): void
    {
        $order = $this->order($this->coupon(['discount_type' => 'free_shipping', 'value' => 0]), [[$this->shirt, 1]]);
        $this->assertEquals([0, 0, 2, 22], [$order->coupon_discount, $order->shipping_cost, $order->tax_cost, $order->total]);
        $this->asOwner()->get($this->url("admin/orders/{$order->id}"))->assertSee("Coupon Discount ({$order->coupon_code})");
    }

    public function test_buy_x_get_y_discounts_the_cheapest(): void
    {
        $coupon = ['discount_type' => 'buy_x_get_y', 'buy_qty' => 2, 'get_qty' => 1, 'value' => 100];
        // 3 of 5 make one group: one sock free. 6 make two: both socks.
        $this->assertEquals(4, $this->order($this->coupon($coupon), [[$this->shirt, 3], [$this->sock, 2]])->coupon_discount);
        $this->assertEquals(8, $this->order($this->coupon($coupon), [[$this->shirt, 4], [$this->sock, 2]])->coupon_discount);
        $this->assertEquals(12, $this->order($this->coupon(['value' => 50] + $coupon), [[$this->shirt, 5], [$this->sock, 1]])->coupon_discount);
        // Only shirts count when it is for shirts.
        $this->assertEquals(20, $this->order($this->coupon($coupon + ['product_ids' => [$this->shirt->id]]), [[$this->shirt, 3], [$this->sock, 2]])->coupon_discount);
    }

    public function test_a_coupon_for_some_products_or_categories_takes_off_only_there(): void
    {
        $bag = [[$this->shirt, 1], [$this->sock, 5]];
        $this->assertEquals(2, $this->order($this->coupon(['product_ids' => [$this->sock->id]]), $bag)->coupon_discount);
        // A category includes the ones under it, and a fixed amount stops at what they cost.
        $clothes = Category::where('name', 'Clothes')->sole();
        $this->assertEquals(20, $this->order($this->coupon(['discount_type' => 'fixed', 'value' => 50, 'category_ids' => [$clothes->id]]), $bag)->coupon_discount);
    }

    public function test_a_coupon_that_the_bag_cant_have_is_refused_with_the_reason(): void
    {
        $refused = [
            'needs a bag of $50.00 or more' => ['min_purchase_amount' => 50],
            'is not for the products in your bag' => ['product_ids' => [$this->sock->id]],
            'needs 3 products in your bag; you have 2' => ['discount_type' => 'buy_x_get_y', 'buy_qty' => 2, 'get_qty' => 1, 'value' => 100],
            'reached its usage limit' => ['usage_limit' => 1, 'used_count' => 1],
            'Invalid or expired' => ['ends_at' => today()->subDay(), 'starts_at' => today()->subDays(5)],
            'Invalid or expired coupon' => ['starts_at' => today()->addDay(), 'ends_at' => today()->addDays(5)],
        ];
        foreach ($refused as $reason => $attrs) {
            $coupon = $this->coupon($attrs);
            $session = ['cart' => $this->bag([[$this->shirt, 2]])];
            $this->flushSession();
            $this->withSession($session)->post($this->url('checkout/coupon'), ['coupon_code' => $coupon->code])->assertSessionMissing('coupon');
            $this->assertStringContainsString($reason, session('error'));

            // One that stopped being right while it was applied never lowers the order unseen.
            $applied = $session + ['coupon' => ['coupon_id' => $coupon->id, 'code' => $coupon->code]];
            $this->withSession($applied)->get($this->url('checkout'))->assertSee($reason)->assertSee('It was removed')->assertSessionMissing('coupon');
            $this->place($applied)->assertRedirect($this->url('checkout'))->assertSessionMissing('coupon')->assertSessionHas('cart');
            $this->assertStringContainsString($reason, session('error'));
        }
        $this->assertSame(0, Order::count());
    }

    public function test_the_minimum_is_met_by_exactly_that_amount(): void
    {
        $this->assertEquals(4, $this->order($this->coupon(['min_purchase_amount' => 40]), [[$this->shirt, 2]])->coupon_discount);
    }

    public function test_the_owner_makes_and_changes_every_kind(): void
    {
        $dates = ['starts_at' => '2026-01-01', 'ends_at' => '2099-01-01'];
        $save = fn (array $data) => $this->asOwner()->post($this->url('admin/coupons'), $data + $dates);

        $save(['code' => 'ship', 'discount_type' => 'free_shipping', 'min_purchase_amount' => '30', 'usage_limit' => '5'])->assertSessionHasNoErrors();
        $save(['code' => 'three', 'discount_type' => 'buy_x_get_y', 'buy_qty' => 2, 'get_qty' => 1, 'value' => 100, 'applies_to' => 'products', 'product_ids' => [$this->sock->id]])->assertSessionHasNoErrors();
        $this->get($this->url('admin/coupons'))->assertSee('Free shipping')->assertSee('From $30.00')->assertSee('Buy 2, get 1 free')->assertSee('1 product only')->assertSee('0 / 5');

        $three = Coupon::where('code', 'THREE')->sole();
        $this->assertSame([$this->sock->id], $three->product_ids);
        $form = $this->get($this->url("admin/coupons/{$three->id}/edit"))->assertOk()->getContent();
        preg_match_all('/name="product_ids\[\]" value="(\d+)"\s+checked/', $form, $ticked);
        $this->assertSame([(string) $this->sock->id], $ticked[1]);

        // Another type or scope leaves nothing behind from the old one.
        $this->put($this->url("admin/coupons/{$three->id}"), ['code' => 'THREE', 'discount_type' => 'fixed', 'value' => 3, 'buy_qty' => 2, 'applies_to' => 'all', 'product_ids' => [$this->sock->id]] + $dates)->assertSessionHasNoErrors();
        $this->assertSame([null, null, null], [$three->fresh()->buy_qty, $three->fresh()->product_ids, $three->fresh()->category_ids]);
    }

    public function test_the_form_refuses_what_makes_no_sense(): void
    {
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $theirs = Product::firstOrFail();
        app()->instance('tenant', $this->tenant);
        $base = ['code' => 'X', 'discount_type' => 'percentage', 'value' => 10, 'starts_at' => '2026-01-01', 'ends_at' => '2099-01-01'];
        foreach ([
            'value' => ['value' => 101],
            'discount_type' => ['discount_type' => 'magic'],
            'get_qty' => ['discount_type' => 'buy_x_get_y', 'buy_qty' => 1],
            'category_ids' => ['applies_to' => 'categories'],
            'product_ids.0' => ['applies_to' => 'products', 'product_ids' => [$theirs->id]],
            'min_purchase_amount' => ['min_purchase_amount' => -1],
        ] as $field => $change) {
            $this->asOwner()->post($this->url('admin/coupons'), $change + $base)->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Coupon::count());
    }
}
