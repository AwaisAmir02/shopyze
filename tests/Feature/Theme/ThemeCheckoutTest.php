<?php

namespace Tests\Feature\Theme;

use App\Models\ActivityLog;
use App\Models\ClientUser;
use App\Models\PaymentEvent;
use App\Models\ThemePurchase;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentStatus;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Console\Scheduling\Schedule;
use Tests\Support\StoreTestCase;

class ThemeCheckoutTest extends StoreTestCase
{
    private const SCREEN = 'admin/appearance/themes';

    protected function setUp(): void
    {
        parent::setUp();
        app(ThemeSales::class)->list(app(ThemeRegistry::class)->find('bold'), '2500', true);
    }

    private function buy(string $outcome = 'paid', string $theme = 'bold')
    {
        config(['payments.fake_outcome' => $outcome]);

        return $this->asOwner()->post($this->url(self::SCREEN . "/{$theme}/buy"));
    }

    /** Buy, without coming back from the gateway. */
    private function pendingPurchase(): ThemePurchase
    {
        $this->buy('pending')->assertRedirect();

        return $this->latest();
    }

    private function latest(): ThemePurchase
    {
        return ThemePurchase::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function returnUrl(ThemePurchase $purchase): string
    {
        return $this->url(self::SCREEN . "/purchases/{$purchase->id}/return");
    }

    /** A webhook call for a purchase, as the gateway would send it. */
    private function webhook(ThemePurchase $purchase, array $event = [], ?string $signature = null, string $url = 'http://localhost/webhooks/payments/fake')
    {
        $body = json_encode($event + [
            'id' => 'evt_1', 'type' => 'payment.updated', 'reference' => $purchase->gateway_reference,
            'status' => 'paid', 'amount' => '2500.00', 'currency' => 'PKR',
        ]);
        app()->forgetInstance('tenant'); // the central host has no store
        $response = $this->call('POST', $url, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_FAKE_SIGNATURE' => $signature ?? app(FakeGateway::class)->sign($body),
        ], $body);
        app()->instance('tenant', $this->tenant);

        return $response;
    }

    private function assertLocked(bool $locked): void
    {
        $this->assertSame($locked, isset(app(ThemeSales::class)->locked($this->tenant)['bold']));
    }

    public function test_buying_a_theme_from_start_to_use(): void
    {
        $response = $this->buy();
        $purchase = $this->latest();
        $this->assertSame(
            [$this->tenant->id, 'acme', 'bold', '2500.00', 'PKR', PaymentStatus::Pending, 'fake'],
            [$purchase->tenant_id, $purchase->tenant_slug, $purchase->theme_key, $purchase->price_paid, $purchase->currency, $purchase->status, $purchase->gateway],
        );
        $this->assertNotNull($purchase->gateway_reference);
        $this->assertLocked(true); // paid at the gateway, but nothing has confirmed it here yet
        $response->assertRedirect($this->returnUrl($purchase));

        $this->asOwner()->get($this->returnUrl($purchase))->assertRedirect($this->url(self::SCREEN))->assertSessionHas('success');
        $this->assertSame(PaymentStatus::Paid, $purchase->fresh()->status);
        $this->assertSame('classic', $this->tenant->fresh()->theme); // the store changes only when the owner says so

        $this->asOwner()->put($this->url(self::SCREEN . '/bold'))->assertSessionHas('success');
        $this->assertSame('bold', $this->tenant->fresh()->theme);
    }

