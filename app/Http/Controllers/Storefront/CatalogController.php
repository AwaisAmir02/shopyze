<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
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
     * Build and display the storefront homepage.
     */
    protected function home()
    {
        $tenant = app('tenant');

        $categoryTiles = Category::whereNull('parent_id')->orderBy('name')->take(8)->get();

        $flashDeals = Product::where('status', 'active')->where('is_featured', true)
            ->with(['images', 'category', 'variants'])
            ->orderBy('created_at', 'desc')->take(8)->get();

        if ($flashDeals->isEmpty()) {
            $flashDeals = Product::where('status', 'active')
                ->with(['images', 'category', 'variants'])
                ->orderBy('created_at', 'desc')->take(8)->get();
        }

        $newArrivals = Product::where('status', 'active')
            ->with(['images', 'category', 'variants'])
            ->orderBy('created_at', 'desc')
            ->whereNotIn('id', $flashDeals->pluck('id'))
            ->take(8)->get();

        $heroBanners = $tenant->banner_images && count($tenant->banner_images) > 0
            ? $tenant->banner_images
            : array_filter([$tenant->banner_path]);

        if (empty($heroBanners)) {
            $heroBanners = ['https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&auto=format&fit=crop&q=80'];
        }

        $wishlistProductIds = $this->wishlistProductIds();

        return view('storefront.home', compact('tenant', 'categoryTiles', 'flashDeals', 'newArrivals', 'heroBanners', 'wishlistProductIds'));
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
