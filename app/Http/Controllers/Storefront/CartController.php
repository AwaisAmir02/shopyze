<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Plugins\StorePlugins;
use App\Services\Checkout\AbandonedCheckouts;
use App\Services\Checkout\Bag;
use App\Services\Companies\CompanyPrices;
use App\Services\Storefront\ShopEvent;
use App\Support\Currency;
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
    public function add(Request $request, StorePlugins $plugins)
    {
        $request->validate([
            'product_id' => ['required', TenantRule::exists('products')],
            'variant_id' => 'nullable|integer',
            'qty' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($request->product_id);
        $qty = $request->input('qty', 1);
        if ($product->isService()) {
            return $this->stockNotice($request, "{$product->name} is by appointment. Please book it on its own page.");
        }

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
        $cartKey = Bag::key($product, $variant);

        // Never let the bag hold more than is in stock (variant stock when a
        // variant is chosen, otherwise product stock - same rule checkout uses).
        $available = Bag::stock($product, $variant);
        $alreadyInBag = (int) ($cart[$cartKey]['qty'] ?? 0);
        if ($alreadyInBag + $qty > $available) {
            $label = $product->name . ($variantName ? " ({$variantName})" : '');
            $message = match (true) {
                $available <= 0 => __('Sorry, :product is out of stock.', ['product' => $label]),
                $alreadyInBag >= $available => __('You already have all :count available of :product in your bag.', ['count' => $available, 'product' => $label]),
                $alreadyInBag > 0 => __('Only :count of :product available (:mine already in your bag).', ['count' => $available, 'product' => $label, 'mine' => $alreadyInBag]),
                default => __('Only :count of :product available.', ['count' => $available, 'product' => $label]),
            };

            return $this->stockNotice($request, $message);
        }

        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['qty'] += $qty;
        } else {
            $cart[$cartKey] = Bag::line($product, $variant, (int) $qty);
        }

        $this->keep($cart);
        $events = $plugins->tell(fn () => ShopEvent::addedToCart($product, $variant, (int) $qty, $price));

        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary() + ($events ? ['plugin_events' => $events] : []));
        }

        return redirect()->route('storefront.cart.index')->with('success', __('Product added to shopping bag.'))->with('plugin_events', $events);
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
            $newQty = (int) $request->input('qty');
            $available = $this->availableStock($cart[$cartKey]['product_id'], $cart[$cartKey]['variant_id']);

            // Increasing beyond stock is refused; decreasing is always allowed.
            if ($newQty > $cart[$cartKey]['qty'] && $newQty > $available) {
                return $this->stockNotice($request, __('Only :count of :product available.', ['count' => $available, 'product' => $cart[$cartKey]['name']]));
            }

            if ($newQty > 0) {
                $cart[$cartKey]['qty'] = $newQty;
            } else {
                unset($cart[$cartKey]);
            }
            $this->keep($cart);
        }

        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary());
        }

        return redirect()->route('storefront.cart.index')->with('success', __('Cart updated.'));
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
            $this->keep($cart);
        }

        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary());
        }

        return redirect()->route('storefront.cart.index')->with('success', __('Item removed from bag.'));
    }

    private function keep(array $cart): void
    {
        // A company can pay less for more of a product.
        session()->put('cart', CompanyPrices::current() ? Bag::repriced($cart) : $cart);
        app(AbandonedCheckouts::class)->bagChanged();
    }

    /**
     * True when the request is the drawer's fetch() call rather than a
     * normal (no-JS-fallback) form submission - checked explicitly via
     * X-Requested-With rather than relying solely on Accept negotiation,
     * since a plain form POST's Accept header can vary by browser.
     */
    /**
     * Current stock for a cart line (variant stock when it has a variant).
     */
    private function availableStock(int $productId, ?int $variantId): int
    {
        if ($variantId) {
            return (int) ProductVariant::where('product_id', $productId)->find($variantId)?->stock_qty;
        }

        return (int) Product::find($productId)?->stock_qty;
    }

    /**
     * Refuse a cart change with a customer-facing stock message: the drawer
     * gets the unchanged cart plus a "notice", full-page forms a flash error.
     */
    private function stockNotice(Request $request, string $message)
    {
        if ($this->wantsJson($request)) {
            return response()->json($this->cartSummary() + ['notice' => $message]);
        }

        return back()->with('error', $message);
    }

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
            // In the shopper's currency: this is only read, the order is worked out again.
            $price = Currency::convert($item['price']);
            $lineTotal = $price * $item['qty'];
            $subtotal += $lineTotal;
            $itemCount += $item['qty'];

            $items[] = [
                'cart_key' => $key,
                'name' => $item['name'],
                'variant_name' => $item['variant_name'],
                'image' => $item['image'],
                'price' => (float) $price,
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
