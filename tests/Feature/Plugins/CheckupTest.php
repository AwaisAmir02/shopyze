<?php

namespace Tests\Feature\Plugins;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SeoRedirect;
use App\Models\StorefrontSection;
use App\Plugins\PluginRegistry;
use App\Plugins\SeoTools\Checkup;
use App\Plugins\SeoTools\SearchAppearance;
use App\Plugins\StorePlugins;
use Tests\Support\StoreTestCase;

/** SEO Tools: the checkup, and that the website's words about the plugin hold. */
class CheckupTest extends StoreTestCase
{
    private const SCREEN = 'admin/plugins/seo-tools/checkup';

    protected function setUp(): void
    {
        parent::setUp();
        app(StorePlugins::class)->turn(app(PluginRegistry::class)->find('seo-tools'), true);
    }

    /** @return list<string> "name" or "name (note)" */
    private function found(string $check): array
    {
        app()->forgetScopedInstances();

        return array_map(fn ($f) => $f['name'] . ($f['note'] ? " ({$f['note']})" : ''), app(Checkup::class)->run()[$check]);
    }

    private function choose($subject, array $values): void
    {
        app(SearchAppearance::class)->save($subject, $values);
    }

    public function test_descriptions(): void
    {
        $product = Product::first();
        $category = $product->category;
        $this->assertNotContains($product->name, $this->found('descriptions'));
        $this->assertContains($category->name, $this->found('descriptions'));
        $category->update(['meta_description' => 'Shoes for every day.']);
        $this->assertNotContains($category->name, $this->found('descriptions'));

        $product->update(['description' => ' <p> </p>']);
        $this->assertContains($product->name, $this->found('descriptions'));
        $this->choose($product, ['description' => 'Light shoes.']);
        $this->assertNotContains($product->name, $this->found('descriptions'));

        $this->cmsPage();
        $draft = $this->cmsPage(['title' => 'Secret', 'slug' => 'secret', 'status' => 'draft']);
        $this->assertContains('Lookbook', $this->found('descriptions'));
        $this->assertNotContains($draft->title, $this->found('descriptions'));
    }

    public function test_long_titles(): void
    {
        $product = Product::first();
        $product->update(['name' => str_repeat('ا', 60)]);
        $this->assertSame([], $this->found('titles'));
        $product->update(['name' => str_repeat('ا', 61)]);
        $this->assertSame([$product->name . ' (61 letters)'], $this->found('titles'));
        $this->choose($product, ['title' => 'Short']);
        $this->assertSame([], $this->found('titles'));
    }

    public function test_pictures_for_sharing(): void
    {
        $this->tenant->update(['logo_path' => null]);
        ProductImage::query()->delete();
        Category::query()->update(['image_path' => null]);
        $product = Product::first();
        $this->assertContains('Homepage', $this->found('images'));
        $this->assertContains($product->name, $this->found('images'));

        $this->choose($product, ['image' => 'https://x.test/a.jpg']);
        $this->assertNotContains($product->name, $this->found('images'));
        app(StorePlugins::class)->saveSettings(app(PluginRegistry::class)->find('seo-tools'), ['share_image' => 'https://x.test/a.jpg']);
        $this->assertSame([], $this->found('images'));
    }

    public function test_hidden_and_inactive_pages_are_left_out(): void
    {
        $product = Product::first();
        $product->update(['name' => str_repeat('a', 70)]);
        $this->choose($product, ['noindex' => true]);
        $this->assertSame([], $this->found('titles'));
        $this->choose($product, ['noindex' => false]);
        $this->assertCount(1, $this->found('titles'));
        $product->update(['status' => 'inactive']);
        $this->assertSame([], $this->found('titles'));
    }

    public function test_images_without_a_description(): void
    {
        StorefrontSection::query()->delete();
        $this->section('image', ['image_url' => 'https://x.test/a.jpg', 'alt' => '']);
        $this->section('image', ['image_url' => 'https://x.test/a.jpg', 'alt' => 'A shoe']);
        $this->section('image', ['image_url' => 'https://x.test/a.jpg', 'alt' => ''], ['is_enabled' => false]);
        $this->section('image_gallery', ['images' => [['image_url' => 'https://x.test/a.jpg', 'caption' => null], ['image_url' => 'https://x.test/b.jpg'], ['image_url' => 'https://x.test/c.jpg', 'caption' => 'C']]], ['page_id' => $this->cmsPage()->id]);
        $this->assertSame(['Homepage (1 image)', 'Lookbook (2 images)'], $this->found('alts'));
    }

