<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ActivityLog;
use App\Mail\Orders\OrderStatusChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    /**
     * Display a listing of orders.
     */
    public function index(Request $request)
    {
        $query = Order::with('customer');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('shipping_address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('client.orders.index', compact('orders'));
    }

    /**
     * Display the specified order details.
     */
    public function show(Order $order)
    {
        $order->load(['customer', 'items.product', 'items.variant']);
        return view('client.orders.show', compact('order'));
    }

    /**
     * Update order status or payment status.
     */
    public function update(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,processing,shipped,completed,cancelled',
            'payment_status' => 'required|in:pending,paid,failed',
        ]);

        $previousStatus = $order->status;

        $order->update([
            'status' => $request->status,
            'payment_status' => $request->payment_status,
        ]);

        if ($previousStatus !== $order->status) {
            ActivityLog::log('order.status_changed', "Order #{$order->order_number} status: {$previousStatus} → {$order->status}", $order);

            $order->loadMissing('customer');
            if ($order->customer?->email) {
                Mail::to($order->customer->email)->send(new OrderStatusChanged($order, app('tenant'), $previousStatus));
            }
        }

        return redirect()->route('client.orders.show', $order)->with('success', 'Order status updated successfully.');
    }
}
