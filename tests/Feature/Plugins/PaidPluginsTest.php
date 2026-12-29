<?php

namespace Tests\Feature\Plugins;

use App\Exceptions\PluginNotPurchased;
use App\Models\ActivityLog;
use App\Models\PluginPurchase;
use App\Models\Tenant;
use App\Models\TenantPlugin;
use App\Plugins\Plugin;
use App\Plugins\PluginCheckout;
use App\Plugins\PluginRegistry;
use App\Plugins\PluginSales;
use App\Plugins\SeoTools\SeoToolsPlugin;
use App\Plugins\StorePlugins;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentStatus;
use Tests\Support\PaidPlugin;
use Tests\Support\StoreTestCase;

/** Buying a plugin, with the fake gateway, and what that lets a store do. */
class PaidPluginsTest extends StoreTestCase
{
    private const SCREEN = 'admin/plugins';
    private const PLUGIN = 'admin/plugins/gift-notes';

    protected function setUp(): void
    {
        parent::setUp();
        app()->instance(PluginRegistry::class, new PluginRegistry([SeoToolsPlugin::class, PaidPlugin::class]));
        $this->list();
    }

    private function plugin(): Plugin
    {
        return app(PluginRegistry::class)->find('gift-notes');
    }

    private function list(bool $forSale = true): void
    {
        app(PluginSales::class)->list($this->plugin(), '1500', $forSale);
    }

    private function buy(string $outcome = 'paid', string $plugin = 'gift-notes')
    {
        config(['payments.fake_outcome' => $outcome]);

        return $this->asOwner()->post($this->url(self::SCREEN . "/{$plugin}/buy"));
    }

    private function latest(): PluginPurchase
    {
        return PluginPurchase::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function comeBack(?PluginPurchase $purchase = null)
    {
        return $this->asOwner()->get($this->url(self::SCREEN . '/purchases/' . ($purchase ?? $this->latest())->id . '/return'));
    }

    private function turn(bool $on)
    {
        return $this->asOwner()->patch($this->url(self::PLUGIN), ['on' => $on ? 1 : 0]);
    }

    private function webhook(PluginPurchase $purchase, string $status = 'paid', string $id = 'evt_1')
    {
        $body = json_encode(['id' => $id, 'type' => 'payment.updated', 'reference' => $purchase->gateway_reference, 'status' => $status, 'amount' => '1500.00', 'currency' => 'PKR']);

        return $this->central(fn () => $this->call('POST', 'http://localhost/webhooks/payments/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_FAKE_SIGNATURE' => app(FakeGateway::class)->sign($body),
        ], $body));
    }

    /** As on the central host: no store is bound, and no owner signed in. */
    private function central(callable $do): mixed
    {
        app()->forgetInstance('tenant');
        app()->forgetInstance(Tenant::class);
        app()->forgetScopedInstances();
        auth()->forgetGuards();
        $result = $do();
        app()->instance('tenant', $this->tenant);

        return $result;
    }

    private function refund(PluginPurchase $purchase): void
    {
        $this->central(fn () => app(PluginCheckout::class)->refund($purchase));
    }

    private function assertOn(bool $on, string $message = ''): void
    {
        $this->assertSame($on, TenantPlugin::where('plugin_key', 'gift-notes')->where('is_enabled', true)->exists(), $message);
    }

    /** @return list<string> */
    private function logged(): array
    {
        return ActivityLog::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->where('action', 'like', 'plugin.%')->orderBy('id')->pluck('action')->all();
    }

    public function test_buying_a_plugin_turns_it_on(): void
    {
        $this->asOwner()->get($this->url(self::SCREEN))->assertOk()->assertSee('Buy for Rs 1,500.00')
            ->assertSee('data-plugin-buy="gift-notes"', false)->assertDontSee('aria-label="Gift Notes"', false)->assertSee('aria-label="SEO Tools"', false);

        $response = $this->buy();
        $purchase = $this->latest();
        $this->assertSame([$this->tenant->id, 'gift-notes', '1500.00', 'PKR', PaymentStatus::Pending],
            [$purchase->tenant_id, $purchase->product_key, $purchase->price_paid, $purchase->currency, $purchase->status]);
        $response->assertRedirect($this->url(self::SCREEN . "/purchases/{$purchase->id}/return"));
        $this->assertOn(false, 'nothing has confirmed the payment yet');

        $this->comeBack()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('success', 'Gift Notes is yours, and it is on.');
        $this->assertOn(true);
        $this->assertSame(['plugin.purchased', 'plugin.enabled'], $this->logged());
        $this->asOwner()->get($this->url(self::SCREEN))->assertDontSee('Buy for')->assertSee('aria-label="Gift Notes"', false)
            ->assertSeeInOrder(['Purchase history', 'Gift Notes', 'Rs 1,500.00', 'Paid']);
    }

    public function test_a_plugin_turns_on_without_the_owner_coming_back(): void
    {
        $this->buy('pending');
        $purchase = $this->latest();
        $this->comeBack()->assertSessionHas('info');
        $this->assertOn(false);
        $this->webhook($purchase)->assertOk();
        $this->assertOn(true, 'webhook');
        $this->webhook($purchase)->assertOk();
        $this->assertSame(['plugin.purchased', 'plugin.enabled'], $this->logged());

        $this->refund($purchase);
        $this->buy('pending');
        app(FakeGateway::class)->record($this->latest()->gateway_reference, PaymentStatus::Paid, '1500.00', 'PKR');
        $this->central(fn () => $this->artisan('payments:check')->assertSuccessful()->run());
        $this->assertOn(true, 'scheduled check');
    }

