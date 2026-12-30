<?php

namespace Tests\Feature\Marketing;

use App\Mail\Marketing\ContactMessage;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\ThemeListing;
use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StoreTestCase;

/** The platform's own website, on the central domain. */
class MarketingSiteTest extends StoreTestCase
{
    private const PUBLIC_PAGES = ['/', '/features', '/themes', '/pricing', '/about', '/developers', '/privacy', '/terms'];

    private function page(string $path, int $status = 200): DOMXPath
    {
        $html = $this->get('http://localhost' . $path)->assertStatus($status)->getContent();
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);

        return new DOMXPath($dom);
    }

    private function meta(DOMXPath $page, string $name): string
    {
        return $page->evaluate("string(//meta[@name='{$name}' or @property='{$name}']/@content)");
    }

    public function test_every_public_page_has_its_own_search_and_sharing_tags(): void
    {
        $titles = $descriptions = [];
        foreach (self::PUBLIC_PAGES as $path) {
            $page = $this->page($path);
            $titles[] = $title = $page->evaluate('string(//title)');
            $descriptions[] = $description = $this->meta($page, 'description');
            $url = 'http://localhost' . $path;

            $this->assertLessThanOrEqual(60, mb_strlen($title), $path);
            $this->assertSame(1, substr_count(str_replace(' ', '', $title), 'GetShopyze'), $path);
            $this->assertTrue(mb_strlen($description) >= 70 && mb_strlen($description) <= 160, $path . ' ' . mb_strlen($description));
            $this->assertSame($url, $page->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame([$url, $title, $description], [$this->meta($page, 'og:url'), $this->meta($page, 'og:title'), $this->meta($page, 'og:description')]);
            $this->assertSame('summary_large_image', $this->meta($page, 'twitter:card'));
            $this->assertSame('', $this->meta($page, 'robots'));
            $this->assertSame(1.0, $page->evaluate('count(//h1)'), $path);

            $graph = json_decode($page->evaluate('string(//script[@type="application/ld+json"])'), true)['@graph'];
            $this->assertSame(['Organization', 'WebSite'], array_column($graph, '@type'));
        }
        $this->assertSame($titles, array_unique($titles));
        $this->assertSame($descriptions, array_unique($descriptions));
    }

    public function test_canonical_ignores_the_query_string(): void
    {
        $this->assertSame('http://localhost/pricing', $this->page('/pricing?utm_source=x')->evaluate('string(//link[@rel="canonical"]/@href)'));
    }

    public function test_the_brand_images_exist(): void
    {
        $page = $this->page('/');
        $files = [parse_url($this->meta($page, 'og:image'), PHP_URL_PATH)];
        foreach ($page->query('//link[@rel="icon" or @rel="apple-touch-icon"]/@href') as $href) {
            $files[] = $href->value;
        }
        $this->assertCount(4, $files);
        foreach ([...$files, '/brand/icon-512.png'] as $file) {
            $this->assertGreaterThan(200, filesize(public_path($file)), $file);
        }
    }

    public function test_sitemap_and_robots(): void
    {
        $this->get('http://localhost/robots.txt')->assertOk()->assertSee('Sitemap: http://localhost/sitemap.xml');

        $xml = simplexml_load_string($this->get('http://localhost/sitemap.xml')->assertOk()->getContent());
        $urls = [];
        foreach ($xml->url as $url) {
            $urls[] = (string) $url->loc;
        }
        $this->assertSame(array_map(fn ($p) => 'http://localhost' . $p, self::PUBLIC_PAGES), $urls);

        // A store still gets its own.
        $this->get($this->url('/sitemap.xml'))->assertOk()->assertDontSee('http://localhost/pricing');
    }

    public function test_header_has_no_super_admin_link_but_the_footer_does(): void
    {
        $page = $this->page('/');
        $admin = 'http://localhost/admin/login';
        $this->assertSame(0.0, $page->evaluate("count(//header//a[@href='{$admin}'])"));
        $this->assertSame(1.0, $page->evaluate("count(//footer//a[@href='{$admin}'])"));
        foreach (['Features', 'Themes', 'Pricing', 'About', 'Contact', 'Store login', 'Start free trial'] as $label) {
            $this->assertSame(2.0, $page->evaluate("count(//header//a[normalize-space()='{$label}'])"), "{$label}: desktop and phone menu");
        }
    }

    public function test_links_to_a_place_on_a_page_have_a_target(): void
    {
        $home = $this->page('/');
        foreach ($home->query('//a[contains(@href, "#")]/@href') as $href) {
            [$url, $id] = explode('#', $href->value);
            $target = $url === '' || rtrim($url, '/') === 'http://localhost' ? $home : $this->page(parse_url($url, PHP_URL_PATH));
            $this->assertSame(1.0, $target->evaluate("count(//*[@id='{$id}'])"), $href->value);
        }
    }

    public function test_every_form_field_has_a_label(): void
    {
        foreach (['/signup/' . Plan::first()->id, '/login', '/about'] as $path) {
            $page = $this->page($path);
            $fields = $page->query('//main//form//*[self::input[not(@type="hidden")] or self::textarea or self::select]');
            $this->assertGreaterThan(0, $fields->length);
            foreach ($fields as $field) {
                $id = $field->getAttribute('id');
                $this->assertTrue($field->getAttribute('aria-label') !== '' || ($id !== '' && $page->evaluate("count(//label[@for='{$id}'])") === 1.0), "{$path}: {$field->getAttribute('name')}");
            }
        }
    }

    public function test_signup_and_store_login_stay_out_of_search(): void
    {
        foreach (['/signup/' . Plan::first()->id, '/login'] as $path) {
            $page = $this->page($path);
            $this->assertSame('noindex', $this->meta($page, 'robots'));
            $this->assertSame(0.0, $page->evaluate('count(//link[@rel="canonical"])'));
        }
    }

    public function test_store_login_opens_the_right_store_and_nothing_else(): void
    {
        foreach (['acme', 'ACME ', 'acme.localhost', 'http://acme.localhost/admin'] as $input) {
            $this->post('http://localhost/login', ['store' => $input])->assertRedirect('http://acme.localhost/admin/login');
        }
        $this->tenant->domains()->create(['domain' => 'pending.example', 'type' => 'custom', 'verification_token' => 'x']);
        foreach (['nope', 'evil.example', 'pending.example', '//evil.example', 'localhost'] as $input) {
            $this->from('http://localhost/login')->post('http://localhost/login', ['store' => $input])->assertRedirect('http://localhost/login')->assertSessionHasErrors('store');
            $this->app['cache']->flush(); // the rate limit
        }
    }

    public function test_the_404_page_is_ours_on_the_central_site_only(): void
    {
        foreach (['/nothing-here', '/signup/999999', '/admin/nothing-here'] as $path) {
            $this->assertStringContainsString("can't find that page", $this->page($path, 404)->evaluate('string(//h1)'));
        }
        $this->get($this->url('/nothing-here'))->assertNotFound()->assertDontSee('GetShopyze');
        $this->getJson('http://localhost/nothing-here')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_seeding_twice_adds_nothing_the_second_time(): void
    {
        $before = Plan::count();
        \Spatie\Permission\Models\Role::query()->delete();
        $this->seed(DatabaseSeeder::class);
        $counts = [Plan::count(), Tenant::count(), Admin::count()];
        $this->assertSame($before + 3, $counts[0]);

        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, [Plan::count(), Tenant::count(), Admin::count()]);
    }

    public function test_every_screenshot_exists_and_has_a_description(): void
    {
        foreach (['/', '/features', '/themes'] as $path) {
            $images = $this->page($path)->query('//main//img');
            $this->assertGreaterThan(5, $images->length);
            foreach ($images as $image) {
                $this->assertNotSame('', $image->getAttribute('alt'));
                preg_match_all('#/images/\S+\.webp#', $image->getAttribute('src') . ' ' . $image->getAttribute('srcset'), $files);
                foreach ($files[0] as $file) {
                    $this->assertFileExists(public_path($file));
                }
            }
        }
    }

    public function test_themes_page_shows_every_theme_and_the_price_of_one_for_sale(): void
    {
        $this->get('http://localhost/themes')->assertOk()->assertSeeInOrder(['Classic', 'Boutique', 'Fresh', 'Bold', 'Minimal', 'Artisan', 'Luxe', 'Playful', 'Circuit', 'Garden', 'Editorial'])->assertDontSee('paid once');
        $this->get('http://localhost/pricing')->assertSee('11 free themes');

        ThemeListing::create(['theme_key' => 'bold', 'price' => 4500, 'is_for_sale' => true]);
        $this->get('http://localhost/themes')->assertSee('Rs 4,500.00, paid once');
        $this->get('http://localhost/pricing')->assertSee('10 free themes');
    }

    public function test_pricing_compares_the_real_limits_and_shows_extra_lines(): void
    {
        Plan::query()->first()->update(['custom_domain_allowed' => false, 'max_products' => 1500, 'features' => ['A setup call with us']]);
        $page = $this->page('/pricing');
        $row = fn (string $name) => trim(preg_replace('/\s+/', ' ', $page->evaluate("string(//table//tr[th[normalize-space()='{$name}']]/td)")));
        $this->assertSame('Up to 1,500', $row('Products'));
        $this->assertStringContainsString('Not included', $row('Your own domain'));
        $this->assertStringContainsString('$10', $row('US dollars per month'));
        $this->assertSame(0.0, $page->evaluate("count(//table//tr[th[starts-with(normalize-space(), 'Rupees')]])"));
        $this->get('http://localhost/pricing')->assertSee('A setup call with us');
    }

    public function test_the_migration_removes_only_the_untrue_plan_lines(): void
    {
        $plan = Plan::query()->first();
        $plan->update(['features' => ['Up to 150 Products', 'Advanced Analytics', 'My own line', 'Priority Support']]);
        (require database_path('migrations/2026_12_29_000002_remove_untrue_plan_features.php'))->up();
        $this->assertSame(['My own line'], $plan->fresh()->features);
    }

    public function test_no_page_promises_what_the_app_does_not_have(): void
    {
        foreach (self::PUBLIC_PAGES as $path) {
            $text = strtolower($this->page($path)->evaluate('string(//main)'));
            foreach (['analytics', 'phone support', 'priority support', '24/7', 'multi-tenant', 'laravel', 'simulat', 'stripe', 'credit card', 'newsletter'] as $claim) {
                $this->assertStringNotContainsString($claim, $text, "{$path}: {$claim}");
            }
        }
    }

    public function test_no_page_uses_the_old_colors(): void
    {
        foreach ([...self::PUBLIC_PAGES, '/login', '/signup/' . Plan::first()->id] as $path) {
            $this->assertDoesNotMatchRegularExpression('/\b(indigo|slate|violet|purple|gray)-\d/', $this->get('http://localhost' . $path)->getContent(), $path);
        }
    }

    public function test_terms_and_privacy_cover_payments_refunds_and_the_configured_address(): void
    {
        config(['mail.contact_address' => 'help@shop.test']);
        foreach (['/about', '/terms', '/privacy'] as $path) {
            $this->assertGreaterThan(0, $this->page($path)->evaluate("count(//main//a[@href='mailto:help@shop.test'])"), $path);
        }
        $this->get('http://localhost/privacy')->assertSee('Safepay');
        $refunds = $this->page('/terms')->evaluate("string(//h2[@id='refunds']/following-sibling::ul[1])");
        foreach (['within 7 days', 'full price', 'Safepay', 'payments for a plan are not refunded'] as $rule) {
            $this->assertStringContainsString($rule, $refunds);
        }
    }

    public function test_the_contact_form_sends_and_says_so(): void
    {
        config(['mail.contact_address' => 'help@shop.test']);
        $send = fn (array $data) => $this->post('http://localhost/contact', $data + ['name' => 'Sana', 'email' => 'sana@a.test', 'message' => 'Do you support my domain?']);

        $send(['message' => 'short'])->assertRedirect('http://localhost/about#contact')->assertSessionHasErrors('message');
        $send(['website' => 'spam']);
        Mail::assertNotSent(ContactMessage::class);

        $send([])->assertRedirect('http://localhost/about')->assertSessionHas('success');
        Mail::assertSent(ContactMessage::class, fn ($mail) => $mail->hasTo('help@shop.test'));
    }
}
