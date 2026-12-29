<?php

namespace Tests\Feature\Regression;

use App\Models\Order;
use App\Models\Product;
use App\Services\Reports\SalesReport;
use Tests\Support\StoreTestCase;

class DashboardTest extends StoreTestCase
{
    private function order(string $day, float $total, array $attrs = [], int $qty = 1): Order
    {
        $order = Order::create($attrs + ['order_number' => uniqid('O'), 'status' => 'completed', 'payment_status' => 'paid', 'subtotal' => $total, 'total' => $total, 'currency_code' => 'USD', 'shipping_address' => 'x']);
        $order->forceFill(['created_at' => $day])->saveQuietly();
        $order->items()->create(['product_id' => ($attrs['product'] ?? Product::first())->id, 'qty' => $qty, 'price' => $total / $qty]);

        return $order;
    }

    public function test_the_figures_of_a_period_and_the_one_before(): void
    {
        $this->travelTo('2026-06-20 15:00');
        $this->order('2026-06-20 14:00', 100);
        $this->order('2026-06-14 00:00', 50);
        $this->order('2026-06-13 23:59', 60);
        $this->order('2026-06-07 00:00', 40);
        $this->order('2026-06-06 23:59', 999);
        $this->order('2026-06-18 10:00', 70, ['payment_status' => 'pending', 'status' => 'pending']);
        $this->order('2026-06-18 10:00', 5000, ['currency_code' => 'PKR']);
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->order('2026-06-18 10:00', 777)->forceFill(['tenant_id' => $other->id])->saveQuietly();

        $week = SalesReport::fromInput('7', null, null);
        $this->assertSame(['orders' => 4, 'paid' => 2, 'revenue' => 150.0, 'average' => 75.0], $week->totals());
        $this->assertSame(['orders' => 2, 'paid' => 2, 'revenue' => 100.0, 'average' => 50.0], $week->totals(true));
        $this->assertSame([50, 100], [$week->change('revenue'), $week->change('orders')]);
        $this->assertSame([7, 50.0, 60.0, 'Jun 14', 'Jun 7'], [count($points = $week->series('revenue')), $points[0]['value'], $points[6]['before'], $points[0]['label'], $points[0]['before_label']]);
        $this->assertNull(SalesReport::fromInput(null, '2026-06-01', '2026-06-06')->change('revenue'));

        $this->asOwner()->get($this->url('admin?range=7'))->assertOk()->assertSee('$150.00')->assertSee('50%')->assertSee('data-line-chart', false)
            ->assertSee('$70.00 still to collect');
        $this->get($this->url('admin?from=2026-06-20&to=2026-06-20'))->assertOk()->assertSee('$100.00')->assertSee('Nothing in the days before');
        $this->get($this->url('admin?range[]=1&from=x&to[]=2'))->assertOk()->assertSee('Last 30 days');
        $this->get($this->url('admin?range=365'))->assertOk()->assertSee('per week');
    }

    public function test_odd_periods(): void
    {
        $this->travelTo('2026-06-20 15:00');
        $this->assertSame(30, SalesReport::fromInput('5', null, null)->days);
        $this->assertSame(30, SalesReport::fromInput(null, '2026-06-20', '2026-06-01')->days);
        $this->assertSame(731, SalesReport::fromInput(null, '1990-01-01', '2026-06-01')->days);
        $year = SalesReport::fromInput('365', null, null);
        $this->assertCount(53, $year->series('orders'));
        $this->assertSame([365, null], [$year->range(), SalesReport::fromInput(null, '2026-06-01', '2026-06-05')->range()]);
    }

    public function test_top_products_leave_out_cancelled_orders_and_other_days(): void
    {
        $this->travelTo('2026-06-20 15:00');
        $a = Product::first();
        $b = $a->replicate()->fill(['name' => 'Second', 'slug' => 'second', 'sku' => 'SEC-2']);
        $b->save();
        $this->order('2026-06-19', 30, ['product' => $a], 3);
        $this->order('2026-06-19', 100, ['product' => $b], 1);
        $this->order('2026-06-19', 90, ['product' => $b, 'status' => 'cancelled'], 9);
        $this->order('2026-01-19', 90, ['product' => $b], 9);
        $top = SalesReport::fromInput('7', null, null)->topProducts();
        $this->assertSame([[$a->id, 3, 30.0], [$b->id, 1, 100.0]], $top->map(fn ($t) => [$t->product_id, (int) $t->qty, (float) $t->revenue])->all());
        $this->asOwner()->get($this->url('admin?range=7'))->assertSeeInOrder(['Top Products', $a->name, '3 sold', $b->name, '1 sold']);
    }
}
