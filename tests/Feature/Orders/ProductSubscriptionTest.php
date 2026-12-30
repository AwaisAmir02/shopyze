<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\ReorderReminder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSubscription;
use App\Models\ShippingMethod;
use App\Services\Orders\OrderStatus;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class ProductSubscriptionTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant->update(['timezone' => 'UTC']);
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 50, 'price' => 20, 'status' => 'active', 'repeat_months' => 1, 'name' => 'Coffee']);
        $this->travelTo('2027-01-31 08:00:00');
        $this->tenant->subscriptions()->update(['ends_at' => '2030-01-01']);
    }

    private function buy(int $qty = 2)
    {
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => $qty]);

        return $this->place();
    }

    private function place()
    {
        return $this->post($this->url('checkout/place'), ['email' => 'omar@shopper.test', 'name' => 'Omar', 'phone' => '1', 'address' => 'x', 'country_code' => 'US', 'shipping_method_id' => ShippingMethod::first()->id])->assertSessionHasNoErrors();
    }

    private function run_(string $day): void
    {
        $this->travelTo("{$day} 06:00:00");
        app()->forgetInstance('tenant');
        $this->artisan('reorders:remind')->assertSuccessful();
        app()->instance('tenant', $this->tenant);
    }

    public function test_the_store_marks_a_product(): void
    {
        $save = fn ($months) => $this->asOwner()->put($this->url("admin/products/{$this->product->id}"), ['product_type' => 'physical', 'name' => 'Coffee', 'sku' => 'C', 'price' => 5, 'stock_qty' => 1, 'category_id' => $this->product->category_id, 'status' => 'active', 'repeat_months' => $months]);
        $save(2)->assertSessionHasErrors('repeat_months');
        $save(3)->assertSessionHasNoErrors();
        $this->assertSame(3, $this->product->fresh()->repeat_months);
        $this->get($this->url("product/{$this->product->fresh()->slug}"))->assertSee('Subscription, every 3 months')->assertSee('Nothing is ordered or charged by itself');
        $save('')->assertSessionHasNoErrors();
        $this->assertNull($this->product->fresh()->repeat_months);
    }

    public function test_a_due_order_is_reminded_of_once_and_ordered_with_one_click(): void
    {
        $this->buy();
        $subscription = ProductSubscription::sole();
        $this->assertSame(['2027-02-28', 2, 1], [$subscription->next_on->toDateString(), $subscription->qty, $subscription->repeat_months]);
        $this->run_('2027-02-27');
        Mail::assertNotQueued(ReorderReminder::class);
        $this->run_('2027-02-28');
        $this->run_('2027-02-28');
        $this->run_('2027-03-01');
        Mail::assertQueued(ReorderReminder::class, 1);
        Mail::assertQueued(ReorderReminder::class, fn ($mail) => $mail->hasTo('omar@shopper.test') && $mail->assertSeeInHtml($this->url("reorder/{$subscription->token}"))->assertSeeInHtml("subscription/{$subscription->token}/stop")->assertDontSeeInHtml('GetShopyze'));
        $this->assertSame(['2027-03-28', 1], [$subscription->fresh()->next_on->toDateString(), $subscription->fresh()->reminders]);

        $this->travelTo('2027-03-05 09:00:00');
        $this->flushSession();
        $this->get($this->url("reorder/{$subscription->token}"))->assertRedirect($this->url('checkout'));
        $this->get($this->url('checkout'))->assertSee('omar@shopper.test')->assertSee('Coffee')->assertSee('Qty: 2');
        $this->place();
        $this->assertSame([2, '2027-04-05', 0], [Order::count(), $subscription->fresh()->next_on->toDateString(), $subscription->fresh()->reminders]);
        $this->get($this->url('reorder/nonsense'))->assertNotFound();
    }

    public function test_it_ends_after_three_emails_without_an_order(): void
    {
        $this->buy();
        foreach (['2027-02-28', '2027-03-28', '2027-04-28', '2027-05-28', '2027-06-28'] as $day) {
            $this->run_($day);
        }
        Mail::assertQueued(ReorderReminder::class, 3);
        $this->assertNotNull(ProductSubscription::sole()->cancelled_at);
        // Bought again after all.
        $this->buy();
        $this->assertSame([null, '2027-07-28'], [ProductSubscription::sole()->cancelled_at, ProductSubscription::sole()->next_on->toDateString()]);
    }

    public function test_nobody_is_reminded_of_what_cannot_be_bought_or_was_cancelled(): void
    {
        $this->buy();
        $this->product->update(['stock_qty' => 0]);
        $this->run_('2027-02-28');
        Mail::assertNotQueued(ReorderReminder::class);
        $this->get($this->url('reorder/' . ProductSubscription::sole()->token))->assertRedirect(rtrim($this->url('/'), '/'))->assertSessionHas('error');
        OrderStatus::change(Order::sole(), 'cancelled');
        $this->product->update(['stock_qty' => 5]);
        $this->run_('2027-03-02');
        Mail::assertNotQueued(ReorderReminder::class);
        OrderStatus::change(Order::sole(), 'processing');
        $this->run_('2027-03-10');
        Mail::assertQueued(ReorderReminder::class, 1);
    }

    public function test_the_customer_skips_and_pauses(): void
    {
        $this->buy();
        $subscription = ProductSubscription::sole();
        $path = "account/subscriptions/{$subscription->id}";
        $this->post($this->url("{$path}/skip"))->assertRedirect($this->url('login'));
        $this->actingAs(Customer::create(['name' => 'Eve', 'email' => 'eve@shopper.test', 'password' => 'password1']), 'customer')->post($this->url("{$path}/pause"))->assertNotFound();

        $this->actingAs($subscription->customer, 'customer');
        foreach ([1, 2] as $click) {
            $this->post($this->url("{$path}/skip"), ['next_on' => '2027-02-28'])->assertSessionHas('success');
        }
        $this->assertSame(['2027-03-28', 0], [$subscription->fresh()->next_on->toDateString(), $subscription->fresh()->reminders]);
        $this->run_('2027-02-28');
        Mail::assertNotQueued(ReorderReminder::class);

        $this->post($this->url("{$path}/pause"));
        $this->run_('2027-05-01');
        Mail::assertNotQueued(ReorderReminder::class);
        $this->get($this->url('account'))->assertSee('paused, no reminders')->assertSee('Resume')->assertDontSee('Skip the next order');
        $this->asOwner()->get($this->url('admin/subscriptions'))->assertSee('Paused');
        $this->post($this->url("{$path}/resume"));
        $this->assertSame(['2027-05-02', null], [$subscription->fresh()->next_on->toDateString(), $subscription->fresh()->paused_at]);
        $this->run_('2027-05-02');
        Mail::assertQueued(ReorderReminder::class, 1);
    }

    public function test_the_customer_changes_the_rhythm_where_the_store_allows_it(): void
    {
        $this->buy();
        $subscription = ProductSubscription::sole();
        $url = $this->url("account/subscriptions/{$subscription->id}/rhythm");
        $this->actingAs($subscription->customer, 'customer')->put($url, ['repeat_months' => 3])->assertForbidden();
        $this->asOwner()->put($this->url("admin/products/{$this->product->id}"), ['product_type' => 'physical', 'name' => 'Coffee', 'sku' => 'C', 'price' => 5, 'stock_qty' => 50, 'category_id' => $this->product->category_id, 'status' => 'active', 'repeat_months' => 1, 'repeat_is_flexible' => 1])->assertSessionHasNoErrors();
        $this->get($this->url('account'))->assertSee('Every 3 months');
        $this->put($url, ['repeat_months' => 7])->assertSessionHasErrors('repeat_months');
        $this->put($url, ['repeat_months' => 3])->assertSessionHas('success');
        $this->assertSame([3, '2027-04-30'], [$subscription->fresh()->repeat_months, $subscription->fresh()->next_on->toDateString()]);
        // It stays with the next order.
        $this->travelTo('2027-02-10 08:00:00');
        $this->buy();
        $this->assertSame([3, '2027-05-10'], [$subscription->fresh()->repeat_months, $subscription->fresh()->next_on->toDateString()]);
        $this->travelTo('2027-04-01 08:00:00');
        $this->put($url, ['repeat_months' => 1]);
        $this->assertSame('2027-04-02', $subscription->fresh()->next_on->toDateString());
    }

    public function test_the_customer_and_the_store_can_cancel(): void
    {
        $this->buy();
        $subscription = ProductSubscription::sole();
        $this->asOwner()->get($this->url('admin/subscriptions'))->assertOk()->assertSee('Coffee × 2')->assertSee('Feb 28, 2027')->assertSee('omar@shopper.test');
        $this->actingAs(Customer::where('email', 'omar@shopper.test')->sole(), 'customer')->get($this->url('account'))->assertSee('Your Subscriptions')->assertSee('next order Feb 28, 2027');
        $stop = $this->url("subscription/{$subscription->token}/stop");
        $this->get($stop)->assertOk()->assertSee('Stop reminding me');
        $this->assertTrue($subscription->fresh()->isActive());
        $this->post($stop)->assertRedirect($stop);
        $this->get($stop)->assertSee('No more reminders');
        $this->run_('2027-02-28');
        Mail::assertNotQueued(ReorderReminder::class);

        $subscription->update(['cancelled_at' => null]);
        $this->asOwner()->delete($this->url("admin/subscriptions/{$subscription->id}"))->assertSessionHas('success');
        $this->get($this->url('admin/subscriptions'))->assertDontSee('Coffee × 2');
        $this->get($this->url('admin/subscriptions?status=ended'))->assertSee('Coffee × 2');
    }
}
