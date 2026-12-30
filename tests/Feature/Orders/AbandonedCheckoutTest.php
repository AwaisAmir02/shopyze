<?php

namespace Tests\Feature\Orders;

use App\Mail\Orders\CheckoutReminder;
use App\Models\AbandonedCheckout;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

class AbandonedCheckoutTest extends StoreTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 50, 'price' => 20]);
        ShippingMethod::firstOrCreate(['name' => 'Standard'], ['cost' => 5, 'estimated_days' => '3 days']);
    }

    /** A shopper fills a bag, gives an email and leaves. */
    private function leave(string $email = 'sana@shopper.test', int $qty = 2): AbandonedCheckout
    {
        $this->newBrowser();
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => $qty]);
        $this->postJson($this->url('checkout/contact'), ['email' => $email])->assertNoContent();

        return AbandonedCheckout::latest('id')->firstOrFail();
    }

    private function newBrowser(): void
    {
        $this->flushSession();
        auth()->forgetGuards();
    }

    private function place(string $email = 'sana@shopper.test')
    {
        return $this->post($this->url('checkout/place'), ['email' => $email, 'name' => 'Sana', 'phone' => '0300', 'address' => 'Mall Road', 'country_code' => 'US', 'shipping_method_id' => ShippingMethod::first()->id]);
    }

    private function remind(AbandonedCheckout $row)
    {
        return $this->asOwner()->post($this->url("admin/abandoned-checkouts/{$row->id}/remind"));
    }

    public function test_a_bag_is_kept_with_its_email_and_listed_once_it_is_stale(): void
    {
        $row = $this->leave(' Sana@Shopper.test ');
        $this->assertSame(['sana@shopper.test', '40.00', 'USD', 2], [$row->email, $row->value, $row->currency_code, array_values($row->cart)[0]['qty']]);

        // The row follows the bag, and the page remembers the email.
        $this->post($this->url('cart/update'), ['cart_key' => array_key_first($row->cart), 'qty' => 3]);
        $this->assertSame('60.00', $row->fresh()->value);
        $this->get($this->url('checkout'))->assertSee('value="sana@shopper.test"', false)->assertSee('we may email you a reminder');
        $this->assertSame(1, AbandonedCheckout::count());

        $this->asOwner()->get($this->url('admin/abandoned-checkouts'))->assertDontSee('sana@shopper.test');
        $this->remind($row)->assertSessionHas('error');
        $this->travel(61)->minutes();
        $this->get($this->url('admin/abandoned-checkouts'))->assertSee('sana@shopper.test')->assertSee('$60.00')->assertSee('1 hour ago')->assertSee('3 × ' . $this->product->name)->assertSee('Send reminder');
    }

    public function test_without_an_email_or_with_an_emptied_bag_nothing_is_kept(): void
    {
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 1]);
        $this->get($this->url('checkout'))->assertOk();
        $this->postJson($this->url('checkout/contact'), ['email' => 'nope'])->assertJsonValidationErrors('email');
        $this->assertSame(0, AbandonedCheckout::count());

        $row = $this->leave();
        $this->post($this->url('cart/remove'), ['cart_key' => array_key_first($row->cart)]);
        $this->assertSame(0, AbandonedCheckout::count());
    }

    public function test_a_signed_in_customer_only_has_to_open_checkout(): void
    {
        $customer = Customer::create(['name' => 'Bilal', 'email' => 'bilal@shopper.test', 'password' => 'password']);
        $this->actingAs($customer, 'customer')->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 1]);
        $this->get($this->url('checkout'))->assertOk();
        $this->assertSame('bilal@shopper.test', AbandonedCheckout::sole()->email);
    }

    public function test_ordering_ends_it_also_on_another_device(): void
    {
        $this->leave();
        $this->place()->assertSessionHasNoErrors();
        $this->assertSame(0, AbandonedCheckout::count());

        $this->leave();
        $this->newBrowser();
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 1]);
        $this->place('SANA@shopper.test')->assertSessionHasNoErrors();
        $this->assertSame([2, 0], [Order::count(), AbandonedCheckout::count()]);
        // Two bags of one person: the newest is the one to remind of.
        $this->leave();
        $this->leave(qty: 5);
        $this->assertSame('100.00', AbandonedCheckout::sole()->value);
    }

    public function test_the_reminder_brings_the_bag_back_at_todays_prices(): void
    {
        $row = $this->leave(qty: 4);
        $this->travel(2)->hours();
        $this->remind($row)->assertSessionHas('success');
        $url = null;
        Mail::assertQueued(CheckoutReminder::class, function ($mail) use (&$url) {
            $url = $mail->url;
            $mail->assertSeeInHtml($this->product->name)->assertSeeInHtml('$80.00')->assertSeeInHtml('Acme')->assertDontSeeInHtml('GetShopyze');

            return $mail->hasTo('sana@shopper.test');
        });
        $this->assertSame($this->url("checkout/resume/{$row->token}"), $url);
        // Not again right away, and not for ever.
        $this->remind($row)->assertSessionHas('error');
        foreach ([1, 2] as $_) {
            $this->travel(25)->hours();
            $this->remind($row)->assertSessionHas('success');
        }
        $this->travel(25)->hours();
        $this->remind($row)->assertSessionHas('error');
        Mail::assertQueued(CheckoutReminder::class, 3);

        $this->product->update(['price' => 25, 'stock_qty' => 3]);
        $this->newBrowser();
        $this->get($url)->assertRedirect($this->url('checkout'));
        $this->get($this->url('checkout'))->assertSee('value="sana@shopper.test"', false)->assertSee('$75.00');
        $this->place()->assertSessionHasNoErrors();

        $row->refresh();
        $this->assertSame([Order::sole()->id, true], [$row->order_id, $row->recovered_at !== null]);
        $this->asOwner()->get($this->url('admin/abandoned-checkouts'))->assertSee('Ordered after a reminder')->assertSee(Order::sole()->order_number)->assertDontSee('Send reminder');
        $this->newBrowser();
        $this->get($url)->assertRedirect($this->url('cart'));
    }

    public function test_a_bag_that_is_gone_says_so(): void
    {
        $row = $this->leave();
        $this->product->update(['status' => 'inactive']);
        $this->newBrowser();
        $this->get($this->url("checkout/resume/{$row->token}"))->assertRedirect(rtrim($this->url('/'), '/'))->assertSessionHas('error');
        $this->get($this->url('checkout/resume/unknown'))->assertRedirect($this->url('cart'));
    }

    public function test_the_first_reminder_goes_out_by_itself_where_the_store_wants_it(): void
    {
        $run = function () {
            app()->forgetInstance('tenant');
            $this->artisan('checkouts:remind')->assertSuccessful();
            app()->instance('tenant', $this->tenant);
        };
        $row = $this->leave();
        $this->travel(61)->minutes();
        $run();
        Mail::assertNotQueued(CheckoutReminder::class);

        $this->asOwner()->put($this->url('admin/settings/checkout-reminder'), ['auto_checkout_reminder' => 1])->assertSessionHas('success');
        $this->get($this->url('admin/settings'))->assertSee('name="auto_checkout_reminder" value="1" checked', false);
        $fresh = $this->leave('new@shopper.test');
        $run();
        $run();
        Mail::assertQueued(CheckoutReminder::class, 1);
        Mail::assertQueued(CheckoutReminder::class, fn ($mail) => $mail->hasTo('sana@shopper.test') && $mail->url === $this->url("checkout/resume/{$row->token}"));
        $this->assertSame([1, 0], [$row->fresh()->reminders, $fresh->fresh()->reminders]);
        // The next one is the store's, a day later.
        $this->travel(25)->hours();
        $run();
        Mail::assertQueued(CheckoutReminder::class, 1);
        $this->remind($row->fresh())->assertSessionHas('success');
        Mail::assertQueued(CheckoutReminder::class, 2);
    }

    public function test_no_reminder_goes_by_itself_to_who_does_not_want_it_or_for_what_is_gone(): void
    {
        $this->tenant->update(['auto_checkout_reminder' => true]);
        Customer::create(['name' => 'Bilal', 'email' => 'bilal@shopper.test', 'password' => 'password'])->forceFill(['unsubscribed_at' => now()])->save();
        $this->leave('bilal@shopper.test');
        $old = $this->leave('old@shopper.test');
        $old->update(['last_active_at' => now()->subDays(2)]);
        $this->travel(61)->minutes();
        $this->artisan('checkouts:remind')->assertSuccessful();
        app()->instance('tenant', $this->tenant);
        $this->leave('sana@shopper.test');
        $this->product->update(['stock_qty' => 0]);
        $this->travel(61)->minutes();
        $this->artisan('checkouts:remind')->assertSuccessful();
        Mail::assertNotQueued(CheckoutReminder::class);
    }

    public function test_stores_dont_share_them_and_old_ones_are_forgotten(): void
    {
        $row = $this->leave();
        [$other, $owner] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $this->travel(2)->hours();
        $this->get($this->url("checkout/resume/{$row->token}", 'other'))->assertRedirect($this->url('cart', 'other'));
        $this->actingAs($owner, 'client')->post($this->url("admin/abandoned-checkouts/{$row->id}/remind", 'other'))->assertNotFound();
        $this->get($this->url('admin/abandoned-checkouts', 'other'))->assertDontSee('sana@shopper.test');
        app()->instance('tenant', $this->tenant);

        $this->artisan('checkouts:prune')->assertSuccessful();
        $this->assertSame(1, AbandonedCheckout::count());
        $this->travel(90)->days();
        $this->artisan('checkouts:prune')->assertSuccessful();
        $this->assertSame(0, AbandonedCheckout::count());
    }
}
