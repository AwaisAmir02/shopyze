<?php

namespace Tests\Feature\Theme;

use App\Models\Admin;
use App\Models\Tenant;
use App\Models\ThemeListing;
use App\Models\ThemePurchase;
use App\Services\Payments\PaymentStatus;
use App\Services\Theme\ThemeRegistry;
use App\Services\Theme\ThemeSales;
use Illuminate\Support\Facades\DB;
use Tests\Support\StoreTestCase;

class ThemeSalesTest extends StoreTestCase
{
    private const SCREEN = 'admin/appearance/themes';

    private function list(string $theme, string $price = '2500', bool $forSale = true): void
    {
        app(ThemeSales::class)->list(app(ThemeRegistry::class)->find($theme), $price, $forSale);
    }

    private function use(string $theme)
    {
        return $this->asOwner()->put($this->url(self::SCREEN . "/{$theme}"));
    }

    private function purchase(Tenant $tenant, PaymentStatus $status): ThemePurchase
    {
        return ThemePurchase::create([
            'tenant_id' => $tenant->id, 'tenant_slug' => $tenant->slug, 'theme_key' => 'bold',
            'price_paid' => 2500, 'currency' => 'PKR', 'status' => $status, 'gateway' => 'fake',
        ]);
    }

    private function asSuperAdmin(): static
    {
        // The central host: no store is bound there.
        app()->forgetInstance('tenant');

        return $this->actingAs(Admin::firstOrCreate(['email' => 'super@example.test'], ['name' => 'Super', 'password' => 'password']), 'admin');
    }

    private function save(string $theme, array $data)
    {
        return $this->asSuperAdmin()->put("http://localhost/admin/themes/{$theme}", $data);
    }

    public function test_every_theme_is_free_until_it_is_listed(): void
    {
        $this->assertSame([], app(ThemeSales::class)->locked($this->tenant));
        $this->asOwner()->get($this->url(self::SCREEN))->assertOk()->assertDontSee('Buy for');
        foreach (['boutique', 'fresh', 'bold', 'minimal', 'classic'] as $theme) {
            $this->use($theme)->assertSessionHas('success');
            $this->assertSame($theme, $this->tenant->fresh()->theme);
        }
    }

    public function test_a_theme_for_sale_can_be_previewed_but_not_used(): void
    {
        $this->list('bold');
        $this->asOwner()->get($this->url(self::SCREEN))->assertOk()
            ->assertSee('Buy for Rs 2,500.00')->assertDontSee('data-theme-form="bold"', false)->assertSee('data-theme-form="fresh"', false);
        $this->asOwner()->get($this->url(self::SCREEN . '/bold/preview/home'))->assertOk()->assertSee('data-theme="bold"', false);

        $before = $this->tenant->fresh()->getAttributes();
        $this->use('bold')->assertRedirect($this->url(self::SCREEN))->assertSessionHas('error')->assertSessionMissing('success');
        $this->assertSame($before, $this->tenant->fresh()->getAttributes());
    }

    public function test_only_this_stores_paid_purchase_unlocks_a_theme(): void
    {
        $this->list('bold');
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->purchase($other, PaymentStatus::Paid);

        foreach ([PaymentStatus::Pending, PaymentStatus::Failed, PaymentStatus::Refunded] as $status) {
            $this->purchase($this->tenant, $status);
            $this->use('bold')->assertSessionHas('error');
        }
        $this->purchase($this->tenant, PaymentStatus::Paid);
        $this->asOwner()->get($this->url(self::SCREEN))->assertDontSee('Buy for')->assertSee('data-theme-form="bold"', false);
        $this->use('bold')->assertSessionHas('success');
        $this->assertSame('bold', $this->tenant->fresh()->theme);
    }

    public function test_a_store_already_using_a_theme_keeps_it_when_it_goes_on_sale(): void
    {
        $this->use('bold');
        $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        $this->list('bold');
        $this->list('bold', '3000');           // a new price
        $this->list('bold', '3000', false);
        $this->list('bold', '3000');           // on sale again

        $purchase = ThemePurchase::withoutGlobalScopes()->sole();
        $this->assertSame([$this->tenant->id, '0.00', 'existing'], [$purchase->tenant_id, $purchase->price_paid, $purchase->gateway]);
        $this->shop('/')->assertSee('data-theme="bold"', false);
        $this->use('classic');
        $this->use('bold')->assertSessionHas('success');
    }

