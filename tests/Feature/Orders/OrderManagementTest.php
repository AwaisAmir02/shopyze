<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\OrderPlaced;
use App\Mail\Orders\OrderStatusChanged;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class OrderManagementTest extends StoreTestCase
{
    private function order(string $number, array $attrs = [], string $day = '2026-05-10 12:00'): Order
    {
        $customer = Customer::firstOrCreate(['email' => 'sana@shopper.test'], ['name' => 'Sana', 'password' => 'password']);
        $order = Order::create($attrs + ['customer_id' => $customer->id, 'order_number' => $number, 'subtotal' => 40, 'total' => 45, 'currency_code' => 'PKR',
            'status' => 'pending', 'payment_status' => 'pending', 'shipping_address' => "Sana\nMall Road\nPK\nPhone: 0300 1234567"]);
        $order->forceFill(['created_at' => $day])->saveQuietly();
        $order->items()->create(['product_id' => Product::first()->id, 'qty' => 2, 'price' => 20]);

        return $order;
    }

    public function test_the_list_filters_by_day_and_keeps_filters_across_pages(): void
    {
        $this->order('MAY-09', day: '2026-05-09 23:59');
        $this->order('MAY-10', day: '2026-05-10 00:00');
        $this->order('MAY-11', ['total' => 900], '2026-05-11 23:59');
        $list = fn (string $query) => $this->asOwner()->get($this->url("admin/orders?{$query}"))->assertOk();

        $list('from=2026-05-10&to=2026-05-10')->assertSee('MAY-10')->assertDontSee('MAY-09')->assertDontSee('MAY-11');
        $list('from=2026-05-10')->assertSee('MAY-11')->assertDontSee('MAY-09');
        $list('to=2026-05-10')->assertSee('MAY-09')->assertDontSee('MAY-11');
        $list('from=yesterday&to[]=1&search[]=2')->assertSee('MAY-09');
        $list('sort=-total')->assertSeeInOrder(['MAY-11', 'MAY-10']);
        $list('search=sana%40shopper')->assertSee('MAY-09');
        $list('search=%25')->assertSee('No orders match these filters.');
        for ($i = 0; $i < 14; $i++) {
            $this->order("MORE-{$i}");
        }
        $list('status=pending')->assertSee('status=pending&amp;page=2', false);
    }

    public function test_an_order_has_the_day_and_time_of_the_store_everywhere(): void
    {
        // Half past two at night of May 11 in Karachi.
        $this->tenant->update(['timezone' => 'Asia/Karachi']);
        $order = $this->order('NIGHT', day: '2026-05-10 21:30');
        $list = fn (string $query) => $this->asOwner()->get($this->url("admin/orders?{$query}"))->assertOk();
        $list('from=2026-05-11&to=2026-05-11')->assertSee('NIGHT')->assertSee('Placed May 11, 2026 02:30');
        $list('from=2026-05-10&to=2026-05-10')->assertDontSee('NIGHT');
        $this->get($this->url("admin/orders/{$order->id}"))->assertSee('Placed on May 11, 2026 at 02:30 AM')->assertSee('May 11, 2026 02:30')->assertDontSee('May 10, 2026');
        $this->get($this->url("admin/orders/{$order->id}/packing-slip"))->assertSee('May 11, 2026');
        $this->get($this->url("admin/customers/{$order->customer_id}"))->assertSee('May 11, 2026');
        $this->assertStringContainsString('2026-05-11 02:30', $this->get($this->url('admin/orders/export'))->streamedContent());

        // The queue has no store of its own.
        $mail = new OrderPlaced($order->fresh(), $this->tenant->fresh());
        app()->forgetInstance('tenant');
        $this->assertStringContainsString('was placed on May 11, 2026 at 02:30.', $mail->render());
        app()->instance('tenant', $this->tenant);

        auth('client')->forgetUser();
        $this->flushSession();
        $this->actingAs(Customer::first(), 'customer')->get($this->url('account'))->assertSee('Placed May 11, 2026');
        $this->get($this->url('checkout/confirmation/NIGHT'))->assertSee('May 11, 2026 02:30');
    }

    public function test_tracking_note_and_timeline(): void
    {
        $order = $this->order('ORD-1');
        $show = "admin/orders/{$order->id}";
        $this->asOwner()->put($this->url($show), ['status' => 'shipped', 'payment_status' => 'pending', 'tracking_number' => ' TCS-99 '])->assertSessionHasNoErrors();
        $this->patch($this->url("{$show}/note"), ['internal_note' => 'Fragile gift'])->assertRedirect($this->url($show));
        $this->assertSame(['shipped', 'TCS-99', 'Fragile gift'], [$order->fresh()->status, $order->fresh()->tracking_number, $order->fresh()->internal_note]);
        Mail::assertQueued(OrderStatusChanged::class, 1);
        Mail::assertQueued(OrderStatusChanged::class, fn ($mail) => str_contains($html = $mail->render(), 'TCS-99') && ! str_contains($html, 'Fragile'));

        $this->get($this->url($show))->assertOk()->assertSeeInOrder(['Timeline', 'Note updated', 'Status: pending → shipped', 'Tracking number: TCS-99', 'Order placed'])->assertSee('Fragile gift');
        // Saving the same again adds nothing; a form without the field leaves it.
        $count = ActivityLog::count();
        $this->put($this->url($show), ['status' => 'shipped', 'payment_status' => 'pending', 'tracking_number' => 'TCS-99']);
        $this->put($this->url($show), ['status' => 'shipped', 'payment_status' => 'pending']);
        $this->assertSame([$count, 'TCS-99'], [ActivityLog::count(), $order->fresh()->tracking_number]);

        auth('client')->forgetUser();
        $this->flushSession();
        $this->actingAs(Customer::first(), 'customer')->get($this->url('account'))->assertOk()->assertSee('Tracking: TCS-99')->assertDontSee('Fragile');
    }

    public function test_each_email_says_the_status_it_was_sent_for(): void
    {
        $order = $this->order('ORD-1');
        $this->asOwner();
        foreach (['processing', 'shipped', 'completed'] as $status) {
            $this->put($this->url("admin/orders/{$order->id}"), ['status' => $status, 'payment_status' => 'pending'])->assertSessionHasNoErrors();
        }

        // The queue runs only now, and reads the order again.
        $mails = Mail::queued(OrderStatusChanged::class)->values()->map(fn ($mail) => unserialize(serialize($mail)));
        $this->assertSame(['completed'], $mails->map(fn ($mail) => $mail->order->status)->unique()->all());
        $this->assertSame(['Order ORD-1 is now processing', 'Order ORD-1 is now shipped', 'Order ORD-1 is now completed'], $mails->map(fn ($mail) => $mail->envelope()->subject)->all());
        $this->assertStringContainsString('<strong>Processing</strong> to <strong>Shipped</strong>', $mails[1]->render());

        // One that was queued before the status was kept.
        $mails[0]->status = null;
        $this->assertSame('Order ORD-1 is now completed', $mails[0]->envelope()->subject);
        $this->assertStringContainsString('<strong>Completed</strong>', $mails[0]->render());
    }

    public function test_bulk_status_emails_only_the_changed_orders_of_this_store(): void
    {
        [$a, $b] = [$this->order('A'), $this->order('B', ['status' => 'shipped'])];
        [$other] = $this->makeStore('other');
        $foreign = $this->order('F', ['tenant_id' => $other->id, 'customer_id' => null]);
        \DB::table('orders')->where('id', $foreign->id)->update(['tenant_id' => $other->id]);
        app()->instance('tenant', $this->tenant);

        $this->asOwner()->post($this->url('admin/orders/bulk'), ['status' => 'shipped', 'ids' => [$a->id, $b->id, $foreign->id]])->assertSessionHas('success', '1 order set to shipped.');
        $this->assertSame(['shipped', 'pending'], [$a->fresh()->status, \DB::table('orders')->where('id', $foreign->id)->value('status')]);
        Mail::assertQueued(OrderStatusChanged::class, 1);
        $this->post($this->url('admin/orders/bulk'), ['status' => 'lost', 'ids' => [$a->id]])->assertSessionHasErrors('status');
        $this->post($this->url('admin/orders/bulk'), ['status' => 'shipped'])->assertSessionHasErrors('ids');

        $this->post($this->url('admin/orders/packing-slips'), ['ids' => [$a->id, $b->id, $foreign->id]])->assertOk()->assertSee('#A')->assertSee('#B')->assertDontSee('#F');
        $this->get($this->url("admin/orders/{$a->id}/packing-slip"))->assertOk()->assertSee('Mall Road')->assertSee(Product::first()->name)->assertSee('To collect in cash')->assertDontSee('#B');
        $this->get($this->url("admin/orders/{$foreign->id}/packing-slip"))->assertNotFound();
    }

    public function test_the_export_has_the_filtered_orders_and_no_formulas(): void
    {
        $this->order('ORD-1');
        $this->order('ORD-2', ['status' => 'completed', 'shipping_address' => "=HYPERLINK(\"http://evil\")\nPhone: +92 300"]);
        $csv = $this->asOwner()->get($this->url('admin/orders/export?status=completed'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringNotContainsString('ORD-1', $csv);
        $rows = array_map(fn ($line) => $line, $this->parse($csv));
        $this->assertCount(2, $rows);
        $row = array_combine($rows[0], $rows[1]);
        $this->assertSame(['ORD-2', '+92 300', '2 x ' . Product::first()->name, '45.00', 'PKR'], [$row['Order'], $row['Phone'], $row['Items'], $row['Total'], $row['Currency']]);
        $this->assertStringStartsWith("'=HYPERLINK", $row['Delivery address']);

        auth('client')->forgetUser();
        $this->flushSession();
        $this->get($this->url('admin/orders/export'))->assertRedirect($this->url('admin/login'));
    }

    private function parse(string $csv): array
    {
        $file = fopen('php://memory', 'w+');
        fwrite($file, substr($csv, 3));
        rewind($file);
        for ($rows = []; ($row = fgetcsv($file, escape: '')) !== false;) {
            $rows[] = $row;
        }

        return $rows;
    }
}
