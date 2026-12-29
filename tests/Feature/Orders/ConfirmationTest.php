<?php

namespace Tests\Feature\Orders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use Tests\Support\StoreTestCase;

/** The confirmation page has the shopper's name, phone and address: not everyone with its link may open it. */
class ConfirmationTest extends StoreTestCase
{
    private function placeOrder(array $data = []): Order
    {
        $product = Product::doesntHave('variants')->firstOrFail();
        $product->update(['stock_qty' => 9]);
        $method = ShippingMethod::firstOrCreate(['name' => 'Standard'], ['cost' => 5]);
        $this->post($this->url('cart/add'), ['product_id' => $product->id, 'qty' => 1]);
        $this->post($this->url('checkout/place'), $data + [
            'email' => 'sana@shopper.test', 'name' => 'Sana', 'phone' => '0300 1234567', 'address' => 'Mall Road', 'country_code' => 'PK', 'shipping_method_id' => $method->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    /** Another browser: nothing in the session, nobody signed in. */
    private function anotherBrowser(): static
    {
        $this->flushSession();
        auth()->forgetGuards();

        return $this;
    }

    private function open(Order $order, string $store = 'acme')
    {
        return $this->get($this->url("checkout/confirmation/{$order->order_number}", $store));
    }

    public function test_the_shopper_sees_every_order_placed_in_their_browser(): void
    {
        $first = $this->placeOrder();
        $second = $this->placeOrder(['email' => 'other@shopper.test']);
        foreach ([$first, $second, $first] as $order) {
            $this->open($order)->assertOk()->assertSee('0300 1234567');
        }
    }

    public function test_a_shopper_who_creates_an_account_at_checkout_sees_it(): void
    {
        $order = $this->placeOrder(['password' => 'secret-pass', 'password_confirmation' => 'secret-pass']);
        $this->assertTrue(auth('customer')->check());
        $this->open($order)->assertOk();
    }

    public function test_the_link_alone_shows_nothing(): void
    {
        $order = $this->placeOrder();
        $hidden = $this->anotherBrowser()->open($order)->assertNotFound()->assertDontSee('0300 1234567')->assertDontSee('Mall Road');
        // Nor does it tell that there is such an order.
        $unknown = $this->get($this->url('checkout/confirmation/ORD-UNKNOWN1'))->assertNotFound();
        $this->assertSame($unknown->getContent(), $hidden->getContent());
    }

    public function test_only_the_customer_it_belongs_to_sees_it(): void
    {
        $order = $this->placeOrder();
        $this->anotherBrowser()->actingAs($order->customer, 'customer')->open($order)->assertOk()->assertSee('0300 1234567');

        $stranger = Customer::create(['email' => 'x@shopper.test', 'name' => 'X', 'password' => 'password']);
        $this->anotherBrowser()->actingAs($stranger, 'customer')->open($order)->assertNotFound();
    }

    public function test_the_stores_own_team_sees_it_and_another_stores_does_not(): void
    {
        $order = $this->placeOrder();
        $this->anotherBrowser()->asOwner()->open($order)->assertOk();
        $this->anotherBrowser()->actingAs($this->makeStaff(), 'client')->open($order)->assertOk();

        [, $otherOwner] = $this->makeStore('other');
        $this->anotherBrowser()->actingAs($otherOwner, 'client')->open($order, 'other')->assertNotFound();
    }
}
