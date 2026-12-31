<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Product;
use Tests\Support\StoreTestCase;

/** The search box: suggestions while typing, and the page with all results. */
class SearchTest extends StoreTestCase
{
    private function product(string $name, array $attrs = []): Product
    {
        return Product::create($attrs + ['category_id' => Category::first()->id, 'name' => $name, 'slug' => str($name)->slug(), 'price' => 15, 'stock_qty' => 5, 'status' => 'active']);
    }

    private function suggest(string $text)
    {
        return $this->get($this->url('search/suggest?' . http_build_query(['q' => $text])));
    }

    public function test_products_and_categories_are_suggested(): void
    {
        $this->product('Amber zorble lamp');
        $first = $this->product('Zorble <bar>');
        $this->product('Hidden zorble', ['status' => 'inactive']);
        Category::create(['name' => 'Zorble Lights', 'parent_id' => Category::first()->id]);
        [$other] = $this->makeStore('other');
        app()->instance('tenant', $other);
        $foreign = $this->product('Foreign zorble');
        \DB::table('products')->where('id', $foreign->id)->update(['tenant_id' => $other->id]);
        app()->instance('tenant', $this->tenant);

        $this->suggest('zorble')->assertOk()->assertSeeInOrder(['Categories', 'Zorble Lights', 'Products', 'Zorble &lt;bar&gt;', '$15.00', 'Amber zorble lamp', 'See all results'], false)
            ->assertSee(route('storefront.catalog.show', $first->slug), false)->assertDontSee('Hidden')->assertDontSee('Foreign')->assertDontSee('<html', false)->assertHeader('X-Robots-Tag', 'noindex');
        $this->suggest('xyzzy')->assertOk()->assertSee('Nothing found for')->assertDontSee('See all results');
        // % and _ are letters like others.
        $this->suggest('%%')->assertSee('Nothing found for');
        $this->suggest('z')->assertStatus(422);
        $this->get($this->url('search/suggest?q[]=zorble'))->assertStatus(422);
        $this->assertSame(2, substr_count($this->get($this->url(''))->getContent(), 'data-live-search='));
    }

    public function test_a_sku_finds_its_product_in_both(): void
    {
        $this->product('Plain thing', ['sku' => 'PMS-3460']);
        $this->product('Thing in colors')->variants()->create(['name' => 'Color', 'value' => 'Red', 'price_adjustment' => 0, 'stock_qty' => 3, 'sku' => 'VAR-RED-7']);
        foreach (['ms-346' => 'Plain thing', 'var-red' => 'Thing in colors'] as $sku => $name) {
            $this->suggest($sku)->assertSee($name);
            $this->get($this->url("?search={$sku}"))->assertOk()->assertSee($name)->assertSee('1 results found');
        }
    }
}