    public function test_a_failed_or_wrong_payment_turns_nothing_on(): void
    {
        $this->buy('failed');
        $this->comeBack()->assertSessionHas('error');
        app(FakeGateway::class)->record($this->latest()->gateway_reference, PaymentStatus::Paid, '1.00', 'PKR');
        $this->comeBack();
        $this->assertOn(false);
        $this->turn(true)->assertSessionHas('error');
    }

    public function test_a_paid_plugin_cannot_be_turned_on_without_buying_it(): void
    {
        $this->turn(true)->assertRedirect($this->url(self::SCREEN))->assertSessionHas('error')->assertSessionMissing('success');
        $this->assertOn(false);
        $this->asOwner()->get($this->url(self::PLUGIN . '/settings'))->assertNotFound();

        // Not by another store's purchase, nor by a theme of the same name.
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $row = ['price_paid' => 1500, 'currency' => 'PKR', 'status' => 'paid', 'gateway' => 'fake', 'product_key' => 'gift-notes'];
        PluginPurchase::create($row + ['tenant_id' => $other->id, 'tenant_slug' => 'other']);
        \App\Models\ThemePurchase::create($row + ['tenant_id' => $this->tenant->id, 'tenant_slug' => 'acme']);
        $this->turn(true)->assertSessionHas('error');
        $this->assertOn(false);

        $this->expectException(PluginNotPurchased::class);
        app(StorePlugins::class)->turn($this->plugin(), true);
    }

    public function test_turning_a_bought_plugin_off_and_on_is_free_and_keeps_its_settings(): void
    {
        $this->buy();
        $this->comeBack();
        $this->asOwner()->put($this->url(self::PLUGIN . '/settings'), ['google_verification' => 'abc'])->assertSessionHasNoErrors();
        $this->turn(false)->assertSessionHas('success');
        $this->list(false); // no longer for sale: owners keep it
        $this->turn(true)->assertSessionHas('success');
        $this->assertOn(true);
        $this->asOwner()->get($this->url(self::PLUGIN . '/settings'))->assertSee('value="abc"', false);
        $this->buy()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('success');
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_a_refund_turns_the_plugin_off_and_keeps_its_settings(): void
    {
        $this->buy();
        $this->comeBack();
        $this->asOwner()->put($this->url(self::PLUGIN . '/settings'), ['google_verification' => 'abc']);
        $this->refund($purchase = $this->latest());
        $this->assertSame(PaymentStatus::Refunded, $purchase->fresh()->status);
        $this->assertOn(false);
        $this->assertSame(['plugin.refunded', 'plugin.disabled'], array_slice($this->logged(), -2));
        $this->turn(true)->assertSessionHas('error');

        $this->buy();
        $this->comeBack();
        $this->assertOn(true);
        $this->asOwner()->get($this->url(self::PLUGIN . '/settings'))->assertSee('value="abc"', false);
    }

    public function test_a_refund_only_the_gateway_knows_of_turns_the_plugin_off(): void
    {
        $this->buy();
        $this->comeBack();
        app(FakeGateway::class)->record($this->latest()->gateway_reference, PaymentStatus::Refunded, '1500.00', 'PKR');
        $this->central(fn () => $this->artisan('payments:check --paid')->assertSuccessful()->run());
        $this->assertSame(PaymentStatus::Refunded, $this->latest()->status);
        $this->assertOn(false);
        $this->assertSame(['plugin.refunded', 'plugin.disabled'], array_slice($this->logged(), -2));
    }

    public function test_a_plugin_paid_for_twice_survives_one_refund_and_stays_as_the_owner_left_it(): void
    {
        $this->buy('pending');
        $first = $this->latest();
        $this->buy('pending');
        $second = $this->latest();
        $this->webhook($first);
        $this->turn(false);
        $this->webhook($second, 'paid', 'evt_2');
        $this->assertSame(PaymentStatus::Paid, $second->fresh()->status);
        $this->assertOn(false, 'the owner turned it off');

        $this->turn(true);
        $this->refund($first);
        $this->assertOn(true, 'still paid for once');
        $this->refund($second);
        $this->assertOn(false);
    }

    public function test_a_plugin_without_a_price_is_not_offered_and_a_free_one_is_never_charged(): void
    {
        $this->list(false);
        $this->asOwner()->get($this->url(self::SCREEN))->assertOk()->assertDontSee('Gift Notes');
        $this->buy()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('error');
        $this->turn(true)->assertSessionHas('error');
        $this->buy('paid', 'seo-tools')->assertSessionHas('success');
        $this->buy('paid', 'nope')->assertNotFound();
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_only_this_stores_owner_can_buy_and_return(): void
    {
        $this->buy('pending');
        $purchase = $this->latest();
        [, $stranger] = $this->makeStore('other');
        $this->actingAs($stranger, 'client')->get($this->url(self::SCREEN . "/purchases/{$purchase->id}/return", 'other'))->assertNotFound();
        app()->instance('tenant', $this->tenant);
        $this->actingAs($this->makeStaff(), 'client')->post($this->url(self::PLUGIN . '/buy'))->assertForbidden();
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_an_unavailable_gateway_and_a_deleted_store_are_no_crash(): void
    {
        config(['payments.gateway' => 'nope']);
        $this->buy()->assertRedirect($this->url(self::SCREEN))->assertSessionHas('error');
        config(['payments.gateway' => 'fake']);

        $this->buy('pending');
        $purchase = $this->latest();
        $this->tenant->delete();
        $this->webhook($purchase)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $purchase->fresh()->status);
        $this->refund($purchase);
        $this->assertSame(PaymentStatus::Refunded, $purchase->fresh()->status);
    }
}
