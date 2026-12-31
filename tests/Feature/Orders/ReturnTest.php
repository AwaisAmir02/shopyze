<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\ReturnUpdated;
use App\Models\Customer;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Services\Orders\OrderWriter;
use App\Services\Reports\SalesReport;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class ReturnTest extends StoreTestCase
{
    private Product $product;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 10, 'price' => 50]);
        $this->customer = Customer::create(['name' => 'Omar', 'email' => 'omar@shopper.test', 'password' => 'password']);
    }

    /** Two of the product: 100 less 20 discount, 8 tax, 12 delivery. */
    private function order(array $change = []): Order
    {
        return OrderWriter::write($change + [
            'customer_id' => $this->customer->id, 'status' => 'completed', 'payment_status' => 'paid', 'currency_code' => 'USD',
            'subtotal' => 100, 'coupon_discount' => 20, 'tax_cost' => 8, 'shipping_cost' => 12, 'total' => 100, 'shipping_address' => "Omar\nMall Road\nPK",
        ], [['product_id' => $this->product->id, 'variant_id' => null, 'qty' => 2, 'price' => 50]]);
    }

    private function asCustomer(): static
    {
        return $this->actingAs($this->customer, 'customer');
    }

    /** The store opens and approves a return of $qty items. */
    private function approved(Order $order, int $qty): OrderReturn
    {
        $this->asOwner()->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$order->items()->first()->id => $qty], 'reason' => 'Called us'])->assertSessionHasNoErrors();
        $return = $order->returns()->first();
        $this->patch($this->url("admin/returns/{$return->id}/answer"), ['answer' => 'approve'])->assertSessionHas('success');

        return $return;
    }

    public function test_a_customer_asks_and_the_store_refunds(): void
    {
        $order = $this->order();
        $item = $order->items()->first()->id;
        $this->asCustomer()->get($this->url('account'))->assertSee('Request a return');
        $this->get($this->url("account/orders/{$order->id}/return"))->assertSee($this->product->name);
        $url = $this->url("account/orders/{$order->id}/return");
        $this->post($url, ['items' => [$item => 3], 'reason' => 'Too small'])->assertSessionHasErrors('items');
        $this->post($url, ['items' => [$item => 0], 'reason' => 'Too small'])->assertSessionHasErrors('items');
        $this->post($url, ['items' => [$item => 1], 'reason' => 'Too small'])->assertSessionHasNoErrors();
        $return = OrderReturn::sole();
        $this->assertSame(['requested', 'customer', 'Too small'], [$return->status, $return->requested_by, $return->reason]);
        $this->get($this->url('account'))->assertSee('Return requested');

        $this->asOwner()->get($this->url('admin/orders'))->assertSee('1 return request waiting');
        $this->get($this->url('admin/orders?returns=requested'))->assertSee($order->order_number);
        $this->get($this->url('admin/orders?returns=refunded'))->assertDontSee($order->order_number);
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('Too small')->assertSee('Approve');
        // Not before it is approved.
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 10])->assertSessionHas('error');
        $this->patch($this->url("admin/returns/{$return->id}/answer"), ['answer' => 'approve', 'note' => 'Send it to our shop'])->assertSessionHas('success');
        Mail::assertQueued(ReturnUpdated::class, function ($mail) {
            $mail->assertSeeInHtml('approved')->assertSeeInHtml('Send it to our shop')->assertDontSeeInHtml('GetShopyze');

            return $mail->hasTo('omar@shopper.test');
        });

        // Refunded before the queue runs: the first email still says approved.
        $approved = Mail::queued(ReturnUpdated::class)->sole();

        // Half of (100 - 20 + 8), without delivery.
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('value="44.00"', false);
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 100.01])->assertSessionHasErrors('refund_amount');
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 44, 'restock' => 1])->assertSessionHas('success');
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 44, 'restock' => 1])->assertSessionHas('error');
        $this->assertSame(['44.00', 9, 'refunded'], [$order->fresh()->refunded_amount, $this->product->fresh()->stock_qty, $return->fresh()->status]);
        $approved = unserialize(serialize($approved));
        $this->assertSame(['refunded', "Your return for order {$order->order_number} was approved"], [$approved->return->status, $approved->envelope()->subject]);
        $approved->assertSeeInHtml('approved')->assertSeeInHtml('Send it to our shop')->assertDontSeeInHtml('We refunded');
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('Partly refunded')->assertSee('$44.00');
        $this->assertSame(56.0, (new SalesReport(now()->startOfDay(), now()))->totals()['revenue']);
    }

    public function test_only_what_is_left_can_be_returned(): void
    {
        $order = $this->order();
        $this->approved($order, 1);
        $item = $order->items()->first()->id;
        $this->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$item => 2], 'reason' => 'x'])->assertSessionHasErrors('items');
        $this->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$item => 1], 'reason' => 'x'])->assertSessionHasNoErrors();
        $this->asCustomer()->get($this->url("account/orders/{$order->id}/return"))->assertNotFound();
        // A rejected one doesn't count.
        $this->patch($this->url('admin/returns/' . $order->returns()->first()->id . '/answer'), ['answer' => 'reject'])->assertSessionHas('success');
        $this->get($this->url("account/orders/{$order->id}/return"))->assertOk();
    }

    public function test_a_gift_card_gets_its_part_back_only_once(): void
    {
        $card = GiftCard::create(['code' => 'ABCD-EFGH-JKLM-NPQR', 'initial_balance' => 80, 'remaining_balance' => 10, 'currency_code' => 'USD']);
        $order = $this->order(['gift_card_id' => $card->id, 'gift_card_amount' => 70]);
        $return = $this->approved($order, 2);
        // 30 was cash: the rest goes on the card.
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 50])->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame(['30.00', '20.00', '30.00', 50.0, 8], [$order->refunded_amount, $order->gift_card_refunded, $card->fresh()->remaining_balance, $order->refundable(), $this->product->fresh()->stock_qty]);
        // Cancelling gives back what the return didn't; taking it up again uses that again.
        $order->update(['status' => 'cancelled']);
        $order->settleGiftCard();
        $this->assertSame('80.00', $card->fresh()->remaining_balance);
        $order->update(['status' => 'completed']);
        $order->settleGiftCard();
        $this->assertSame(['30.00', '70.00'], [$card->fresh()->remaining_balance, $order->fresh()->gift_card_amount]);
    }

    public function test_an_unpaid_order_has_nothing_to_refund_but_can_be_returned(): void
    {
        $order = $this->order(['payment_status' => 'pending']);
        $return = $this->approved($order, 2);
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('Complete the return');
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 1])->assertSessionHasErrors('refund_amount');
        $this->patch($this->url("admin/returns/{$return->id}/refund"), ['refund_amount' => 0, 'restock' => 1])->assertSessionHasNoErrors();
        $this->assertSame([10, 'refunded'], [$this->product->fresh()->stock_qty, $return->fresh()->status]);
    }

    public function test_others_can_not_ask_for_it(): void
    {
        $order = $this->order();
        $this->get($this->url("account/orders/{$order->id}/return"))->assertRedirect($this->url('login'));
        $stranger = Customer::create(['name' => 'Eve', 'email' => 'eve@shopper.test', 'password' => 'password']);
        $this->actingAs($stranger, 'customer')->get($this->url("account/orders/{$order->id}/return"))->assertNotFound();
        foreach (['pending', 'cancelled'] as $status) {
            $order->update(['status' => $status]);
            $this->asCustomer()->get($this->url("account/orders/{$order->id}/return"))->assertNotFound();
        }
        $this->asOwner()->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$order->items()->first()->id => 1], 'reason' => 'x'])->assertSessionHasErrors('items');

        $order->update(['status' => 'completed']);
        $return = $this->approved($order, 1);
        [$other, $owner] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $this->actingAs($owner, 'client')->patch($this->url("admin/returns/{$return->id}/refund", 'other'), ['refund_amount' => 0])->assertNotFound();
    }
}
