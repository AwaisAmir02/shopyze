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

    public function test_the_old_price_must_be_higher(): void
    {
        foreach (['40', '39.99', '-1', 'abc'] as $price) {
            $this->asOwner()->post($this->url('admin/products'), $this->form(['compare_at_price' => $price]))->assertSessionHasErrors('compare_at_price');
        }
        $this->post($this->url('admin/products'), $this->form(['price' => '100000000']))->assertSessionHasErrors('price');
        $this->assertFalse(Product::where('sku', 'SCARF')->exists());
    }
}
