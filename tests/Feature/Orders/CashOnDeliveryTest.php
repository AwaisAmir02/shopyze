<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\OrderPlaced;
use App\Mail\Orders\OrderStatusChanged;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

/** Shoppers pay in cash on delivery; the store marks the order paid when it has the money. */
class CashOnDeliveryTest extends StoreTestCase
{
    private function order(array $attrs = []): Order
    {
        $customer = Customer::firstOrCreate(['email' => 'sana@shopper.test'], ['name' => 'Sana', 'password' => 'password']);

        return Order::create($attrs + [
            'customer_id' => $customer->id, 'order_number' => 'ORD-' . strtoupper(uniqid()), 'subtotal' => 40, 'coupon_discount' => 0, 'shipping_method' => 'Standard',
            'shipping_cost' => 5, 'tax_cost' => 0, 'total' => 45, 'currency_code' => 'USD', 'status' => 'pending', 'payment_status' => 'pending', 'shipping_address' => 'Sana, Lahore',
        ]);
    }

    /** The payment badge of the only order on a screen, not the filter's options. */
    private function assertBadge(string $label, string $path): void
    {
        $html = $this->asOwner()->get($this->url($path))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<span class="inline-block whitespace-nowrap[^>]*>' . $label . '</span>#', $html, $path);
    }

    public function test_an_order_is_placed_without_a_card_and_starts_unpaid(): void
    {
        $product = Product::doesntHave('variants')->firstOrFail();
        $product->update(['stock_qty' => 5]);
        $method = ShippingMethod::firstOrCreate(['name' => 'Standard'], ['cost' => 5, 'estimated_days' => '3 days']);
        $cart = ['a' => ['product_id' => $product->id, 'variant_id' => null, 'name' => $product->name, 'variant_name' => null, 'price' => 20, 'qty' => 2, 'image' => '/x.png']];

        $page = $this->withSession(['cart' => $cart])->get($this->url('checkout'))->assertOk()->assertSee('Cash on Delivery');
        foreach (['Simulat', 'Credit Card', 'CVC', 'Expiry', '4242'] as $gone) {
            $page->assertDontSee($gone, false);
        }

        $this->withSession(['cart' => $cart])->post($this->url('checkout/place'), [
            'email' => 'sana@shopper.test', 'name' => 'Sana', 'address' => 'Mall Road', 'country_code' => 'ZZ', 'shipping_method_id' => $method->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $order = Order::sole();
        $this->assertSame(['pending', 'pending'], [$order->status, $order->payment_status]);
        $this->assertSame(3, $product->fresh()->stock_qty);
        $total = $order->money($order->total);
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertOk()
            ->assertSee('To Pay on Delivery:')->assertSee($total)->assertDontSee('Amount Charged')->assertDontSee('Amount Paid:');
        Mail::assertQueued(OrderPlaced::class, fn ($mail) => str_contains($mail->render(), 'Cash on Delivery: please have <strong>' . e($total)));
    }

    public function test_the_store_marks_an_order_paid_and_nothing_else_changes(): void
    {
        $order = $this->order(['status' => 'shipped']);
        $show = "admin/orders/{$order->id}";
        foreach (['admin', 'admin/orders', $show] as $path) {
            $this->assertBadge('Payment pending', $path);
        }
        $this->get($this->url($show))->assertSee('Mark as Paid');
        $this->get($this->url('admin'))->assertSee('$45.00 still to collect');

        $this->patch($this->url("{$show}/paid"))->assertRedirect($this->url($show))->assertSessionHas('success');
        $this->assertSame(['shipped', 'paid'], [$order->fresh()->status, $order->fresh()->payment_status]);
        $this->assertDatabaseHas('activity_logs', ['tenant_id' => $this->tenant->id, 'action' => 'order.payment_changed', 'subject_id' => $order->id]);
        Mail::assertNotQueued(OrderStatusChanged::class);

        foreach (['admin', 'admin/orders', $show] as $path) {
            $this->assertBadge('Paid', $path);
        }
        $this->get($this->url($show))->assertDontSee('Mark as Paid');
        $this->get($this->url('admin'))->assertSee('$0.00 still to collect');
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertSee('Amount Paid:');
    }

    public function test_a_cancelled_order_has_nothing_to_collect(): void
    {
        $order = $this->order(['status' => 'cancelled']);
        $this->assertBadge('No payment due', 'admin/orders');
        $this->get($this->url("admin/orders/{$order->id}"))->assertDontSee('Mark as Paid');
        $this->get($this->url('admin'))->assertSee('$0.00 still to collect');
        $this->patch($this->url("admin/orders/{$order->id}/paid"))->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_only_the_orders_own_store_can_mark_it_paid(): void
    {
        $order = $this->order();
        $this->patch($this->url("admin/orders/{$order->id}/paid"))->assertRedirect($this->url('admin/login'));

        [$other, $owner] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $this->actingAs($owner, 'client')->patch($this->url("admin/orders/{$order->id}/paid", 'other'))->assertNotFound();
        $this->assertSame('pending', Order::withoutGlobalScopes()->find($order->id)->payment_status);
    }
}
