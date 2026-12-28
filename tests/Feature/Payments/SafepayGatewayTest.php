<?php

namespace Tests\Feature\Payments;

use App\Models\PaymentEvent;
use App\Models\ThemePurchase;
use App\Services\Payments\PaymentStatus;
use App\Services\Payments\SafepayGateway;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\StoreTestCase;

/** Buying a theme through Safepay. Its API is always faked: no test reaches the network. */
class SafepayGatewayTest extends StoreTestCase
{
    private const TRACKER = 'track_4f7d7e2d-ee05-44e3-81b7-6f6f2cca9727';
    private const SCREEN = 'admin/appearance/themes';

    /** What Safepay's API says about the payment. */
    private string $state = 'TRACKER_STARTED';
    private int $amount = 250050;
    private string $currency = 'PKR';

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.gateway' => 'safepay']);
        app(ThemeSales::class)->list(app(ThemeRegistry::class)->find('bold'), '2500.50', true);

        Http::preventStrayRequests();
        Http::fake([
            'sandbox.api.getsafepay.com/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => self::TRACKER, 'state' => 'TRACKER_STARTED']]]),
            'sandbox.api.getsafepay.com/client/passport/v1/token' => Http::response(['data' => 'tbt-token_a==']),
            'sandbox.api.getsafepay.com/reporter/api/v1/payments/*' => fn () => Http::response(['data' => ['tracker' => [
                'token' => self::TRACKER, 'state' => $this->state,
                'purchase_totals' => ['quote_amount' => ['currency' => $this->currency, 'amount' => $this->amount]],
            ]]]),
        ]);
    }

    private function buy()
    {
        return $this->asOwner()->post($this->url(self::SCREEN . '/bold/buy'));
    }

    private function purchase(): ThemePurchase
    {
        return ThemePurchase::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function comeBack()
    {
        return $this->asOwner()->get($this->url(self::SCREEN . "/purchases/{$this->purchase()->id}/return?tracker=" . self::TRACKER));
    }

    /** A webhook as in Safepay's docs (event version 2.0.0). */
    private function webhook(string $type, array $data = [], string $token = 'evt_1', ?string $signature = null)
    {
        $body = json_encode([
            'token' => $token, 'version' => '2.0.0', 'merchant_api_key' => 'sec_test', 'type' => $type, 'endpoint' => 'http://example.com',
            'data' => $data + [
                'tracker' => self::TRACKER, 'intent' => 'CYBERSOURCE', 'state' => 'TRACKER_ENDED', 'net' => 241000, 'fee' => 9050,
                'customer_email' => 'o@a.test', 'amount' => 250050, 'currency' => 'PKR', 'metadata' => ['source' => 'hosted'],
            ],
            'created_at' => ['seconds' => 1698754230, 'nanos' => 912705711],
        ], JSON_UNESCAPED_SLASHES);
        app()->forgetInstance('tenant'); // the central host has no store
        $response = $this->call('POST', 'http://localhost/webhooks/payments/safepay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SFPY_SIGNATURE' => $signature ?? hash_hmac('sha512', $body, 'test-webhook-secret'),
        ], $body);
        app()->instance('tenant', $this->tenant);

        return $response;
    }

    private function assertStatus(PaymentStatus $status): void
    {
        $this->assertSame($status, $this->purchase()->status);
        $this->assertSame($status !== PaymentStatus::Paid, isset(app(ThemeSales::class)->locked($this->tenant)['bold']));
    }

    public function test_buying_sends_the_owner_to_safepays_page(): void
    {
        $url = $this->buy()->assertRedirect()->headers->get('Location');
        $purchase = $this->purchase();
        $this->assertSame(['safepay', self::TRACKER, PaymentStatus::Pending], [$purchase->gateway, $purchase->gateway_reference, $purchase->status]);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://sandbox.api.getsafepay.com/order/payments/v3/'
            && $request->hasHeader('X-SFPY-MERCHANT-SECRET', 'test-secret')
            && $request['merchant_api_key'] === 'sec_test'
            && $request['amount'] === 250050 // paisa
            && $request['currency'] === 'PKR'
            && $request['mode'] === 'payment' && $request['intent'] === 'CYBERSOURCE'
            && $request['metadata']['source'] === 'hosted');

        $this->assertStringStartsWith('https://sandbox.api.getsafepay.com/embedded/?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $back = $this->url(self::SCREEN . "/purchases/{$purchase->id}/return");
        $this->assertSame([
            'tbt' => 'tbt-token_a==', 'tracker' => self::TRACKER, 'environment' => 'sandbox', 'source' => 'hosted',
            'redirect_url' => $back, 'cancel_url' => $back,
        ], $query);
        $this->assertStringNotContainsString('test-secret', $url);
    }

    public function test_production_uses_the_live_hosts(): void
    {
        config(['safepay.environment' => 'production']);
        Http::fake([
            'https://api.getsafepay.com/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => 'track_live']]]),
            'https://api.getsafepay.com/client/passport/v1/token' => Http::response(['data' => 'tbt']),
        ]);
        $checkout = app(SafepayGateway::class)->checkout('10.00', 'PKR', 'Bold theme', 'https://a.test/back');
        $this->assertStringStartsWith('https://getsafepay.com/embedded/?', $checkout->url);
        $this->assertStringContainsString('environment=production', $checkout->url);
    }

    public function test_coming_back_asks_safepay_whether_it_was_paid(): void
    {
        $this->buy();
        $this->comeBack()->assertSessionHas('info');
        $this->assertStatus(PaymentStatus::Pending);

        $this->state = 'TRACKER_ENDED';
        $this->comeBack()->assertSessionHas('success');
        $this->assertStatus(PaymentStatus::Paid);
    }

    public function test_every_tracker_state_has_a_meaning(): void
    {
        $meanings = [
            'TRACKER_STARTED' => 'pending', 'TRACKER_AUTHORIZED' => 'pending', 'TRACKER_ENROLLED' => 'pending', 'TRACKER_DISPUTED' => 'pending',
            'TRACKER_ENDED' => 'paid', 'TRACKER_PARTIAL_REFUND' => 'paid',
            'TRACKER_REFUNDED' => 'refunded', 'TRACKER_VOIDED' => 'refunded',
            'TRACKER_CANCELLED' => 'failed', 'TRACKER_EXPIRED' => 'failed', 'TRACKER_REVERSED' => 'failed',
        ];
        foreach ($meanings as $this->state => $status) {
            $result = app(SafepayGateway::class)->status(self::TRACKER);
            $this->assertSame([$status, '2500.50', 'PKR'], [$result->status->value, $result->amount, $result->currency], $this->state);
        }
    }

    public function test_a_signed_webhook_marks_the_purchase_paid_once(): void
    {
        $this->buy();
        $this->webhook('payment.succeeded')->assertOk();
        $this->assertStatus(PaymentStatus::Paid);
        $this->webhook('payment.succeeded')->assertOk();

        $event = PaymentEvent::sole();
        $this->assertSame(['safepay', 'evt_1', 'payment.succeeded'], [$event->gateway, $event->event_id, $event->type]);
        $this->assertNotNull($event->processed_at);
    }

    public function test_a_wrong_or_missing_signature_is_refused(): void
    {
        $this->buy();
        foreach (['', 'forged', hash_hmac('sha512', 'another body', 'test-webhook-secret'), hash_hmac('sha256', '{}', 'test-webhook-secret')] as $signature) {
            $this->webhook('payment.succeeded', [], 'evt_1', $signature)->assertStatus(400);
        }

        // Without a secret nothing is accepted, not even a body signed with an empty one.
        config(['safepay.webhook_secret' => null]);
        $this->webhook('payment.succeeded')->assertStatus(400);

        $this->assertDatabaseCount('payment_events', 0);
        $this->assertStatus(PaymentStatus::Pending);
    }

    public function test_a_wrong_amount_does_not_unlock_the_theme(): void
    {
        $this->buy();
        $this->webhook('payment.succeeded', ['amount' => 100])->assertOk();
        $this->webhook('payment.succeeded', ['amount' => 2500], 'evt_2')->assertOk(); // rupees taken for paisa
        $this->webhook('payment.succeeded', ['currency' => 'USD'], 'evt_3')->assertOk();
        $this->assertStatus(PaymentStatus::Pending);
        $this->assertSame(3, PaymentEvent::whereNull('processed_at')->count());

        [$this->state, $this->amount] = ['TRACKER_ENDED', 100];
        $this->comeBack();
        $this->assertStatus(PaymentStatus::Pending);
    }

    public function test_a_second_attempt_on_the_same_payment_counts(): void
    {
        $this->buy();
        $failed = ['state' => 'TRACKER_ENROLLED', 'amount' => null, 'currency' => null, 'category' => 'PAYMENT_METHOD_ERROR', 'code' => 403];
        $this->webhook('payment.failed', $failed)->assertOk();
        $this->assertStatus(PaymentStatus::Failed);

        // The owner pays with another card, but that webhook never arrives.
        $this->state = 'TRACKER_ENDED';
        $this->artisan('themes:check-payments')->assertSuccessful();
        $this->assertStatus(PaymentStatus::Paid);

        $this->webhook('payment.failed', $failed, 'evt_late')->assertOk();
        $this->assertStatus(PaymentStatus::Paid);
    }

    public function test_other_events_are_recorded_and_change_nothing(): void
    {
        $this->buy();
        $this->webhook('authorization.succeeded', ['state' => 'TRACKER_AUTHORIZED'])->assertOk();
        $this->webhook('subscription.created', ['tracker' => null, 'id' => 'sub_1'], 'evt_2')->assertOk();
        $this->assertStatus(PaymentStatus::Pending);

        $this->webhook('payment.succeeded', [], 'evt_3');
        $this->webhook('payment.refunded', ['state' => 'TRACKER_REFUNDED', 'refund_amount' => 250050], 'evt_4')->assertOk();
        $this->assertStatus(PaymentStatus::Paid); // refunds are for the super admin to handle
        $this->assertNull(PaymentEvent::where('event_id', 'evt_4')->sole()->processed_at);
    }

    public function test_a_safepay_error_or_a_missing_key_is_a_message_not_a_crash(): void
    {
        config(['safepay.secret_key' => null]);
        $this->buy()->assertSessionHas('error');
        $this->assertStatus(PaymentStatus::Failed);
        Http::assertNothingSent();

        config(['safepay.secret_key' => 'test-secret', 'safepay.environment' => 'production']);
        Http::fake(['https://api.getsafepay.com/*' => Http::response(['status' => ['errors' => ['invalid key']]], 401)]);
        $this->buy()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('error');
        $this->assertStatus(PaymentStatus::Failed);
    }
}