    public function test_a_purchase_is_logged_once_however_it_was_confirmed(): void
    {
        $logs = fn () => ActivityLog::withoutGlobalScopes()->where('action', 'theme.purchased')->orderBy('id')->get();

        // The owner comes back, and then the webhook and the scheduled check say the same.
        $this->buy();
        $purchase = $this->latest();
        $this->assertCount(0, $logs());
        $this->asOwner()->get($this->returnUrl($purchase));
        $this->webhook($purchase)->assertOk();
        $this->artisan('themes:check-payments');
        $log = $logs()->sole();
        $this->assertSame(
            ['acme bought the Bold theme for Rs 2,500.00', $this->tenant->id, ThemePurchase::class, $purchase->id, ClientUser::class],
            [$log->description, $log->tenant_id, $log->subject_type, (int) $log->subject_id, $log->causer_type],
        );

        // Only a webhook: no store is bound, and nobody is signed in.
        auth()->forgetGuards();
        $other = ThemePurchase::create($purchase->only('tenant_id', 'tenant_slug', 'theme_key', 'price_paid', 'currency', 'gateway') + ['status' => 'pending', 'gateway_reference' => 'fake_2']);
        $this->webhook($other, ['id' => 'evt_2', 'status' => 'failed'])->assertOk();
        $this->assertCount(1, $logs());
        $this->webhook($other, ['id' => 'evt_3'])->assertOk();
        $log = $logs()->last();
        $this->assertCount(2, $logs());
        $this->assertSame([$this->tenant->id, ThemePurchase::class, $other->id], [$log->tenant_id, $log->subject_type, (int) $log->subject_id]);
    }

    public function test_the_return_address_proves_nothing(): void
    {
        $purchase = $this->pendingPurchase();
        $this->asOwner()->get($this->returnUrl($purchase) . '?status=paid&paid=1')->assertRedirect()->assertSessionHas('info');
        $this->assertSame(PaymentStatus::Pending, $purchase->fresh()->status);
        $this->asOwner()->put($this->url(self::SCREEN . '/bold'))->assertSessionHas('error');
    }

    public function test_a_failed_payment_leaves_the_theme_locked_and_can_be_retried(): void
    {
        $this->buy('failed');
        $purchase = $this->latest();
        $this->asOwner()->get($this->returnUrl($purchase))->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Failed, $purchase->fresh()->status);
        $this->assertLocked(true);