    public function test_links_that_lead_nowhere(): void
    {
        StorefrontSection::query()->delete();
        MenuItem::where('type', 'url')->delete();
        $this->cmsPage(['slug' => 'secret', 'status' => 'draft']);
        $html = fn (string ...$links) => '<p>' . implode(' ', array_map(fn ($l) => '<a href="' . e($l) . '">x</a>', $links)) . '</p>';

        // Everything here works, is on another website, or isn't a page.
        $this->section('button', ['label' => 'Go', 'url' => '/?sort=price&a=1']);
        $this->section('text_block', ['html' => $html('/product/classic-sport-sneaker', '/category/shoes-sneakers?page=2', '/pages/about#team', '/blog', '/cart', 'http://acme.localhost/pages/about', '/robots.txt', '/index.php',
            'https://x.test/nope', '#top', 'mailto:a@b.test', 'tel:123')]);
        $this->assertSame([], $this->found('links'));

        MenuItem::create(['menu_id' => Menu::value('id'), 'type' => 'url', 'label' => 'Sale', 'url' => '/sale', 'sort_order' => 90]);
        $this->section('hero_slider', ['slides' => [['image_url' => '/storage/missing.jpg', 'cta_link' => '/category/gone']]]);
        $this->section('text_block', ['html' => $html('/product/gone', '/pages/secret', '/product/gone')], ['page_id' => $this->cmsPage()->id]);
        Post::create(['title' => 'Care', 'slug' => 'care', 'body' => $html('http://acme.localhost/blog/nope'), 'status' => 'published', 'published_at' => now()->subDay()]);
        Post::create(['title' => 'Later', 'slug' => 'later', 'body' => $html('/nope'), 'status' => 'draft']);
        $this->assertSame(['Menu: Sale (/sale)', 'Homepage (/category/gone)', 'Lookbook (/product/gone)', 'Lookbook (/pages/secret)', 'Blog post: Care (/blog/nope)'], $this->found('links'));

        SeoRedirect::create(['from_path' => '/sale', 'to_url' => '/']);
        $this->assertNotContains('Menu: Sale (/sale)', $this->found('links'));
    }

    public function test_the_screen_links_to_where_each_thing_is_fixed(): void
    {
        $page = $this->cmsPage();
        $this->section('button', ['label' => 'Go', 'url' => '/nowhere'], ['page_id' => $page->id]);
        $product = Product::first();
        $product->update(['name' => str_repeat('a', 70)]);
        $this->asOwner()->get($this->url(self::SCREEN))->assertOk()->assertSee('/nowhere')->assertSee('70 letters')->assertSee('All good')
            ->assertSee("/admin/builder/page:{$page->id}\"", false)
            ->assertSee("/search-appearance/product/{$product->id}\"", false)->assertSee("/admin/pages/{$page->id}/edit\"", false);

        foreach (range(1, 30) as $i) {
            Category::create(['name' => "Extra {$i}"]);
        }
        $this->get($this->url(self::SCREEN))->assertOk()->assertSee('more. They show up here');

        preg_match_all('#href="([^"]+)"[^>]*aria-label="Fix #', $this->get($this->url(self::SCREEN))->getContent(), $links);
        foreach (array_unique($links[1]) as $link) {
            $this->get(html_entity_decode($link))->assertOk();
        }
    }

    public function test_only_the_owner_while_on_and_only_this_store(): void
    {
        [$other] = $this->makeStore('other');
        Product::withoutGlobalScopes()->where('tenant_id', $other->id)->update(['name' => str_repeat('z', 70)]);
        app()->instance('tenant', $this->tenant);
        $this->assertSame([], $this->found('titles'));

        $this->actingAs($this->makeStaff(), 'client')->get($this->url(self::SCREEN))->assertForbidden();
        app(StorePlugins::class)->turn(app(PluginRegistry::class)->find('seo-tools'), false);
        $this->asOwner()->get($this->url(self::SCREEN))->assertNotFound();
    }

    /** The website says the plugin is free on every plan and lists what it does. */
    public function test_what_the_website_says_is_true(): void
    {
        $this->get('http://localhost/features')->assertOk()->assertSee('SEO Tools, a plugin that is free on every plan');
        $this->tenant->plan->update(['price' => 0, 'custom_domain_allowed' => false, 'features' => []]);
        $this->asOwner()->get($this->url('admin/plugins'))->assertOk()->assertSeeInOrder(['Search appearance', 'Redirects', 'Broken links', 'Checkup', 'Settings']);
    }
}
