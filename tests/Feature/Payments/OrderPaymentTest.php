<?php

namespace Tests\Feature\Payments;

use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Tenant;
use App\Services\Orders\OrderStatus;
use App\Services\Payments\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

/** Shoppers paying the store through its own Safepay account. The API is always faked. */
class OrderPaymentTest extends StoreTestCase
{
    private const KEYS = ['environment' => 'production', 'api_key' => 'sec_store', 'secret_key' => 'store-secret', 'webhook_secret' => 'store-hook'];

    private Product $product;
    /** What Safepay says about any payment. */
    private string $state = 'TRACKER_STARTED';
    private int $amount = 0;
    private string|int $refund = 'TRACKER_PARTIAL_REFUND';
    private int $token = 200;
    private int $trackers = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::doesntHave('variants')->firstOrFail();
        $this->product->update(['stock_qty' => 5, 'price' => 100]);
        ShippingMethod::query()->update(['cost' => 0]);
        config(['safepay.secret_key' => 'platform-secret', 'safepay.webhook_secret' => 'platform-hook']);

        Http::preventStrayRequests();
        Http::fake([
            '*/order/payments/v3/' => fn () => Http::response(['data' => ['tracker' => ['token' => 'track_' . ++$this->trackers]]]),
            '*/client/passport/v1/token' => fn () => Http::response(['data' => 'tbt'], $this->token),
            '*/reporter/api/v1/payments/*' => fn () => Http::response(['data' => ['state' => $this->state, 'purchase_totals' => ['quote_amount' => ['currency' => 'USD', 'amount' => $this->amount]]]]),
            '*/refund' => fn () => is_int($this->refund) ? Http::response(['status' => ['errors' => ['not settled']]], $this->refund) : Http::response(['data' => ['tracker' => ['state' => $this->refund]]]),
        ]);
    }

    private function setUpKeys(array $change = []): void
    {
        $this->tenant->forceFill(['payment_keys' => $change + self::KEYS])->save();
    }

    private function checkout(string $payment = 'online')
    {
        auth('client')->forgetUser();
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 2]);

        return $this->post($this->url('checkout/place'), ['email' => 'omar@shopper.test', 'name' => 'Omar', 'phone' => '0300', 'address' => 'Mall Road', 'country_code' => 'PK',
            'shipping_method_id' => ShippingMethod::first()->id, 'payment' => $payment]);
    }

    private function webhook(string $type, string $state, string $reference = 'track_1', int $amount = 20000, string $secret = 'store-hook', ?int $store = null)
    {
        $body = json_encode(['token' => 'evt_' . $type . $reference, 'type' => $type, 'data' => ['tracker' => $reference, 'state' => $state, 'amount' => $amount, 'currency' => 'USD']]);
        app()->forgetInstance('tenant');
        $response = $this->call('POST', 'http://localhost/webhooks/stores/' . ($store ?? $this->tenant->id) . '/payments', [], [], [], ['HTTP_X_SFPY_SIGNATURE' => hash_hmac('sha512', $body, $secret), 'CONTENT_TYPE' => 'application/json'], $body);
        app()->instance('tenant', $this->tenant);

        return $response;
    }

    public function test_without_keys_only_cash_is_offered(): void
    {
        $this->post($this->url('cart/add'), ['product_id' => $this->product->id, 'qty' => 1]);
        $this->get($this->url('checkout'))->assertOk()->assertSee('Cash on Delivery')->assertDontSee('Pay online now');
        $this->checkout()->assertSessionHasErrors('payment');
        $this->assertSame(0, Order::count());
    }

    public function test_sandbox_keys_are_for_the_team_only(): void
    {
        $this->setUpKeys(['environment' => 'sandbox']);
        $this->checkout()->assertSessionHasErrors('payment');
        $this->asOwner()->get($this->url('checkout'))->assertSee('Pay online now')->assertSee('Test mode');
    }

    public function test_the_footer_shows_only_what_the_store_takes(): void
    {
        $footer = fn () => explode('<footer', $this->get($this->url('/'))->assertOk()->getContent())[1];
        $shows = fn () => array_values(array_filter(['COD', 'VISA', 'MC', 'JazzCash', 'Easypaisa'], fn ($icon) => str_contains($footer(), ">{$icon}<")));
        $this->assertSame(['COD'], $shows());
        // Shoppers can't pay with test keys.
        $this->setUpKeys(['environment' => 'sandbox']);
        $this->assertSame(['COD'], $shows());
        $this->setUpKeys();
        $this->assertSame(['COD', 'VISA', 'MC'], $shows());
    }

    public function test_an_order_is_paid_by_the_signed_webhook_only(): void
    {
        $this->setUpKeys();
        $location = $this->checkout()->headers->get('Location');
        $this->assertStringStartsWith('https://getsafepay.com/embedded/?', $location);
        $order = Order::sole();
        $this->assertSame(['pending', 'online', 3], [$order->payment_status, $order->payment_method, $this->product->fresh()->stock_qty]);
        $this->assertStringContainsString(urlencode("checkout/paid/{$order->order_number}"), $location);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/order/payments/v3/') && $r['amount'] === 20000 && $r['merchant_api_key'] === 'sec_store' && $r->hasHeader('X-SFPY-MERCHANT-SECRET', 'store-secret'));
        Mail::assertNotQueued(OrderPlaced::class);
        Mail::assertNotQueued(NewOrder::class);
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertRedirect($this->url("checkout/pay/{$order->order_number}"));
        $this->get($this->url("checkout/paid/{$order->order_number}"))->assertRedirect($this->url("checkout/pay/{$order->order_number}"));
        $this->get($this->url("checkout/pay/{$order->order_number}"))->assertOk()->assertSee('not paid yet');

        $this->webhook('payment.succeeded', 'TRACKER_ENDED', secret: 'platform-hook')->assertStatus(400);
        [$other] = $this->makeStore('other');
        $other->forceFill(['payment_keys' => ['webhook_secret' => 'other-hook'] + self::KEYS])->save();
        $this->webhook('payment.succeeded', 'TRACKER_ENDED', secret: 'other-hook', store: $other->id)->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);
        DB::table('payment_events')->delete();

        $this->webhook('payment.succeeded', 'TRACKER_ENDED')->assertOk();
        $this->webhook('payment.succeeded', 'TRACKER_ENDED')->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        Mail::assertQueued(OrderPlaced::class, 1);
        Mail::assertQueued(NewOrder::class, 1);
        Mail::assertQueued(OrderPlaced::class, fn ($mail) => (bool) $mail->assertSeeInHtml('We received your online payment')->assertDontSeeInHtml('Cash on Delivery'));
        $this->get($this->url("checkout/confirmation/{$order->order_number}"))->assertOk()->assertSee('Amount Paid');
    }

    public function test_the_wrong_amount_or_a_second_payment_is_shown_to_the_store(): void
    {
        $this->setUpKeys();
        $this->checkout();
        $order = Order::sole();
        $this->webhook('payment.succeeded', 'TRACKER_ENDED', amount: 100);
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->asOwner()->get($this->url("admin/orders/{$order->id}"))->assertOk()->assertSee('was paid instead of');

        auth('client')->forgetUser();
        $this->post($this->url("checkout/pay/{$order->order_number}"))->assertRedirectContains('track_2');
        $this->webhook('payment.succeeded', 'TRACKER_ENDED', 'track_2');
        $this->assertSame(['paid', null], [$order->fresh()->payment_status, OrderPayment::where('reference', 'track_2')->value('problem')]);
    }

    public function test_coming_back_confirms_it_and_cash_can_be_chosen_instead(): void
    {
        $this->setUpKeys();
        $this->checkout();
        [$this->state, $this->amount] = ['TRACKER_ENDED', 20000];
        $paid = Order::sole();
        $this->get($this->url("checkout/paid/{$paid->order_number}"))->assertRedirect($this->url("checkout/confirmation/{$paid->order_number}"));
        $this->assertSame('paid', $paid->fresh()->payment_status);

        $this->state = 'TRACKER_STARTED';
        $this->checkout();
        $order = Order::latest('id')->first();
        $this->post($this->url("checkout/pay/{$order->order_number}/cash"))->assertRedirect($this->url("checkout/confirmation/{$order->order_number}"));
        $this->assertSame([null, 'pending'], [$order->fresh()->payment_method, $order->fresh()->payment_status]);
        Mail::assertQueued(NewOrder::class, 2);
        $this->flushSession();
        $this->get($this->url("checkout/pay/{$order->order_number}"))->assertNotFound();
    }

    public function test_the_store_can_take_cash_for_it_but_not_undo_an_online_payment(): void
    {
        $this->setUpKeys();
        $this->checkout();
        $this->checkout();
        [$cash, $online] = Order::orderBy('id')->get()->all();
        $this->webhook('payment.succeeded', 'TRACKER_ENDED', 'track_2');

        $this->asOwner()->patch($this->url("admin/orders/{$cash->id}/paid"))->assertSessionHas('success');
        $this->assertSame(['paid', null], [$cash->fresh()->payment_status, $cash->fresh()->payment_method]);
        $this->put($this->url("admin/orders/{$online->id}"), ['status' => 'processing', 'payment_status' => 'pending'])->assertSessionHas('error');
        $this->assertSame(['paid', 'processing'], [$online->fresh()->payment_status, $online->fresh()->status]);
    }

    public function test_unpaid_orders_are_cancelled_and_a_late_payment_takes_them_up_again(): void
    {
        $this->setUpKeys();
        $this->checkout();
        $order = Order::sole();
        $check = function () {
            app()->forgetInstance('tenant');
            $this->artisan('orders:check-payments')->assertSuccessful();
            app()->instance('tenant', $this->tenant);
        };
        $check();
        $this->assertSame('pending', $order->fresh()->status);
        $this->travel(3)->hours();
        $check();
        $this->assertSame(['cancelled', 5], [$order->fresh()->status, $this->product->fresh()->stock_qty]);

        $this->webhook('payment.succeeded', 'TRACKER_ENDED');
        $this->assertSame(['pending', 'paid', 3], [$order->fresh()->status, $order->fresh()->payment_status, $this->product->fresh()->stock_qty]);
    }

    public function test_a_payment_for_a_cancelled_order_whose_goods_are_gone_can_be_given_back(): void
    {
        $this->setUpKeys();
        $this->checkout();
        $order = Order::sole();
        OrderStatus::change($order, 'cancelled');
        $this->product->update(['stock_qty' => 0]);
        $this->webhook('payment.succeeded', 'TRACKER_ENDED');
        $this->assertSame(['cancelled', 'paid'], [$order->fresh()->status, $order->fresh()->payment_status]);
        $this->asOwner()->get($this->url("admin/orders/{$order->id}"))->assertSee('paid after the order was cancelled');

        [$this->state, $this->refund] = ['TRACKER_ENDED', 'TRACKER_REFUNDED'];
        $this->patch($this->url("admin/orders/{$order->id}/refund"))->assertSessionHas('success');
        $this->patch($this->url("admin/orders/{$order->id}/refund"))->assertSessionHas('error');
        $this->assertSame(['200.00', PaymentStatus::Refunded], [$order->fresh()->refunded_amount, OrderPayment::sole()->status]);
        // Safepay then reports the refund we made: it isn't counted twice.
        $this->webhook('payment.refunded', 'TRACKER_REFUNDED');
        $this->assertSame('200.00', $order->fresh()->refunded_amount);
    }

    public function test_a_return_refunds_part_of_it_at_safepay(): void
    {
        $this->setUpKeys();
        $this->checkout();
        $this->webhook('payment.succeeded', 'TRACKER_ENDED');
        $order = Order::sole();
        $this->asOwner()->post($this->url("admin/orders/{$order->id}/returns"), ['items' => [$order->items()->first()->id => 1], 'reason' => 'x']);
        $return = $order->returns()->first();
        $this->patch($this->url("admin/returns/{$return->id}/answer"), ['answer' => 'approve']);
        [$this->state, $this->refund] = ['TRACKER_ENDED', 400];

        $url = $this->url("admin/returns/{$return->id}/refund");
        $this->patch($url, ['refund_amount' => 100])->assertSessionHasErrors('refund_amount');
        $this->assertSame(['0.00', 'approved'], [$order->fresh()->refunded_amount, $return->fresh()->status]);

        $this->refund = 'TRACKER_PARTIAL_REFUND';
        $this->patch($url, ['refund_amount' => 100])->assertSessionHasNoErrors();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'track_1/refund') && $r['amount'] === 10000);
        $this->assertSame(['100.00', '100.00', PaymentStatus::Paid], [$order->fresh()->refunded_amount, OrderPayment::sole()->refunded_amount, OrderPayment::sole()->status]);
        // The rest is refunded in the dashboard.
        $this->webhook('payment.refunded', 'TRACKER_REFUNDED');
        $this->assertSame(['200.00', PaymentStatus::Refunded], [$order->fresh()->refunded_amount, OrderPayment::sole()->status]);
    }

    public function test_the_owner_saves_the_keys_and_nobody_sees_them_again(): void
    {
        $url = $this->url('admin/settings/payments');
        $this->actingAs($this->makeStaff(), 'client')->put($url, self::KEYS)->assertForbidden();
        $this->asOwner()->put($url, ['secret_key' => ''] + self::KEYS)->assertSessionHasErrors('secret_key');
        $this->token = 401;
        $this->put($url, self::KEYS)->assertSessionHasErrors('secret_key');
        $this->assertNull($this->tenant->fresh()->payment_keys);
        $this->token = 200;
        $this->put($url, self::KEYS)->assertSessionHasNoErrors();
        $this->assertSame('store-secret', $this->tenant->fresh()->payment_keys['secret_key']);
        $this->assertStringNotContainsString('store-secret', (string) DB::table('tenants')->where('id', $this->tenant->id)->value('payment_keys'));
        $this->assertStringNotContainsString('payment_keys', Tenant::find($this->tenant->id)->toJson());
        $this->get($url)->assertOk()->assertDontSee('store-secret')->assertDontSee('store-hook')->assertSee("webhooks/stores/{$this->tenant->id}/payments");
        $this->put($url, ['environment' => 'production', 'api_key' => 'sec_new'])->assertSessionHasNoErrors();
        $this->assertSame(['sec_new', 'store-secret'], [$this->tenant->fresh()->payment_keys['api_key'], $this->tenant->fresh()->payment_keys['secret_key']]);
        $this->put($url, ['environment' => 'sandbox'])->assertSessionHasErrors('environment');
        $this->delete($url);
        $this->assertNull($this->tenant->fresh()->payment_keys);
    }
}