        $this->buy();
        $this->asOwner()->get($this->returnUrl($this->latest()))->assertSessionHas('success');
        $this->assertLocked(false);
    }

    public function test_a_webhook_marks_the_purchase_and_a_replay_changes_nothing(): void
    {
        $purchase = $this->pendingPurchase();
        $this->webhook($purchase)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $purchase->fresh()->status);
        $this->assertLocked(false);
        $event = PaymentEvent::sole();
        $this->assertSame(['fake', 'evt_1', $purchase->gateway_reference], [$event->gateway, $event->event_id, $event->payload['reference']]);
        $this->assertNotNull($event->processed_at);

        $before = [$purchase->fresh()->getAttributes(), $event->getAttributes()];
        $this->travel(1)->hours();
        $this->webhook($purchase)->assertOk();
        $this->webhook($purchase, ['status' => 'failed'])->assertOk(); // the same event id
        $this->assertSame($before, [$purchase->fresh()->getAttributes(), PaymentEvent::sole()->getAttributes()]);
    }

    public function test_a_failed_webhook_and_events_out_of_order(): void
    {
        $purchase = $this->pendingPurchase();
        $this->webhook($purchase, ['status' => 'failed'])->assertOk();
        $this->assertSame(PaymentStatus::Failed, $purchase->fresh()->status);
        $this->assertLocked(true);

        // Paid on a second attempt; a late "failed" doesn't take the theme away.
        $this->webhook($purchase, ['id' => 'evt_2'])->assertOk();
        $this->webhook($purchase, ['id' => 'evt_3', 'status' => 'failed'])->assertOk();
        $this->assertSame(PaymentStatus::Paid, $purchase->fresh()->status);
    }

    public function test_a_webhook_that_is_not_the_gateways_is_refused(): void
    {
        $purchase = $this->pendingPurchase();
        $this->webhook($purchase, [], 'forged')->assertStatus(400);
        $this->webhook($purchase, [], '')->assertStatus(400);
        $this->webhook($purchase, ['status' => 'nonsense'])->assertStatus(400);
        $this->webhook($purchase, [], null, 'http://localhost/webhooks/payments/nope')->assertNotFound();
        $this->assertContains($this->webhook($purchase, [], null, $this->url('webhooks/payments/fake'))->status(), [404, 405]);
        $this->app['env'] = 'production';
        $this->webhook($purchase, [], 'forged')->assertNotFound();
        $this->app['env'] = 'testing';

        $this->assertDatabaseCount('payment_events', 0);
        $this->assertSame(PaymentStatus::Pending, $purchase->fresh()->status);
    }

    public function test_a_wrong_amount_or_unknown_payment_unlocks_nothing(): void
    {
        $purchase = $this->pendingPurchase();
        foreach ([['amount' => '1.00'], ['currency' => 'USD'], ['amount' => null], ['reference' => 'fake_other']] as $i => $event) {
            $this->webhook($purchase, $event + ['id' => "evt_{$i}"])->assertOk();
        }
        $this->assertSame(PaymentStatus::Pending, $purchase->fresh()->status);
        // On record, and visibly not applied.
        $this->assertSame(4, PaymentEvent::whereNull('processed_at')->count());

        app(FakeGateway::class)->record($purchase->gateway_reference, PaymentStatus::Paid, '1.00', 'PKR');
        $this->artisan('themes:check-payments');
        $this->assertSame(PaymentStatus::Pending, $purchase->fresh()->status);
    }

    public function test_the_scheduled_check_settles_purchases_without_a_webhook(): void
    {
        $paid = $this->pendingPurchase();
        $waiting = $this->pendingPurchase();
        $broken = $this->pendingPurchase();
        $broken->update(['gateway' => 'gone']);
        $gateway = app(FakeGateway::class);
        $gateway->record($paid->gateway_reference, PaymentStatus::Paid, '2500.00', 'PKR');

        $this->artisan('themes:check-payments --dry-run')->assertSuccessful();
        $this->assertSame(PaymentStatus::Pending, $paid->fresh()->status);

        $this->artisan('themes:check-payments')->assertFailed(); // says so about the broken one, and does the rest
        $this->assertSame([PaymentStatus::Paid, PaymentStatus::Pending], [$paid->fresh()->status, $waiting->fresh()->status]);

        $broken->delete();
        $this->travel(4)->days();
        $this->artisan('themes:check-payments')->assertSuccessful();
        $this->assertSame(PaymentStatus::Failed, $waiting->fresh()->status);
        $this->artisan('themes:check-payments')->expectsOutput('No unpaid theme purchases.');

        $commands = array_map(fn ($event) => $event->command, app(Schedule::class)->events());
        $this->assertStringContainsString('themes:check-payments', implode(' ', $commands));
    }

    public function test_an_owned_or_free_theme_is_not_charged_again(): void
    {
        $this->buy('paid', 'fresh')->assertRedirect($this->url(self::SCREEN));
        $this->assertDatabaseCount('purchases', 0);
        $this->buy('paid', 'nope')->assertNotFound();

        // Paid, but the owner never came back: buying again finds that payment.
        $this->buy();
        $this->buy()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('success');
        $this->assertDatabaseCount('purchases', 1);
        $this->assertLocked(false);
    }

    public function test_an_unavailable_gateway_is_a_message_not_a_crash(): void
    {
        config(['payments.gateway' => 'nope']);
        $this->buy()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('error');
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_only_this_stores_owner_can_buy_and_return(): void
    {
        $purchase = $this->pendingPurchase();
        [, $stranger] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->actingAs($stranger, 'client')->get($this->url(self::SCREEN . "/purchases/{$purchase->id}/return", 'other'))->assertNotFound();
        app()->instance('tenant', $this->tenant);
        $staff = $this->makeStaff();
        $this->actingAs($staff, 'client')->post($this->url(self::SCREEN . '/bold/buy'))->assertForbidden();
        $this->actingAs($staff, 'client')->get($this->returnUrl($purchase))->assertForbidden();
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_the_purchase_history_shows_this_stores_purchases(): void
    {
        $this->asOwner()->get($this->url(self::SCREEN))->assertOk()->assertDontSee('Purchase history')->assertSee('data-theme-buy="bold"', false);
        $this->buy('failed');
        $this->asOwner()->get($this->returnUrl($this->latest()));
        $this->buy('pending');
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        ThemePurchase::create(['tenant_id' => $other->id, 'tenant_slug' => 'other', 'theme_key' => 'bold', 'price_paid' => 777, 'currency' => 'PKR', 'status' => 'paid', 'gateway' => 'fake']);

        $this->asOwner()->get($this->url(self::SCREEN))->assertSee('Purchase history')
            ->assertSeeInOrder(['Rs 2,500.00', 'Pending', 'Rs 2,500.00', 'Failed'])->assertDontSee('777');
    }
}
