<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\OrderPlaced;
use App\Models\Order;
use App\Models\Product;
use App\Models\TaxSetting;
use App\Services\Reports\SalesReport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Support\StoreTestCase;

class InPersonSaleTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 5, 'price' => 20]);
        TaxSetting::updateOrCreate(['country_code' => 'US'], ['rate_percentage' => 10, 'is_active' => true]);
    }

    private function sell(array $change = [])
    {
        return $this->asOwner()->post($this->url('admin/orders/in-person'), $change + [
            'key' => (string) Str::uuid(), 'payment_method' => 'cash', 'country_code' => 'ZZ', 'discount' => 4,
            'lines' => [['product_id' => $this->product->id, 'qty' => 2, 'price' => 20]],
        ]);
    }

    public function test_a_walk_in_sale_is_paid_and_out_of_stock_at_once(): void
    {
        $this->asOwner()->get($this->url('admin/orders/in-person'))->assertOk()->assertSee('US: 10%');
        $this->sell()->assertSessionHasNoErrors()->assertRedirect($this->url('admin/orders/in-person'));
        $order = Order::sole();
        $this->assertSame(['in_person', 'completed', 'paid', 'cash', '36.00', '0.00', null], [$order->source, $order->status, $order->payment_status, $order->payment_method, $order->total, $order->tax_cost, $order->customer_id]);
        $this->assertSame(3, $this->product->fresh()->stock_qty);
        $this->assertSame(36.0, (new SalesReport(now()->startOfDay(), now()))->totals()['revenue']);
        Mail::assertNotQueued(OrderPlaced::class);
        $this->get($this->url('admin/orders/in-person'))->assertSee('Sale recorded')->assertSee($order->order_number);
        $this->get($this->url('admin/orders'))->assertSee('In person')->assertSee('Walk-in customer');
        $this->get($this->url('admin/orders?source=in_person'))->assertSee($order->order_number);
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('In cash, at the counter')->assertDontSee('Packing slip')->assertDontSee('Shipping (');
    }

    public function test_a_known_customer_gets_a_receipt(): void
    {
        $this->sell(['name' => 'Nida', 'email' => 'nida@shopper.test', 'payment_method' => 'card', 'country_code' => 'US'])->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(['39.60', 'card', 'nida@shopper.test'], [$order->total, $order->payment_method, $order->customer->email]);
        Mail::assertQueued(OrderPlaced::class, function ($mail) {
            $mail->assertSeeInHtml('Receipt')->assertDontSeeInHtml('Delivering to')->assertDontSeeInHtml('Shipping')->assertDontSeeInHtml('Cash on Delivery');

            return str_starts_with($mail->envelope()->subject, 'Your receipt');
        });
    }

    public function test_the_same_form_sells_once_and_never_more_than_the_stock(): void
    {
        $key = (string) Str::uuid();
        $this->sell(['key' => $key, 'lines' => [['product_id' => $this->product->id, 'qty' => 6, 'price' => 20]]])->assertSessionHasErrors('lines');
        $this->sell(['key' => $key])->assertSessionHasNoErrors();
        $this->sell(['key' => $key])->assertSessionHas('error');
        $this->assertSame([1, 3], [Order::count(), $this->product->fresh()->stock_qty]);
        $this->sell(['payment_method' => 'crypto'])->assertSessionHasErrors('payment_method');
        $this->sell(['email' => 'x@shopper.test'])->assertSessionHasErrors('name');
    }

    public function test_the_form_keeps_what_was_typed(): void
    {
        $this->from($this->url('admin/orders/in-person'))->followingRedirects();
        $this->sell(['lines' => [['product_id' => $this->product->id, 'qty' => 6, 'price' => 12.5]]])->assertSee('&quot;price&quot;:12.5', false)->assertSee('&quot;qty&quot;:6', false);
        $this->followingRedirects()->sell(['lines' => 'nonsense'])->assertOk();
    }
}
