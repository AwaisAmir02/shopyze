<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
use App\Models\Product;
use Tests\Support\StoreTestCase;

class CategoryTest extends StoreTestCase
{
    public function test_slug_urls_and_legacy_redirect(): void
    {
        $category = Category::where('slug', 'shoes-sneakers')->firstOrFail();
        $this->shop('/category/shoes-sneakers')->assertOk()->assertSee('Classic Sport Sneaker');
        $this->shop("/?category={$category->id}&sort=newest")->assertStatus(301)->assertRedirect($this->url('/category/shoes-sneakers?sort=newest'));
        $this->shop('/category/nope')->assertNotFound();
    }

    public function test_a_parent_category_shows_the_products_of_those_under_it(): void
    {
        $lights = Category::create(['name' => 'Automotive Lighting']);
        $flashers = Category::create(['name' => 'Flasher Lights', 'parent_id' => $lights->id]);
        $strobes = Category::create(['name' => 'Strobes', 'parent_id' => $flashers->id]);
        foreach ([[$flashers, 'Amber Flasher', 'active'], [$strobes, 'Tiny Strobe', 'active'], [$flashers, 'Hidden Flasher', 'inactive']] as [$category, $name, $status]) {
            Product::create(['category_id' => $category->id, 'name' => $name, 'slug' => Product::uniqueSlug($name), 'sku' => $name, 'price' => 100, 'stock_qty' => 5, 'status' => $status]);
        }

        $this->shop('/category/automotive-lighting')->assertOk()->assertSee('Amber Flasher')->assertSee('Tiny Strobe')
            ->assertDontSee('Hidden Flasher')->assertDontSee('Classic Sport Sneaker');
        $this->shop('/category/automotive-lighting?search=strobe')->assertSee('Tiny Strobe')->assertDontSee('Amber Flasher');
        // Not the other way round: a category doesn't show what is above it or beside it.
        $this->shop('/category/strobes')->assertSee('Tiny Strobe')->assertDontSee('Amber Flasher');

        // The blocks that show a category show the same.
        $this->tenant->storefrontSections()->delete();
        $this->section('product_carousel', ['source' => 'category', 'category_id' => $lights->id, 'limit' => 8]);
        $this->shop('/')->assertSee('Amber Flasher')->assertSee('Tiny Strobe')->assertDontSee('Classic Sport Sneaker');
        $this->tenant->storefrontSections()->delete();
        $this->section('tabbed_product_group', ['tabs' => [['tab_label' => 'Lights', 'category_id' => $lights->id, 'limit' => 8]]]);
        $this->shop('/')->assertSee('Amber Flasher')->assertSee('Tiny Strobe')->assertDontSee('Classic Sport Sneaker');
    }

    public function test_create_update_and_rules(): void
    {
        $url = $this->url('admin/categories');
        $this->asOwner()->post($url, ['name' => 'Winter Sale'])->assertSessionHasNoErrors();
        $category = Category::where('slug', 'winter-sale')->firstOrFail();
        $this->asOwner()->post($url, ['name' => 'Dup', 'slug' => 'winter-sale'])->assertSessionHasErrors('slug');
        $this->asOwner()->put("{$url}/{$category->id}", ['name' => 'Renamed', 'slug' => 'winter-sale'])->assertSessionHasNoErrors();
        $this->assertSame(['Renamed', 'winter-sale'], [$category->fresh()->name, $category->fresh()->slug]);
        $this->asOwner()->put("{$url}/{$category->id}", ['name' => 'R', 'parent_id' => $category->id])->assertSessionHasErrors('parent_id');
        $this->asOwner()->get($url)->assertOk();
    }
}
