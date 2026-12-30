<?php

namespace Tests\Feature\Orders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\OrderWriter;
use Tests\Support\StoreTestCase;

/** An order's status without an account. */
class OrderTrackingTest extends StoreTestCase
{
    private function order(): Order
    {
        $product = Product::firstOrFail();

        return OrderWriter::write(['customer_id' => OrderWriter::customer('omar@shopper.test', 'Omar')->id, 'currency_code' => 'USD', 'subtotal' => 100, 'shipping_cost' => 0, 'tax_cost' => 0, 'total' => 100, 'shipping_address' => "Omar\nSecret Street 5\nUS\nPhone: 0300555"],
            [['product_id' => $product->id, 'variant_id' => null, 'qty' => 2, 'price' => 50]]);
    }

    private function look(string $number, string $email)
    {
        return $this->from($this->url('track-order'))->post($this->url('track-order'), ['order_number' => $number, 'email' => $email]);
    }

    public function test_a_guest_sees_the_status_but_not_the_address(): void
    {
        $order = $this->order();
        $order->update(['status' => 'shipped', 'tracking_number' => 'TCS-778']);
        $this->shop('track-order')->assertOk()->assertSee('Show my order');
        $this->look(' #' . strtolower($order->order_number), 'OMAR@shopper.test')->assertOk()
            ->assertSee('On its way')->assertSee('TCS-778')->assertSee('× 2')->assertSee('$100.00')->assertSee('noindex', false)
            ->assertDontSee('Secret Street')->assertDontSee('0300555')->assertDontSee('omar@shopper.test');
        $order->update(['status' => 'cancelled']);
        $this->look($order->order_number, 'omar@shopper.test')->assertSee('This order was cancelled');
    }

    public function test_a_wrong_number_and_a_wrong_email_get_the_same_answer(): void
    {
        $order = $this->order();
        [$other] = $this->makeStore('other');
        $say = ['order_number' => 'We found no order with this number and email. Both are in the email you got when you ordered.'];
        $this->look($order->order_number, 'someone@else.test')->assertSessionHasErrors($say);
        $this->look('ORD-NOTHING1', 'omar@shopper.test')->assertSessionHasErrors($say);
        app()->instance('tenant', $other);
        $this->post($this->url('track-order', 'other'), ['order_number' => $order->order_number, 'email' => 'omar@shopper.test'])->assertSessionHasErrors($say);
        app()->instance('tenant', $this->tenant);
        for ($i = 0; $i < 13; $i++) {
            $this->look('ORD-GUESS' . $i, 'omar@shopper.test');
        }
        $this->look($order->order_number, 'omar@shopper.test')->assertStatus(429);
    }

    public function test_track_order_leads_guests_here_and_customers_to_their_account(): void
    {
        $order = $this->order();
        $this->assertSame(2, substr_count($this->shop('/')->getContent(), 'href="' . $this->url('track-order') . '"'));
        $this->actingAs(Customer::find($order->customer_id), 'customer')->get($this->url('/'))->assertDontSee('track-order');
    }
}