    /** Listings and purchases share their tables with other kinds of products, whose keys may be the same. */
    public function test_other_products_are_not_mistaken_for_themes(): void
    {
        $this->list('bold');
        $other = ['product_type' => 'other', 'currency' => 'PKR', 'created_at' => now(), 'updated_at' => now()];
        DB::table('product_listings')->insert($other + ['product_key' => 'fresh', 'price' => 777, 'is_for_sale' => true]);
        DB::table('purchases')->insert($other + [
            'tenant_id' => $this->tenant->id, 'tenant_slug' => 'acme', 'product_key' => 'bold',
            'price_paid' => 777, 'status' => 'paid', 'gateway' => 'fake', 'gateway_reference' => 'fake_1',
        ]);
        $id = DB::table('purchases')->value('id');

        $this->assertSame(['bold'], array_keys(app(ThemeSales::class)->locked($this->tenant)));
        $this->use('bold')->assertSessionHas('error');
        $this->asOwner()->get($this->url(self::SCREEN))->assertDontSee('Purchase history')->assertDontSee('777');
        $this->asOwner()->get($this->url(self::SCREEN . "/purchases/{$id}/return"))->assertNotFound();
        $this->artisan('themes:check-payments')->expectsOutput('No unpaid theme purchases.');

        $this->asSuperAdmin()->get('http://localhost/admin/themes/sales')->assertOk()->assertSee('No theme has been bought yet.')->assertDontSee('777');
        $this->post("http://localhost/admin/themes/purchases/{$id}/refund")->assertNotFound();
        $this->assertSame(0, app(ThemeSales::class)->totals()['bold']['sales']);
        $this->assertDatabaseHas('purchases', ['id' => $id, 'status' => 'paid']);
    }

    public function test_a_purchase_outlives_its_store(): void
    {
        $purchase = $this->purchase($this->tenant, PaymentStatus::Paid);
        $this->tenant->delete();
        app()->forgetInstance('tenant');
        $purchase = $purchase->fresh();
        $this->assertSame([null, 'acme', '2500.00', PaymentStatus::Paid], [$purchase->tenant_id, $purchase->tenant_slug, $purchase->price_paid, $purchase->status]);
        $this->list('bold');
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_the_super_admin_sets_prices(): void
    {
        $page = $this->asSuperAdmin()->get('http://localhost/admin/themes')->assertOk()->assertDontSee('admin/themes/classic', false);
        foreach (['boutique', 'fresh', 'bold', 'minimal'] as $theme) {
            $page->assertSee("admin/themes/{$theme}", false);
        }

        $this->save('bold', ['price' => '1999.50', 'is_for_sale' => '1'])->assertRedirect('http://localhost/admin/themes')->assertSessionHas('success');
        $listing = ThemeListing::sole();
        $this->assertSame(['bold', '1999.50', 'PKR', true], [$listing->theme_key, $listing->price, $listing->currency, $listing->is_for_sale]);

        $this->save('bold', ['price' => '1999.50', 'is_for_sale' => '0'])->assertSessionHas('success');
        $this->assertFalse($listing->fresh()->is_for_sale);
    }

    public function test_bad_prices_and_themes_are_refused(): void
    {
        foreach (['0', '-1', '1.234', 'abc', '', '999999999'] as $price) {
            $this->save('bold', ['price' => $price, 'is_for_sale' => '1'])->assertSessionHasErrorsIn('bold', 'price');
        }
        $this->save('classic', ['price' => '10', 'is_for_sale' => '1'])->assertForbidden();
        $this->save('nope', ['price' => '10', 'is_for_sale' => '1'])->assertNotFound();
        $this->assertDatabaseCount('product_listings', 0);
    }

    public function test_only_the_super_admin_can_set_prices(): void
    {
        $this->get('http://localhost/admin/themes')->assertRedirect('http://localhost/admin/login');
        $this->put('http://localhost/admin/themes/bold', ['price' => '1', 'is_for_sale' => '1'])->assertRedirect('http://localhost/admin/login');
        $this->asOwner()->put($this->url('admin/themes/bold'), ['price' => '1', 'is_for_sale' => '1'])->assertNotFound();
        $this->assertDatabaseCount('product_listings', 0);
    }
}
