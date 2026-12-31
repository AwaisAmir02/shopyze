<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\OrderInvoice;
use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class DraftOrderTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 10, 'price' => 20]);
        TaxSetting::updateOrCreate(['country_code' => 'US'], ['rate_percentage' => 10, 'is_active' => true]);
    }

    private function data(array $change = []): array
    {
        return $change + [
            'lines' => [['product_id' => $this->product->id, 'variant_id' => '', 'qty' => 2, 'price' => '15.50']],
            'name' => 'Hina Shah', 'email' => 'Hina@shopper.test', 'phone' => '0300 1234567', 'address' => "Street 4\nLahore", 'country_code' => 'us',
            'shipping_method_id' => ShippingMethod::firstOrCreate(['name' => 'Standard'], ['cost' => 5, 'estimated_days' => '3 days'])->id,
            'discount' => 1, 'note' => 'Called twice',
        ];
    }

    private function save(array $change = [])
    {
        return $this->asOwner()->post($this->url('admin/orders/drafts'), $this->data($change));
    }

    public function test_a_draft_takes_no_stock_and_is_no_order(): void
    {
        $this->save()->assertSessionHasNoErrors();
        $draft = DraftOrder::sole();
        $cost = (float) ShippingMethod::where('name', 'Standard')->value('cost');
        // (31 - 1) + 10% tax + delivery
        $this->assertSame([number_format(33 + $cost, 2, '.', ''), 'US', 15.5], [$draft->total, $draft->country_code, array_values($draft->cart)[0]['price']]);
        $this->assertSame([0, 10, 0], [Order::count(), $this->product->fresh()->stock_qty, Customer::count()]);
        Mail::assertNotQueued(OrderInvoice::class);
        $this->get($this->url('admin/orders/drafts'))->assertSee('Hina Shah');
        $this->get($this->url('admin/orders'))->assertSee('Drafts (1)');
        $this->get($this->url("admin/orders/drafts/{$draft->id}/edit"))->assertSee('Called twice')->assertSee('&quot;price&quot;:15.5', false);

        $this->put($this->url("admin/orders/drafts/{$draft->id}"), $this->data(['shipping_method_id' => '', 'address' => '']))->assertSessionHasNoErrors();
        $this->assertSame('33.00', $draft->fresh()->total);
        $this->delete($this->url("admin/orders/drafts/{$draft->id}"));
        $this->assertSame(0, DraftOrder::count());
    }

    public function test_sending_the_invoice_makes_an_order_to_be_paid(): void
    {
        $this->save(['then' => 'invoice'])->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(['draft', 'pending', 'pending', '31.00', '1.00', '3.00', 'Called twice'], [$order->source, $order->status, $order->payment_status, $order->subtotal, $order->coupon_discount, $order->tax_cost, $order->internal_note]);
        $this->assertSame("Hina Shah\nStreet 4\nLahore\nUS\nPhone: 0300 1234567", $order->shipping_address);
        $this->assertSame(['address' => "Street 4\nLahore", 'country_code' => 'US'], $order->addressParts());
        $this->assertSame([8, 0, 'hina@shopper.test'], [$this->product->fresh()->stock_qty, DraftOrder::count(), $order->customer->email]);
        Mail::assertQueued(NewOrder::class, 1);
        Mail::assertQueued(OrderInvoice::class, function ($mail) {
            $mail->assertHasSubject('Invoice for order ' . $mail->order->order_number);
            $mail->assertSeeInHtml('Here is your order')->assertSeeInHtml('Cash on Delivery');

            return $mail->hasTo('hina@shopper.test');
        });
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('Created by you')->assertSee('Created from a draft, invoice sent');
        $this->get($this->url('admin/orders?source=draft'))->assertSee($order->order_number);
        $this->get($this->url('admin/orders?source=online'))->assertDontSee($order->order_number);
    }

    public function test_marking_it_as_paid_makes_a_paid_order_also_for_pickup(): void
    {
        Customer::create(['name' => 'Hina', 'email' => 'hina@shopper.test', 'password' => 'password']);
        $this->save(['then' => 'paid', 'shipping_method_id' => '', 'address' => ''])->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(['paid', Order::PICKUP, '0.00', "Hina Shah\nUS\nPhone: 0300 1234567", 1], [$order->payment_status, $order->shipping_method, $order->shipping_cost, $order->shipping_address, Customer::count()]);
        Mail::assertQueued(OrderPlaced::class);
        Mail::assertQueued(NewOrder::class, 1);
        Mail::assertNotQueued(OrderInvoice::class);
        $this->get($this->url("admin/orders/{$order->id}"))->assertDontSee('Mark as Paid');
    }

    public function test_more_than_the_stock_is_refused_and_the_draft_kept(): void
    {
        $many = ['lines' => [['product_id' => $this->product->id, 'qty' => 11, 'price' => 20]]];
        $this->save($many + ['then' => 'invoice'])->assertRedirect($this->url('admin/orders/drafts/' . DraftOrder::sole()->id . '/edit'))->assertSessionHasErrors('lines');
        $this->assertSame([0, 10], [Order::count(), $this->product->fresh()->stock_qty]);
        $this->assertStringContainsString('Only 10 of', session('errors')->first('lines'));
        $this->get($this->url('admin/orders/drafts/' . DraftOrder::sole()->id . '/edit'))->assertOk();
    }

    public function test_a_delivery_option_that_is_gone_has_to_be_chosen_again(): void
    {
        $this->save()->assertSessionHasNoErrors();
        $draft = DraftOrder::sole();
        ShippingMethod::query()->delete();
        $this->get($this->url("admin/orders/drafts/{$draft->id}/edit"))->assertSee('No longer offered');
        $this->put($this->url("admin/orders/drafts/{$draft->id}"), $this->data(['shipping_method_id' => 0, 'then' => 'paid']))->assertSessionHasErrors('shipping_method_id');
        $this->assertSame(0, Order::count());
    }

    public function test_what_can_not_be_an_order_is_refused(): void
    {
        [$other] = $this->makeStore('other');
        $theirs = Product::withoutGlobalScopes()->where('tenant_id', $other->id)->firstOrFail();
        foreach ([['lines' => []], ['lines' => [['product_id' => $theirs->id, 'qty' => 1, 'price' => 1]]], ['lines' => [['product_id' => $this->product->id, 'qty' => 1, 'price' => 1], ['product_id' => $this->product->id, 'qty' => 1, 'price' => 2]]]] as $bad) {
            $this->save($bad)->assertSessionHasErrors('lines');
        }
        $this->save(['address' => ''])->assertSessionHasErrors('address');
        $this->save(['discount' => -1])->assertSessionHasErrors('discount');
        $this->assertSame(0, DraftOrder::count());
        // A discount can't make the goods cost less than nothing.
        $this->save(['discount' => 500, 'shipping_method_id' => ''])->assertSessionHasNoErrors();
        $this->assertSame('0.00', DraftOrder::sole()->total);
    }

    public function test_the_form_looks_up_products_customers_and_totals(): void
    {
        $this->product->update(['name' => 'Lookup Lamp']);
        $variant = $this->product->variants()->create(['name' => 'Color', 'value' => 'Red', 'price_adjustment' => 3, 'stock_qty' => 4]);
        $this->asOwner()->getJson($this->url('admin/orders/products?q=lookup'))->assertJsonCount(1)
            ->assertJsonPath('0.label', 'Lookup Lamp (Color: Red)')->assertJsonPath('0.variant_id', $variant->id)->assertJsonPath('0.price', 23)->assertJsonPath('0.about', '$23.00 · 4 in stock');

        $this->save(['then' => 'paid']);
        $this->getJson($this->url('admin/orders/customers?q=hina'))->assertJsonPath('0.fill', ['name' => 'Hina Shah', 'email' => 'hina@shopper.test', 'phone' => '0300 1234567', 'address' => "Street 4\nLahore", 'country_code' => 'US']);
        $this->postJson($this->url('admin/orders/quote'), $this->data(['shipping_method_id' => '']))->assertJsonPath('subtotal', '$31.00')->assertJsonPath('total', '$33.00');
        $this->postJson($this->url('admin/orders/quote'), ['lines' => 'x'])->assertUnprocessable();
    }
}
