<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Tests\Support\StoreTestCase;

/** Tags, the product's address, copies, and CSV files out and in. */
class ProductCsvTest extends StoreTestCase
{
    private function form(array $fields = []): array
    {
        return $fields + ['name' => 'Wool Scarf', 'price' => '40', 'sku' => 'SCARF', 'stock_qty' => 5, 'category_id' => Category::first()->id, 'status' => 'active'];
    }

    private function import(string $csv, array $fields = [])
    {
        return $this->asOwner()->from($this->url('admin/products/import'))
            ->post($this->url('admin/products/import'), $fields + ['file' => UploadedFile::fake()->createWithContent('p.csv', $csv)]);
    }

    private function mistakes($response): string
    {
        $response->assertSessionHasErrors('file');

        return implode("\n", session('errors')->get('file'));
    }

    public function test_tags_are_tidied_filter_the_list_and_are_found_by_shoppers(): void
    {
        $this->asOwner()->post($this->url('admin/products'), $this->form(['tags' => ' Winter,  warm  wool ,winter,, gift_50%']))->assertSessionHasNoErrors();
        $this->assertSame('Winter, warm wool, gift_50%', Product::where('sku', 'SCARF')->value('tags'));

        foreach (['winter' => true, 'warm' => false, 'gift_50%' => true, 'giftx50%' => false] as $tag => $found) {
            $page = $this->get($this->url('admin/products?tag=' . urlencode($tag)))->assertOk();
            $this->assertSame($found ? 1 : 0, $page->viewData('products')->total(), $tag);
        }
        $this->shop('/?search=warm wool')->assertOk()->assertSee('Wool Scarf');
        $this->shop('/?search=nothing')->assertOk()->assertDontSee('Wool Scarf');

        $this->asOwner()->post($this->url('admin/products'), $this->form(['sku' => 'B', 'tags' => str_repeat('x', 41)]))->assertSessionHasErrors('tags');
        $this->post($this->url('admin/products'), $this->form(['sku' => 'B', 'tags' => implode(',', range(1, 21))]))->assertSessionHasErrors('tags');
    }

    public function test_the_address_can_be_chosen_and_stays_when_the_name_changes(): void
    {
        $this->asOwner()->post($this->url('admin/products'), $this->form(['slug' => ' Warm-Scarf ']))->assertSessionHasNoErrors();
        $scarf = Product::where('sku', 'SCARF')->firstOrFail();
        $this->assertSame('warm-scarf', $scarf->slug);

        $edit = $this->url("admin/products/{$scarf->id}");
        $this->put($edit, $this->form(['name' => 'Renamed', 'slug' => '']))->assertSessionHasNoErrors();
        $this->assertSame('warm-scarf', $scarf->fresh()->slug);
        $this->put($edit, $this->form(['slug' => 'soft-scarf']))->assertSessionHasNoErrors();
        $this->shop('/product/soft-scarf')->assertOk();

        $this->asOwner();
        foreach (['two words', 'a--b', '../x', Product::where('sku', '!=', 'SCARF')->value('slug')] as $slug) {
            $this->put($edit, $this->form(['slug' => $slug]))->assertSessionHasErrors('slug');
        }
        // Another store's address is free here.
        $foreign = $this->foreignProduct();
        $foreign->forceFill(['slug' => 'only-there'])->saveQuietly();
        $this->put($edit, $this->form(['slug' => 'only-there']))->assertSessionHasNoErrors();
        $this->assertSame('only-there', $scarf->fresh()->slug);
    }

