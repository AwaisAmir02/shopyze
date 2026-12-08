<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Display shopping cart items.
     */
    public function index(Request $request)
    {
        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary());
        }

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
            'product_id' => ['required', TenantRule::exists('products')],
            'variant_id' => 'nullable|integer',
            'qty' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($request->product_id);
        $qty = $request->input('qty', 1);

        $variant = null;
        $price = $product->price;
        $variantName = null;

        if ($request->filled('variant_id')) {
            // Variants have no tenant_id; the variant MUST belong to this product,
            // otherwise any variant's price_adjustment (from any store) could be
            // applied to this product.
            $variant = ProductVariant::where('product_id', $product->id)
                ->findOrFail($request->variant_id);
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

        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary());
        }

        return redirect()->route('storefront.cart.index')->with('success', 'Product added to shopping bag.');
    }

    /**
     * Update the quantity of an item already in the session cart.
     * A quantity of 0 or less removes the item entirely.
     */
    public function update(Request $request)
    {
        $request->validate([
            'cart_key' => 'required|string',
            'qty' => 'required|integer|min:0',
        ]);

        $cart = session()->get('cart', []);
        $cartKey = $request->input('cart_key');

        if (isset($cart[$cartKey])) {
            if ($request->input('qty') > 0) {
                $cart[$cartKey]['qty'] = $request->input('qty');
            } else {
                unset($cart[$cartKey]);
            }
            session()->put('cart', $cart);
        }

        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary());
        }

        return redirect()->route('storefront.cart.index')->with('success', 'Cart updated.');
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

        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary());
        }

        return redirect()->route('storefront.cart.index')->with('success', 'Item removed from bag.');
    }

    /**
     * True when the request is the drawer's fetch() call rather than a
     * normal (no-JS-fallback) form submission - checked explicitly via
     * X-Requested-With rather than relying solely on Accept negotiation,
     * since a plain form POST's Accept header can vary by browser.
     */
    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * The cart's current state, shaped for the drawer: line items with
     * everything needed to render a row, plus totals.
     */
    private function cartSummary(): array
    {
        $cart = session()->get('cart', []);

        $items = [];
        $itemCount = 0;
        $subtotal = 0;

        foreach ($cart as $key => $item) {
            $lineTotal = $item['price'] * $item['qty'];
            $subtotal += $lineTotal;
            $itemCount += $item['qty'];

            $items[] = [
                'cart_key' => $key,
                'name' => $item['name'],
                'variant_name' => $item['variant_name'],
                'image' => $item['image'],
                'price' => (float) $item['price'],
                'qty' => (int) $item['qty'],
                'line_total' => (float) $lineTotal,
            ];
        }

        return [
            'items' => $items,
            'item_count' => $itemCount,
            'subtotal' => (float) $subtotal,
            'cart_url' => route('storefront.cart.index'),
            'checkout_url' => route('storefront.checkout.index'),
        ];
    }
}
