<?php

namespace Tests\Feature\Plugins;

use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Plugins\PluginRegistry;
use App\Plugins\StorePlugins;
use App\Services\Media\MediaLibrary;
use Illuminate\Support\Facades\Route;
use Tests\Support\StoreTestCase;

/** SEO Tools: titles, descriptions, share images and hiding single pages. */
class SearchAppearanceTest extends StoreTestCase
{
    private const SCREEN = 'admin/plugins/seo-tools/search-appearance';
    private const PRODUCT = '/product/classic-sport-sneaker';

    protected function setUp(): void
    {
        parent::setUp();
        $this->turn(true);
    }

    private function turn(bool $on): void
    {
        app(StorePlugins::class)->turn(app(PluginRegistry::class)->find('seo-tools'), $on);
    }

    private function save(string $type, int $id, array $values)
    {
        return $this->asOwner()->put($this->url(self::SCREEN . "/{$type}/{$id}"), $values + ['noindex' => 0]);
    }

    /** The page's HTML, as in a request of its own. */
    private function html(string $path): string
    {
        app()->forgetScopedInstances();
        collect(Route::getRoutes()->getRoutes())->each->flushController();

        return preg_replace('/(name="csrf-token" content=|name="_token" value=)"[^"]*"/', '$1""', $this->shop($path)->assertOk()->getContent());
    }