    public function test_the_short_description_goes_out_and_comes_in(): void
    {
        $product = Product::first();
        $product->update(['short_description' => 'In short', 'description' => 'At length']);
        $row = iterator_to_array(app(\App\Services\Catalog\ProductCsv::class)->rows(Product::with(['category.parent', 'images', 'variants'])->whereKey($product->id)->get()), false)[0];
        $columns = array_keys(\App\Services\Catalog\ProductCsv::COLUMNS);
        $this->assertCount(count($columns), $row);
        $this->assertSame(['In short', 'At length'], [$row[array_search('short_description', $columns)], $row[array_search('description', $columns)]]);

        $this->import("SKU,Short description\n{$product->sku},Shorter")->assertSessionHasNoErrors();
        $this->assertSame(['Shorter', 'At length'], [$product->fresh()->short_description, $product->fresh()->description]);
        $this->import("SKU,Description\n{$product->sku},\"Up to < 10 & more\n\nNew <line\"")->assertSessionHasNoErrors();
        $this->assertSame('Up to &lt; 10 &amp; more<br /><br />New &lt;line', $product->fresh()->description);
        $this->import("SKU,Description\n{$product->sku},<p>From <b onclick=x>HTML</b></p>")->assertSessionHasNoErrors();
        $this->assertSame('<p>From <b>HTML</b></p>', $product->fresh()->description);
        $this->import("SKU,Short description\n{$product->sku},")->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->short_description);
        $this->assertStringContainsString('Row 2', $this->mistakes($this->import("SKU,Short description\n{$product->sku}," . str_repeat('x', 301))));
    }

    private function foreignProduct(): Product
    {
        [$other] = $this->makeStore('other');
        $id = \DB::table('products')->insertGetId(['tenant_id' => $other->id, 'name' => 'Theirs', 'slug' => 'theirs', 'sku' => 'T1', 'price' => 1, 'created_at' => now()]);
        app()->instance('tenant', $this->tenant);

        return Product::withoutGlobalScopes()->findOrFail($id);
    }

    public function test_a_copy_is_hidden_and_complete(): void
    {
        $product = Product::first();
        $product->update(['tags' => 'a, b', 'status' => 'active']);
        $variant = $product->variants()->create(['name' => 'Size', 'value' => 'L', 'option_type' => 'text', 'price_adjustment' => 3, 'stock_qty' => 4]);
        $variant->images()->create(['path' => 'https://x.test/l.jpg', 'sort_order' => 1]);
        $product->images()->create(['path' => 'https://x.test/p.jpg', 'sort_order' => 9]);

        $this->asOwner()->post($this->url("admin/products/{$product->id}/duplicate"))->assertRedirect();
        $this->post($this->url("admin/products/{$product->id}/duplicate"))->assertRedirect();
        [$copy, $second] = Product::where('name', $product->name . ' (copy)')->orderBy('id')->get()->all();
        $this->assertSame(['inactive', $product->sku . '-copy', 'a, b', $product->category_id], [$copy->status, $copy->sku, $copy->tags, $copy->category_id]);
        $this->assertSame($product->sku . '-copy-2', $second->sku);
        $this->assertNotSame($copy->slug, $second->slug);
        $this->assertSame($product->images()->pluck('path')->all(), $copy->images()->pluck('path')->all());
        $this->assertSame('https://x.test/l.jpg', $copy->variants()->where('value', 'L')->first()->images()->value('path'));
        $this->assertSame($product->variants()->count(), $copy->variants()->count());

        $this->tenant->plan->update(['max_products' => Product::count()]);
        $this->post($this->url("admin/products/{$product->id}/duplicate"))->assertSessionHas('error');

        $foreign = $this->foreignProduct();
        $this->post($this->url("admin/products/{$foreign->id}/duplicate"))->assertNotFound();
        $this->post($this->url('admin/products/import'), ['file' => UploadedFile::fake()->createWithContent('p.csv', "SKU,Price\nT1,9\n")])->assertSessionHasErrors('file');
        $this->assertSame('1.00', Product::withoutGlobalScopes()->find($foreign->id)->price);
    }

    public function test_an_exported_file_can_be_changed_and_imported(): void
    {
        $parent = Category::create(['name' => 'Home']);
        $child = Category::create(['name' => 'Rugs', 'parent_id' => $parent->id]);
        $rug = Product::create(['name' => '=Rug, "big"', 'slug' => 'rug', 'sku' => 'RUG', 'price' => 1200, 'compare_at_price' => 1500, 'stock_qty' => 3,
            'status' => 'active', 'category_id' => $child->id, 'tags' => 'floor, wool', 'description' => '<div>One<br /><strong>Two</strong></div><ul><li>Three &amp; four</li></ul>', 'is_featured' => true]);
        $rug->images()->create(['path' => 'https://x.test/a.jpg', 'sort_order' => 1]);
        $small = $rug->variants()->create(['name' => 'Size', 'value' => 'S', 'option_type' => 'text', 'price_adjustment' => 0, 'stock_qty' => 1]);
        $rug->variants()->create(['name' => 'Color', 'value' => '#ff0000', 'option_type' => 'color', 'price_adjustment' => -5, 'stock_qty' => 2]);

        $csv = $this->asOwner()->get($this->url('admin/products/export?search=RUG'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=Rug", $csv);
        // Without the formatting, which an unchanged description keeps below.
        $this->assertStringContainsString("One\nTwo\n- Three & four", $csv);
        $before = fn () => [$rug->fresh()->only(['name', 'slug', 'sku', 'price', 'compare_at_price', 'stock_qty', 'status', 'category_id', 'tags', 'description', 'is_featured']),
            $rug->images()->pluck('path')->all(), $rug->variants()->orderBy('id')->get()->map->only(['id', 'name', 'value', 'option_type', 'price_adjustment', 'stock_qty'])->all()];
        $was = $before();
        $this->import($csv)->assertSessionHasNoErrors()->assertSessionHas('success', 'Import finished: 0 added, 1 updated.');
        $this->assertEquals($was, $before());

        // Only some columns, separated by semicolons; the rest stays.
        $this->import("sku;price;compare-at price;Stock;Name;Option name;Option value;Option stock\nrug;\"1,100.50\";;;;Size;S;9\nRUG;;;;;Size;XL;0\n")->assertSessionHasNoErrors();
        $rug->refresh();
        $this->assertSame(['1100.50', null, 3, '=Rug, "big"', 'floor, wool'], [$rug->price, $rug->compare_at_price, $rug->stock_qty, $rug->name, $rug->tags]);
        $this->assertSame([9, 3], [$small->fresh()->stock_qty, $rug->variants()->count()]);
    }

    public function test_new_products_and_categories(): void
    {
        $csv = "SKU,Name,Price,Category,Tags,Images\nN1,Caf\xE9 mug,0,Kitchen,\"a,b\",https://x.test/1.jpg https://x.test/2.jpg\nN2,Plate,5,kitchen,,\n";
        $this->assertStringContainsString('Row 2: there is no category Kitchen', $this->mistakes($this->import($csv)));
        $this->assertFalse(Category::where('name', 'Kitchen')->exists());

        $this->import($csv, ['create_categories' => 1])->assertSessionHasNoErrors();
        $mug = Product::where('sku', 'N1')->firstOrFail();
        $this->assertSame(['Café mug', 'cafe-mug', 'inactive', 'a, b', '0.00', 2], [$mug->name, $mug->slug, $mug->status, $mug->tags, $mug->price, $mug->images()->count()]);
        $this->assertSame(1, Category::where('name', 'Kitchen')->count());
        $this->assertSame($mug->category_id, Product::where('sku', 'N2')->value('category_id'));

        $example = $this->get($this->url('admin/products/import/example'))->assertOk()->streamedContent();
        $this->import($example, ['create_categories' => 1])->assertSessionHasNoErrors();
        $this->assertSame(2, Product::where('sku', 'TEE-01')->first()->variants()->count());
    }

    public function test_one_mistake_stops_the_whole_file(): void
    {
        $taken = Product::first();
        $category = Category::first()->name;
        $count = Product::count();
        $csv = "SKU,Name,URL,Price,Compare-at price,Stock,Status,Category,Images,Option name,Option value\n"
            . "OK,Fine,,5,,1,active,{$category},,,\n"
            . ",No sku,,5,,1,active,{$category},,,\n";
        $this->assertStringContainsString('Row 3: the SKU is missing', $this->mistakes($this->import($csv)));

        $csv = "SKU,Name,URL,Price,Compare-at price,Stock,Status,Category,Images,Option name,Option value\n"
            . "OK,Fine,,5,,1,active,{$category},,,\n"
            . "B1,,,abc,,-1,open,{$category},,,\n"
            . "B2,Two,{$taken->slug},5,4,1.5,active,{$category},javascript:alert(1),Size,\n"
            . "B3,Three,bad slug,5,,1,active,{$category},/storage/uploads/999999/x.jpg,,\n";
        $text = $this->mistakes($this->import($csv));
        foreach (['Row 3: The name field is required', 'Row 3: The price', 'Row 3: The stock', 'Row 3: The status', 'Row 4: another product already uses the URL',
            'Row 4: The compare-at price must be higher', 'Row 4: The stock', 'Row 4: images must', 'Row 4: The option value', 'Row 5: The URL may only', 'Row 5: images must'] as $line) {
            $this->assertStringContainsString($line, $text);
        }
        $this->assertStringContainsString('must be SKU', $this->mistakes($this->import("Name,Price\nA,1\n")));
        $this->assertStringContainsString('no products', $this->mistakes($this->import("SKU,Name\n")));
        $this->assertStringContainsString('already used in row 2', $this->mistakes($this->import("SKU,Name,Price,Category\nA,A,1,{$category}\na,B,1,{$category}\n")));
        $this->tenant->plan->update(['max_products' => $count + 1]);
        $this->assertStringContainsString("allows " . ($count + 1), $this->mistakes($this->import("SKU,Name,Price,Category\nA,A,1,{$category}\nB,B,1,{$category}\n")));
        $this->assertSame($count, Product::count());

        $this->post($this->url('admin/products/import'), ['file' => UploadedFile::fake()->create('p.php', 1)])->assertSessionHasErrors('file');
    }
}
