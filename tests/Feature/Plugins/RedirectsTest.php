<?php

namespace Tests\Feature\Plugins;

use App\Models\Category;
use App\Models\Domain;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoBrokenLink;
use App\Models\SeoRedirect;
use App\Plugins\PluginRegistry;
use App\Plugins\SeoTools\BrokenLinks;
use App\Plugins\SeoTools\Redirects;
use App\Plugins\StorePlugins;
use Tests\Support\StoreTestCase;

/** SEO Tools: redirects from old addresses, and the broken links report. */
class RedirectsTest extends StoreTestCase
{
    private const REDIRECTS = 'admin/plugins/seo-tools/redirects';
    private const BROKEN = 'admin/plugins/seo-tools/broken-links';

    protected function setUp(): void
    {
        parent::setUp();
        $this->turn(true);
    }

    private function turn(bool $on): void
    {
        app(StorePlugins::class)->turn(app(PluginRegistry::class)->find('seo-tools'), $on);
    }

    private function add(string $from, string $to)
    {
        return $this->asOwner()->post($this->url(self::REDIRECTS), ['from' => $from, 'to' => $to]);
    }

    private function assertLeads(string $from, string $to): void
    {
        $response = $this->shop($from);
        $this->assertSame([301, $to], [$response->getStatusCode(), $response->headers->get('Location')], $from);
    }

    public function test_an_address_without_a_page_leads_to_the_new_one(): void
    {
        $this->add('/old-page', '/category/shoes-sneakers')->assertSessionHasNoErrors()->assertRedirect($this->url(self::REDIRECTS));
        $this->assertLeads('/old-page', $this->url('category/shoes-sneakers'));
        $this->assertLeads('/old-page/', $this->url('category/shoes-sneakers'));
        $this->assertLeads('/old-page?utm_source=x', $this->url('category/shoes-sneakers?utm_source=x'));
        $this->assertSame([3, false], [SeoRedirect::value('hits'), SeoRedirect::first()->is_automatic]);
        $this->assertSame(0, SeoBrokenLink::count());

        // Also where a route exists but the record doesn't, and to another website.
        $this->add('/product/gone', 'https://x.test/a?b=1')->assertSessionHasNoErrors();
        $this->assertLeads('/product/gone?utm=1', 'https://x.test/a?b=1');
    }

    public function test_a_page_that_works_is_never_redirected(): void
    {
        $this->add('/product/classic-sport-sneaker', '/')->assertSessionHasNoErrors();
        $this->shop('/product/classic-sport-sneaker')->assertOk();
        Product::where('slug', 'classic-sport-sneaker')->update(['status' => 'inactive']);
        $this->assertLeads('/product/classic-sport-sneaker', 'http://acme.localhost');
    }

    public function test_pasted_addresses_of_the_store_become_paths(): void
    {
        $this->add('http://acme.localhost/old%20page/?a=1#b', 'http://acme.localhost/pages/about#team')->assertSessionHasNoErrors();
        $this->assertSame(['/old page', '/pages/about#team'], [SeoRedirect::value('from_path'), SeoRedirect::value('to_url')]);
        $this->assertLeads('/old%20page', $this->url('pages/about#team'));

        $this->add('/purana', '/category/جوتے')->assertSessionHasNoErrors();
        $this->assertLeads('/purana', $this->url('category/%D8%AC%D9%88%D8%AA%DB%92'));
    }

    public function test_bad_redirects_are_refused(): void
    {
        $this->add('/a', '/b')->assertSessionHasNoErrors();
        foreach (['/', 'old', '//x.test', 'https://x.test/old', '/admin', '/admin/products', '/a', '/' . str_repeat('a', 500)] as $from) {
            $this->add($from, '/ok')->assertSessionHasErrors('from');
        }
        foreach (['about', '//x.test', '/\\x.test', 'javascript:alert(1)', 'https://', '/c', '/C/'] as $to) {
            $this->add('/c', $to)->assertSessionHasErrors('to');
        }
        $this->add('/b', '/a')->assertSessionHasErrors('to'); // a -> b -> a
        $this->add('/café', '/cafe')->assertSessionHasErrors('to'); // the same address to the database
        $this->add('/é', '/f')->assertSessionHasNoErrors();
        $this->add('/f', '/e')->assertSessionHasErrors('to');
        SeoRedirect::where('from_path', '/é')->delete();
        $this->assertSame(1, SeoRedirect::count());
    }

