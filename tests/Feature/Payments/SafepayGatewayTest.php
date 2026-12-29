<?php

namespace Tests\Feature\Payments;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\PaymentEvent;
use App\Models\ThemePurchase;
use App\Services\Payments\PaymentStatus;
use App\Services\Payments\SafepayGateway;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Console\Scheduling\Schedule;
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
    /** Safepay's docs show the payment both in "data.tracker" and in "data". */
    private bool $nested = true;
    /** What it answers to a refund and a reversal: a new state, or an HTTP error status. */
    private string|int $refund = 'TRACKER_REFUNDED';
    private string|int $reversal = 'TRACKER_REVERSED';

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.gateway' => 'safepay']);
        app(ThemeSales::class)->list(app(ThemeRegistry::class)->find('bold'), '2500.50', true);

        Http::preventStrayRequests();
        Http::fake([
            'sandbox.api.getsafepay.com/order/payments/v3/' => Http::response(['data' => ['tracker' => ['token' => self::TRACKER, 'state' => 'TRACKER_STARTED']]]),
            'sandbox.api.getsafepay.com/client/passport/v1/token' => Http::response(['data' => 'tbt-token_a==']),
            'sandbox.api.getsafepay.com/reporter/api/v1/payments/*' => function () {
                $payment = [
                    'token' => self::TRACKER, 'state' => $this->state,
                    'purchase_totals' => ['quote_amount' => ['currency' => $this->currency, 'amount' => $this->amount]],
                    'attempts' => [['is_success' => false], ['authorization' => ['token' => 'auth_1'], 'is_success' => true]],
                ];

                return Http::response(['data' => $this->nested ? ['tracker' => $payment] : $payment]);
            },
            'sandbox.api.getsafepay.com/order/payments/v3/*/refund' => fn () => $this->answer($this->refund),
            'sandbox.api.getsafepay.com/order/payments/v3/*/reversal' => fn () => $this->answer($this->reversal),
        ]);
    }

    private function answer(string|int $answer)
    {
        return is_int($answer)
            ? Http::response(['data' => null, 'status' => ['errors' => ['refused by Safepay']]], $answer)
            : Http::response(['data' => ['tracker' => ['token' => self::TRACKER, 'state' => $this->state = $answer]]]);
    }

    /** Buy, pay and use the theme, then press Refund as the super admin. */
    private function buyAndUse(): void
    {
        $this->buy();
        $this->state = 'TRACKER_ENDED';
        $this->comeBack();
        $this->asOwner()->put($this->url(self::SCREEN . '/bold'));
        $this->assertSame('bold', $this->tenant->fresh()->theme);
    }

    private function pressRefund()
    {
        app()->forgetInstance('tenant');
        $admin = Admin::firstOrCreate(['email' => 'super@example.test'], ['name' => 'Super', 'password' => 'password']);
        $response = $this->actingAs($admin, 'admin')->post("http://localhost/admin/sales/{$this->purchase()->id}/refund");
        app()->instance('tenant', $this->tenant);

        return $response->assertRedirect('http://localhost/admin/sales');
    }

    /** @return list<string> the refund and reversal calls made */
    private function moneyCalls(): array
    {
        return Http::recorded(fn (Request $request) => preg_match('#/(refund|reversal)$#', $request->url()))
            ->map(fn ($pair) => basename($pair[0]->url()))->values()->all();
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
            'TRACKER_REFUNDED' => 'refunded', 'TRACKER_VOIDED' => 'refunded', 'TRACKER_REVERSED' => 'refunded',
            'TRACKER_CANCELLED' => 'failed', 'TRACKER_EXPIRED' => 'failed',
        ];
        foreach ([true, false] as $this->nested) {
            foreach ($meanings as $this->state => $status) {
                $result = app(SafepayGateway::class)->status(self::TRACKER);
                $this->assertSame([$status, '2500.50', 'PKR'], [$result->status->value, $result->amount, $result->currency], $this->state);
            }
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
        $this->artisan('payments:check')->assertSuccessful();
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
        $this->webhook('payment.refunded', ['state' => 'TRACKER_PARTIAL_REFUND', 'refund_amount' => 1000], 'evt_4')->assertOk();
        $this->webhook('void.succeeded', ['state' => 'TRACKER_VOIDED', 'void_type' => 'REFUND'], 'evt_5')->assertOk(); // a refund undone
        $this->assertStatus(PaymentStatus::Paid);
    }

    public function test_a_refund_made_in_safepays_dashboard_counts_here(): void
    {
        $this->buyAndUse();
        $this->webhook('payment.refunded', ['state' => 'TRACKER_REFUNDED', 'refund_amount' => 250050])->assertOk();
        $this->assertStatus(PaymentStatus::Refunded);
        $this->assertSame('classic', $this->tenant->fresh()->theme);
        $this->webhook('payment.succeeded', [], 'evt_late')->assertOk();
        $this->assertStatus(PaymentStatus::Refunded);
    }

    public function test_a_refund_in_safepays_dashboard_whose_webhook_got_lost_is_found_by_the_daily_check(): void
    {
        foreach (['TRACKER_REFUNDED', 'TRACKER_VOIDED', 'TRACKER_REVERSED'] as $givenBack) {
            $this->buyAndUse();
            $this->state = $givenBack;
            $this->artisan('payments:check')->assertSuccessful();
            $this->assertStatus(PaymentStatus::Paid); // the frequent check is about unpaid ones only

            $this->artisan('payments:check --paid --dry-run')->assertSuccessful();
            $this->assertStatus(PaymentStatus::Paid);
            $this->artisan('payments:check --paid')->assertSuccessful();
            $this->assertStatus(PaymentStatus::Refunded);
            $this->assertSame('classic', $this->tenant->fresh()->theme, $givenBack);

            $this->artisan('payments:check --paid')->expectsOutput('No paid purchases to check.')->assertSuccessful();
            $this->assertSame(1, ActivityLog::where('action', 'theme.refunded')->where('subject_id', $this->purchase()->id)->count());
            $this->purchase()->update(['gateway_reference' => null]); // Safepay is faked with one tracker
        }
    }

    public function test_the_daily_check_takes_nothing_away_without_a_full_refund(): void
    {
        $this->buyAndUse();
        foreach (['TRACKER_ENDED', 'TRACKER_PARTIAL_REFUND', 'TRACKER_DISPUTED', 'TRACKER_CANCELLED', 'TRACKER_EXPIRED', 'TRACKER_STARTED'] as $this->state) {
            $this->artisan('payments:check --paid')->assertSuccessful();
            $this->assertStatus(PaymentStatus::Paid);
        }
        $this->assertSame('bold', $this->tenant->fresh()->theme);

        // Safepay doesn't know it, or doesn't answer.
        $this->state = '';
        $this->artisan('payments:check --paid')->assertFailed();
        $this->assertStatus(PaymentStatus::Paid);
        $this->assertSame([], $this->moneyCalls());
    }

    public function test_the_daily_check_asks_once_a_day_and_only_while_a_refund_is_possible(): void
    {
        $this->buyAndUse();
        ThemePurchase::create(['tenant_id' => $this->tenant->id, 'tenant_slug' => 'acme', 'product_key' => 'boutique', 'price_paid' => 0, 'currency' => 'PKR', 'status' => PaymentStatus::Paid, 'gateway' => ThemePurchase::GATEWAY_EXISTING]);
        $asked = fn () => Http::recorded(fn (Request $request) => str_contains($request->url(), '/reporter/'))->count();
        $before = $asked();
        $this->artisan('payments:check')->assertSuccessful();
        $this->assertSame($before, $asked());
        $this->travel(90)->days(); // the last day of a card refund
        $this->artisan('payments:check --paid')->assertSuccessful();
        $this->assertSame($before + 1, $asked(), 'the paid one, not the free one');
        $this->travel(11)->days();
        $this->artisan('payments:check --paid')->assertSuccessful();
        $this->assertSame($before + 1, $asked());

        $schedule = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command, 'payments:check'))
            ->mapWithKeys(fn ($event) => [trim(strstr($event->command, 'payments:check')) => $event->expression])->all();
        $check = collect(app(Schedule::class)->events())->first(fn ($event) => str_ends_with($event->command, 'payments:check'));
        $this->assertSame([true, 30], [$check->withoutOverlapping, $check->expiresAt], 'a killed run blocks the next ones for minutes, not a day');
        $this->assertSame(['payments:check' => '*/10 * * * *', 'payments:check --paid' => '0 4 * * *'], $schedule);
    }

    public function test_the_super_admin_refunds_through_safepay(): void
    {
        $this->buyAndUse();
        $this->pressRefund()->assertSessionHas('success');
        $this->assertStatus(PaymentStatus::Refunded);
        $this->assertSame('classic', $this->tenant->fresh()->theme);
        $this->assertSame(['refund'], $this->moneyCalls());
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), self::TRACKER . '/refund')
            && $request->data() === ['currency' => 'PKR', 'amount' => 250050]
            && $request->hasHeader('Authorization', 'Bearer tbt-token_a=='));
    }

    public function test_a_payment_not_yet_settled_is_reversed_instead(): void
    {
        $this->buyAndUse();
        $this->refund = 400;
        $this->pressRefund()->assertSessionHas('success');
        $this->assertStatus(PaymentStatus::Refunded);
        $this->assertSame(['refund', 'reversal'], $this->moneyCalls());
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/reversal') && $request->data() === ['authorization' => 'auth_1']);
    }

    public function test_a_refused_refund_says_why_and_changes_nothing(): void
    {
        $this->buyAndUse();
        [$this->refund, $this->reversal] = [400, 422];
        $this->pressRefund()->assertSessionHas('error', fn ($message) => str_contains($message, 'refused by Safepay') && str_contains($message, '90 days'));
        $this->assertStatus(PaymentStatus::Paid);
        $this->assertSame('bold', $this->tenant->fresh()->theme);

        $this->state = 'TRACKER_PARTIAL_REFUND';
        $this->pressRefund()->assertSessionHas('error', fn ($message) => str_contains($message, 'Part of this payment'));
        $this->assertSame(['refund', 'reversal'], $this->moneyCalls()); // no further tries
    }

    public function test_an_unclear_answer_is_never_followed_by_a_second_refund(): void
    {
        $this->buyAndUse();
        $this->refund = 502;
        $this->pressRefund()->assertSessionHas('error', fn ($message) => str_contains($message, 'no clear answer'));
        $this->assertStatus(PaymentStatus::Paid);
        $this->assertSame(['refund'], $this->moneyCalls()); // no reversal on top of a refund that may have worked

        $this->state = 'TRACKER_REFUNDED'; // it had worked
        $this->pressRefund()->assertSessionHas('success');
        $this->assertStatus(PaymentStatus::Refunded);
        $this->assertSame(['refund'], $this->moneyCalls());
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
