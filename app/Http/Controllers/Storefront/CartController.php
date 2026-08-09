<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Display shopping cart items.
     */
    public function index()
    {
        $cart = session()->get('cart', []);
        
        $subtotal = 0;
        foreach($cart as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }

        return view('storefront.cart.index', compact('cart', 'subtotal'));
    }

    /**
     * Add product/variant to session cart.
     */
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'qty' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($request->product_id);
        $qty = $request->input('qty', 1);

        $variant = null;
        $price = $product->price;
        $variantName = null;

        if ($request->filled('variant_id')) {
            $variant = ProductVariant::findOrFail($request->variant_id);
            $price += $variant->price_adjustment;
            $variantName = $variant->name . ': ' . $variant->value;
        }

        $cart = session()->get('cart', []);

        // Create unique key for item based on product and variant
        $cartKey = $product->id . '_' . ($variant ? $variant->id : 'none');

        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['qty'] += $qty;
        } else {
            $cart[$cartKey] = [
                'product_id' => $product->id,
                'variant_id' => $variant ? $variant->id : null,
                'name' => $product->name,
                'variant_name' => $variantName,
                'price' => $price,
                'qty' => $qty,
                'image' => $product->images->first() ? $product->images->first()->path : 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60',
            ];
        }

        session()->put('cart', $cart);

        return redirect()->route('storefront.cart.index')->with('success', 'Product added to shopping bag.');
    }

    /**
     * Remove item from session cart.
     */
    public function remove(Request $request)
    {
        $request->validate([
            'cart_key' => 'required|string',
        ]);

        $cart = session()->get('cart', []);
        $cartKey = $request->input('cart_key');

        if (isset($cart[$cartKey])) {
            unset($cart[$cartKey]);
            session()->put('cart', $cart);
        }

        return redirect()->route('storefront.cart.index')->with('success', 'Item removed from bag.');
    }
}
