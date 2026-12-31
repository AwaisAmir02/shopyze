<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Exceptions\OrderStatusRefused;
use App\Exceptions\RefundRefused;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DraftOrder;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\Orders\OnlinePayments;
use App\Services\Orders\OrderStatus;
use App\Support\Csv;
use App\Support\StoreTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    use ListsRecords;

    private const SORTS = ['placed' => 'created_at', 'total' => 'total'];

    /**
     * Display a listing of orders.
     */
    public function index(Request $request)
    {
        $orders = $this->applySort($this->filtered($request)->with('customer'), $request, self::SORTS, '-placed');

        return view('client.orders.index', [
            'orders' => $orders->paginate(15)->withQueryString(),
            'openReturns' => OrderReturn::where('status', OrderReturn::REQUESTED)->count(),
            'drafts' => DraftOrder::count(),
            'filters' => array_filter(array_map(fn ($key) => $this->filterText($request, $key), array_combine(self::FILTERS, self::FILTERS))),
        ]);
    }

    private const FILTERS = ['search', 'status', 'payment_status', 'from', 'to', 'source', 'returns'];

    /** The orders that the filters of the list leave. */
    private function filtered(Request $request): Builder
    {
        [$search, $status, $payment, $from, $to, $source, $returns] = array_map(fn ($key) => $this->filterText($request, $key), self::FILTERS);

        return Order::query()
            ->when($search !== '', fn ($q) => $q->search($search))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($payment !== '', fn ($q) => $payment === 'overdue' ? $q->unpaidInvoice()->where('due_on', '<', StoreTime::today()) : $q->where('payment_status', $payment))
            ->when($source !== '', fn ($q) => $q->where('source', $source))
            ->when($returns !== '', fn ($q) => $q->whereHas('returns', fn ($q) => $q->whereIn('status', $returns === 'open' ? OrderReturn::OPEN : [$returns])))
            ->when($this->day($from), fn ($q, $day) => $q->where('created_at', '>=', $day->utc()))
            ->when($this->day($to), fn ($q, $day) => $q->where('created_at', '<', $day->addDay()->utc()));
    }

    /** The start of a day of the store, given as 2026-12-31; null for anything else. */
    private function day(string $text): ?Carbon
    {
        return Carbon::hasFormat($text, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $text, StoreTime::zone()) : null;
    }

    /** The filtered orders as a CSV file, newest first. */
    public function export(Request $request)
    {
        $rows = function () use ($request) {
            foreach ($this->filtered($request)->with('customer', 'items.product', 'items.variant')->lazyByIdDesc(200) as $order) {
                yield [
                    $order->order_number, StoreTime::format($order->created_at, null, 'Y-m-d H:i'), $order->status, $order->payment_status,
                    $order->customer?->name, $order->customer?->email, $order->phone(), $order->shipping_address,
                    $order->items->map(fn ($item) => "{$item->qty} x {$item->label()}")->join('; '),
                    $order->subtotal, $order->coupon_discount, $order->shipping_cost, $order->tax_cost, $order->total, $order->gift_card_amount, $order->refunded_amount + $order->gift_card_refunded,
                    $order->currency_code, $order->shipping_method, $order->tracking_number, Order::SOURCES[$order->source] ?? $order->source,
                ];
            }
        };

        return Csv::download('orders-' . now()->format('Y-m-d') . '.csv', [
            'Order', 'Placed', 'Status', 'Payment', 'Customer', 'Email', 'Phone', 'Delivery address', 'Items',
            'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total', 'Gift card', 'Refunded', 'Currency', 'Shipping method', 'Tracking number', 'Made in',
        ], $rows());
    }

    /**
     * Display the specified order details.
     */
    public function show(Order $order)
    {
        $order->load(['customer', 'items.product.images', 'items.variant', 'giftCard', 'returns', 'booking.product', 'payments']);
        $order->returns->each->setRelation('order', $order);

        return view('client.orders.show', [
            'order' => $order,
            'timeline' => ActivityLog::where('subject_type', Order::class)->where('subject_id', $order->id)
                ->with('causer')->latest()->latest('id')->get(),
        ]);
    }

    /**
     * Update order status, payment status or tracking number.
     */
    public function update(Request $request, Order $order)
    {
        $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'payment_status' => 'required|in:pending,paid,failed',
            'tracking_number' => 'nullable|string|max:100',
        ]);

        // First, so that the email about the new status has it.
        if ($request->has('tracking_number')) {
            $order->tracking_number = trim((string) $request->input('tracking_number')) ?: null;
            if ($order->isDirty('tracking_number')) {
                $order->save();
                ActivityLog::log('order.tracking_changed', $order->tracking_number
                    ? "Order #{$order->order_number} tracking number: {$order->tracking_number}"
                    : "Order #{$order->order_number} tracking number removed", $order);
            }
        }

        $isPaymentSet = $order->setPayment($request->payment_status);

        try {
            OrderStatus::change($order, $request->status);
        } catch (OrderStatusRefused $e) {
            return redirect()->route('client.orders.show', $order)->with('error', $e->getMessage());
        }

        $back = redirect()->route('client.orders.show', $order)->with('success', 'Order updated successfully.');

        return $isPaymentSet ? $back : $back->with('error', 'This order was paid online, so it stays paid. To give the money back, use a return, or cancel the order and refund it.');
    }

    /** The same status for the orders ticked in the list. */
    public function bulk(Request $request)
    {
        $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]] + self::IDS, ['ids.required' => 'Tick at least one order.']);

        $changed = 0;
        $refused = [];
        foreach (Order::whereIn('id', $request->input('ids'))->orderBy('id')->get() as $order) {
            try {
                $changed += (int) OrderStatus::change($order, $request->input('status'));
            } catch (OrderStatusRefused $e) {
                $refused[] = "#{$order->order_number}: {$e->getMessage()}";
            }
        }

        $back = back()->with('success', "{$changed} " . Str::plural('order', $changed) . " set to {$request->input('status')}.");

        return $refused ? $back->with('error', implode(' ', $refused)) : $back;
    }

    private const IDS = ['ids' => 'required|array|max:100', 'ids.*' => 'integer'];

    /** A page to print and put in the parcel. */
    public function packingSlip(Order $order)
    {
        return $this->slips($order->newCollection([$order]));
    }

    /** The slips of the orders ticked in the list, one page each. */
    public function packingSlips(Request $request)
    {
        $request->validate(self::IDS);

        return $this->slips(Order::whereIn('id', $request->input('ids'))->latest()->latest('id')->get());
    }

    private function slips($orders)
    {
        abort_if($orders->isEmpty(), 404);

        return view('client.orders.packing-slip', ['orders' => $orders->load('customer', 'items.product', 'items.variant')]);
    }

    public function invoice(Order $order)
    {
        return view('orders.invoice', ['order' => $order->load('items.product', 'items.variant')]);
    }

    /** For the narrow paper of a receipt printer. */
    public function receipt(Request $request, Order $order)
    {
        return view('client.orders.receipt', ['order' => $order->load('customer', 'items.product', 'items.variant'), 'print' => $request->boolean('print')]);
    }

    /** What the store writes down for itself. */
    public function note(Request $request, Order $order)
    {
        $order->fill($request->validate(['internal_note' => 'nullable|string|max:5000']));
        if ($order->isDirty('internal_note')) {
            $order->save();
            ActivityLog::log('order.note_changed', "Order #{$order->order_number} note " . ($order->internal_note ? 'updated' : 'removed'), $order);
        }

        return redirect()->route('client.orders.show', $order)->with('success', 'Note saved.');
    }

    /** Gives the online payment of a cancelled order back. */
    public function refund(Request $request, Order $order, OnlinePayments $payments)
    {
        $byHand = $request->boolean('by_hand');
        try {
            $payments->refundCancelled($order, $byHand);
        } catch (RefundRefused $e) {
            return redirect()->route('client.orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->route('client.orders.show', $order)->with('success', $byHand ? 'The refund is written down.' : 'The money goes back to the customer. Their bank can take a few days.');
    }

    /** The store received the cash for this order. Leaves the order's own status alone. */
    public function markPaid(Order $order)
    {
        $back = redirect()->route('client.orders.show', $order);

        if ($order->status === 'cancelled') {
            return $back->with('error', 'This order was cancelled, so there is nothing to collect.');
        }
        $order->setPayment('paid');

        return $back->with('success', 'Order marked as paid.');
    }
}
