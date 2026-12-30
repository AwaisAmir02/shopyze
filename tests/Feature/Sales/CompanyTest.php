<?php

namespace Tests\Feature\Sales;

use App\Mail\Orders\OrderPlaced;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class CompanyTest extends StoreTestCase
{
    private Product $product;
    private Company $company;
    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 9, 'price' => 100, 'compare_at_price' => null, 'status' => 'active']);
        ShippingMethod::query()->update(['cost' => 0]);
        TaxSetting::query()->delete();
        $this->company = Company::create(['name' => 'Bilal Traders', 'payment_terms' => 30]);
        $this->company->prices()->create(['product_id' => $this->product->id, 'price' => 70]);
        $this->buyer = Customer::create(['name' => 'Bilal', 'email' => 'bilal@traders.test', 'password' => 'password1']);
        $this->buyer->forceFill(['company_id' => $this->company->id])->save();
    }

    private function add(int $qty = 2)
    {
        return $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => $qty]);
    }

    private function place(array $change = [])
    {
        return $this->post($this->url('checkout/place'), $change + ['email' => 'bilal@traders.test', 'name' => 'Bilal', 'phone' => '1', 'address' => 'x', 'country_code' => 'US', 'shipping_method_id' => ShippingMethod::first()->id]);
    }

    public function test_the_store_manages_a_company_its_customers_and_prices(): void
    {
        $url = $this->url('admin/companies');
        $this->asOwner()->post($url, ['name' => 'Zed', 'payment_terms' => 31])->assertSessionHasErrors('payment_terms');
        $this->post($url, ['name' => 'Zed', 'payment_terms' => 15])->assertSessionHasNoErrors();
        $zed = Company::where('name', 'Zed')->sole();
        $this->post("{$url}/{$zed->id}/customers", ['email' => 'BILAL@traders.test'])->assertSessionHasErrors('email');
        $this->post("{$url}/{$zed->id}/customers", ['email' => 'new@zed.test'])->assertSessionHasErrors('name');
        $this->post("{$url}/{$zed->id}/customers", ['email' => 'new@zed.test', 'name' => 'Noor'])->assertSessionHas('success');
        $noor = Customer::where('email', 'new@zed.test')->sole();
        $this->assertSame($zed->id, $noor->company_id);
        $this->post("{$url}/{$zed->id}/prices", ['product_id' => $this->product->id, 'price' => 80]);
        $this->post("{$url}/{$zed->id}/prices", ['product_id' => $this->product->id, 'price' => 75])->assertSessionHasNoErrors();
        $this->assertSame(['75.00'], $zed->prices()->pluck('price')->all());
        $this->get("{$url}/{$zed->id}")->assertOk()->assertSee('Noor')->assertSee('$75.00')->assertSee('your price $100.00');
        $this->get($this->url("admin/customers/{$noor->id}"))->assertSee('Zed');
        $this->get($url)->assertOk()->assertSee('Net 15');

        // Only what belongs to the company in the address.
        $this->delete("{$url}/{$zed->id}/prices/{$this->company->prices()->value('id')}")->assertNotFound();
        $this->delete("{$url}/{$zed->id}/customers/{$this->buyer->id}")->assertNotFound();
        $this->delete("{$url}/{$zed->id}/customers/{$noor->id}")->assertSessionHas('success');
        $this->delete("{$url}/{$this->company->id}")->assertSessionHas('success');
        $this->assertNull($this->buyer->fresh()->company_id);

        [$other] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $theirs = Company::create(['name' => 'Theirs']);
        app()->instance('tenant', $this->tenant);
        $this->get("{$url}/{$theirs->id}")->assertNotFound();
    }

    public function test_only_its_signed_in_customers_see_its_prices(): void
    {
        $page = "product/{$this->product->slug}";
        $this->get($this->url($page))->assertSee('final-price">100.00', false)->assertDontSee('70.00');
        $this->actingAs($this->buyer, 'customer');
        $this->get($this->url($page))->assertSee('final-price">70.00', false)->assertSee('basePrice = 70.00', false);
        $this->get($this->url('/?price_max=80&price_min=60'))->assertSee($link = 'href="' . $this->url($page) . '"', false);
        $this->get($this->url('/?price_max=120&price_min=90'))->assertDontSee($link, false);
        $this->get($this->url('account'))->assertSee('Bilal Traders')->assertSee('Net 30');
        // The admin in the same moment sees the store's own.
        $this->assertSame('100.00', $this->product->fresh()->price);
        $this->asOwner()->get($this->url('admin/products'))->assertSee('$100.00');
    }

    public function test_the_bag_follows_who_is_signed_in(): void
    {
        $price = fn () => array_values(session('cart'))[0]['price'];
        $this->add();
        $this->assertEquals(100, $price());
        $this->post($this->url('login'), ['email' => 'bilal@traders.test', 'password' => 'password1'])->assertSessionHasNoErrors();
        $this->get($this->url('cart'))->assertSee('$140.00');
        $this->assertEquals(70, $price());
        // Taken out of the company while there is a bag.
        $this->buyer->forceFill(['company_id' => null])->save();
        auth('customer')->forgetUser();
        $this->get($this->url('cart'))->assertSee('$200.00');
        $this->place();
        $this->assertSame(['200.00', null, null], [Order::sole()->total, Order::sole()->company_name, Order::sole()->due_on]);
    }

    public function test_its_order_is_paid_by_invoice(): void
    {
        $this->tenant->update(['timezone' => 'UTC']);
        $this->actingAs($this->buyer, 'customer');
        $this->add();
        $this->get($this->url('checkout'))->assertOk()->assertSee('Pay by invoice (Net 30)')->assertDontSee('Cash on Delivery');
        $this->place(['payment' => 'cash'])->assertSessionHasErrors('payment');
        $this->place()->assertSessionHasNoErrors();
        $order = Order::sole();
        $due = now()->addDays(30);
        $this->assertSame(['140.00', 'pending', 'terms', 'Bilal Traders', $due->toDateString()], [$order->total, $order->payment_status, $order->payment_method, $order->company_name, $order->due_on->toDateString()]);
        Mail::assertQueued(OrderPlaced::class, fn ($mail) => (bool) $mail->assertSeeInHtml($due->format('M j, Y'))->assertDontSeeInHtml('Cash on Delivery'));
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertSee('By invoice, due ' . $due->format('M j, Y'))->assertDontSee('Cash on Delivery');
        $this->get($this->url('account'))->assertSee("account/orders/{$order->id}/invoice");
        $this->get($this->url("account/orders/{$order->id}/invoice"))->assertOk()->assertSee($due->format('M j, Y'))->assertSee('Bilal Traders')->assertSee('$140.00')->assertDontSee('GetShopyze');
        $this->actingAs(Customer::create(['name' => 'Eve', 'email' => 'eve@shopper.test', 'password' => 'password1']), 'customer')
            ->get($this->url("account/orders/{$order->id}/invoice"))->assertNotFound();

        $this->asOwner()->get($this->url("admin/orders/{$order->id}"))->assertSee('By invoice, due')->assertDontSee('overdue')->assertDontSee('at the counter');
        $this->get($this->url("admin/orders/{$order->id}/invoice"))->assertOk();
        $this->get($this->url("admin/orders/{$order->id}/packing-slip"))->assertSee('nothing to collect');
        $this->get($this->url('admin/companies'))->assertSee('$140.00 to pay');
        $this->get($this->url('admin/orders?payment_status=overdue'))->assertDontSee($order->order_number);
        $order->update(['due_on' => now()->subDay()]);
        $this->get($this->url('admin/orders?payment_status=overdue'))->assertSee($order->order_number)->assertSee('Payment overdue');
        $this->patch($this->url("admin/orders/{$order->id}/paid"));
        $this->get($this->url('admin/orders?payment_status=overdue'))->assertDontSee($order->order_number);
    }

    public function test_a_company_without_terms_pays_like_everybody(): void
    {
        $this->company->update(['payment_terms' => 0]);
        $this->actingAs($this->buyer->fresh(), 'customer');
        $this->add();
        $this->get($this->url('checkout'))->assertSee('Cash on Delivery');
        $this->place();
        $this->assertSame(['140.00', null, null, 'Bilal Traders'], [Order::sole()->total, Order::sole()->payment_method, Order::sole()->due_on, Order::sole()->company_name]);
    }
}
