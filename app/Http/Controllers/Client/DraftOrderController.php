<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Mail\Orders\OrderInvoice;
use App\Mail\Orders\OrderPlaced;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Services\Checkout\Bag;
use App\Services\Checkout\CartTotals;
use App\Services\Orders\OrderForm;
use App\Services\Orders\OrderWriter;
use App\Support\Currency;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Orders the store writes itself, for a customer on the phone or in a chat. */
class DraftOrderController extends Controller
{
    use ListsRecords;

    public function index()
    {
        return view('client.orders.drafts.index', ['drafts' => DraftOrder::latest('updated_at')->latest('id')->paginate(20)]);
    }

    public function create()
    {
        return $this->form(new DraftOrder(['cart' => [], 'discount' => 0, 'country_code' => Currency::country(), 'shipping_method_id' => ShippingMethod::value('id')]));
    }

    public function edit(DraftOrder $draft)
    {
        return $this->form($draft);
    }

    private function form(DraftOrder $draft)
    {
        return view('client.orders.drafts.form', ['draft' => $draft, 'shippingMethods' => ShippingMethod::orderBy('cost')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new DraftOrder);
    }

    public function update(Request $request, DraftOrder $draft)
    {
        return $this->save($request, $draft);
    }

    /** The buttons under the form say what happens next: keep it, send the invoice, or it is paid. */
    private function save(Request $request, DraftOrder $draft)
    {
        $data = $request->validate(OrderForm::RULES + [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'required_with:shipping_method_id|nullable|string|max:1000',
            'shipping_method_id' => ['nullable', TenantRule::exists('shipping_methods')],
            'note' => 'nullable|string|max:5000',
            'then' => 'nullable|in:invoice,paid',
        ], OrderForm::MESSAGES + ['address.required_with' => 'Enter the delivery address, or choose that the customer collects the order.']);

        $cart = OrderForm::cart($data['lines']);
        $totals = self::totals($cart, $data);
        $draft->fill([
            'cart' => $cart,
            'discount' => $totals->discount,
            'total' => $totals->total,
            'currency_code' => Currency::current(),
            'country_code' => strtoupper($data['country_code']),
            'shipping_method_id' => $data['shipping_method_id'] ?? null,
        ] + array_intersect_key($data, array_flip(['name', 'email', 'phone', 'address', 'note'])))->save();

        $edit = route('client.orders.drafts.edit', $draft);
        if (empty($data['then'])) {
            return redirect($edit)->with('success', 'Draft saved. It takes no stock until you send the invoice or mark it as paid.');
        }
        try {
            return $this->place($draft, $data['then'] === 'paid');
        } catch (ValidationException $e) {
            // Back to the draft that was just saved, also from the page for a new one.
            throw $e->redirectTo($edit);
        }
    }

    /** The draft becomes an order: only now the stock is taken. */
    private function place(DraftOrder $draft, bool $paid)
    {
        $order = DB::transaction(function () use ($draft, $paid) {
            // Two clicks are one order.
            if (! $draft = DraftOrder::lockForUpdate()->find($draft->id)) {
                return null;
            }
            OrderForm::refuseShort(OrderWriter::lockStock($draft->cart));
            $totals = self::totals($draft->cart, $draft->only('discount', 'country_code', 'shipping_method_id'));
            $order = OrderWriter::write([
                'customer_id' => OrderWriter::customer($draft->email, $draft->name, $draft->phone)->id,
                'source' => 'draft',
                'subtotal' => $totals->subtotal,
                'coupon_discount' => $totals->discount,
                'shipping_method' => $draft->shippingMethod?->name ?? Order::PICKUP,
                'shipping_cost' => $totals->shipping,
                'tax_cost' => $totals->tax,
                'total' => $totals->total,
                'currency_code' => $draft->currency_code,
                'payment_status' => $paid ? 'paid' : 'pending',
                'shipping_address' => OrderWriter::address($draft->name, $draft->shipping_method_id ? $draft->address : null, $draft->country_code, $draft->phone),
                'internal_note' => $draft->note,
            ], $draft->cart);
            ActivityLog::log('order.created', "Order #{$order->order_number} created from a draft, " . ($paid ? 'already paid' : 'invoice sent'), $order);
            $draft->delete();

            return $order;
        });
        if (! $order) {
            return redirect()->route('client.orders.index')->with('error', 'This draft is already an order.');
        }

        Mail::to($order->customer->email)->send($paid ? new OrderPlaced($order, app('tenant')) : new OrderInvoice($order, app('tenant')));

        return redirect()->route('client.orders.show', $order)->with('success', $paid
            ? "Order created and marked as paid. {$order->customer->email} gets a confirmation."
            : "Order created. The invoice goes to {$order->customer->email}.");
    }

    public function destroy(DraftOrder $draft)
    {
        $draft->delete();

        return redirect()->route('client.orders.drafts.index')->with('success', 'Draft deleted.');
    }

    /** @param array $data discount, country_code, shipping_method_id; no method means that the customer collects it */
    private static function totals(array $cart, array $data): CartTotals
    {
        $method = ! empty($data['shipping_method_id']) ? ShippingMethod::find($data['shipping_method_id']) : null;

        return CartTotals::of($cart, $method ?? new ShippingMethod(['cost' => 0]), strtoupper($data['country_code']), discount: (float) ($data['discount'] ?? 0));
    }

    /** What the form shows while it is filled in. */
    public function quote(Request $request)
    {
        $data = $request->validate(OrderForm::RULES + ['shipping_method_id' => ['nullable', TenantRule::exists('shipping_methods')]], OrderForm::MESSAGES);

        return response()->json(array_map(fn ($amount) => Currency::format($amount), self::totals(OrderForm::cart($data['lines']), $data)->toArray()));
    }

    /** Products to put in the order: every variant is a line of its own. */
    public function products(Request $request)
    {
        $found = Product::search($this->filterText($request, 'q'))->with('images', 'variants')->orderBy('name')->limit(10)->get();

        return response()->json($found->flatMap(fn ($product) => ($product->variants->isEmpty() ? collect([null]) : $product->variants)->map(
            fn ($variant) => self::formLine(Bag::line($product, $variant, 1)) + ['stock' => Bag::stock($product, $variant)]
        ))->map(fn ($line) => $line + ['about' => Currency::format($line['price']) . " · {$line['stock']} in stock"])->values());
    }

    /** A line of a bag as resources/js/order-form.js wants it. */
    public static function formLine(array $line): array
    {
        return ['label' => $line['name'] . ($line['variant_name'] ? " ({$line['variant_name']})" : ''), 'price' => round((float) $line['price'], 2)]
            + array_intersect_key($line, array_flip(['product_id', 'variant_id', 'qty', 'image']));
    }

    /** Customers to write the order for. */
    public function customers(Request $request)
    {
        $found = Customer::search($this->filterText($request, 'q'))->with('latestOrder')->orderBy('name')->limit(8)->get();

        return response()->json($found->map(fn ($customer) => [
            'label' => $customer->name, 'about' => $customer->email,
            'fill' => ['name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->contactPhone()] + ($customer->latestOrder?->addressParts() ?? []),
        ]));
    }
}
