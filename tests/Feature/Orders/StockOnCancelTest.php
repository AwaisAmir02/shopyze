<?php

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\OrderWriter;
use Tests\Support\StoreTestCase;

/** Cancelled orders put their goods back, once. */
class StockOnCancelTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 10]);
    }

    private function order(int $qty, ?int $variant = null): Order
    {
        return OrderWriter::write(['currency_code' => 'USD', 'subtotal' => 100, 'shipping_cost' => 0, 'tax_cost' => 0, 'total' => 100, 'payment_status' => 'paid', 'shipping_address' => 'A'],
            [['product_id' => $this->product->id, 'variant_id' => $variant, 'qty' => $qty, 'price' => 50]]);
    }

    private function set(Order $order, string $status)
    {
        return $this->asOwner()->put($this->url("admin/orders/{$order->id}"), ['status' => $status, 'payment_status' => 'paid']);
    }

    private function stock(): int
    {
        return $this->product->fresh()->stock_qty;
    }

    public function test_cancelling_puts_goods_back_once_and_taking_up_again_takes_them_once(): void
    {
        $order = $this->order(4);
        $this->assertSame(6, $this->stock());
        $this->set($order, 'cancelled');
        $this->set($order, 'cancelled');
        $order->fresh()->settleStock();
        $this->assertSame(10, $this->stock());
        $this->set($order, 'processing');
        $this->set($order, 'shipped');
        $this->assertSame(6, $this->stock());
        $this->asOwner()->post($this->url('admin/orders/bulk'), ['ids' => [$order->id], 'status' => 'cancelled']);
        $this->assertSame(10, $this->stock());
    }

    public function test_an_order_stays_cancelled_when_the_goods_are_gone(): void
    {
        $order = $this->order(4);
        $this->set($order, 'cancelled');
        $this->product->update(['stock_qty' => 3]);
        $this->set($order, 'pending')->assertSessionHas('error');
        $this->asOwner()->post($this->url('admin/orders/bulk'), ['ids' => [$order->id], 'status' => 'pending'])->assertSessionHas('error');
        $this->assertSame(['cancelled', 3], [$order->fresh()->status, $this->stock()]);
    }

    public function test_what_was_returned_before_is_not_put_back_again(): void
    {
        $order = $this->order(4);
        $give = function (int $qty) use ($order) {
            $this->asOwner()->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$order->items()->first()->id => $qty], 'reason' => 'x'])->assertSessionHasNoErrors();
            $return = $order->returns()->first();
            $this->patch($this->url("admin/returns/{$return->id}/answer"), ['answer' => 'approve']);

            return $return;
        };
        $this->patch($this->url("admin/returns/{$give(1)->id}/refund"), ['refund_amount' => 0, 'restock' => 1]);
        $this->assertSame(7, $this->stock());
        $open = $give(1);
        $this->set($order, 'cancelled');
        $this->assertSame(10, $this->stock());
        // A return that ends after the order was cancelled adds nothing.
        $this->patch($this->url("admin/returns/{$open->id}/refund"), ['refund_amount' => 0, 'restock' => 1])->assertSessionHas('success');
        $this->assertSame(10, $this->stock());
    }

    public function test_orders_cancelled_before_this_existed_and_variants(): void
    {
        $old = $this->order(2);
        Order::whereKey($old->id)->update(['status' => 'cancelled']);
        $this->set($old, 'pending');
        $this->assertSame(8, $this->stock());

        $red = $this->product->variants()->create(['name' => 'Color', 'value' => 'Red', 'stock_qty' => 5]);
        $order = $this->order(2, $red->id);
        $this->set($order, 'cancelled');
        $this->assertSame([5, 8], [$red->fresh()->stock_qty, $this->stock()]);
    }
}
