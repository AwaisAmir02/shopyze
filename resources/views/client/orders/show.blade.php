@extends('layouts.client')

@section('title', 'Order Details')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('client.orders.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to Orders
            </a>
            <h1 class="text-2xl font-bold text-slate-900">Order #{{ $order->order_number }}</h1>
            <p class="text-sm text-slate-500">Placed on {{ $order->created_at->format('F d, Y \a\t h:i A') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Order Items -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100">
                    <h2 class="font-bold text-slate-900">Purchased Items</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($order->items as $item)
                        <div class="p-6 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                @if($item->product && $item->product->images->first())
                                    <img src="{{ $item->product->images->first()->path }}" alt="{{ $item->product->name }}" class="w-12 h-12 object-cover rounded-lg border border-slate-100">
                                @else
                                    <span class="w-12 h-12 bg-slate-100 rounded-lg flex items-center justify-center text-slate-400">N/A</span>
                                @endif
                                <div>
                                    <span class="font-bold text-slate-950 block">{{ $item->product ? $item->product->name : 'Deleted Product' }}</span>
                                    @if($item->variant)
                                        <span class="text-xs text-indigo-600 font-semibold block mt-0.5">{{ $item->variant->name }}: {{ $item->variant->value }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="block font-bold text-slate-900">{{ $order->money($item->price) }}</span>
                                <span class="block text-xs text-slate-400 mt-0.5">Qty: {{ $item->qty }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                <!-- Calculations -->
                <div class="p-6 bg-slate-50 border-t border-slate-100 space-y-3 text-sm text-slate-600">
                    <div class="flex justify-between">
                        <span>Subtotal:</span>
                        <span class="font-medium text-slate-900">{{ $order->money($order->subtotal) }}</span>
                    </div>
                    @if($order->coupon_discount > 0)
                        <div class="flex justify-between text-emerald-600 font-medium">
                            <span>Coupon Discount:</span>
                            <span>-{{ $order->money($order->coupon_discount) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span>Shipping ({{ $order->shipping_method ?? 'Standard' }}):</span>
                        <span class="font-medium text-slate-900">{{ $order->money($order->shipping_cost) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Tax:</span>
                        <span class="font-medium text-slate-900">{{ $order->money($order->tax_cost) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-bold text-slate-900">
                        <span>Grand Total:</span>
                        <span class="text-indigo-600">{{ $order->money($order->total) }}</span>
                    </div>
                </div>
            </div>

            <!-- Shipping Address -->
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-4">
                <h3 class="font-bold text-slate-900">Delivery Address</h3>
                <div class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-4 rounded-xl border border-slate-100 font-mono">
                    {!! nl2br(e($order->shipping_address)) !!}
                </div>
            </div>
        </div>

        <!-- Order Management Sidebar -->
        <div class="space-y-6">
            <!-- Payment Card -->
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-slate-900">Payment</h3>
                    @include('client.orders.payment-status')
                </div>
                @if($order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <p class="text-sm text-slate-600 mt-3">Collect <strong class="text-slate-900">{{ $order->money($order->total) }}</strong> in cash on delivery, then mark the order as paid.</p>
                    <form action="{{ route('client.orders.paid', $order) }}" method="POST" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                            Mark as Paid
                        </button>
                    </form>
                @endif
            </div>

            <!-- Update Status Card -->
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6">
                <h3 class="font-bold text-slate-900 mb-4">Update Order Status</h3>
                
                <form action="{{ route('client.orders.update', $order) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="status" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Order Status</label>
                        <select name="status" id="status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                            <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="processing" {{ $order->status === 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="shipped" {{ $order->status === 'shipped' ? 'selected' : '' }}>Shipped</option>
                            <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label for="payment_status" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Payment Status</label>
                        <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                            <option value="pending" {{ $order->payment_status === 'pending' ? 'selected' : '' }}>Payment pending</option>
                            <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="failed" {{ $order->payment_status === 'failed' ? 'selected' : '' }}>Payment failed</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                        Update Status
                    </button>
                </form>
            </div>

            <!-- Customer details card -->
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 text-sm text-slate-600 space-y-4">
                <h3 class="font-bold text-slate-900">Shopper Profile</h3>
                <div>
                    <span class="block font-semibold text-slate-800">{{ $order->customer ? $order->customer->name : 'Guest Customer' }}</span>
                    <span class="block text-xs text-slate-400 mt-0.5">{{ $order->customer ? $order->customer->email : 'No email listed' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
