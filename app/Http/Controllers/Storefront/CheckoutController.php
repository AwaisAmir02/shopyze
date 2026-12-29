<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Exceptions\InsufficientStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Coupon;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Mail\Orders\OrderPlaced;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class CheckoutController extends Controller
{
    /**
     * Display checkout checkout page.
     */
    public function index()
    {
        $cart = session()->get('cart', []);
        if (count($cart) === 0) {
            return redirect()->route('storefront.cart.index')->with('error', 'Your shopping bag is empty.');
        }

        $subtotal = 0;
        foreach($cart as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }

        // Apply discount coupon if exists in session
        $couponSession = session()->get('coupon', null);
        $couponDiscount = 0;
        if ($couponSession) {
            if ($couponSession['discount_type'] === 'percentage') {
                $couponDiscount = ($subtotal * ($couponSession['value'] / 100));
            } else {
                $couponDiscount = $couponSession['value'];
            }
            $couponDiscount = min($couponDiscount, $subtotal); // Coupon cannot exceed subtotal
        }

        $shippingMethods = ShippingMethod::all();
        $taxSettings = TaxSetting::all();

        return view('storefront.checkout.index', compact(
            'cart', 
            'subtotal', 
            'couponSession', 
            'couponDiscount',
            'shippingMethods',
            'taxSettings'
        ));
    }

    /**
     * Apply coupon promo code.
     */
    public function applyCoupon(Request $request)
    {
        $request->validate([
            'coupon_code' => 'required|string',
        ]);

        $code = strtoupper($request->input('coupon_code'));
        
        $coupon = Coupon::where('code', $code)
            ->whereDate('starts_at', '<=', now())
            ->whereDate('ends_at', '>=', now())
            ->first();

        if (!$coupon) {
            return redirect()->route('storefront.checkout.index')->with('error', 'Invalid or expired coupon code.');
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return redirect()->route('storefront.checkout.index')->with('error', 'This coupon has reached its usage limit.');
        }

        // Put coupon in session
        session()->put('coupon', [
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
            'value' => $coupon->value,
        ]);

        return redirect()->route('storefront.checkout.index')->with('success', 'Promo coupon code applied!');
    }

    /**
     * Remove coupon code from checkout.
     */
    public function removeCoupon()
    {
        session()->forget('coupon');
        return redirect()->route('storefront.checkout.index')->with('success', 'Coupon removed.');
    }

    /**
     * Place the order. It is paid in cash on delivery, so it starts unpaid
     * and the store marks it paid when the money arrives.
     */
    public function placeOrder(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'country_code' => 'required|string|size:2',
            'shipping_method_id' => ['required', TenantRule::exists('shipping_methods')],
            // Optional: lets a guest create a usable account at checkout.
            'password' => ['nullable', 'confirmed', PasswordRule::min(8)],
        ]);

        $cart = session()->get('cart', []);
        if (count($cart) === 0) {
            return redirect()->route('storefront.cart.index')->with('error', 'Your shopping bag is empty.');
        }

        // Calculate totals
        $subtotal = 0;
        foreach($cart as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }

        // 1. Coupon Discount
        $couponSession = session()->get('coupon', null);
        $couponDiscount = 0;
        if ($couponSession) {
            if ($couponSession['discount_type'] === 'percentage') {
                $couponDiscount = ($subtotal * ($couponSession['value'] / 100));
            } else {
                $couponDiscount = $couponSession['value'];
            }
            $couponDiscount = min($couponDiscount, $subtotal);
        }

        // 2. Shipping Cost
        $shippingMethod = ShippingMethod::findOrFail($request->shipping_method_id);
        $shippingCost = $shippingMethod->cost;

        // 3. Tax Cost
        $taxRule = TaxSetting::where('country_code', strtoupper($request->country_code))
            ->where('is_active', true)
            ->first();
        $taxRate = $taxRule ? $taxRule->rate_percentage : 0;
        
        $taxableAmount = max(0, $subtotal - $couponDiscount);
        $taxCost = $taxableAmount * ($taxRate / 100);

        // 4. Final Grand Total
        $total = $taxableAmount + $shippingCost + $taxCost;

        $accountNote = null;
        $newAccountWithPassword = false;

        try {
            $order = DB::transaction(function() use ($request, $cart, $subtotal, $couponDiscount, $couponSession, $shippingMethod, $shippingCost, $taxCost, $total, &$accountNote, &$newAccountWithPassword) {
                // Lock every stock row in the cart and verify quantities BEFORE
                // writing anything, so concurrent checkouts can't oversell (stock
                // used to go negative). Throws InsufficientStock -> rolled back.
                $this->assertStockAvailable($cart);

                $customer = auth('customer')->user();

                if (! $customer) {
                    // Guest: attach to the store's existing account for this email,
                    // or create one (Customer is tenant-scoped by BelongsToTenant).
                    $customer = Customer::where('email', strtolower($request->email))->first();

                    if ($customer) {
                        // Never let a guest set/replace the password of an existing
                        // account - that would be an account takeover.
                        if ($request->filled('password')) {
                            $accountNote = 'An account with this email already exists, so no new password was set. Sign in (or use "Forgot your password?") to see this order in your account.';
                        }
                    } else {
                        $newAccountWithPassword = $request->filled('password');
                        $customer = Customer::create([
                            'email' => strtolower($request->email),
                            'name' => $request->name,
                            // Without a chosen password the guest gets an unusable random
                            // one; they can claim the account later via password reset.
                            'password' => $newAccountWithPassword ? $request->password : Str::random(40),
                        ]);
                    }
                }

                // Create Order
                $order = Order::create([
                    'customer_id' => $customer->id,
                    'order_number' => 'ORD-' . strtoupper(Str::random(8)),
                    'subtotal' => $subtotal,
                    'coupon_discount' => $couponDiscount,
                    'shipping_method' => $shippingMethod->name,
                    'shipping_cost' => $shippingCost,
                    'tax_cost' => $taxCost,
                    'total' => $total,
                    'currency_code' => \App\Support\Currency::current(),
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'shipping_address' => "{$request->name}\n{$request->address}\n" . strtoupper($request->country_code),
                ]);

                // Create Order Items and update product stock
                foreach($cart as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'variant_id' => $item['variant_id'],
                        'qty' => $item['qty'],
                        'price' => $item['price'],
                    ]);

                    // Decrement stock levels
                    if ($item['variant_id']) {
                        $variant = ProductVariant::find($item['variant_id']);
                        if ($variant) {
                            $variant->decrement('stock_qty', $item['qty']);
                        }
                    } else {
                        $product = Product::find($item['product_id']);
                        if ($product) {
                            $product->decrement('stock_qty', $item['qty']);
                        }
                    }
                }

                // Track coupon usage
                if ($couponSession) {
                    Coupon::where('id', $couponSession['coupon_id'])->increment('used_count');
                }

                return $order;
            });
        } catch (InsufficientStock $e) {
            return redirect()->route('storefront.cart.index')->with('error', $e->getMessage());
        }

        // Clear session cart/coupon
        session()->forget('cart');
        session()->forget('coupon');

        $order->loadMissing('customer');
        if ($order->customer?->email) {
            Mail::to($order->customer->email)->send(new OrderPlaced($order, app('tenant')));
        }

        if ($newAccountWithPassword) {
            auth('customer')->login($order->customer);
            $request->session()->regenerate();
        }

        $redirect = redirect()->route('storefront.checkout.confirmation', $order->order_number)
            ->with('success', $newAccountWithPassword
                ? 'Order placed successfully! Your account has been created and you are signed in.'
                : 'Order placed successfully!');

        return $accountNote ? $redirect->with('error', $accountNote) : $redirect;
    }

    /**
     * Show order confirmation page.
     */
    public function confirmation($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        return view('storefront.checkout.confirmation', compact('order'));
    }

    /**
     * Lock each cart line's stock row (FOR UPDATE, inside the caller's
     * transaction) and fail if any line asks for more than is in stock.
     *
     * @throws InsufficientStock
     */
    private function assertStockAvailable(array $cart): void
    {
        $problems = [];

        foreach ($cart as $item) {
            $row = $item['variant_id']
                ? ProductVariant::where('product_id', $item['product_id'])->lockForUpdate()->find($item['variant_id'])
                : Product::lockForUpdate()->find($item['product_id']);

            $available = $row ? (int) $row->stock_qty : 0;

            if ($available < (int) $item['qty']) {
                $label = $item['name'] . (! empty($item['variant_name']) ? " ({$item['variant_name']})" : '');
                $problems[] = $available > 0
                    ? "Only {$available} left of {$label} (you have {$item['qty']} in your bag)."
                    : "{$label} is now out of stock.";
            }
        }

        if ($problems) {
            throw new InsufficientStock(implode(' ', $problems) . ' Please update your bag and try again.');
        }
    }
}
