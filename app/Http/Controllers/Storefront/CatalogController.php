<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Services\Storefront\Seo;
use App\Services\Storefront\SectionRenderer;
use App\Models\Wishlist;
use App\Services\Companies\CompanyPrices;
use App\Support\Currency;
use App\Support\StoreTime;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class CatalogController extends Controller
{
    public function __construct(private SectionRenderer $sections, private Seo $seo)
    {
    }

    /**
     * Product IDs the logged-in customer has already saved to their
     * wishlist, for toggling heart icons without an N+1 query per card.
     */
    private function wishlistProductIds(): array
    {
        if (!auth('customer')->check()) {
            return [];
        }

        return Wishlist::where('customer_id', auth('customer')->id())->pluck('product_id')->all();
    }

    /**
     * Display listing of active products, or the homepage when unfiltered.
     */
    public function index(Request $request)
    {
        // Category listings moved from /?category=<id> to /category/<slug>.
        // Old links (bookmarks, search results, the filter form) get a 301
        // there, keeping their other parameters (?page, ?sort, ...).
        if ($request->filled('category')) {
            return $this->redirectLegacyCategory($request);
        }

        return $this->listing($request, null);
    }

    /**
     * A category's product listing: /category/{slug}, with the products of the
     * categories under it. Search, price and sort
     * parameters narrow it like they do the main listing.
     */
    public function category(Request $request, string $slug)
    {
        $category = Category::with('parent')->where('slug', $slug)->firstOrFail();

        // One URL per category: /category/Shoes -> /category/shoes.
        if ($slug !== $category->slug) {
            return redirect()->to($category->url() . $this->queryString($request->query()), 301);
        }

        return $this->listing($request, $category);
    }

    /** /?category=<id> (or a slug) -> 301 /category/<slug>?<the other parameters>. */
    private function redirectLegacyCategory(Request $request)
    {
        $value = $request->query('category', $request->input('category'));
        $category = null;
        if (is_string($value)) {
            $category = ctype_digit($value)
                ? Category::find((int) $value)
                : Category::where('slug', $value)->first();
        }
        abort_unless($category, 404);

        return redirect()->to($category->url() . $this->queryString(Arr::except($request->query(), ['category'])), 301);
    }

    private function queryString(array $query): string
    {
        $query = http_build_query($query);

        return $query !== '' ? '?' . $query : '';
    }

    private function listing(Request $request, ?Category $category)
    {
        $isFiltering = $category || $request->filled('search')
            || $request->filled('price_min') || $request->filled('price_max') || $request->filled('sort');

        if (!$isFiltering) {
            return $this->home();
        }

        $query = Product::where('status', 'active')->with(['images', 'category', 'variants']);

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('tags', 'like', $search));
        }

        if ($category) {
            $query->inCategory($category->id);
        }

        // Typed in the currency the shopper sees.
        $rate = Currency::extras()[Currency::shown()]['rate'] ?? 1;
        [$price, $bindings] = CompanyPrices::sql();
        foreach (['price_min' => '>=', 'price_max' => '<='] as $key => $is) {
            if (is_numeric($request->input($key))) {
                $query->whereRaw("{$price} {$is} ?", [...$bindings, round($request->input($key) / $rate, 2)]);
            }
        }
        match ($request->input('sort')) {
            'price_low' => $query->orderByRaw($price, $bindings),
            'price_high' => $query->orderByRaw("{$price} desc", $bindings),
            default => null,
        };

        $products = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();
        $categories = Category::all();
        $currentCategory = $category;
        $wishlistProductIds = $this->wishlistProductIds();

        $this->listingSeo($request, $products->currentPage(), $category);

        return view('storefront.catalog.index', compact('products', 'categories', 'currentCategory', 'wishlistProductIds'));
    }

    /**
     * Build and display the storefront homepage from the tenant's
     * configured, ordered homepage sections (those with no page_id).
     * Pages render through the same SectionRenderer.
     */
    protected function home()
    {
        $tenant = app('tenant');

        $sections = $tenant->storefrontSections()->where('is_enabled', true)->get();

        $resolvedSections = $sections->isNotEmpty()
            ? $this->sections->resolveMany($sections)
            : $this->sections->homepageFallback();

        $wishlistProductIds = $this->wishlistProductIds();

        $this->homeSeo($tenant);

        return view('storefront.home', compact('tenant', 'resolvedSections', 'wishlistProductIds'));
    }

    /**
     * Display a single product.
     */
    public function show($slug)
    {
        $product = Product::where('slug', $slug)
            ->where('status', 'active')
            ->with(['images', 'variants.images', 'category'])
            ->firstOrFail();

        $inWishlist = in_array($product->id, $this->wishlistProductIds(), true);

        $this->productSeo($product);

        return view('storefront.catalog.show', compact('product', 'inWishlist'));
    }

    /** Homepage: the store's name and tagline, Organization + WebSite structured data. */
    private function homeSeo($tenant): void
    {
        $this->seo
            ->subject($tenant)
            ->title($tenant->seoTitle(), isFull: true)
            ->description($tenant->seoDescription())
            ->canonical('/');

        $logo = $this->seo->absolute($tenant->logo_path);
        $this->seo->schema(array_filter([
            '@type' => 'Organization',
            'name' => $tenant->name,
            'url' => $this->seo->url('/'),
            'logo' => $logo,
            'email' => $tenant->contact_email ?: null,
            'telephone' => $tenant->contact_phone ?: null,
        ]));
        $this->seo->schema([
            '@type' => 'WebSite',
            'name' => $tenant->name,
            'url' => $this->seo->url('/'),
        ]);
    }

    /**
     * Product listings. A category listing (/category/{slug}, optionally
     * ?page) is a real landing page: its own title/description/image,
     * canonical URL and breadcrumb trail. Search, price and sort variations
     * are noindex.
     */
    private function listingSeo(Request $request, int $page, ?Category $category): void
    {
        $otherFilters = collect(['search', 'price_min', 'price_max', 'sort'])->contains(fn ($k) => $request->filled($k));

        if ($category && ! $otherFilters) {
            $this->seo
                ->subject($category)
                ->title($category->seoTitle())
                ->description($category->seoDescription())
                ->image($category->image_path)
                ->canonical($category->path() . ($page > 1 ? '?page=' . $page : ''));

            $trail = [[__('Home'), '/']];
            if ($category->parent) {
                $trail[] = [$category->parent->name, $category->parent->path()];
            }
            $trail[] = [$category->name, $category->path()];
            $this->seo->breadcrumbs($trail);

            return;
        }

        $this->seo
            ->title($request->filled('search') ? __('Search results for ":words"', ['words' => $request->input('search')]) : ($category ? $category->name : __('All Products')))
            ->noindex()
            ->canonical('/' . ltrim($request->path(), '/') . $this->queryString($request->query()));
    }

    /** Product page: Product + BreadcrumbList structured data from what the page shows. */
    private function productSeo(Product $product): void
    {
        $description = $product->plainDescription() ?: $product->summary();
        $images = $product->images->map(fn ($img) => $this->seo->absolute($img->path))->filter()->values()->all();

        $this->seo
            ->subject($product)
            ->title($product->seoTitle())
            ->description($product->seoDescription())
            ->image($product->images->first()?->path ?? $product->category?->image_path)
            ->type('product')
            ->canonical('/product/' . $product->slug);

        $this->seo->schema(array_filter([
            '@type' => 'Product',
            'name' => $product->name,
            'image' => $images ?: null,
            'description' => $description !== '' ? $description : null,
            'sku' => $product->sku ?: null,
            'category' => $product->category?->name,
            'offers' => [
                '@type' => 'Offer',
                'url' => $this->seo->url('/product/' . $product->slug),
                'price' => number_format((float) $product->price, 2, '.', ''),
                'priceCurrency' => \App\Support\Currency::current(),
                'availability' => $product->isService() || $product->availableStock() > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
            // Only what the page shows too.
            'aggregateRating' => $product->rating_count > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => round($product->rating_avg, 1), 'reviewCount' => $product->rating_count] : null,
            'review' => $product->rating_count > 0 ? $product->reviews()->approved()->latest()->latest('id')->limit(5)->get()->map(fn ($review) => array_filter([
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $review->name],
                'datePublished' => StoreTime::format($review->created_at, null, 'Y-m-d'),
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating],
                'reviewBody' => $review->body,
            ]))->all() : null,
        ], fn ($v) => $v !== null));

        $trail = [[__('Home'), '/']];
        if ($product->category) {
            if ($product->category->parent) {
                $trail[] = [$product->category->parent->name, $product->category->parent->path()];
            }
            $trail[] = [$product->category->name, $product->category->path()];
        }
        $trail[] = [$product->name, '/product/' . $product->slug];
        $this->seo->breadcrumbs($trail);
    }
}
