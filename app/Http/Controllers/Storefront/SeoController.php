<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Plugins\StorePlugins;
use App\Services\Storefront\Seo;
use App\Support\StoreLanguage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Per-store sitemap.xml and robots.txt. Both are served on whichever host
 * the store is reached by, but every URL in them is on the store's canonical
 * host (custom domain if verified, else the subdomain).
 */
class SeoController extends Controller
{
    /** The sitemap protocol's limit for one file. Stores here are far smaller; beyond it, entries are cut. */
    public const MAX_URLS = 50000;

    /**
     * Paths search engines should not crawl: the store admin, shopper
     * accounts and cart/checkout, auth forms, and filtered/search variations
     * of the product listing. Category listings (/category/<slug>) stay crawlable.
     */
    public const DISALLOW = [
        '/admin', '/cart', '/checkout', '/account', '/wishlist',
        '/login', '/logout', '/register', '/forgot-password', '/reset-password', '/newsletter',
        '/*?*search=', '/*?*sort=', '/*?*price_min=', '/*?*price_max=',
    ];

    public function robots(Seo $seo)
    {
        $lines = ['User-agent: *'];
        foreach (StoreLanguage::of(app('tenant')) as $language) {
            foreach (self::DISALLOW as $path) {
                // The rules for a search or filter ("/*?") are for every address already.
                if (($prefix = StoreLanguage::prefix($language)) === '' || ! str_starts_with($path, '/*')) {
                    $lines[] = "Disallow: {$prefix}{$path}";
                }
            }
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . $seo->url('/sitemap.xml', StoreLanguage::of(app('tenant'))[0]);

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Homepage, published pages, the blog and its published posts, every
     * category listing and active products. Drafts and inactive products are
     * left out, and so are pages a plugin hides from search. lastmod is the record's updated_at.
     */
    public function sitemap(Seo $seo, StorePlugins $plugins)
    {
        $tenant = app('tenant');
        $urls = [];
        $add = function (string $path, $lastmod = null, ?Model $subject = null) use (&$urls, $seo, $plugins) {
            if (count($urls) < self::MAX_URLS && ! ($subject && $plugins->hideFromSearch($subject))) {
                $links = $seo->alternates($path);
                foreach (StoreLanguage::of(app('tenant')) as $language) {
                    $urls[] = [$seo->url($path, $language), $lastmod ? Carbon::parse($lastmod) : null, $links];
                }
            }
        };

        $homeUpdated = collect([$tenant->updated_at, $tenant->storefrontSections()->max('updated_at')])->filter()->max();
        $add('/', $homeUpdated, $tenant);

        // A page's content is its sections, so editing one counts as a change.
        foreach (Page::published()->withMax('sections', 'updated_at')->orderBy('id')->cursor() as $page) {
            $add('/pages/' . $page->slug, collect([$page->updated_at, $page->sections_max_updated_at])->filter()->map(fn ($d) => Carbon::parse($d))->max(), $page);
        }

        $latestPost = Post::published()->max('updated_at');
        if ($latestPost) {
            $add('/blog', $latestPost);
            foreach (Post::latestPublished()->cursor() as $post) {
                $add('/blog/' . $post->slug, $post->updated_at, $post);
            }
        }

        foreach (Category::orderBy('id')->cursor() as $category) {
            $add($category->path(), $category->updated_at, $category);
        }

        foreach (Product::where('status', 'active')->orderBy('id')->cursor() as $product) {
            $add('/product/' . $product->slug, $product->updated_at, $product);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . (count(StoreLanguage::of($tenant)) > 1 ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '') . '>' . "\n";
        foreach ($urls as [$loc, $lastmod, $links]) {
            $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . implode('', array_map(fn ($language, $url) => '<xhtml:link rel="alternate" hreflang="' . $language . '" href="' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '"/>', array_keys($links), $links))
                . ($lastmod ? '<lastmod>' . $lastmod->toAtomString() . '</lastmod>' : '')
                . "</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
