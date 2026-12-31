<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Mail\Orders\OrderStatusChanged;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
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
            'email' => 'sana@shopper.test', 'name' => 'Sana', 'phone' => '0300 1234567', 'address' => 'Mall Road', 'country_code' => 'PK', 'shipping_method_id' => $method->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $order = Order::sole();
        $this->assertSame(['pending', 'pending'], [$order->status, $order->payment_status]);
        $this->assertSame(3, $product->fresh()->stock_qty);
        $total = $order->money($order->total);
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertOk()
            ->assertSee('Phone: 0300 1234567')->assertSee('To Pay on Delivery:')->assertSee($total)->assertDontSee('Amount Charged')->assertDontSee('Amount Paid:');
        $this->asOwner()->get($this->url("admin/orders/{$order->id}"))->assertSee('Phone: 0300 1234567');
        $this->get($this->url('admin/orders?search=1234567'))->assertSee($order->order_number);
        Mail::assertQueued(OrderPlaced::class, fn ($mail) => str_contains($mail->render(), 'Phone: 0300 1234567'));
        // The store hears of it as well: at its contact address, or else its owner's.
        Mail::assertQueued(NewOrder::class, 1);
        Mail::assertQueued(NewOrder::class, function ($mail) use ($order, $total) {
            $mail->assertSeeInHtml("#{$order->order_number}")->assertSeeInHtml($total)->assertSeeInHtml('Sana')->assertHasSubject("New order {$order->order_number}: {$total}");

            return $mail->hasTo($this->tenant->owner_email) && ! $mail->hasTo('sana@shopper.test');
        });
        $this->tenant->update(['contact_email' => 'shop@store.test']);
        NewOrder::tell($order, $this->tenant);
        Mail::assertQueued(NewOrder::class, fn ($mail) => $mail->hasTo('shop@store.test') && ! $mail->hasTo($this->tenant->owner_email));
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

    public function test_a_phone_number_is_required(): void
    {
        $cart = $this->cart(20, 1);
        $data = ['email' => 'sana@shopper.test', 'name' => 'Sana', 'address' => 'Mall Road', 'country_code' => 'PK', 'shipping_method_id' => ShippingMethod::firstOrFail()->id];
        foreach ([[], ['phone' => ' '], ['phone' => str_repeat('1', 31)]] as $phone) {
            $this->withSession(['cart' => $cart])->post($this->url('checkout/place'), $data + $phone)->assertSessionHasErrors('phone');
        }
        $this->assertSame(0, Order::count());
    }

    /** The preview and the placed order must agree to the cent. */
    public function test_the_total_shown_before_ordering_is_the_total_of_the_order(): void
    {
        TaxSetting::query()->delete();
        TaxSetting::create(['name' => 'GST', 'country_code' => 'PK', 'rate_percentage' => 17.25, 'is_active' => true]);
        TaxSetting::create(['name' => 'Off', 'country_code' => 'AU', 'rate_percentage' => 10, 'is_active' => false]);
        $this->cart(1, 1);
        $cheap = ShippingMethod::firstOrFail();
        $fast = ShippingMethod::create(['name' => 'Fast', 'cost' => 12.35, 'estimated_days' => '1 day']);

        foreach ([[19.99, 3], [0.35, 1], [1234.45, 2]] as [$price, $qty]) {
            foreach ([null, ['percentage', 12.5], ['fixed', 7.45], ['fixed', 5000]] as $coupon) {
                $applied = $coupon ? Coupon::create(['code' => uniqid(), 'discount_type' => $coupon[0], 'value' => $coupon[1], 'starts_at' => today(), 'ends_at' => today()]) : null;
                foreach ([['pk', $fast], ['US', $cheap]] as [$country, $method]) {
                    $session = ['cart' => $this->cart($price, $qty), 'coupon' => $applied ? ['coupon_id' => $applied->id, 'code' => $applied->code] : null];
                    $shown = $this->withSession($session)->getJson($this->url("checkout/total?country_code={$country}&shipping_method_id={$method->id}"))->assertOk()->json();
                    $this->withSession($session)->post($this->url('checkout/place'), [
                        'email' => 'sana@shopper.test', 'name' => 'Sana', 'phone' => '0300', 'address' => 'Mall Road', 'country_code' => $country, 'shipping_method_id' => $method->id,
                    ])->assertSessionHasNoErrors();

                    $order = Order::sole();
                    $placed = array_map($order->money(...), ['subtotal' => $order->subtotal, 'discount' => $order->coupon_discount, 'shipping' => $order->shipping_cost, 'tax' => $order->tax_cost, 'total' => $order->total, 'gift_card' => 0, 'due' => $order->amountDue()]);
                    $this->assertSame($placed, $shown, json_encode([$price, $qty, $coupon, $country]));
                    $order->delete();
                }
            }
        }
    }

    public function test_the_checkout_page_starts_with_the_total_for_the_first_delivery_option(): void
    {
        TaxSetting::query()->delete();
        TaxSetting::create(['name' => 'Tax', 'country_code' => 'US', 'rate_percentage' => 10, 'is_active' => true]);
        ShippingMethod::query()->delete();

        $this->withSession(['cart' => $this->cart(20, 2)])->get($this->url('checkout'))->assertOk()
            ->assertSeeInOrder(['Subtotal:', '$40.00', 'Delivery:', '$5.00', 'Tax:', '$4.00', 'Total:', '$49.00'])->assertDontSee('Estimated Total');
    }

    public function test_a_rupee_store_starts_with_pakistan_and_its_tax(): void
    {
        TaxSetting::query()->delete();
        TaxSetting::create(['name' => 'GST', 'country_code' => 'PK', 'rate_percentage' => 10, 'is_active' => true]);
        $session = ['cart' => $this->cart(20, 2)];
        $this->withSession($session)->get($this->url('checkout'))->assertSee('value="US" selected', false)->assertSeeInOrder(['Tax:', '$0.00']);

        $this->tenant->update(['currency_code' => 'PKR']);
        $this->withSession($session)->get($this->url('checkout'))->assertSee('value="PK" selected', false)->assertSeeInOrder(['Tax:', 'Rs 4.00', 'Total:', 'Rs 48.99']);
        // What the shopper chose stays.
        TaxSetting::create(['name' => 'None', 'country_code' => 'AE', 'rate_percentage' => 0, 'is_active' => true]);
        $this->withSession($session + ['_old_input' => ['country_code' => 'AE']])->get($this->url('checkout'))->assertSee('value="AE" selected', false);
    }

    public function test_the_total_needs_a_bag_a_country_and_the_stores_own_delivery_option(): void
    {
        $cart = $this->cart(20, 1);
        $method = ShippingMethod::firstOrFail();
        $total = fn (string $country, int $id) => $this->getJson($this->url("checkout/total?country_code={$country}&shipping_method_id={$id}"));
        $total('PK', $method->id)->assertStatus(409);

        [$other] = $this->makeStore('other');
        $theirs = ShippingMethod::create(['name' => 'Theirs', 'cost' => 1, 'estimated_days' => '1']);
        \Illuminate\Support\Facades\DB::table('shipping_methods')->where('id', $theirs->id)->update(['tenant_id' => $other->id]);
        app()->instance('tenant', $this->tenant);
        $this->withSession(['cart' => $cart]);
        $total('P', $method->id)->assertJsonValidationErrors('country_code');
        $total('PK', $theirs->id)->assertJsonValidationErrors('shipping_method_id');
        $total('PK', $method->id)->assertOk();
    }

    private function cart(float $price, int $qty): array
    {
        ShippingMethod::firstOrCreate(['name' => 'Standard'], ['cost' => 5, 'estimated_days' => '3 days']);
        $product = Product::doesntHave('variants')->firstOrFail();
        $product->update(['stock_qty' => 50]);

        return ['a' => ['product_id' => $product->id, 'variant_id' => null, 'name' => $product->name, 'variant_name' => null, 'price' => $price, 'qty' => $qty, 'image' => '/x.png']];
    }
}
