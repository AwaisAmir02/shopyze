<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Mail\Orders\OrderPlaced;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Models\TaxSetting;
use App\Services\Checkout\CartTotals;
use App\Services\Orders\OrderForm;
use App\Services\Orders\OrderWriter;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Goods sold over the counter: written down as an order that is paid and handed over. */
class InPersonSaleController extends Controller
{
    /** The country that no tax is set for (ISO 3166 keeps ZZ for "unknown"). */
    public const NO_TAX = 'ZZ';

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
        ], OrderForm::MESSAGES + ['name.required_with' => 'Enter the name that goes with this email.']);
        $cart = OrderForm::cart($data['lines']);

        // Each opened form records one sale, however often its button is pressed.
        $once = 'in-person-sale:' . app('tenant')->id . ':' . $data['key'];
        if (! Cache::add($once, true, now()->addDay())) {
            return redirect()->route('client.orders.in-person')->with('error', 'This sale was already recorded. You can see it under Orders.');
        }
        try {
            $order = $this->record($data, $cart);
        } catch (\Throwable $e) {
            Cache::forget($once);
            throw $e;
        }

        if ($order->customer) {
            Mail::to($order->customer->email)->send(new OrderPlaced($order, app('tenant')));
        }

        return redirect()->route('client.orders.in-person')->with('sale', $order->id);
    }

    private function record(array $data, array $cart): Order
    {
        return DB::transaction(function () use ($data, $cart) {
            OrderForm::refuseShort(OrderWriter::lockStock($cart));
            $totals = CartTotals::of($cart, new ShippingMethod(['cost' => 0]), strtoupper($data['country_code']), discount: (float) ($data['discount'] ?? 0));
            $name = $data['name'] ?? null;
            $phone = $data['phone'] ?? null;
            $order = OrderWriter::write([
                'customer_id' => ! empty($data['email']) ? OrderWriter::customer($data['email'], $name, $phone)->id : null,
                'source' => Order::IN_PERSON,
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
            ActivityLog::log('order.created', "Order #{$order->order_number} sold in person, paid " . strtolower(Order::PAYMENT_METHODS[$data['payment_method']]), $order);

            return $order;
        });
    }
}
