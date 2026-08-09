<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\StorefrontSection;
use App\Models\Testimonial;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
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
        $isFiltering = $request->filled('search') || $request->filled('category')
            || $request->filled('price_min') || $request->filled('price_max') || $request->filled('sort');

        if (!$isFiltering) {
            return $this->home();
        }

        $query = Product::where('status', 'active')->with(['images', 'category', 'variants']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->input('search') . '%');
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        $products = $query->orderBy('created_at', 'desc')->paginate(12);
        $categories = Category::all();
        $wishlistProductIds = $this->wishlistProductIds();

        return view('storefront.catalog.index', compact('products', 'categories', 'wishlistProductIds'));
    }

    /**
     * Build and display the storefront homepage from the tenant's
     * configured, ordered storefront_sections (Phase 4). Every tenant
     * renders through the same set of Blade components; only which
     * sections are enabled, their order, and their config differ.
     */
    protected function home()
    {
        $tenant = app('tenant');

        $sections = $tenant->storefrontSections()->where('is_enabled', true)->get();

        $resolvedSections = $sections->isNotEmpty()
            ? $sections->map(fn ($section) => $this->resolveSection($section))->filter()->values()->all()
            : $this->defaultSections();

        $wishlistProductIds = $this->wishlistProductIds();

        return view('storefront.home', compact('tenant', 'resolvedSections', 'wishlistProductIds'));
    }

    /**
     * Turn one StorefrontSection's type + config into the data its
     * matching Blade component needs to render. Returns null for an
     * unrecognized type so a stray/legacy value never 500s the page.
     */
    private function resolveSection(StorefrontSection $section): ?array
    {
        $config = $section->config ?? [];

        $data = match ($section->section_type) {
            'hero_slider' => ['slides' => $config['slides'] ?? []],
            'product_carousel' => ['products' => $this->carouselProducts($config)],
            'category_showcase' => ['items' => $this->showcaseItems($config)],
            'tabbed_product_group' => ['tabs' => $this->tabbedGroups($config)],
            'testimonials' => ['testimonials' => Testimonial::latest()->take($config['limit'] ?? 6)->get()],
            'image_gallery' => ['images' => $config['images'] ?? []],
            'seo_block' => [],
            default => null,
        };

        if ($data === null) {
            return null;
        }

        return [
            'type' => $section->section_type,
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'data' => $data,
        ];
    }

    private function carouselProducts(array $config)
    {
        $limit = (int) ($config['limit'] ?? 8);
        $source = $config['source'] ?? 'new_arrivals';

        $query = Product::where('status', 'active')->with(['images', 'category', 'variants']);

        match ($source) {
            'featured' => $query->where('is_featured', true),
            'best_seller' => $query->withSum('orderItems as total_sold', 'qty')->orderByDesc('total_sold'),
            'category' => $config['category_id'] ? $query->where('category_id', $config['category_id']) : null,
            default => null,
        };

        if ($source !== 'best_seller') {
            $query->orderBy('created_at', 'desc');
        }

        return $query->take($limit)->get();
    }

    private function showcaseItems(array $config): array
    {
        $items = [];

        foreach ($config['items'] ?? [] as $item) {
            $category = !empty($item['category_id']) ? Category::find($item['category_id']) : null;
            if ($category) {
                $items[] = [
                    'category' => $category,
                    'label' => $item['override_label'] ?? null,
                    'image' => $item['override_image_url'] ?? null,
                ];
            }
        }

        return $items;
    }

    private function tabbedGroups(array $config): array
    {
        $tabs = [];

        foreach ($config['tabs'] ?? [] as $tab) {
            if (empty($tab['category_id'])) {
                continue;
            }

            $products = Product::where('status', 'active')
                ->where('category_id', $tab['category_id'])
                ->with(['images', 'category', 'variants'])
                ->orderBy('created_at', 'desc')
                ->take((int) ($tab['limit'] ?? 8))
                ->get();

            $tabs[] = [
                'label' => $tab['tab_label'] ?: 'Tab',
                'category_id' => $tab['category_id'],
                'products' => $products,
            ];
        }

        return $tabs;
    }

    /**
     * A tenant with zero configured sections (before Phase 6's
     * onboarding defaults exist, or a fresh signup) still gets a
     * working homepage rather than a blank one.
     */
    private function defaultSections(): array
    {
        $newArrivals = Product::where('status', 'active')
            ->with(['images', 'category', 'variants'])
            ->orderBy('created_at', 'desc')
            ->take(8)->get();

        if ($newArrivals->isEmpty()) {
            return [];
        }

        return [[
            'type' => 'product_carousel',
            'title' => 'New Arrivals',
            'subtitle' => null,
            'data' => ['products' => $newArrivals],
        ]];
    }

    /**
     * Display a single product.
     */
    public function show($slug)
    {
        $product = Product::where('slug', $slug)
            ->where('status', 'active')
            ->with(['images', 'variants', 'category'])
            ->firstOrFail();

        $inWishlist = in_array($product->id, $this->wishlistProductIds(), true);

        return view('storefront.catalog.show', compact('product', 'inWishlist'));
    }
}