    public function test_changing_an_address_adds_a_redirect(): void
    {
        $category = Category::where('slug', 'shoes-sneakers')->first();
        $change = fn (string $slug) => $this->asOwner()->put($this->url("admin/categories/{$category->id}"), ['name' => $category->name, 'slug' => $slug])->assertSessionHasNoErrors();
        $this->asOwner()->get($this->url("admin/categories/{$category->id}/edit"))->assertSee('SEO Tools leads visitors from the old URL');

        $change('shoes');
        $this->assertLeads('/category/shoes-sneakers', $this->url('category/shoes'));
        $this->assertTrue(SeoRedirect::first()->is_automatic);

        // Moved again: the first address goes straight to the newest one.
        $change('footwear');
        $this->assertLeads('/category/shoes-sneakers', $this->url('category/footwear'));
        $this->assertLeads('/category/shoes', $this->url('category/footwear'));

        // And back: no circle.
        $change('shoes-sneakers');
        $this->shop('/category/shoes-sneakers')->assertOk();
        $this->assertLeads('/category/footwear', $this->url('category/shoes-sneakers'));
        $this->assertSame(['/category/footwear', '/category/shoes'], SeoRedirect::orderBy('from_path')->pluck('from_path')->all());
    }

    public function test_pages_and_posts_too_but_not_drafts_or_while_off(): void
    {
        $page = $this->cmsPage();
        $post = Post::create(['title' => 'Care', 'slug' => 'care', 'body' => '<p>Hi</p>', 'status' => 'published', 'published_at' => now()]);
        $draft = $this->cmsPage(['slug' => 'draft', 'status' => 'draft']);
        $page->update(['slug' => 'looks']);
        $post->update(['slug' => 'care-guide', 'status' => 'draft']);
        $draft->update(['slug' => 'draft-2', 'status' => 'published']);
        $page->update(['title' => 'New title']);
        $this->assertSame(['/blog/care' => '/blog/care-guide', '/pages/lookbook' => '/pages/looks'], SeoRedirect::orderBy('from_path')->pluck('to_url', 'from_path')->all());

        $this->turn(false);
        $page->update(['slug' => 'looks-2']);
        $this->assertSame(2, SeoRedirect::count());
        $this->shop('/pages/lookbook')->assertNotFound();
        $this->asOwner()->get($this->url("admin/pages/{$page->id}/edit"))->assertSee('Changing it breaks existing links');
    }

    public function test_broken_links_are_counted_and_lead_to_a_redirect(): void
    {
        foreach (['/nowhere', '/nowhere/?a=1', '/product/gone'] as $path) {
            $this->shop($path)->assertNotFound();
        }
        $this->assertSame(['/nowhere' => 2, '/product/gone' => 1], SeoBrokenLink::orderBy('path')->pluck('hits', 'path')->all());
        $this->asOwner()->get($this->url(self::BROKEN))->assertOk()->assertSeeInOrder(['/nowhere', 'Opened 2 times', '/product/gone', 'Opened 1 time,'])
            ->assertSee(self::REDIRECTS . '?from=%2Fnowhere', false);
        $this->get($this->url(self::REDIRECTS . '?from=%2Fnowhere'))->assertSee('value="/nowhere"', false);

        $this->add('/nowhere', '/');
        $this->assertSame(['/product/gone'], SeoBrokenLink::pluck('path')->all());
        $this->delete($this->url(self::BROKEN . '/' . SeoBrokenLink::value('id')))->assertRedirect();
        $this->assertSame(0, SeoBrokenLink::count());
    }

