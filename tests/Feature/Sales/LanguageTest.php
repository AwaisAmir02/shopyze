<?php

namespace Tests\Feature\Sales;

use App\Models\Category;
use App\Models\Market;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Mail\MailManager;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Finder\Finder;
use Tests\Support\StoreTestCase;

class LanguageTest extends StoreTestCase
{
    private function speaks(string $first, ?string $second = null): void
    {
        $this->tenant->update(['language' => $first, 'second_language' => $second]);
        app()->instance('tenant', $this->tenant->fresh());
    }

    public function test_the_owner_chooses_the_languages(): void
    {
        $url = $this->url('admin/settings/languages');
        $this->asOwner()->get($this->url('admin/settings'))->assertOk()->assertSee('Storefront Languages');
        $this->put($url, ['language' => 'en', 'second_language' => 'en'])->assertSessionHasErrors('second_language');
        $this->put($url, ['language' => 'fr'])->assertSessionHasErrors('language');
        $this->put($url, ['language' => 'en', 'second_language' => 'ur'])->assertSessionHasNoErrors()->assertSessionHas('success', 'Saved. Your storefront is in English and Urdu.');
        $this->assertSame(['en', 'ur'], [$this->tenant->fresh()->language, $this->tenant->fresh()->second_language]);
        $this->get($this->url('admin/settings'))->assertSee('/ur</span>', false);
        $this->put($url, ['language' => 'ur', 'second_language' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->second_language);
        // The dashboard stays in English.
        $this->get($this->url('admin/settings'))->assertOk()->assertSee('<html lang="en"', false)->assertSee('Store Name');
    }

    public function test_a_store_with_one_language_is_as_before(): void
    {
        $this->get($this->url(''))->assertOk()->assertSee('<html lang="en" dir="ltr"', false)->assertDontSee('hreflang')->assertDontSee('اردو');
        $this->get($this->url('ur'))->assertNotFound();
        $this->get($this->url('ur/cart'))->assertNotFound();
        $this->get($this->url('sitemap.xml'))->assertDontSee('xhtml');
    }

    public function test_the_second_language_has_the_same_pages_behind_its_code(): void
    {
        $this->speaks('en', 'ur');
        $product = Product::doesntHave('variants')->firstOrFail();
        $category = Category::firstOrFail();
        $page = Page::published()->first();
        foreach (array_filter(['', '/?search=a', '/cart', '/login', '/register', '/track-order', '/blog', $category->path(), "/product/{$product->slug}", $page ? "/pages/{$page->slug}" : null], 'is_string') as $path) {
            $html = $this->get($this->url("ur{$path}"))->assertOk()->assertSee('<html lang="ur" dir="rtl"', false)->getContent();
            // Every link of the page stays in Urdu, but for the one to English.
            preg_match_all('#<(?:a|form)\b[^>]*\s(?:href|action)="(' . preg_quote(rtrim($this->url(''), '/'), '#') . '|)(/[^"]*)"[^>]*#', $html, $links, PREG_SET_ORDER);
            $this->assertNotEmpty($links);
            foreach ($links as [$tag, , $to]) {
                if (! str_contains($tag, 'hreflang="en"')) {
                    $this->assertMatchesRegularExpression('#^/ur(/|\?|$)#', $to, "{$path}: {$tag}");
                }
            }
            $this->assertStringNotContainsString('/ur/build/', $html);
            $this->assertStringNotContainsString('/ur/storage/', $html);
        }
        $this->get($this->url('ur/cart'))->assertSee('آپ کا شاپنگ بیگ ابھی خالی ہے۔');
        $this->get($this->url('cart'))->assertSee('Your shopping bag is currently empty.')->assertSee('<html lang="en" dir="ltr"', false);
        $this->get($this->url('ur/nothing-here'))->assertNotFound();
        $this->get($this->url('ur/admin/login'))->assertNotFound();
        $this->get($this->url('admin/login'))->assertOk()->assertSee('<html lang="en"', false);
    }

    /** Production caches its routes, and those are matched with a copy of the request. */
    public function test_the_addresses_work_with_cached_routes(): void
    {
        $this->speaks('en', 'ur');
        $routes = app('router')->getRoutes();
        if ($routes instanceof RouteCollection) { // not when the tests run with a route cache
            app('router')->setCompiledRoutes($routes->compile());
        }
        foreach (['ur', 'ur?search=a', 'ur/cart'] as $path) {
            $this->get($this->url($path))->assertOk()->assertSee('dir="rtl"', false);
        }
    }

    public function test_the_switcher_leads_to_this_page_in_the_other_language(): void
    {
        $this->speaks('en', 'ur');
        $base = rtrim($this->url(''), '/');
        $this->get($this->url('?sort=price_asc&search=a'))->assertSee('href="' . $base . '/ur?search=a&amp;sort=price_asc" lang="ur" hreflang="ur" dir="rtl"', false);
        $this->get($this->url('ur?sort=price_asc'))->assertSee('href="' . $base . '/?sort=price_asc" lang="en" hreflang="en" dir="ltr"', false);
        $this->get($this->url('ur'))->assertSee('lang="en" hreflang="en"', false);
    }

    public function test_a_shopper_buys_in_urdu_and_the_email_is_in_english(): void
    {
        Mail::swap(new MailManager(app()));
        $this->speaks('en', 'ur');
        $product = Product::doesntHave('variants')->firstOrFail();
        $product->update(['stock_qty' => 5]);
        $this->post($this->url('ur/cart/add'), ['product_id' => $product->id, 'qty' => 9])->assertSessionHas('error', "{$product->name} کے صرف 5 دستیاب ہیں۔");
        $this->post($this->url('ur/cart/add'), ['product_id' => $product->id, 'qty' => 2])->assertRedirect($this->url('ur/cart'))->assertSessionHas('success', 'چیز بیگ میں شامل ہو گئی۔');
        $this->get($this->url('ur/checkout'))->assertOk()->assertSee('کیش آن ڈیلیوری')->assertSee($product->name);
        $this->post($this->url('ur/checkout/place'), [])->assertSessionHasErrors(['email' => 'ای میل لازمی ہے۔', 'address' => 'پتہ لازمی ہے۔']);
        $placed = $this->post($this->url('ur/checkout/place'), ['email' => 'sana@shopper.test', 'name' => 'Sana', 'phone' => '1', 'address' => 'x', 'country_code' => \App\Support\Currency::country(), 'shipping_method_id' => ShippingMethod::first()->id])->assertSessionHasNoErrors();
        $order = Order::latest('id')->first();
        $placed->assertRedirect($this->url("ur/checkout/confirmation/{$order->order_number}"));
        $this->get($placed->headers->get('Location'))->assertOk()->assertSee('آرڈر کی تصدیق ہو گئی!');
        // Sent by the same request: it is English all the same.
        $email = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getHtmlBody();
        $this->assertStringContainsString($order->order_number, $email);
        $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $email);
        $this->assertStringNotContainsString('/ur/', $email);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_a_store_only_in_urdu_has_plain_addresses(): void
    {
        $this->speaks('ur');
        $this->get($this->url('cart'))->assertOk()->assertSee('<html lang="ur" dir="rtl"', false)->assertSee('شاپنگ بیگ')->assertDontSee('hreflang');
        $this->get($this->url('ur/cart'))->assertNotFound();
        $this->speaks('ur', 'en');
        $this->get($this->url('cart'))->assertSee('dir="rtl"', false);
        $this->get($this->url('en/cart'))->assertOk()->assertSee('<html lang="en" dir="ltr"', false);
    }

    public function test_search_engines_are_told_about_both_languages(): void
    {
        $this->speaks('en', 'ur');
        $product = Product::doesntHave('variants')->firstOrFail();
        $base = rtrim($this->url(''), '/');
        $tag = fn (string $language, string $path) => '<link rel="alternate" hreflang="' . $language . '" href="' . $base . $path . '">';
        foreach (['', 'ur/'] as $prefix) {
            $this->get($this->url("{$prefix}product/{$product->slug}"))->assertOk()
                ->assertSee('<link rel="canonical" href="' . "{$base}/{$prefix}product/{$product->slug}" . '">', false)
                ->assertSee($tag('en', "/product/{$product->slug}"), false)->assertSee($tag('ur', "/ur/product/{$product->slug}"), false)->assertSee($tag('x-default', "/product/{$product->slug}"), false);
        }
        $this->get($this->url('ur'))->assertSee('<link rel="canonical" href="' . $base . '/ur">', false)->assertSee($tag('ur', '/ur'), false)->assertDontSee('hreflang="ur-', false);
        // Pages that are not in search have none.
        $this->get($this->url('cart'))->assertDontSee('<link rel="alternate"', false);

        $this->tenant->update(['currencies' => ['AED' => ['rate' => 3.67, 'round' => 1]]]);
        app()->instance('tenant', $this->tenant->fresh());
        Market::create(['name' => 'Gulf', 'currency_code' => 'AED', 'countries' => ['AE', 'KW'], 'delivery' => [['name' => 'Air', 'cost' => 20, 'estimated_days' => '4 days']]]);
        $own = \App\Support\Currency::country();
        $this->get($this->url("product/{$product->slug}"))
            ->assertSee($tag('ur-AE', "/ur/product/{$product->slug}"), false)->assertSee($tag('en-KW', "/product/{$product->slug}"), false)->assertSee($tag("en-{$own}", "/product/{$product->slug}"), false);

        $xml = $this->get($this->url('sitemap.xml'))->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString("<loc>{$base}/ur/product/{$product->slug}</loc>", $xml);
        $this->assertStringContainsString('hreflang="ur-KW" href="' . "{$base}/ur/product/{$product->slug}" . '"', $xml);
        $this->get($this->url('robots.txt'))->assertSee('Disallow: /cart')->assertSee('Disallow: /ur/cart')->assertSee("Sitemap: {$base}/sitemap.xml");
    }

    public function test_a_paused_store_says_so_in_its_language(): void
    {
        $this->speaks('en', 'ur');
        $this->tenant->update(['status' => 'suspended']);
        $this->get($this->url('ur/cart'))->assertStatus(503)->assertSee('dir="rtl"', false)->assertSee('یہ اسٹور معطل ہے');
        $this->get($this->url('cart'))->assertStatus(503)->assertSee('This store has been suspended');
    }

    /** Nothing that a page says is left in English. */
    public function test_every_text_has_an_urdu_translation(): void
    {
        $urdu = json_decode(file_get_contents(base_path('lang/ur.json')), true, flags: JSON_THROW_ON_ERROR);
        $missing = [];
        $files = Finder::create()->files()->name('*.php')->in([resource_path('views/storefront'), resource_path('views/components/storefront'), app_path('Http/Controllers/Storefront')])
            ->append([resource_path('views/components/product-card.blade.php'), resource_path('views/layouts/storefront.blade.php'), app_path('Models/Coupon.php'), app_path('Models/GiftCard.php'), app_path('Services/Orders/Returns.php'), app_path('Support/StoreTime.php'), app_path('Support/DeliveryPromise.php')]);
        foreach ($files as $file) {
            preg_match_all("/(?:__|trans_choice)\(\s*(?:[^'()]*(?:\(\))?[^'()]*\? )?'((?:[^'\\\\]|\\\\.)*)'(?: : '((?:[^'\\\\]|\\\\.)*)')?(?! \.)/", file_get_contents((string) $file), $found);
            foreach (array_filter([...$found[1], ...$found[2]]) as $text) {
                $text = strtr($text, ["\\'" => "'", '\\\\' => '\\']);
                if (! isset($urdu[$text])) {
                    $missing[] = basename((string) $file) . ": {$text}";
                }
            }
        }
        $this->assertSame([], $missing);
        foreach ([...Product::REPEATS, 'Return requested', 'Return approved', 'Return rejected', 'Return refunded', 'Mon', 'Net 30'] as $text) {
            $this->assertArrayHasKey($text, $urdu);
        }
    }
}
