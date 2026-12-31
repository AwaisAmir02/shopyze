<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\Countries;
use App\Support\Currency;
use App\Support\TenantRule;
use App\Exceptions\CouponRefused;
use App\Exceptions\GiftCardRefused;
use App\Exceptions\InsufficientStock;
use App\Models\AbandonedCheckout;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Market;
use App\Models\ShippingMethod;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSubscription;
use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Plugins\StorePlugins;
use App\Services\Checkout\AbandonedCheckouts;
use App\Services\Checkout\CartTotals;
use App\Services\Orders\OnlinePayments;
use App\Services\Orders\OrderWriter;
use App\Services\Storefront\ShopEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class CheckoutController extends Controller
{
    /** Session key: ids of the orders placed in this browser, so a guest can see their confirmation. */
    public const PLACED_ORDERS = 'placed_orders';

    /**
     * Display checkout checkout page.
     */
    public function index(AbandonedCheckouts $abandoned)
    {
        $cart = session()->get('cart', []);
        if (count($cart) === 0) {
            return redirect()->route('storefront.cart.index')->with('error', __('Your shopping bag is empty.'));
        }

        if ($email = auth('customer')->user()?->email ?? session(AbandonedCheckouts::EMAIL)) {
            $abandoned->remember($email);
        }

        $coupon = $this->coupon();
        $couponProblem = $coupon?->problemWith($cart);
        if ($couponProblem) {
            session()->forget('coupon');
            $coupon = null;
        }
        $giftCard = $this->giftCard();
        $giftCardProblem = $giftCard?->problem();
        if ($giftCardProblem) {
            session()->forget('gift_card');
            $giftCard = null;
        } elseif ($giftCard) {
            // What the shopper sees now is what they agree to (placeOrder()).
            session()->put('gift_card.balance', $giftCard->remaining_balance);
        }
        $payments = $this->payments();
        $shippingMethods = ShippingMethod::all();
        $markets = Market::usable();
        $countries = Countries::ofStore();
        $country = old('country_code');
        $country = is_string($country) && isset($countries[$country]) ? $country : Market::visitorCountry() ?? Currency::country();
        $market = Market::of($country);
        $options = $market ? $market->methods() : $shippingMethods->keyBy('id');
        $totals = CartTotals::of($cart, $options->get(is_scalar($chosen = old('shipping_method_id')) ? $chosen : '') ?? $options->first(),
            $country, $coupon, $giftCard, market: $market)->toArray();
        // For the page of a store with markets, where the country changes the currency too.
        $delivery = ['' => $shippingMethods->keyBy('id')] + $markets->mapWithKeys(fn ($market) => [(string) $market->id => $market->methods()])->all();
        $texts = $markets->isEmpty() ? [] : self::marketTexts($cart, $market, $totals, $giftCard);

        return view('storefront.checkout.index', compact(
            'cart',
            'payments',
            'coupon',
            'couponProblem',
            'giftCard',
            'giftCardProblem',
            'delivery',
            'totals',
            'country',
            'countries',
            'market',
            'markets',
            'texts'
        ));
    }

    /** The shopper typed an email: from now on their bag can be brought back to them. */
    public function contact(Request $request, AbandonedCheckouts $abandoned)
    {
        $abandoned->remember($request->validate(['email' => 'required|email|max:255'])['email']);

        return response()->noContent();
    }

    /** The link of a reminder. */
    public function resume(string $token, AbandonedCheckouts $abandoned)
    {
        $checkout = AbandonedCheckout::where('token', $token)->first();
        if (! $checkout || $checkout->recovered_at) {
            return redirect()->route('storefront.cart.index')->with('error', __('This link no longer works.'));
        }

        return $abandoned->resume($checkout)
            ? redirect()->route('storefront.checkout.index')->with('success', __('Welcome back! Here is your bag, at today\'s prices.'))
            : redirect()->route('storefront.catalog.index')->with('error', __('Sorry, what was in your bag is no longer available.'));
    }

    /** What the order would cost with this delivery method and country, for the checkout page's live total. */
    public function total(Request $request)
    {
        $request->merge(['country_code' => strtoupper($request->string('country_code'))]);
        $data = $request->validate([
            'country_code' => self::countryRule(),
        ] + self::deliveryRule($market = Market::of($request->input('country_code'))));
        $cart = session()->get('cart', []);
        abort_if(count($cart) === 0, 409, __('Your shopping bag is empty.'));

        $card = $this->giftCard()?->problem() ? null : $this->giftCard();
        $totals = CartTotals::of($cart, self::method($market, $data['shipping_method_id']), $data['country_code'], $this->usableCoupon($cart), $card, market: $market)->toArray();
        if (Market::usable()->isNotEmpty()) {
            return response()->json(self::marketTexts($cart, $market, $totals, $card));
        }

        return response()->json(array_map(fn ($amount) => Currency::format($amount), $totals)
            + (Currency::isConverted() ? ['about' => Currency::price($totals['due'])] : []));
    }

    /** How this shopper can pay: [value of the form => [name, explanation]], the first one unless they choose. */
    private function payments(): array
    {
        $company = auth('customer')->user()?->company;
        $ways = $company?->paysByInvoice()
            ? [Order::TERMS => [__('Pay by invoice (:terms)', ['terms' => __($company->terms())]), __(':company pays the invoice by :date.', ['company' => $company->name, 'date' => $company->dueOn()->translatedFormat('M j, Y')])]]
            : ['cash' => [__('Cash on Delivery'), __('Pay in cash when your order arrives.')]];
        if (OnlinePayments::isOffered(app('tenant'))) {
            $ways[Order::ONLINE] = [__('Pay online now'), __('By card or wallet, on the secure page of Safepay.') . (app('tenant')->payment_keys['environment'] === 'production' ? '' : ' ' . __('Test mode: shoppers do not see this.'))];
        }

        return $ways;
    }

    /** One of the list, so that nobody goes without the tax of their country. */
    private static function countryRule(): array
    {
        return ['required', 'string', Rule::in(array_keys(Countries::ofStore()))];
    }

    /** The delivery options are those of the market, or else the store's own. */
    private static function deliveryRule(?Market $market): array
    {
        return ['shipping_method_id' => ['required', $market ? Rule::in($market->methods()->keys()) : TenantRule::exists('shipping_methods')]];
    }

    private static function method(?Market $market, mixed $id): ShippingMethod
    {
        return $market ? $market->methods()[$id] : ShippingMethod::findOrFail($id);
    }

    /** Every amount of the checkout page in the currency that is paid in, and what to know about it. */
    private static function marketTexts(array $cart, ?Market $market, array $totals, ?GiftCard $card): array
    {
        $code = $market->currency_code ?? Currency::current();
        $texts = array_map(fn ($amount) => $amount === null ? '-' : Currency::format($amount, $code), $totals);
        foreach (array_values($market?->cart($cart) ?? $cart) as $i => $line) {
            $texts["line-{$i}"] = Currency::format($line['price'] * $line['qty'], $code);
        }
        $shown = Currency::shown();

        return $texts + [
            'pay-note' => $shown === $code ? '' : __('You pay in :currency.', ['currency' => $code]) . ($totals['due'] === null ? '' : ' ' . __('That is about :amount.', ['amount' => Currency::price($totals['due'] / ($market?->rate() ?? 1))])),
            'card-note' => $card && $market?->isForeign() ? __('Your gift card is in :card, so it can\'t pay for an order in :currency. It stays as it is.', ['card' => $card->currency_code, 'currency' => $code]) : '',
        ];
    }

    /** The coupon applied in this browser, as it is now. */
    private function coupon(): ?Coupon
    {
        $applied = session()->get('coupon');

        return $applied ? Coupon::find($applied['coupon_id']) : null;
    }

    /** The gift card entered in this browser, as it is now. */
    private function giftCard(): ?GiftCard
    {
        $entered = session()->get('gift_card');

        return $entered ? GiftCard::find($entered['id']) : null;
    }

    private function usableCoupon(array $cart): ?Coupon
    {
        $coupon = $this->coupon();

        return $coupon?->problemWith($cart) ? null : $coupon;
    }

    /**
     * Apply coupon promo code.
     */
    public function applyCoupon(Request $request)
    {
        $request->validate([
            'coupon_code' => 'required|string',
        ]);

        $coupon = Coupon::where('code', strtoupper(trim($request->input('coupon_code'))))->first();
        $problem = $coupon ? $coupon->problemWith(session()->get('cart', [])) : __('Invalid or expired coupon code.');
        if ($problem) {
            return redirect()->route('storefront.checkout.index')->with('error', $problem);
        }

        // Only which one: what it gives is looked up again whenever it is used.
        session()->put('coupon', ['coupon_id' => $coupon->id, 'code' => $coupon->code]);

        return redirect()->route('storefront.checkout.index')->with('success', __('Promo coupon code applied!'));
    }

    /**
     * Remove coupon code from checkout.
     */
    public function removeCoupon()
    {
        session()->forget('coupon');
        return redirect()->route('storefront.checkout.index')->with('success', __('Coupon removed.'));
    }

    public function applyGiftCard(Request $request)
    {
        $request->validate(['gift_card_code' => 'required|string|max:100']);

        $card = GiftCard::where('code', GiftCard::cleanCode($request->input('gift_card_code')))->first();
        if ($problem = $card ? $card->problem() : __('We do not know this gift card code.')) {
            return redirect()->route('storefront.checkout.index')->with('error', $problem);
        }
        session()->put('gift_card', ['id' => $card->id, 'balance' => $card->remaining_balance]);

        return redirect()->route('storefront.checkout.index')->with('success', __('Gift card added.'));
    }

    public function removeGiftCard()
    {
        session()->forget('gift_card');

        return redirect()->route('storefront.checkout.index')->with('success', __('Gift card removed.'));
    }

    /**
     * Place the order. It starts unpaid: cash is marked paid by the store when
     * it arrives, an online payment when Safepay confirms it.
     */
    public function placeOrder(Request $request, StorePlugins $plugins, AbandonedCheckouts $abandoned, OnlinePayments $payments)
    {
        // Lower case comes from pages that were open when this was still typed.
        $request->merge(['country_code' => strtoupper($request->string('country_code'))]);
        $request->validate([
            'payment' => ['nullable', Rule::in(array_keys($ways = $this->payments()))],
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string',
            'country_code' => self::countryRule(),
            'po_number' => 'nullable|string|max:50',
            // Optional: lets a guest create a usable account at checkout.
            'password' => ['nullable', 'confirmed', PasswordRule::min(8)],
        ] + self::deliveryRule($market = Market::of($request->input('country_code'))), ['shipping_method_id.in' => __('Choose how to deliver to this country.'), 'country_code.in' => __('This store does not deliver to this country.')]);
        $payment = $request->input('payment') ?? array_key_first($ways);

        $cart = session()->get('cart', []);
        if (count($cart) === 0) {
            return redirect()->route('storefront.cart.index')->with('error', __('Your shopping bag is empty.'));
        }

        $hadCoupon = session()->has('coupon');
        $shippingMethod = self::method($market, $request->shipping_method_id);

        $accountNote = null;
        $newAccountWithPassword = false;

        try {
            $order = DB::transaction(function() use ($request, $cart, $hadCoupon, $market, $payment, $shippingMethod, &$accountNote, &$newAccountWithPassword) {
                // Lock every stock row in the cart and verify quantities BEFORE
                // writing anything, so concurrent checkouts can't oversell (stock
                // used to go negative). Throws InsufficientStock -> rolled back.
                $this->assertStockAvailable($cart);

                // The coupon too, so that its last use isn't given twice.
                $coupon = $hadCoupon ? Coupon::lockForUpdate()->find(session('coupon.coupon_id')) : null;
                if ($hadCoupon && ($problem = $coupon ? $coupon->problemWith($cart) : __('This coupon is no longer available.'))) {
                    throw new CouponRefused($problem);
                }
                $card = $market?->isForeign() ? null : $this->lockGiftCard();
                $totals = CartTotals::of($cart, $shippingMethod, $request->country_code, $coupon, $card, market: $market);

                $customer = auth('customer')->user();
                $company = $customer?->company;

                if (! $customer) {
                    // Guest: attach to the store's existing account for this email,
                    // or create one (Customer is tenant-scoped by BelongsToTenant).
                    $customer = Customer::where('email', strtolower($request->email))->first();

                    if ($customer) {
                        // Never let a guest set/replace the password of an existing
                        // account - that would be an account takeover.
                        if ($request->filled('password')) {
                            $accountNote = __('An account with this email already exists, so no new password was set. Sign in (or use "Forgot your password?") to see this order in your account.');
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

                $order = OrderWriter::write([
                    'customer_id' => $customer->id,
                    'subtotal' => $totals->subtotal,
                    'coupon_discount' => $totals->discount,
                    'coupon_code' => $coupon?->code,
                    'coupon_id' => $coupon?->id,
                    'shipping_method' => $shippingMethod->name,
                    'shipping_cost' => $totals->shipping,
                    'tax_cost' => $totals->tax,
                    'total' => $totals->total,
                    'gift_card_id' => $card?->id,
                    'gift_card_amount' => $totals->gift_card,
                    'currency_code' => $market->currency_code ?? Currency::current(),
                    'base_currency' => $market?->isForeign() ? Currency::current() : null,
                    'exchange_rate' => $market?->isForeign() ? $market->rate() : null,
                    // Nothing to collect when the gift card covers it all.
                    'payment_status' => $card && $totals->due <= 0 ? 'paid' : 'pending',
                    'payment_method' => $totals->due > 0 && $payment !== 'cash' ? $payment : null,
                    'due_on' => $totals->due > 0 && $payment === Order::TERMS ? $company->dueOn() : null,
                    'company_id' => $company?->id,
                    'company_name' => $company?->name,
                    'po_number' => $company?->paysByInvoice() ? $request->input('po_number') : null,
                    'shipping_address' => OrderWriter::address($request->name, $request->address, $request->country_code, $request->phone),
                ], $market?->cart($cart) ?? $cart);

                ProductSubscription::follow($order);

                // Track coupon usage
                $coupon?->increment('used_count');
                $card?->decrement('remaining_balance', $totals->gift_card);

                return $order;
            });
        } catch (InsufficientStock $e) {
            return redirect()->route('storefront.cart.index')->with('error', $e->getMessage());
        } catch (GiftCardRefused $e) {
            return redirect()->route('storefront.checkout.index')->withInput($request->except('password', 'password_confirmation'))
                ->with('error', $e->getMessage() . ' Please check what is left to pay and place the order again.');
        } catch (CouponRefused $e) {
            // The shopper agreed to a total with the discount: show the new one before ordering.
            session()->forget('coupon');

            return redirect()->route('storefront.checkout.index')->withInput($request->except('password', 'password_confirmation'))
                ->with('error', $e->getMessage() . ' It was removed. Please check the new total and place the order again.');
        }

        // Clear session cart/coupon
        session()->forget('cart');
        session()->forget(['coupon', 'gift_card']);
        session()->push(self::PLACED_ORDERS, $order->id);

        $abandoned->ordered($order, $request->email);

        $order->loadMissing('customer');
        // One that is paid online is confirmed once it is paid.
        if ($order->customer?->email && ! $order->awaitsOnlinePayment()) {
            Mail::to($order->customer->email)->send(new OrderPlaced($order, app('tenant')));
        }
        if (! $order->awaitsOnlinePayment()) {
            NewOrder::tell($order, app('tenant'));
        }

        if ($newAccountWithPassword) {
            auth('customer')->login($order->customer);
            $request->session()->regenerate();
        }

        if ($order->awaitsOnlinePayment()) {
            if ($accountNote) {
                session()->flash('error', $accountNote);
            }
            try {
                return redirect()->away($payments->start($order, route('storefront.checkout.paid', $order->order_number)));
            } catch (\Throwable $e) {
                report($e);

                return redirect()->route('storefront.checkout.pay', $order->order_number)->with('error', __('The payment page could not be opened. Please try again in a moment.'));
            }
        }

        $redirect = redirect()->route('storefront.checkout.confirmation', $order->order_number)
            ->with('success', $newAccountWithPassword
                ? __('Order placed successfully! Your account has been created and you are signed in.')
                : __('Order placed successfully!'))
            // For the next page only: opening the confirmation again is not another order.
            ->with('plugin_events', $plugins->tell(fn () => ShopEvent::orderPlaced($order)));

        return $accountNote ? $redirect->with('error', $accountNote) : $redirect;
    }

    /**
     * The gift card entered in this browser, held until the order is written
     * so that its credit isn't spent twice.
     *
     * @throws GiftCardRefused when it can no longer pay what the shopper saw
     */
    private function lockGiftCard(): ?GiftCard
    {
        if (! $entered = session('gift_card')) {
            return null;
        }
        $card = GiftCard::lockForUpdate()->find($entered['id']);
        if ($problem = $card ? $card->problem() : __('This gift card is no longer available.')) {
            session()->forget('gift_card');
            throw new GiftCardRefused($problem . ' It was removed.');
        }
        if ((float) $card->remaining_balance < (float) $entered['balance']) {
            throw new GiftCardRefused(__('The credit on your gift card was used elsewhere in the meantime.'));
        }

        return $card;
    }

    /**
     * Show order confirmation page. It has the shopper's name, phone and
     * address, so to anyone else the order doesn't exist.
     */
    public function confirmation($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        abort_unless($this->maySee($order), 404);
        if ($order->awaitsOnlinePayment() && ! auth('client')->check()) {
            return redirect()->route('storefront.checkout.pay', $orderNumber);
        }

        return view('storefront.checkout.confirmation', compact('order'));
    }

    /** Whoever placed the order in this browser, the customer it belongs to, and the store's own team. */
    private function maySee(Order $order): bool
    {
        return in_array($order->id, session()->get(self::PLACED_ORDERS, []), true)
            || auth('customer')->user()?->is($order->customer)
            || auth('client')->check();
    }

    /**
     * Lock each cart line's stock row (FOR UPDATE, inside the caller's
     * transaction) and fail if any line asks for more than is in stock.
     *
     * @throws InsufficientStock
     */
    private function assertStockAvailable(array $cart): void
    {
        // It was goods when it went into the bag.
        if ($service = Product::whereIn('id', array_column($cart, 'product_id'))->where('product_type', Product::SERVICE)->first()) {
            throw new InsufficientStock(__(':product is by appointment now. Please take it out of your bag and book it on its own page.', ['product' => $service->name]));
        }
        $problems = array_map(fn ($line) => $line['available'] > 0
            ? __('Only :count left of :product (you have :mine in your bag).', ['count' => $line['available'], 'product' => $line['label'], 'mine' => $line['wanted']])
            : __(':product is now out of stock.', ['product' => $line['label']]), OrderWriter::lockStock($cart));

        if ($problems) {
            throw new InsufficientStock(implode(' ', $problems) . ' ' . __('Please update your bag and try again.'));
        }
    }
}
