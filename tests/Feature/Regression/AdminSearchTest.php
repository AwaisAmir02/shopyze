<?php

namespace Tests\Feature\Regression;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Tests\Support\StoreTestCase;

class AdminSearchTest extends StoreTestCase
{
    private Customer $sara;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sara = Customer::create(['name' => 'Sara Khan', 'email' => 'sara@x.test', 'password' => 'password']);
        $this->order = Order::create(['customer_id' => $this->sara->id, 'order_number' => 'ORD-FIND1', 'status' => 'pending', 'payment_status' => 'pending', 'subtotal' => 10, 'total' => 10,
            'currency_code' => 'USD', 'shipping_address' => "Sara Khan\n12 Road\nPhone: +92 300-1234567"]);
        Product::first()->update(['name' => 'Blue Kettle', 'sku' => 'KET-9']);
    }

    private function find(string $text, bool $list = true)
    {
        return $this->asOwner()->get($this->url('admin/search?' . http_build_query(['q' => $text] + ($list ? ['list' => 1] : []))))->assertOk();
    }

    public function test_it_finds_products_orders_and_customers(): void
    {
        $this->find('kettle')->assertSee('Blue Kettle')->assertDontSee('ORD-FIND1')->assertDontSee('<html', false);
        $this->find('ket-9')->assertSee('Blue Kettle');
        $this->find('FIND1')->assertSee($this->url("admin/orders/{$this->order->id}"), false);
        $this->find('sara')->assertSeeInOrder(['Orders', 'ORD-FIND1', 'Customers', 'sara@x.test']);
        foreach (['0300 1234567', '03001234567', '+923001234567', '300-123'] as $phone) {
            $this->find($phone)->assertSee('ORD-FIND1')->assertSee('sara@x.test');
        }
        foreach (['%%', '__', 'zzz', '99999999'] as $nothing) {
            $this->find($nothing)->assertSee('Nothing found');
        }
        $this->find('k')->assertSee('at least 2');
        $this->find('sara', false)->assertSee('<html', false)->assertSee('ORD-FIND1')->assertSee('role="search"', false);
        $this->asOwner()->get($this->url('admin/search?q[]=a'))->assertOk();
    }

    public function test_many_matches_lead_to_the_list_and_other_stores_stay_out(): void
    {
        foreach (range(1, 6) as $i) {
            Product::create(['name' => "Kettle {$i}", 'slug' => "k-{$i}", 'sku' => "K{$i}", 'price' => 1, 'status' => 'inactive']);
        }
        $this->find('kettle')->assertSee('All matching products')->assertSee('admin/products?search=kettle', false)->assertSee('Inactive');

        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        \DB::table('customers')->insert(['tenant_id' => $other->id, 'name' => 'Sara Elsewhere', 'email' => 'e@e.test', 'password' => 'x']);
        $this->find('sara')->assertDontSee('Elsewhere');
        $this->actingAs($this->makeStaff(), 'client')->get($this->url('admin/search?q=sara'))->assertOk()->assertSee('ORD-FIND1');
        auth('client')->logout();
        $this->get($this->url('admin/search?q=sara'))->assertRedirect();
    }
}
