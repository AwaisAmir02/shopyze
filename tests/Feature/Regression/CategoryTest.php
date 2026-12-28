<?php

namespace Tests\Feature\Regression;

use App\Models\Category;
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
