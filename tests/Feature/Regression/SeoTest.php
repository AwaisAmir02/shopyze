<?php

namespace Tests\Feature\Regression;

use App\Models\Product;
use Illuminate\Support\Facades\Route;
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

    /** Every storefront route, so a new one is covered as well. */
    public function test_a_paused_store_answers_503_everywhere_but_its_dashboard(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'storefront.'));
        $this->assertGreaterThan(30, $routes->count());

        $pause = [
            'suspended' => fn () => $this->tenant->update(['status' => 'suspended']),
            'expired' => function () {
                $this->tenant->update(['status' => 'active']);
                $this->tenant->subscriptions()->update(['ends_at' => now()->subDay()]);
            },
        ];
        foreach ($pause as $state => $apply) {
            $apply();
            auth('client')->forgetUser();
            foreach ($routes as $route) {
                $path = preg_replace('/\{\w+\}/', 'about', $route->uri());
                $response = $this->call($route->methods()[0], $this->url($path));
                $label = "{$state}: {$route->methods()[0]} {$path}";
                $this->assertSame(503, $response->getStatusCode(), $label);
                $this->assertSame('86400', $response->headers->get('Retry-After'), $label);
                if (! in_array($route->getName(), ['storefront.robots', 'storefront.sitemap'], true)) {
                    $this->assertStringContainsString('Store Unavailable', $response->getContent(), $label);
                }
            }
            $this->get($this->url('admin/login'))->assertOk();
            $this->asOwner()->get($this->url('admin/products'))->assertRedirect($this->url('admin/billing'));
            $this->get($this->url('admin/billing'))->assertOk();
        }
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
