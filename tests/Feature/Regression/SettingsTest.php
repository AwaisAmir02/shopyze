<?php

namespace Tests\Feature\Regression;

use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use Tests\Support\StoreTestCase;

class SettingsTest extends StoreTestCase
{
    public function test_each_section_has_its_own_screen(): void
    {
        $this->asOwner()->get($this->url('admin/settings'))->assertOk()->assertSee('Currency')->assertDontSee('Regional Sales Tax');
        $this->get($this->url('admin/settings/shipping'))->assertOk()->assertSee('Shipping Delivery Methods')->assertDontSee('Regional Sales Tax');
        $this->get($this->url('admin/settings/tax'))->assertOk()->assertSee('Regional Sales Tax');
        $this->get($this->url('admin/settings/domains'))->assertOk()->assertSee('acme.localhost');
        $this->get($this->url('admin/settings/other'))->assertNotFound();
    }

    public function test_shipping_and_tax_are_saved_apart(): void
    {
        $tax = TaxSetting::count();
        $rows = [['name' => 'Fast', 'cost' => '12.5', 'estimated_days' => '1 day'], 7 => ['name' => 'Slow', 'cost' => 0, 'estimated_days' => '9 days']];
        $this->asOwner()->put($this->url('admin/settings/shipping'), ['rows' => $rows])->assertSessionHasNoErrors()->assertRedirect($this->url('admin/settings/shipping'));
        $this->assertSame(['Fast', 'Slow'], ShippingMethod::orderBy('id')->pluck('name')->all());
        $this->assertSame($tax, TaxSetting::count());

        // A wrong amount used to end in a server error, and an empty list of taxes could not be saved.
        $this->put($this->url('admin/settings/shipping'), ['rows' => [['name' => 'X', 'cost' => 'free', 'estimated_days' => '1']]])->assertSessionHasErrors('rows.0.cost');
        $this->put($this->url('admin/settings/shipping'), [])->assertSessionHasErrors('rows');
        $this->assertSame(2, ShippingMethod::count());

        $this->put($this->url('admin/settings/tax'), ['rows' => [['country_code' => 'pk', 'rate_percentage' => '17.5']]])->assertSessionHasNoErrors();
        $this->assertSame([['PK', '17.50']], TaxSetting::all()->map(fn ($t) => [$t->country_code, number_format($t->rate_percentage, 2)])->all());
        $this->put($this->url('admin/settings/tax'), ['rows' => [['country_code' => 'PK', 'rate_percentage' => 1], ['country_code' => 'pk', 'rate_percentage' => 2]]])->assertSessionHasErrors();
        $this->put($this->url('admin/settings/tax'), ['rows' => [['country_code' => 'PAK', 'rate_percentage' => 101]]])->assertSessionHasErrors(['rows.0.country_code', 'rows.0.rate_percentage']);
        $this->put($this->url('admin/settings/tax'), [])->assertSessionHasNoErrors();
        $this->assertSame([0, 2], [TaxSetting::count(), ShippingMethod::count()]);
    }
}
