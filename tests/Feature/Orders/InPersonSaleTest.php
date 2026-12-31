<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\NewOrder;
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
        Mail::assertQueued(NewOrder::class, fn ($mail) => (bool) $mail->assertSeeInHtml('Walk-in customer')->assertSeeInHtml('36.00'));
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
        Mail::assertQueued(NewOrder::class, 1);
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

    public function test_a_sale_made_without_a_connection_is_sent_later(): void
    {
        $key = (string) Str::uuid();
        $send = fn (array $change = []) => $this->asOwner()->withHeader('Accept', 'application/json')->post($this->url('admin/orders/in-person'), $change + [
            'key' => $key, 'payment_method' => 'cash', 'country_code' => 'ZZ', 'lines' => [['product_id' => $this->product->id, 'qty' => 1, 'price' => 20]], 'sold_at' => now()->subDays(2)->toIso8601String(),
        ]);
        $send(['lines' => [['product_id' => $this->product->id, 'qty' => 9, 'price' => 20]]])->assertStatus(422)->assertJsonValidationErrorFor('lines');
        $number = $send()->assertOk()->json('number');
        $order = Order::sole();
        $this->assertSame([$number, now()->subDays(2)->toDateString()], [$order->order_number, $order->created_at->toDateString()]);
        // The answer got lost, and the last ones were sold since.
        $this->product->update(['stock_qty' => 0]);
        $send()->assertOk()->assertJsonPath('number', $number);
        $this->assertSame(1, Order::count());

        // The clock of the browser is wrong.
        $this->product->update(['stock_qty' => 5]);
        foreach (['2001-01-01T00:00:00Z', '2099-01-01T00:00:00Z', 'yesterday-ish'] as $time) {
            $send(['key' => (string) Str::uuid(), 'sold_at' => $time])->assertOk();
            $this->assertTrue(Order::latest('id')->first()->created_at->isToday());
        }
    }

    public function test_the_page_gets_all_products_to_sell_offline(): void
    {
        $this->product->update(['sku' => 'BC-1']);
        $data = $this->asOwner()->getJson($this->url('admin/orders/in-person/data'))->assertOk();
        $this->assertNotEmpty($data->json('token'));
        $this->assertSame(['', 'BC-1'], collect($data->json('products'))->firstWhere('product_id', $this->product->id)['skus']);
    }

    public function test_a_scanned_number_finds_the_product_or_the_variant(): void
    {
        $shirt = Product::create(['category_id' => $this->product->category_id, 'name' => 'Shirt', 'slug' => 'shirt-x', 'sku' => 'SHIRT', 'price' => 30, 'status' => 'active', 'stock_qty' => 0]);
        $small = $shirt->variants()->create(['name' => 'Size', 'value' => 'S', 'sku' => '8901', 'price_adjustment' => 0, 'stock_qty' => 2]);
        $shirt->variants()->create(['name' => 'Size', 'value' => 'L', 'price_adjustment' => 5, 'stock_qty' => 2]);
        $scan = fn (string $sku) => collect($this->asOwner()->getJson($this->url("admin/orders/products?sku={$sku}"))->json());
        $this->assertSame($small->id, $scan('8901')->first(fn ($offer) => $offer['skus'][0] === '8901')['variant_id']);
        $this->assertCount(2, $scan('shirt'));
        $this->assertCount(0, $scan('SHIR'));
    }

    public function test_a_variant_has_a_sku_of_its_own(): void
    {
        $save = fn (array $skus) => $this->asOwner()->put($this->url("admin/products/{$this->product->id}"), ['product_type' => $this->product->product_type, 'name' => 'Shirt', 'sku' => 'SH', 'price' => 5, 'stock_qty' => 1,
            'category_id' => $this->product->category_id, 'status' => 'active', 'variant_ids' => ['', ''], 'variant_names' => ['Size', 'Size'], 'variant_values' => ['S', 'L'], 'variant_prices' => [0, 0], 'variant_stocks' => [1, 1], 'variant_skus' => $skus]);
        $save(['A1', 'a1'])->assertSessionHasErrors('variant_skus.0');
        $this->product->replicate()->fill(['slug' => 'other', 'sku' => 'TAKEN'])->save();
        $save(['TAKEN', ''])->assertSessionHasErrors('variant_skus.0');
        $save(['A1', ''])->assertSessionHasNoErrors();
        $this->assertSame(['A1', null], $this->product->variants()->orderBy('id')->pluck('sku')->all());
        $this->get($this->url("admin/products/{$this->product->id}/edit"))->assertOk()->assertSee('value="A1"', false);
        $this->post($this->url("admin/products/{$this->product->id}/duplicate"))->assertSessionHasNoErrors();
        $this->assertSame(1, \App\Models\ProductVariant::where('sku', 'A1')->count());
    }

    public function test_the_receipt_fits_the_paper_of_a_receipt_printer(): void
    {
        $this->tenant->update(['timezone' => 'Asia/Karachi']);
        $this->sell(['name' => 'Nida', 'email' => 'nida@shopper.test', 'country_code' => 'US']);
        $order = Order::sole();
        $this->get($this->url('admin/orders/in-person'))->assertSee("orders/{$order->id}/receipt?print=1", false);
        $this->get($this->url("admin/orders/{$order->id}/receipt"))->assertOk()->assertSee('size: 80mm', false)
            ->assertSee($this->tenant->name)->assertSee('2 × $20.00')->assertSee('$39.60')->assertSee('In cash')->assertSee('Nida')
            ->assertSee($order->created_at->copy()->setTimezone('Asia/Karachi')->format('g:i A'))->assertDontSee('GetShopyze')->assertDontSee("'load'", false);
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('Print receipt');
    }
}