    private function tag(string $html, string $name): ?string
    {
        return preg_match('/<meta (?:name|property)="' . preg_quote($name, '/') . '" content="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : null;
    }

    private function fullTitle(string $html): string
    {
        preg_match('#<title>(.*?)</title>#', $html, $m);

        return html_entity_decode($m[1], ENT_QUOTES);
    }

    private function blogPost(): Post
    {
        return Post::create(['title' => 'Care guide', 'slug' => 'care-guide', 'body' => '<p>Hi</p>', 'status' => 'published', 'published_at' => now()]);
    }

    public function test_a_products_title_description_and_image(): void
    {
        $product = Product::where('slug', 'classic-sport-sneaker')->first();
        $this->save('product', $product->id, ['title' => 'Sneakers & more', 'description' => 'Light, soft shoes.', 'image' => $this->upload('share.jpg')])
            ->assertSessionHasNoErrors()->assertRedirect($this->url(self::SCREEN . "/product/{$product->id}"));

        $html = $this->html(self::PRODUCT);
        $this->assertSame('Sneakers & more - Acme', $this->fullTitle($html));
        foreach (['og:title' => 'Sneakers & more', 'description' => 'Light, soft shoes.', 'twitter:description' => 'Light, soft shoes.',
            'og:image' => 'http://acme.localhost' . $this->upload('share.jpg'), 'twitter:card' => 'summary_large_image', 'robots' => null] as $name => $value) {
            $this->assertSame($value, $this->tag($html, $name), $name);
        }
        $this->assertStringContainsString('<h1 class="text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">Classic Sport Sneaker</h1>', $html);
        $this->asOwner()->get($this->url(self::SCREEN . "/product/{$product->id}"))->assertOk()->assertSee('Sneakers &amp; more - Acme', false);
    }

    public function test_the_homepages_title_is_used_as_typed(): void
    {
        $this->save('home', $this->tenant->id, ['title' => 'Shoes in Lahore', 'description' => 'Made here.'])->assertSessionHasNoErrors();
        $html = $this->html('/');
        $this->assertSame('Shoes in Lahore', $this->fullTitle($html));
        $this->assertSame('Made here.', $this->tag($html, 'description'));
        // A search of the homepage is another page.
        $this->assertStringNotContainsString('Shoes in Lahore', $this->html('/?search=x'));
    }

    /** Categories, pages and posts have those fields on their own edit screens. */
    public function test_other_types_take_only_an_image_and_hiding(): void
    {
        $category = Category::where('slug', 'shoes-sneakers')->first();
        $page = $this->cmsPage();
        $post = $this->blogPost();
        foreach ([['category', $category->id, $category->path()], ['page', $page->id, '/pages/lookbook'], ['post', $post->id, '/blog/care-guide']] as [$type, $id, $path]) {
            $title = $this->fullTitle($this->html($path));
            $this->save($type, $id, ['title' => 'Ignored', 'image' => 'https://x.test/a.jpg', 'noindex' => 1])->assertSessionHasNoErrors();

            $html = $this->html($path);
            $this->assertSame($title, $this->fullTitle($html), $type);
            $this->assertSame(['https://x.test/a.jpg', 'noindex, follow'], [$this->tag($html, 'og:image'), $this->tag($html, 'robots')], $type);
            $this->asOwner()->get($this->url(self::SCREEN . "/{$type}/{$id}"))->assertOk()->assertDontSee('name="title"', false);
        }
    }

    public function test_hidden_pages_leave_the_sitemap_while_the_plugin_is_on(): void
    {
        $product = Product::where('slug', 'classic-sport-sneaker')->first();
        $this->save('product', $product->id, ['noindex' => 1]);
        $this->save('page', Page::where('slug', 'about')->value('id'), ['noindex' => 1]);

        $sitemap = $this->html('/sitemap.xml');
        $this->assertStringNotContainsString(self::PRODUCT . '<', $sitemap);
        $this->assertStringNotContainsString('/pages/about<', $sitemap);
        $this->assertStringContainsString('/category/shoes-sneakers<', $sitemap);
        $this->assertStringContainsString('noindex', $this->html(self::PRODUCT));

        $this->turn(false);
        $this->assertStringContainsString(self::PRODUCT . '<', $this->html('/sitemap.xml'));
        $this->assertStringNotContainsString('noindex', $this->html(self::PRODUCT));
    }

    public function test_the_default_share_image_comes_before_the_logo_and_after_the_pages_own(): void
    {
        $this->tenant->update(['logo_path' => 'https://x.test/logo.png']);
        $own = $this->tag($this->html(self::PRODUCT), 'og:image');
        $this->assertSame('https://x.test/logo.png', $this->tag($this->html('/pages/about'), 'og:image'));

        $this->asOwner()->put($this->url('admin/plugins/seo-tools/settings'), ['share_image' => 'https://x.test/share.jpg'])->assertSessionHasNoErrors();
        $this->assertSame('https://x.test/share.jpg', $this->tag($this->html('/pages/about'), 'og:image'));
        $this->assertSame('https://x.test/share.jpg', $this->tag($this->html('/'), 'og:image'));
        $this->assertSame($own, $this->tag($this->html(self::PRODUCT), 'og:image'));

        $this->asOwner()->put($this->url('admin/plugins/seo-tools/settings'), ['share_image' => 'javascript:x'])->assertSessionHasErrors('share_image');
    }

    public function test_off_or_nothing_chosen_leaves_the_storefront_byte_for_byte_the_same(): void
    {
        $product = Product::where('slug', 'classic-sport-sneaker')->first();
        $paths = ['/', self::PRODUCT, '/category/shoes-sneakers', '/pages/about', '/blog', '/cart', '/sitemap.xml'];
        $read = fn () => array_map(fn ($path) => $this->html($path), $paths);

        $this->turn(false);
        $before = $read();
        $this->turn(true);
        $this->assertSame($before, $read(), 'on, nothing chosen');

        $this->save('product', $product->id, ['title' => 'New', 'noindex' => 1]);
        $this->save('home', $this->tenant->id, ['title' => 'New', 'image' => 'https://x.test/a.jpg']);
        $this->assertNotSame($before, $read());
        $this->turn(false);
        $this->assertSame($before, $read(), 'off');

        // Emptying everything removes the record.
        $this->turn(true);
        $this->save('product', $product->id, ['title' => '', 'description' => '', 'image' => '']);
        $this->save('home', $this->tenant->id, ['title' => '', 'image' => '']);
        $this->assertSame(0, SeoMeta::count());
        $this->assertSame($before, $read(), 'emptied');
    }

    public function test_the_list_shows_what_was_changed(): void
    {
        $product = Product::first();
        $this->save('product', $product->id, ['title' => 'New', 'noindex' => 1]);
        $list = $this->url(self::SCREEN);
        $this->asOwner()->get($list)->assertOk()->assertSee('Homepage')->assertSee($product->name)->assertSee('Hidden from search');
        $this->get("{$list}?q=no-such-thing")->assertOk()->assertDontSee('Hidden from search')->assertSee('Nothing matches your search.');
        foreach (['category' => 'Shoes', 'page' => 'About', 'post' => 'Nothing here yet.', 'nope' => $product->name] as $type => $text) {
            $this->get("{$list}?type={$type}")->assertOk()->assertSee($text);
        }
        $this->get($this->url('admin/plugins'))->assertSee($list, false);
    }

    public function test_bad_values_are_refused(): void
    {
        $id = Product::value('id');
        $this->save('product', $id, ['title' => str_repeat('a', 256), 'description' => str_repeat('a', 321), 'image' => 'javascript:x'])
            ->assertSessionHasErrors(['title', 'description', 'image']);
        $this->assertSame(0, SeoMeta::count());
        $this->save('nope', $id, [])->assertNotFound();
        $this->save('product', 999999, [])->assertNotFound();
    }

    public function test_only_the_owner_and_only_while_on(): void
    {
        $id = Product::value('id');
        $edit = $this->url(self::SCREEN . "/product/{$id}");
        $this->turn(false);
        $this->asOwner()->get($this->url(self::SCREEN))->assertNotFound();
        $this->save('product', $id, ['title' => 'x'])->assertNotFound();

        $this->turn(true);
        $this->actingAs($this->makeStaff(), 'client');
        $this->get($this->url(self::SCREEN))->assertForbidden();
        $this->get($edit)->assertForbidden();
        $this->put($edit, ['title' => 'x', 'noindex' => 0])->assertForbidden();
        $this->assertSame(0, SeoMeta::count());
    }

    public function test_another_stores_pages_cannot_be_reached(): void
    {
        [$other] = $this->makeStore('other');
        $theirs = Product::withoutGlobalScopes()->where('tenant_id', $other->id)->value('id');
        app()->instance('tenant', $this->tenant);

        $this->save('product', $theirs, ['title' => 'Mine now'])->assertNotFound();
        $this->save('home', $other->id, ['title' => 'Mine now'])->assertNotFound();
        $this->assertSame(0, SeoMeta::withoutGlobalScopes()->count());
    }

    public function test_deleting_a_page_removes_its_choices_and_images_in_use_are_known(): void
    {
        $page = $this->cmsPage();
        $asset = (new MediaAsset())->forceFill(['tenant_id' => $this->tenant->id, 'path' => 'a.jpg', 'url' => $this->upload()]);
        $this->save('page', $page->id, ['image' => $asset->url])->assertSessionHasNoErrors();
        app(StorePlugins::class)->saveSettings(app(PluginRegistry::class)->find('seo-tools'), ['share_image' => $asset->url]);
        $this->assertSame(['Share image of “Lookbook”', 'SEO Tools settings'], app(MediaLibrary::class)->usages($asset));

        $page->delete();
        $this->assertSame(0, SeoMeta::count());
    }
}
