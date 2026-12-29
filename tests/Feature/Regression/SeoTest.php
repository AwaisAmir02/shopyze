<?php

namespace Tests\Feature\Regression;

use App\Models\Product;
use Tests\Support\StoreTestCase;

class SeoTest extends StoreTestCase
{
    public function test_canonical_og_and_schema(): void
    {
        $this->shop('/')->assertSee('<link rel="canonical" href="http://acme.localhost/">', false)
            ->assertSee('og:title', false)->assertSee('"@type": "Organization"', false);
        $this->shop('/product/classic-sport-sneaker')->assertOk()->assertSee('"@type": "Product"', false);
        $this->shop('/?search=x')->assertSee('noindex');
    }

    public function test_page_description_comes_from_the_first_text_block(): void
    {
        $page = $this->cmsPage();
        $this->section('text_block', ['html' => '<div><img src="' . $this->upload() . '"></div>'], ['page_id' => $page->id, 'sort_order' => 0]);
        $this->section('text_block', ['html' => '<div>Second block text</div>'], ['page_id' => $page->id, 'sort_order' => 1]);
        $this->shop('/pages/lookbook')->assertSee('<meta name="description" content="Second block text">', false);
    }

    public function test_sitemap_and_robots(): void
    {
        $this->cmsPage(['status' => 'draft']);
        $xml = $this->shop('/sitemap.xml')->assertOk()->getContent();
        foreach (['/pages/about', '/category/shoes-sneakers', '/product/classic-sport-sneaker'] as $path) {
            $this->assertStringContainsString("<loc>http://acme.localhost{$path}</loc>", $xml);
        }
        $this->assertStringNotContainsString('lookbook', $xml);
        $this->shop('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: http://acme.localhost/sitemap.xml');
    }

    public function test_a_paused_store_tells_search_engines_to_come_back(): void
    {
        $this->tenant->update(['status' => 'suspended']);
        foreach (['/robots.txt', '/sitemap.xml'] as $path) {
            $this->shop($path)->assertStatus(503)->assertHeader('Retry-After', '86400');
        }
        $this->shop('/')->assertForbidden();

        $this->tenant->update(['status' => 'active']);
        $this->tenant->subscriptions()->update(['status' => 'expired']);
        $this->shop('/robots.txt')->assertStatus(503);
    }

    public function test_the_stores_favicon_is_in_the_head_when_set(): void
    {
        $this->shop('/')->assertOk()->assertDontSee('rel="icon"', false);
        $this->tenant->update(['favicon_path' => $this->upload('icon.png')]);
        foreach (['/', '/product/classic-sport-sneaker', '/pages/about'] as $path) {
            $this->shop($path)->assertOk()->assertSee('<link rel="icon" href="' . $this->upload('icon.png') . '">', false);
        }
    }

    public function test_renaming_a_product_keeps_its_address(): void
    {
        $product = Product::where('slug', 'classic-sport-sneaker')->first();
        $this->asOwner()->put($this->url("admin/products/{$product->id}"), [
            'name' => 'Trail Runner', 'price' => 59.99, 'sku' => $product->sku, 'stock_qty' => 5,
            'category_id' => $product->category_id, 'status' => 'active',
        ])->assertSessionHasNoErrors();
        $this->shop('/product/classic-sport-sneaker')->assertOk()->assertSee('Trail Runner');
    }
}
