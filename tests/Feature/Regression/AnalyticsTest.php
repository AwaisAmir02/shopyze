<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\Reports\SalesReport;
use Tests\Support\StoreTestCase;

class AnalyticsTest extends StoreTestCase
{
    private Product $shoe;
    private Product $loose;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-20 15:00');
        $shoes = Category::create(['name' => 'Shoes']);
        $this->shoe = Product::create(['name' => 'Boot', 'slug' => 'boot', 'sku' => 'B', 'price' => 50, 'stock_qty' => 9, 'status' => 'active', 'category_id' => $shoes->id]);
        $this->loose = Product::create(['name' => 'Loose', 'slug' => 'loose', 'sku' => 'L', 'price' => 10, 'stock_qty' => 9, 'status' => 'active']);
    }

    private function order(?Customer $customer, string $day, Product $product, int $qty, array $attrs = []): Order
    {
        $total = $product->price * $qty;
        $order = Order::create($attrs + ['customer_id' => $customer?->id, 'order_number' => uniqid('O'), 'status' => 'completed', 'payment_status' => 'paid', 'subtotal' => $total, 'total' => $total, 'currency_code' => 'USD', 'shipping_address' => 'x']);
        $order->forceFill(['created_at' => $day])->saveQuietly();
        $order->items()->create(['product_id' => $product->id, 'qty' => $qty, 'price' => $product->price]);

        return $order;
    }

    private function customer(string $name): Customer
    {
        return Customer::create(['name' => $name, 'email' => "{$name}@x.test", 'password' => 'password']);
    }

    public function test_categories_customers_and_statuses_of_the_period(): void
    {
        [$new, $old, $back] = [$this->customer('new'), $this->customer('old'), $this->customer('back')];
        $this->order($old, '2026-01-01', $this->shoe, 1);
        $this->order($back, '2026-01-01', $this->shoe, 1, ['status' => 'cancelled']); // never really bought
        $this->order($new, '2026-06-15', $this->shoe, 1);
        $this->order($new, '2026-06-16', $this->loose, 8, ['payment_status' => 'pending', 'status' => 'pending']);
        $this->order($old, '2026-06-17', $this->loose, 2);
        $this->order($back, '2026-06-18', $this->loose, 1, ['status' => 'cancelled']);
        $this->order($old, '2026-06-18', $this->shoe, 1, ['currency_code' => 'PKR']);
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->order($new, '2026-06-18', $this->shoe, 7)->forceFill(['tenant_id' => $other->id])->saveQuietly();

        $week = SalesReport::fromInput('7', null, null);
        $this->assertSame([[null, 10, 100.0], ['Shoes', 1, 50.0]], $week->topCategories()->map(fn ($c) => [$c->name, (int) $c->qty, (float) $c->revenue])->all());
        $this->assertSame(['new' => ['customers' => 1, 'orders' => 2, 'revenue' => 50.0], 'returning' => ['customers' => 1, 'orders' => 2, 'revenue' => 20.0]], $week->customerSplit());
        $this->assertEquals(['pending' => 1, 'processing' => 0, 'shipped' => 0, 'completed' => 3, 'cancelled' => 1], $week->statuses());

        $this->asOwner()->get($this->url('admin/analytics?range=7'))->assertOk()
            ->assertSeeInOrder(['Revenue', 'Top Products', 'Loose', '10 sold', 'Top Categories', 'No category', '$100.00', 'New and Returning', '1 (50%)', 'Orders by Status', 'Pending', '20%', 'Completed', '60%', 'Cancelled', '20%']);
    }

    public function test_an_empty_period_says_so(): void
    {
        $this->asOwner()->get($this->url('admin/analytics?from=2026-01-01&to=2026-01-02'))->assertOk()
            ->assertSee('Nothing sold in these days.')->assertSee('Nobody ordered in these days.')->assertSee('No orders in these days.');
        $this->get($this->url('admin'))->assertSee('More in Analytics')->assertSee('href="' . $this->url('admin/analytics') . '"', false);
    }
}
