<?php

namespace Tests\Feature\Theme;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Tenant;
use App\Models\ThemePurchase;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentStatus;
use App\Services\Theme\Theme;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Support\Facades\Cache;
use Tests\Support\StoreTestCase;

/** Super admin: theme sales, refunds and free grants, with the fake gateway. */
class ThemeRefundTest extends StoreTestCase
{
    private const SALES = 'http://localhost/admin/themes/sales';

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::create(['name' => 'Super', 'email' => 'super@example.test', 'password' => 'password']);
        $this->list('bold');
    }

    private function list(string $theme, bool $forSale = true): void
    {
        app(ThemeSales::class)->list(app(ThemeRegistry::class)->find($theme), '2500', $forSale);
    }

    private function buy(string $theme = 'bold', ?Tenant $tenant = null, array $attrs = []): ThemePurchase
    {
        $tenant ??= $this->tenant;
        $purchase = ThemePurchase::create($attrs + [
            'tenant_id' => $tenant->id, 'tenant_slug' => $tenant->slug, 'theme_key' => $theme, 'price_paid' => 2500, 'currency' => 'PKR',
            'status' => 'paid', 'gateway' => 'fake', 'gateway_reference' => uniqid('fake_'),
        ]);

        return $purchase;
    }

    private function use(string $theme)
    {
        return $this->asOwner()->put($this->url("admin/appearance/themes/{$theme}"));
    }

    /** A request to the central host, where no store is bound. */
    private function central(string $method, string $url, array $data = [])
    {
        app()->forgetInstance('tenant');
        $response = $this->actingAs($this->admin, 'admin')->call($method, $url, $data);
        app()->instance('tenant', $this->tenant);

        return $response;
    }

    private function refund(ThemePurchase $purchase)
    {
        return $this->central('POST', "http://localhost/admin/themes/purchases/{$purchase->id}/refund")->assertRedirect(self::SALES);
    }

    private function grant(string $store, string $theme = 'bold')
    {
        return $this->central('POST', 'http://localhost/admin/themes/grant', ['store' => $store, 'theme' => $theme]);
    }

    public function test_a_refund_sends_a_store_using_the_theme_back_to_classic_with_its_colors(): void
    {
        $mine = array_combine(Theme::COLORS, ['#111111', '#222222', '#333333', '#eeeeee', '#dddddd', '#444444']);
        $this->tenant->update($mine);
        $purchase = $this->buy();
        $this->use('bold');
        $this->tenant->refresh()->update(['accent_color' => '#0000aa']);

        $this->refund($purchase)->assertSessionHas('success', fn ($message) => str_contains($message, 'Rs 2,500.00') && str_contains($message, 'back on the Classic theme'));
        $store = $this->tenant->fresh();
        $this->assertSame(PaymentStatus::Refunded, $purchase->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, app(FakeGateway::class)->status($purchase->gateway_reference)->status);
        $this->assertSame('classic', $store->theme);
        $this->assertEquals($mine, $store->only(Theme::COLORS));
        $this->assertSame('#0000aa', $store->theme_settings['bold']['colors']['accent_color']); // kept, should they buy it again
        $this->shop('/')->assertOk()->assertDontSee('data-theme', false);
        $this->use('bold')->assertSessionHas('error');

        $logs = ActivityLog::whereIn('action', ['theme.refunded', 'theme.updated'])->where('causer_type', Admin::class)->get();
        $this->assertSame(['theme.refunded', 'theme.updated'], $logs->pluck('action')->all());
        $this->assertSame([$this->tenant->id, $this->tenant->id], $logs->pluck('tenant_id')->all());
    }

    public function test_a_refund_leaves_a_store_on_another_theme_alone(): void
    {
        $purchase = $this->buy();
        $this->use('fresh');
        $before = $this->tenant->fresh()->getAttributes();
        $this->refund($purchase)->assertSessionHas('success', fn ($message) => ! str_contains($message, 'Classic'));
        $this->assertSame($before, $this->tenant->fresh()->getAttributes());
    }

    public function test_a_store_that_may_still_use_the_theme_keeps_it(): void
    {
        [$first, $second] = [$this->buy(), $this->buy()];
        $this->use('bold');
        $this->central('GET', self::SALES)->assertSee('Paid more than once');
        $this->refund($first)->assertSessionHas('success');
        $this->assertSame('bold', $this->tenant->fresh()->theme); // paid twice, refunded once
        $this->central('GET', self::SALES)->assertDontSee('Paid more than once');

        $this->list('bold', false); // free for everyone now
        $this->refund($second)->assertSessionHas('success');
        $this->assertSame('bold', $this->tenant->fresh()->theme);
    }

    public function test_only_a_paid_purchase_is_refunded_and_only_once(): void
    {
        foreach (['pending', 'failed', 'refunded'] as $status) {
            $this->refund($this->buy('bold', null, ['status' => $status]))->assertSessionHas('error');
        }
        $free = $this->buy('bold', null, ['gateway' => ThemePurchase::GATEWAY_EXISTING, 'price_paid' => 0]);
        $this->refund($free)->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Paid, $free->fresh()->status);

        $purchase = $this->buy();
        $lock = Cache::lock("theme-refund:{$purchase->id}", 10);
        $lock->get(); // another tab is at it
        $this->refund($purchase)->assertSessionHas('error');
        $lock->release();
        $this->refund($purchase)->assertSessionHas('success');
        $this->refund($purchase)->assertSessionHas('error');
        $this->assertSame(1, ActivityLog::withoutGlobalScopes()->where('action', 'theme.refunded')->count());
    }

    public function test_a_deleted_stores_purchase_can_be_refunded(): void
    {
        $purchase = $this->buy();
        $this->tenant->delete();
        app()->forgetInstance('tenant');
        $this->actingAs($this->admin, 'admin')->get(self::SALES)->assertOk()->assertSee('Store deleted');
        $this->post("http://localhost/admin/themes/purchases/{$purchase->id}/refund")->assertSessionHas('success');
        $this->assertSame(PaymentStatus::Refunded, $purchase->fresh()->status);
    }

    public function test_giving_a_theme_for_free(): void
    {
        $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->grant('acme')->assertRedirect(self::SALES)->assertSessionHas('success');

        $purchase = ThemePurchase::withoutGlobalScopes()->sole();
        $this->assertSame([$this->tenant->id, 'acme', 'bold', '0.00', 'existing', PaymentStatus::Paid],
            [$purchase->tenant_id, $purchase->tenant_slug, $purchase->theme_key, $purchase->price_paid, $purchase->gateway, $purchase->status]);
        $this->assertSame('classic', $this->tenant->fresh()->theme); // the owner decides when to use it
        $this->use('bold')->assertSessionHas('success');

        $log = ActivityLog::where('action', 'theme.granted')->sole();
        $this->assertSame([$this->tenant->id, Admin::class], [$log->tenant_id, $log->causer_type]);

        $this->grant('acme')->assertSessionHas('error');          // owned already
        $this->grant('other', 'fresh')->assertSessionHas('error'); // not for sale, so free anyway
        $this->grant('nobody')->assertSessionHasErrors('store');
        $this->grant('acme', 'nope')->assertNotFound();
        $this->assertSame(1, ThemePurchase::withoutGlobalScopes()->count());
    }

    public function test_the_sales_screen_adds_up(): void
    {
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->buy();
        $this->buy('bold', $other, ['price_paid' => 1999.50]);
        $this->buy('bold', $other, ['price_paid' => 20, 'currency' => 'USD']);
        $this->buy('bold', $other, ['status' => 'refunded', 'price_paid' => 7777]);
        $this->buy('bold', $other, ['status' => 'pending', 'price_paid' => 8888]);
        $this->buy('bold', $other, ['gateway' => 'existing', 'price_paid' => 0, 'gateway_reference' => null]);

        app()->forgetInstance('tenant');
        $totals = app(ThemeSales::class)->totals();
        $this->assertEquals(['sales' => 3, 'revenue' => ['PKR' => 4499.5, 'USD' => 20.0], 'refunded' => 1, 'free' => 1], $totals['bold']);
        $this->assertEquals(['sales' => 0, 'revenue' => [], 'refunded' => 0, 'free' => 0], $totals['fresh']);

        $page = $this->central('GET', self::SALES)->assertOk()->assertSee('Rs 4,499.50')->assertSee('$20.00')->assertSee('Acme')->assertSee('Other');
        $this->assertSame(3, substr_count($page->getContent(), '/refund"')); // only what was paid for
        $this->central('GET', 'http://localhost/admin/themes')->assertSee(self::SALES, false);
    }

    public function test_only_the_super_admin_gets_in(): void
    {
        $purchase = $this->buy();
        $refund = "http://localhost/admin/themes/purchases/{$purchase->id}/refund";
        $this->get(self::SALES)->assertRedirect('http://localhost/admin/login');
        $this->post($refund)->assertRedirect('http://localhost/admin/login');
        $this->post('http://localhost/admin/themes/grant', ['store' => 'acme', 'theme' => 'bold'])->assertRedirect('http://localhost/admin/login');
        $this->asOwner()->post($this->url("admin/themes/purchases/{$purchase->id}/refund"))->assertNotFound();
        $this->assertSame(PaymentStatus::Paid, $purchase->fresh()->status);
    }
}