    public function test_noise_and_private_addresses_are_not_recorded(): void
    {
        foreach (['/wp-login.php', '/wp-admin/x', '/.env', '/a/.git/config', '/apple-touch-icon.png', '/x.php', '/admin/nope', '/checkout/confirmation/ORD-1', '/storage/uploads/a', '/%FF', '/a%00b', '/' . str_repeat('a', 501)] as $path) {
            $this->get($this->url($path));
        }
        $this->post($this->url('/form-target'));
        $this->getJson($this->url('/api/thing'))->assertNotFound();
        $this->assertSame([], SeoBrokenLink::pluck('path')->all());

        $this->shop('/old/about.html')->assertNotFound();
        $this->shop('/wallets')->assertNotFound();
        $this->assertSame(['/old/about.html', '/wallets'], SeoBrokenLink::orderBy('path')->pluck('path')->all());
    }

    public function test_the_list_has_a_limit_and_keeps_the_most_used(): void
    {
        $rows = array_map(fn ($i) => ['tenant_id' => $this->tenant->id, 'path' => "/old-{$i}", 'hits' => 2, 'last_seen_at' => now()], range(1, BrokenLinks::MAX_ENTRIES));
        $rows[7]['hits'] = 1;
        SeoBrokenLink::insert($rows);
        $this->shop('/new')->assertNotFound();
        $this->assertSame(BrokenLinks::MAX_ENTRIES, SeoBrokenLink::count());
        $this->assertFalse(SeoBrokenLink::where('path', '/old-8')->exists());
        $this->assertTrue(SeoBrokenLink::where('path', '/new')->exists());

        $this->asOwner()->delete($this->url(self::BROKEN))->assertRedirect($this->url(self::BROKEN));
        $this->assertSame(0, SeoBrokenLink::count());
    }

    public function test_off_means_the_plain_404_and_nothing_recorded(): void
    {
        $this->add('/old', '/');
        $this->turn(false);
        $off = $this->shop('/old')->assertNotFound()->getContent();
        $this->shop('/nowhere')->assertNotFound();
        $this->assertSame(0, SeoBrokenLink::count());
        $this->turn(true);
        $this->assertSame($off, $this->shop('/nowhere')->assertNotFound()->getContent());
    }

    public function test_each_store_has_its_own_and_only_open_stores_answer(): void
    {
        $this->add('/old', '/');
        $this->makeStore('other');
        app()->instance('tenant', $this->tenant);
        foreach (['http://other.localhost/old', 'http://unknown.localhost/old', 'http://localhost/old'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->assertSame(0, SeoBrokenLink::withoutGlobalScopes()->count());

        // On the store's own domain as well, while the plan includes one.
        Domain::create(['tenant_id' => $this->tenant->id, 'domain' => 'acme.test', 'type' => 'custom', 'is_primary' => false])->forceFill(['verified_at' => now()])->save();
        $this->get('http://acme.test/old')->assertStatus(301)->assertHeader('Location', 'http://acme.test');
        $this->tenant->plan->update(['custom_domain_allowed' => false]);
        $this->get('http://acme.test/old')->assertNotFound();
        $this->get('http://acme.test/')->assertForbidden();

        $this->tenant->update(['status' => 'suspended']);
        $this->shop('/old')->assertNotFound();
    }

    public function test_only_the_owner_and_only_their_own(): void
    {
        $this->add('/old', '/');
        [$other, $otherOwner] = $this->makeStore('other');
        $id = SeoRedirect::withoutGlobalScopes()->value('id');
        app(Redirects::class); // built for the first store; the screens must still use the visited one
        app()->instance('tenant', $other);
        $this->turn(true);
        $this->actingAs($otherOwner, 'client')->delete($this->url(self::REDIRECTS . "/{$id}", 'other'))->assertNotFound();

        app()->instance('tenant', $this->tenant);
        $this->actingAs($this->makeStaff(), 'client');
        foreach ([self::REDIRECTS, self::BROKEN] as $screen) {
            $this->get($this->url($screen))->assertForbidden();
        }
        $this->post($this->url(self::REDIRECTS), ['from' => '/x', 'to' => '/'])->assertForbidden();

        $this->asOwner()->get($this->url(self::REDIRECTS))->assertOk()->assertSee('Not used yet');
        $this->delete($this->url(self::REDIRECTS . "/{$id}"))->assertRedirect();
        $this->assertSame(0, SeoRedirect::count());
        $this->turn(false);
        foreach ([self::REDIRECTS, self::BROKEN] as $screen) {
            $this->get($this->url($screen))->assertNotFound();
        }
    }
}
