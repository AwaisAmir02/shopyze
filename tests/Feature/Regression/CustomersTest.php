<?php

namespace Tests\Feature\Regression;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Wishlist;
use Tests\Support\StoreTestCase;

class CustomersTest extends StoreTestCase
{
    private function customer(string $name, array $attrs = []): Customer
    {
        return Customer::create($attrs + ['name' => $name, 'email' => strtolower($name) . '@shop.test', 'password' => 'password']);
    }

    private function order(Customer $customer, string $number, array $attrs = []): Order
    {
        return Order::create($attrs + ['customer_id' => $customer->id, 'order_number' => $number, 'status' => 'completed', 'subtotal' => 100, 'total' => 100, 'payment_status' => 'paid', 'shipping_address' => 'x', 'currency_code' => 'PKR']);
    }

    public function test_the_list_searches_counts_orders_and_sorts(): void
    {
        $ayesha = $this->customer('Ayesha', ['phone' => '0300-1234567']);
        $bilal = $this->customer('Bilal');
        $this->order($bilal, 'B1');
        $this->order($bilal, 'B2');
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $foreign = Customer::create(['tenant_id' => $other->id, 'name' => 'Foreign', 'email' => 'f@x.test', 'password' => 'password']);

        $list = fn (string $query) => $this->asOwner()->get($this->url("admin/customers?{$query}"))->assertOk();
        $list('')->assertSee('Ayesha')->assertSee('Bilal')->assertDontSee('Foreign');
        $list('sort=-orders')->assertSeeInOrder(['Bilal', 'Ayesha']);
        $list('sort=orders')->assertSeeInOrder(['Ayesha', 'Bilal']);
        $list('search=1234')->assertSee('Ayesha')->assertDontSee('Bilal');
        $list('search=bilal@shop')->assertSee('Bilal')->assertDontSee('Ayesha');
        $this->get($this->url("admin/customers/{$foreign->id}"))->assertNotFound();
        $this->put($this->url("admin/customers/{$foreign->id}"), ['note' => 'x'])->assertNotFound();
    }

    public function test_the_profile_shows_orders_wishlist_and_a_private_note(): void
    {
        $customer = $this->customer('Ayesha');
        $this->order($customer, 'A1');
        $this->order($customer, 'A2', ['total' => 50]);
        $this->order($customer, 'A3', ['payment_status' => 'pending', 'status' => 'pending']);
        $this->order($customer, 'A4', ['status' => 'cancelled']);
        $product = Product::first();
        Wishlist::create(['customer_id' => $customer->id, 'product_id' => $product->id]);

        $this->actingAs($this->makeStaff(), 'client')->put($this->url("admin/customers/{$customer->id}"), ['note' => 'Calls <b>first</b>', 'email' => 'new@x.test'])->assertRedirect();
        $this->assertSame('ayesha@shop.test', $customer->fresh()->email);
        $this->get($this->url("admin/customers/{$customer->id}"))->assertOk()
            ->assertSee('#A1')->assertSee('#A4')->assertSee($product->name)->assertSee('Calls &lt;b&gt;first', false)->assertSee('150.00');
        $this->assertArrayNotHasKey('note', $customer->fresh()->toArray());

        $this->flushSession();
        auth('client')->forgetUser();
        $this->actingAs($customer, 'customer')->get($this->url('account'))->assertOk()->assertDontSee('Calls');
        $this->get($this->url('admin/customers'))->assertRedirect();
    }
}
