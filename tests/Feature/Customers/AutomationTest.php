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
}
