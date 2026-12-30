<?php

namespace Tests\Feature\Customers;

use App\Mail\Marketing\CampaignEmail;
use App\Models\Automation;
use App\Models\Customer;
use App\Models\Order;
use App\Services\Orders\OrderStatus;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class AutomationTest extends StoreTestCase
{
    private function customer(string $name = 'Sana', array $change = []): Customer
    {
        $customer = Customer::create(['name' => $name, 'email' => strtolower($name) . '@shopper.test', 'password' => 'password']);
        $customer->forceFill($change)->save();

        return $customer;
    }

    private function order(Customer $customer, string $status): Order
    {
        $order = Order::create(['customer_id' => $customer->id, 'order_number' => 'ORD-' . strtoupper(fake()->unique()->lexify('????????')), 'status' => 'pending', 'payment_status' => 'pending',
            'subtotal' => 10, 'shipping_cost' => 0, 'tax_cost' => 0, 'total' => 10, 'shipping_address' => ['raw' => 'Mall Road']]);
        OrderStatus::change($order, $status);

        return $order;
    }

    private function automation(array $change = []): Automation
    {
        $this->asOwner()->post($this->url('admin/automations'), $change + [
            'trigger' => 'order_status', 'order_status' => 'completed', 'days' => 3, 'on' => 1,
            'subject' => 'How was {order}, {name}?', 'body' => '<div>Dear {name}, tell us about {order}<script>alert(1)</script></div>',
        ])->assertSessionHasNoErrors();

        return Automation::latest('id')->firstOrFail();
    }

    /** Runs it as the schedule does; the store is bound again afterwards. */
    private function runs(): void
    {
        $this->tenant->subscriptions()->update(['ends_at' => now()->addYear()]);
        $this->artisan('automations:run')->assertSuccessful();
        app()->instance('tenant', $this->tenant);
    }

    private function sent(): array
    {
        return Mail::queued(CampaignEmail::class, fn ($mail) => $mail->customer !== null)->map(fn ($mail) => $mail->envelope()->subject)->sort()->values()->all();
    }

    public function test_an_order_that_keeps_a_status_gets_one_email(): void
    {
        $automation = $this->automation();
        $this->assertStringNotContainsString('script', $automation->body);
        $order = $this->order($this->customer('Sana<b>'), 'completed');
        $moved = $this->order($this->customer('Moved'), 'completed');
        $this->order($this->customer('Gone', ['unsubscribed_at' => now()]), 'completed');

        $this->travel(2)->days();
        $order->update(['tracking_number' => 'TCS1']);
        $moved->update(['status' => 'processing']);
        $this->runs();
        $this->assertSame([], $this->sent());

        $this->travel(1)->days();
        $this->runs();
        $this->runs();
        $this->assertSame(["How was {$order->order_number}, Sana<b>?"], $this->sent());
        $mail = Mail::queued(CampaignEmail::class)->first();
        $mail->assertSeeInHtml("Dear Sana&lt;b&gt;, tell us about {$order->order_number}", false)->assertSeeInHtml('Unsubscribe')->assertDontSeeInHtml('GetShopyze');

        // Back to the status later: it had the email.
        OrderStatus::change($order, 'processing');
        OrderStatus::change($order, 'completed');
        $this->travel(4)->days();
        $this->runs();
        $this->assertCount(1, $this->sent());
        $this->asOwner()->get($this->url('admin/automations'))->assertSee('sent 1×')->assertSee('3 days after an order became completed');
    }

    public function test_customers_get_it_some_days_after_they_came_but_not_those_from_before(): void
    {
        $this->customer('Old', ['created_at' => now()->subDays(30)]);
        $this->customer('Late', ['created_at' => now()->subDays(4)]);
        $this->customer('New', ['created_at' => now()->subDays(2)]);
        $automation = $this->automation(['trigger' => 'customer_created', 'order_status' => '', 'subject' => 'Welcome {name}', 'body' => '<div>Hello</div>']);
        $this->assertNull($automation->order_status);
        $this->runs();
        $this->assertSame([], $this->sent());

        $this->travel(2)->days();
        $this->runs();
        $this->assertSame(['Welcome New'], $this->sent());

        // Another number of days starts it anew, and what was due more than a week ago is left out.
        $this->put($this->url("admin/automations/{$automation->id}"), ['trigger' => 'customer_created', 'days' => 1, 'on' => 1, 'subject' => 'Welcome {name}', 'body' => 'x'])->assertSessionHasNoErrors();
        $this->customer('Missed');
        $this->travel(9)->days();
        $this->customer('Fresh', ['created_at' => now()->subDays(2)]);
        $this->runs();
        $this->assertSame(['Welcome Fresh', 'Welcome New'], $this->sent());
    }

    public function test_it_is_silent_while_off_and_while_the_store_is_closed(): void
    {
        $automation = $this->automation(['on' => 0]);
        $this->assertFalse($automation->isOn());
        $this->order($this->customer(), 'completed');
        $this->travel(4)->days();
        $this->runs();
        $this->assertSame([], $this->sent());

        // Turned on now: that order's day is over.
        $this->asOwner()->patch($this->url("admin/automations/{$automation->id}/toggle"), ['on' => 1])->assertSessionHas('success');
        $this->runs();
        $this->assertSame([], $this->sent());

        $this->order($this->customer('Ali'), 'completed');
        $this->travel(3)->days();
        $this->tenant->update(['status' => 'suspended']);
        $this->runs();
        $this->assertSame([], $this->sent());
        $this->tenant->update(['status' => 'active']);
        $this->runs();
        $this->assertCount(1, $this->sent());
    }

    public function test_an_email_in_the_queue_is_dropped_when_it_no_longer_fits(): void
    {
        $automation = $this->automation();
        $order = $this->order($customer = $this->customer(), 'completed');
        $wanted = fn () => (new CampaignEmail($automation->refresh(), $this->tenant, $customer->refresh(), $order->refresh()))->isWanted();
        $this->assertTrue($wanted());
        $order->update(['status' => 'cancelled']);
        $this->assertFalse($wanted());
        $order->update(['status' => 'completed']);
        $automation->update(['on_since' => null]);
        $this->assertFalse($wanted());
        $automation->update(['on_since' => now()]);
        $this->assertTrue($wanted());
        $customer->forceFill(['unsubscribed_at' => now()])->save();
        $this->assertFalse($wanted());
    }

    public function test_the_form_refuses_what_makes_no_sense_and_other_stores_stay_out(): void
    {
        $this->asOwner()->post($this->url('admin/automations'), ['trigger' => 'moon', 'days' => 0, 'subject' => '', 'body' => '<div><br></div>'])->assertSessionHasErrors(['trigger', 'days', 'subject', 'body']);
        $this->post($this->url('admin/automations'), ['trigger' => 'order_status', 'order_status' => 'lost', 'days' => 1, 'subject' => 'a', 'body' => 'b'])->assertSessionHasErrors('order_status');

        $automation = $this->automation();
        $this->get($this->url("admin/automations/{$automation->id}/edit"))->assertOk()->assertSee('How was ORD-EXAMPLE, Customer name?')->assertSee('Send a test');
        $this->post($this->url("admin/automations/{$automation->id}/test"))->assertSessionHas('success');
        Mail::assertQueued(CampaignEmail::class, fn ($mail) => $mail->hasTo($this->owner->email) && $mail->isWanted());

        [, $boss] = $this->makeStore('rival');
        $this->actingAs($boss, 'client')->get($this->url("admin/automations/{$automation->id}/edit", 'rival'))->assertNotFound();
        $this->delete($this->url("admin/automations/{$automation->id}", 'rival'))->assertNotFound();
        app()->instance('tenant', $this->tenant);
        $this->asOwner()->delete($this->url("admin/automations/{$automation->id}"))->assertSessionHas('success');
        $this->assertSame(0, Automation::count());
    }

    public function test_what_happens_at_once_and_only_if_the_order_and_the_customer_fit(): void
    {
        $this->automation(['trigger' => 'order_placed', 'timing' => 'now', 'min_total' => '10.00', 'customer_tag' => 'vip', 'subject' => 'Thanks {name}']);
        $this->automation(['trigger' => 'order_placed', 'timing' => 'now', 'min_total' => 10.01, 'subject' => 'Too small']);
        $this->automation(['timing' => 'now', 'order_status' => 'shipped', 'subject' => 'On its way {name}']);
        $this->automation(['trigger' => 'customer_created', 'timing' => 'now', 'subject' => 'Welcome {name}']);
        $this->assertSame(0, Automation::first()->days);

        $order = $this->order($this->customer('Sana', ['tags' => 'Cotton, VIP']), 'shipped');
        $this->order($this->customer('Omar'), 'completed');
        $this->assertSame(['On its way Sana', 'Thanks Sana', 'Welcome Omar', 'Welcome Sana'], $this->sent());

        // Once, also when it gets there again, and the daily run leaves these alone.
        OrderStatus::change($order, 'processing');
        OrderStatus::change($order, 'shipped');
        $this->travel(1)->days();
        $this->runs();
        $this->assertCount(4, $this->sent());

        // Money that isn't in yet: the order isn't placed.
        $late = Order::create(['customer_id' => Customer::where('name', 'Sana')->value('id'), 'order_number' => 'ORD-ONLINE', 'status' => 'pending', 'payment_method' => 'online', 'payment_status' => 'pending', 'subtotal' => 20, 'total' => 20, 'shipping_cost' => 0, 'tax_cost' => 0, 'shipping_address' => ['raw' => 'x']]);
        $this->assertCount(4, $this->sent());
        $late->update(['payment_status' => 'paid']);
        $this->assertSame(['On its way Sana', 'Thanks Sana', 'Thanks Sana', 'Too small', 'Welcome Omar', 'Welcome Sana'], $this->sent());

        $this->tenant->update(['status' => 'suspended']);
        $this->customer('Closed');
        $this->assertCount(6, $this->sent());
        $this->asOwner();
        $this->tenant->update(['status' => 'active']);
        $this->get($this->url('admin/automations'))->assertSee('As soon as an order is placed, orders of $10.00 or more, customers tagged “vip”')->assertSee('As soon as an order is shipped');
    }

    public function test_it_tags_the_customer_with_or_without_an_email(): void
    {
        $both = $this->automation(['trigger' => 'order_placed', 'timing' => 'now', 'actions' => ['email', 'tag'], 'add_tag' => ' big  spender ', 'subject' => 'Hi {name}']);
        $this->assertSame('big spender', $both->add_tag);
        // Looks for the tag that the first one gives: not with the same order.
        $this->automation(['trigger' => 'order_placed', 'timing' => 'now', 'actions' => ['email'], 'customer_tag' => 'big spender', 'subject' => 'Again {name}']);
        $only = $this->automation(['days' => 2, 'actions' => ['tag'], 'add_tag' => 'Happy', 'subject' => 'x', 'body' => '']);
        $this->assertSame([false, null, null], [$only->sends_email, $only->subject, $only->body]);
        $this->get($this->url("admin/automations/{$only->id}/edit"))->assertOk()->assertDontSee('Send a test');
        $this->post($this->url("admin/automations/{$only->id}/test"))->assertNotFound();

        $gone = $this->customer('Gone', ['unsubscribed_at' => now(), 'tags' => 'Cotton']);
        $sana = $this->customer('Sana');
        $this->order($gone, 'completed');
        $this->order($sana, 'completed');
        $this->assertSame(['Hi Sana'], $this->sent());
        $this->travel(2)->days();
        $this->runs();
        $this->assertSame(['Cotton, big spender, Happy', 'big spender, Happy'], [$gone->fresh()->tags, $sana->fresh()->tags]);
        $this->order($sana, 'pending');
        $this->assertSame(['Again Sana', 'Hi Sana', 'Hi Sana'], $this->sent());
        $this->assertSame('big spender, Happy', $sana->fresh()->tags);
        $this->asOwner()->get($this->url('admin/automations'))->assertSee('Tag customers “Happy”')->assertSee('done 2×')->assertSee('email and tag “big spender”, done 3×');
    }

    public function test_the_form_wants_something_to_do_and_a_rule_that_can_be_true(): void
    {
        $send = fn (array $change) => $this->asOwner()->post($this->url('admin/automations'), $change + ['trigger' => 'order_placed', 'timing' => 'now', 'actions' => ['tag'], 'add_tag' => 'a']);
        $send(['actions' => ''])->assertSessionHasErrors('actions');
        $send(['actions' => ['sms']])->assertSessionHasErrors('actions.0');
        $send(['add_tag' => ''])->assertSessionHasErrors('add_tag');
        $send(['add_tag' => 'a, b'])->assertSessionHasErrors('add_tag');
        $send(['min_total' => -1])->assertSessionHasErrors('min_total');
        $send(['actions' => ['email']])->assertSessionHasErrors(['subject', 'body']);
        $send(['timing' => 'later'])->assertSessionHasErrors('days');
        $send(['trigger' => 'customer_created', 'customer_tag' => 'vip'])->assertSessionHasErrors('customer_tag');
        $this->assertSame(0, Automation::count());
        $send(['trigger' => 'customer_created', 'min_total' => 5])->assertSessionHasNoErrors();
        $this->assertNull(Automation::sole()->min_total);

        // Another condition counts from now, as another day does.
        $automation = $this->automation(['subject' => 'Later']);
        $this->travel(1)->days();
        $automation->update(['min_total' => 5]);
        $this->assertTrue($automation->on_since->isToday());
        $automation->update(['subject' => 'Other words']);
        $this->travel(1)->days();
        $this->assertFalse($automation->fresh()->on_since->isToday());
    }
}
