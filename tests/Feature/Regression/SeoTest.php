<?php

namespace Tests\Feature\Regression;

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
}
