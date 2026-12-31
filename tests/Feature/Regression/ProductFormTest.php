<?php

namespace Tests\Feature\Regression;

use App\Models\Product;
use Tests\Support\StoreTestCase;

class ProductFormTest extends StoreTestCase
{
    private function form(array $fields = []): array
    {
        $product = Product::first();

        return $fields + ['name' => 'Wool Scarf', 'price' => '40', 'sku' => 'SCARF', 'stock_qty' => 5, 'category_id' => $product->category_id, 'status' => 'active'];
    }

    public function test_a_sale_price_and_featured_reach_the_storefront(): void
    {
        $this->asOwner()->get($this->url('admin/products/create'))->assertOk()->assertSee('name="compare_at_price"', false)->assertSee('name="is_featured"', false);
        $this->post($this->url('admin/products'), $this->form(['compare_at_price' => '50', 'is_featured' => '1']))->assertSessionHasNoErrors();
        $product = Product::where('sku', 'SCARF')->firstOrFail();
        $this->assertSame(['50.00', true], [$product->compare_at_price, $product->is_featured]);

        $this->section('product_carousel', ['source' => 'featured', 'limit' => 8], ['title' => 'Picked for you']);
        $this->shop('/')->assertOk()->assertSee('Picked for you')->assertSee('Wool Scarf')->assertSee('-20%');
        $this->shop("/product/{$product->slug}")->assertOk()->assertSee('<span id="compare-price">50.00</span>', false);
    }

    public function test_the_sale_ends_when_the_old_price_is_cleared(): void
    {
        $product = Product::first();
        $product->update(['compare_at_price' => 500, 'is_featured' => true]);
        $this->asOwner()->get($this->url("admin/products/{$product->id}/edit"))->assertOk()->assertSee('value="500.00"', false);

        $this->put($this->url("admin/products/{$product->id}"), $this->form(['compare_at_price' => '', 'is_featured' => '0']))->assertSessionHasNoErrors();
        $this->assertSame([null, false], [$product->fresh()->compare_at_price, $product->fresh()->is_featured]);
        $this->shop("/product/{$product->slug}")->assertOk()->assertDontSee('compare-price', false);
    }

    public function test_the_short_and_the_long_description(): void
    {
        $this->asOwner()->get($this->url('admin/products/create'))->assertOk()->assertSee('name="short_description"', false);
        $this->post($this->url('admin/products'), $this->form(['short_description' => 'Soft and warm.', 'description' => 'All about this scarf.', 'is_featured' => '1']))->assertSessionHasNoErrors();
        $product = Product::where('sku', 'SCARF')->firstOrFail();
        $this->tenant->storefrontSections()->delete();
        $this->section('product_carousel', ['source' => 'featured', 'limit' => 8]);

        $this->shop("/product/{$product->slug}")->assertOk()->assertSee('Soft and warm.')->assertSee('All about this scarf.')
            ->assertSee('<meta name="description" content="Soft and warm.">', false)->assertSee('"description": "All about this scarf."', false);
        $this->shop('/')->assertSee('line-clamp-1">Soft and warm.</p>', false)->assertDontSee('line-clamp-1">All about', false);

        // Without a short one, as every product had it before.
        $edit = $this->url("admin/products/{$product->id}");
        $this->asOwner()->put($edit, $this->form(['short_description' => '', 'description' => 'All about this scarf.']))->assertSessionHasNoErrors();
        $this->shop("/product/{$product->slug}")->assertSee('<meta name="description" content="All about this scarf.">', false);
        $this->shop('/')->assertSee('line-clamp-1">All about this scarf.</p>', false);

        // 300 characters that a shopper sees; the formatting doesn't count.
        $this->asOwner()->put($edit, $this->form(['short_description' => '<div><strong>' . str_repeat('x', 149) . '</strong><br><em>' . str_repeat('é', 150) . '</em></div>']))->assertSessionHasNoErrors();
        $this->put($edit, $this->form(['short_description' => '<div>' . str_repeat('x', 301) . '</div>']))->assertSessionHasErrors('short_description');
        $this->put($edit, $this->form(['short_description' => '<div>' . str_repeat('<b></b>', 5000) . '</div>']))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->short_description);
    }

    public function test_specifications(): void
    {
        $this->asOwner()->post($this->url('admin/products'), $this->form(['specifications' => [3 => ['name' => 'Voltage', 'value' => '12 V'], 5 => ['name' => '', 'value' => null], 6 => ['name' => 'Bulb', 'value' => 'LED']]]))->assertSessionHasNoErrors();
        $product = Product::where('sku', 'SCARF')->firstOrFail();
        $this->assertSame([['name' => 'Voltage', 'value' => '12 V'], ['name' => 'Bulb', 'value' => 'LED']], $product->specifications);

        $edit = $this->url("admin/products/{$product->id}");
        $this->get("{$edit}/edit")->assertSee('name="specifications[1][value]" value="LED"', false);
        $this->put($edit, $this->form(['specifications' => [['name' => 'Voltage', 'value' => '']]]))->assertSessionHasErrors('specifications.0.value');
        $this->put($edit, $this->form(['specifications' => array_fill(0, 51, ['name' => 'a', 'value' => 'b'])]))->assertSessionHasErrors('specifications');
        // Not sent: as it was. Every row removed: none.
        $this->put($edit, $this->form())->assertSessionHasNoErrors();
        $this->assertCount(2, $product->fresh()->specifications);
        $this->put($edit, $this->form(['specifications' => '']))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->specifications);
    }

    public function test_descriptions_are_rich_text(): void
    {
        $this->asOwner()->get($this->url('admin/products/create'))->assertOk()->assertSee('<trix-editor input="short_description"', false)->assertSee('<trix-editor input="description"', false);
        $this->post($this->url('admin/products'), $this->form(['is_featured' => '1', 'short_description' => '<div>Soft &amp; <strong>warm</strong><br>Wool<script>alert(1)</script></div>',
            'description' => '<h1>Care</h1><ul><li>Wash cold</li><li onclick="x()">No <a href="javascript:alert(1)">bleach</a></li></ul>']))->assertSessionHasNoErrors();
        $product = Product::where('sku', 'SCARF')->firstOrFail();
        $this->assertSame('<div>Soft &amp; <strong>warm</strong><br />Wool</div>', $product->short_description);
        $this->tenant->storefrontSections()->delete();
        $this->section('product_carousel', ['source' => 'featured', 'limit' => 8]);

        $page = $this->shop("/product/{$product->slug}")->assertOk()->assertSee('<strong>warm</strong>', false)->assertSee('<h2>Care</h2><ul><li>Wash cold</li>', false)->assertDontSee('alert(1)', false)->assertDontSee('onclick="x', false);
        // Plain text everywhere else.
        $page->assertSee('<meta name="description" content="Soft &amp; warm Wool">', false)->assertSee('"description": "Care Wash cold No bleach"', false);
        $this->shop('/')->assertSee('line-clamp-1">Soft &amp; warm Wool</p>', false);
        $this->asOwner()->get($this->url("admin/products/{$product->id}/edit"))->assertSee(e('<h1>Care</h1>'), false);
    }

    public function test_the_old_price_must_be_higher(): void
    {
        foreach (['40', '39.99', '-1', 'abc'] as $price) {
            $this->asOwner()->post($this->url('admin/products'), $this->form(['compare_at_price' => $price]))->assertSessionHasErrors('compare_at_price');
        }
        $this->post($this->url('admin/products'), $this->form(['price' => '100000000']))->assertSessionHasErrors('price');
        $this->assertFalse(Product::where('sku', 'SCARF')->exists());
    }
}
