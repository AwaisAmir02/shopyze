<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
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

        return view('storefront.catalog.index', compact('products', 'categories'));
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

        return view('storefront.home', compact('tenant', 'categoryTiles', 'flashDeals', 'newArrivals', 'heroBanners'));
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

        return view('storefront.catalog.show', compact('product'));
    }
}
