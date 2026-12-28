<?php

namespace Tests\Feature\Regression;

use App\Support\Currency;
use Tests\Support\StoreTestCase;

class CurrencyTest extends StoreTestCase
{
    public function test_store_currency_shows_on_the_storefront(): void
    {
        $this->shop('/')->assertSee('$59.99');
        $this->asOwner()->put($this->url('admin/settings/currency'), ['currency_code' => 'PKR'])->assertSessionHasNoErrors();
        $this->shop('/')->assertSee('Rs 59.99');
        $this->shop('/product/classic-sport-sneaker')->assertSee("moneyPrefix = 'Rs '", false);
        $this->asOwner()->put($this->url('admin/settings/currency'), ['currency_code' => 'EUR'])->assertSessionHasErrors('currency_code');
        $this->actingAs($this->makeStaff(), 'client')->put($this->url('admin/settings/currency'), ['currency_code' => 'USD'])->assertForbidden();
    }

    public function test_format(): void
    {
        $this->assertSame('$1,500.00', Currency::format(1500, 'USD'));
        $this->assertSame('-Rs 50.00', Currency::format(-50, 'PKR'));
    }
}
