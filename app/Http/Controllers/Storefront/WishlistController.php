<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    /**
     * Display the logged-in customer's saved products.
     */
    public function index()
    {
        $wishlist = Wishlist::where('customer_id', auth('customer')->id())
            ->with(['product.images', 'product.category'])
            ->latest()
            ->get()
            ->filter(fn ($item) => $item->product !== null);

        return view('storefront.wishlist.index', compact('wishlist'));
    }

    /**
     * Save a product to the customer's wishlist.
     */
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => ['required', TenantRule::exists('products')],
        ]);

        Wishlist::firstOrCreate([
            'customer_id' => auth('customer')->id(),
            'product_id' => $request->product_id,
        ]);

        return back()->with('success', __('Added to your wishlist.'));
    }

    /**
     * Remove a product from the customer's wishlist.
     */
    public function remove(Request $request)
    {
        $request->validate([
            'product_id' => ['required', TenantRule::exists('products')],
        ]);

        Wishlist::where('customer_id', auth('customer')->id())
            ->where('product_id', $request->product_id)
            ->delete();

        return back()->with('success', __('Removed from your wishlist.'));
    }
}
