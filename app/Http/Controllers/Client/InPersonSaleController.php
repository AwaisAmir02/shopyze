<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Mail\Orders\NewOrder;
use App\Mail\Orders\OrderPlaced;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Services\Checkout\CartTotals;
use App\Services\Orders\OrderForm;
use App\Services\Orders\OrderWriter;
use App\Support\Currency;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Goods sold over the counter: written down as an order that is paid and handed over. */
class InPersonSaleController extends Controller
{
    /** The country that no tax is set for (ISO 3166 keeps ZZ for "unknown"). */
    public const NO_TAX = 'ZZ';

    /** Products kept in the browser. A larger catalog needs a connection for the rest. */
    private const MAX_OFFLINE = 2000;

    public function create()
    {
        return view('client.orders.in-person', [
            'taxes' => TaxSetting::where('is_active', true)->orderBy('country_code')->pluck('rate_percentage', 'country_code'),
            'country' => Currency::country(),
            'key' => (string) Str::uuid(),
            'last' => session('sale') ? Order::find(session('sale')) : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(OrderForm::RULES + [
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'name' => 'required_with:email|nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:5000',
            'key' => 'required|uuid',
            'sold_at' => 'nullable|string|max:40',
        ], OrderForm::MESSAGES + ['name.required_with' => 'Enter the name that goes with this email.']);

        // Each sale is recorded once, however often it is sent (Order::$sale_key).
        $isNew = false;
        if (! $order = Order::where('sale_key', $data['key'])->first()) {
            try {
                $order = $this->record($data, OrderForm::cart($data['lines']), self::soldAt($data['sold_at'] ?? null));
                $isNew = true;
            } catch (UniqueConstraintViolationException $e) {
                // Sent twice at the same moment.
                $order = Order::where('sale_key', $data['key'])->first() ?? throw $e;
            }
        }
        if ($isNew && $order->customer) {
            Mail::to($order->customer->email)->send(new OrderPlaced($order, app('tenant')));
        }
        if ($isNew) {
            NewOrder::tell($order, app('tenant'));
        }
        // The next page is about this sale, unless the browser sent it by itself.
        if (! isset($data['sold_at'])) {
            $request->session()->flash(...$isNew ? ['sale', $order->id] : ['error', 'This sale was already recorded. You can see it under Orders.']);
        }

        return $request->expectsJson()
            ? response()->json(['url' => route('client.orders.in-person'), 'number' => $order->order_number, 'receipt' => route('client.orders.receipt', [$order, 'print' => 1])])
            : redirect()->route('client.orders.in-person');
    }

    /** What the page keeps in the browser, to go on selling without a connection. */
    public function data()
    {
        return response()->json([
            'token' => csrf_token(),
            'products' => OrderForm::offers(Product::with('images', 'variants')->orderBy('name')->limit(self::MAX_OFFLINE)->get()),
        ]);
    }

    /** When a sale was made that is sent later. The clock of a browser can be wrong: then it is now. */
    private static function soldAt(?string $time): ?Carbon
    {
        try {
            $time = $time ? Carbon::parse($time)->utc() : null;
        } catch (InvalidFormatException) {
            return null;
        }

        return $time?->isBetween(now()->subDays(30), now()) ? $time : null;
    }

    private function record(array $data, array $cart, ?Carbon $soldAt): Order
    {
        return DB::transaction(function () use ($data, $cart, $soldAt) {
            OrderForm::refuseShort(OrderWriter::lockStock($cart));
            $totals = CartTotals::of($cart, new ShippingMethod(['cost' => 0]), strtoupper($data['country_code']), discount: (float) ($data['discount'] ?? 0));
            $name = $data['name'] ?? null;
            $phone = $data['phone'] ?? null;
            $order = OrderWriter::write([
                'customer_id' => ! empty($data['email']) ? OrderWriter::customer($data['email'], $name, $phone)->id : null,
                'source' => Order::IN_PERSON,
                'sale_key' => $data['key'],
                'status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => $data['payment_method'],
                'subtotal' => $totals->subtotal,
                'coupon_discount' => $totals->discount,
                'shipping_method' => Order::PICKUP,
                'shipping_cost' => 0,
                'tax_cost' => $totals->tax,
                'total' => $totals->total,
                'currency_code' => Currency::current(),
                'shipping_address' => implode("\n", array_filter([$name ?? 'Walk-in customer', $phone ? "Phone: {$phone}" : null])),
                'internal_note' => $data['note'] ?? null,
            ], $cart);
            if ($soldAt) {
                $order->forceFill(['created_at' => $soldAt])->save();
            }
            ActivityLog::log('order.created', "Order #{$order->order_number} sold in person, paid " . strtolower(Order::PAYMENT_METHODS[$data['payment_method']]), $order);

            return $order;
        });
    }
}
