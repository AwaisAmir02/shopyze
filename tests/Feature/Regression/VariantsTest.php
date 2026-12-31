<?php

namespace Tests\Feature\Regression;

use App\Models\Product;
use App\Models\ProductVariant;
use Tests\Support\StoreTestCase;

/** Product variants (text and color) and their images. */
class VariantsTest extends StoreTestCase
{
    private function save(array $variants)
    {
        $product = Product::first();

        return $this->asOwner()->put($this->url("admin/products/{$product->id}"), $variants + [
            'name' => $product->name, 'price' => 59.99, 'sku' => $product->sku, 'stock_qty' => 5, 'category_id' => $product->category_id, 'status' => 'active',
        ]);
    }

    public function test_variants_keep_their_ids(): void
    {
        $this->save(['variant_ids' => ['', ''], 'variant_names' => ['Size', 'Color'], 'variant_values' => ['Large', '#FF0000'],
            'variant_types' => ['text', 'color'], 'variant_prices' => ['5', '0'], 'variant_stocks' => ['2', '3']])->assertSessionHasNoErrors();
        [$size, $color] = ProductVariant::orderBy('id')->get()->all();
        $this->assertSame(['Large', '#ff0000', 'color'], [$size->value, $color->value, $color->option_type]);

        $this->save(['variant_ids' => [$color->id, ''], 'variant_names' => ['Color', 'Size'], 'variant_values' => ['#00ff00', 'Small'],
            'variant_types' => ['color', 'text'], 'variant_prices' => ['0', '0'], 'variant_stocks' => ['1', '1']])->assertSessionHasNoErrors();
        $this->assertSame('#00ff00', $color->fresh()->value);
        $this->assertNull($size->fresh());
        $this->assertSame(2, ProductVariant::count());
        $this->shop('/product/classic-sport-sneaker')->assertOk()->assertSee('#00ff00', false);
    }

    public function test_color_must_be_a_hex(): void
    {
        $this->save(['variant_names' => ['Color'], 'variant_values' => ['red'], 'variant_types' => ['color']])->assertSessionHasErrors('variant_values.0');
    }

    public function test_stock_is_the_variants_stock_when_there_are_variants(): void
    {
        $product = Product::first();
        $see = fn (string $schema, string $badge, bool $canBuy) => $this->shop("/product/{$product->slug}")->assertOk()
            ->assertSee("https://schema.org/{$schema}", false)->assertSee($badge)
            ->{$canBuy ? 'assertSee' : 'assertDontSee'}('Add to Shopping Bag');

        $product->update(['stock_qty' => 0]);
        $see('OutOfStock', 'Out of Stock', false);

        $large = $product->variants()->create(['name' => 'Size', 'value' => 'Large', 'price_adjustment' => 0, 'stock_qty' => 9]);
        $small = $product->variants()->create(['name' => 'Size', 'value' => 'Small', 'price_adjustment' => 0, 'stock_qty' => 4]);
        $see('InStock', 'In Stock (9)', true)->assertSee('max="9"', false);

        $product->update(['stock_qty' => 50]);
        $large->update(['stock_qty' => 0]);
        $see('InStock', 'In Stock (4)', true)->assertSee('name="variant_id" id="variant_id" value="' . $small->id . '"', false);
        $small->update(['stock_qty' => 0]);
        $see('OutOfStock', 'Out of Stock', false);
    }

    public function test_variant_images(): void
    {
        $row = ['variant_ids' => [''], 'variant_names' => ['Size'], 'variant_values' => ['L'], 'variant_types' => ['text']];
        $this->save($row + ['variant_images' => ["https://x.test/a.jpg\n{$this->upload()}\nhttps://x.test/a.jpg"]])->assertSessionHasNoErrors();
        $variant = ProductVariant::first();
        $this->assertSame(['https://x.test/a.jpg', $this->upload()], $variant->images->pluck('path')->all());
        $this->shop('/product/classic-sport-sneaker')->assertOk()->assertSee('x.test', false);

        $this->save($row + ['variant_images' => ['javascript:x']])->assertSessionHasErrors('variant_images.0');
        $this->save(['variant_ids' => [$variant->id]] + $row)->assertSessionHasNoErrors();
        $this->assertSame(2, $variant->images()->count());
        $this->asOwner()->get($this->url('admin/products/' . Product::first()->id . '/edit'))->assertOk();
    }
}
