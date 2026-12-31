@extends('layouts.client')

@section('title', 'Order Details')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('client.orders.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to Orders
            </a>
            <h1 class="text-2xl font-bold text-ink">Order #{{ $order->order_number }}</h1>
            <p class="text-sm text-muted">Placed on {{ \App\Support\StoreTime::format($order->created_at, null, 'F d, Y \a\t h:i A') }}{{ $order->source === 'online' ? '' : ' · ' . (\App\Models\Order::SOURCES[$order->source] ?? $order->source) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
        <a href="{{ route('client.orders.invoice', $order) }}" target="_blank" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Invoice</a>
        @if($order->needsDelivery())
        <a href="{{ route('client.orders.packing-slip', $order) }}" target="_blank" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Packing slip</a>
        @elseif($order->source === \App\Models\Order::IN_PERSON)
        <a href="{{ route('client.orders.receipt', [$order, 'print' => 1]) }}" target="_blank" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Print receipt</a>
        @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Order Items -->
        <div class="lg:col-span-2 space-y-6">
            @if($order->booking)
                <div class="bg-white border border-line rounded-2xl p-6">
                    <h2 class="font-bold text-ink">Appointment{{ $order->status === 'cancelled' ? ' (cancelled)' : '' }}</h2>
                    <p class="mt-2 text-lg font-bold text-ink">{{ \App\Support\StoreTime::format($order->booking->starts_at) }}</p>
                    <p class="text-sm text-muted">{{ $order->booking->product->name }}, {{ $order->booking->length() }}, with {{ $order->booking->staff_name }}</p>
                    <p class="mt-2 text-xs text-muted">{{ $order->status === 'cancelled' ? 'Its time is free for others again.' : 'Cancel the order to free its time. To move it, cancel it and book the new time.' }}</p>
                </div>
            @endif
            <div class="bg-white border border-line rounded-2xl overflow-hidden">
                <div class="p-6 border-b border-line">
                    <h2 class="font-bold text-ink">Purchased Items</h2>
                </div>
                <div class="divide-y divide-line">
                    @foreach($order->items as $item)
                        <div class="p-6 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                @if($item->product && $item->product->images->first())
                                    <img src="{{ $item->product->images->first()->path }}" alt="{{ $item->product->name }}" class="w-12 h-12 object-cover rounded-lg border border-line">
                                @else
                                    <span class="w-12 h-12 bg-surface rounded-lg flex items-center justify-center text-muted">N/A</span>
                                @endif
                                <div>
                                    <span class="font-bold text-ink block">{{ $item->product ? $item->product->name : 'Deleted Product' }}</span>
                                    @if($item->variant)
                                        <span class="text-xs text-accent-text font-semibold block mt-0.5">{{ $item->variant->name }}: {{ $item->variant->value }}</span>
                                    @endif
                                    @foreach($item->contents() as $part)<span class="text-xs text-muted block mt-0.5 break-words">{{ $part }}</span>@endforeach
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="block font-bold text-ink whitespace-nowrap">{{ $order->money($item->price) }}</span>
                                <span class="block text-xs text-muted mt-0.5">Qty: {{ $item->qty }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                <!-- Calculations -->
                <div class="p-6 bg-surface border-t border-line space-y-3 text-sm text-muted">
                    <div class="flex justify-between">
                        <span>Subtotal:</span>
                        <span class="font-medium text-ink">{{ $order->money($order->subtotal) }}</span>
                    </div>
                    @if($order->coupon_discount > 0 || $order->coupon_code)
                        <div class="flex justify-between text-emerald-600 font-medium">
                            <span>{{ $order->source === 'online' || $order->coupon_code ? 'Coupon ' : '' }}Discount{{ $order->coupon_code ? " ({$order->coupon_code})" : '' }}:</span>
                            <span>-{{ $order->money($order->coupon_discount) }}</span>
                        </div>
                    @endif
                    @if($order->needsDelivery())
                    <div class="flex justify-between">
                        <span>Shipping ({{ $order->shipping_method ?? 'Standard' }}):</span>
                        <span class="font-medium text-ink">{{ $order->money($order->shipping_cost) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span>Tax:</span>
                        <span class="font-medium text-ink">{{ $order->money($order->tax_cost) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-line pt-3 text-base font-bold text-ink">
                        <span>Grand Total:</span>
                        <span class="text-accent-text">{{ $order->money($order->total) }}</span>
                    </div>
                    @if($order->base_currency)
                        <p class="text-xs text-muted text-right">At 1 {{ $order->base_currency }} = {{ (float) $order->exchange_rate }} {{ $order->currency_code }}: {{ \App\Support\Currency::format($order->total / $order->exchange_rate, $order->base_currency) }}</p>
                    @endif
                    @if($order->gift_card_amount > 0)
                        <div class="flex justify-between">
                            <span>Gift card{{ $order->giftCard ? " {$order->giftCard->ending()}" : '' }}{{ $order->gift_card_returned_at ? ' (given back)' : '' }}:</span>
                            <span class="font-medium text-ink">-{{ $order->money($order->gift_card_amount) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-ink">
                            <span>Paid by the customer:</span>
                            <span>{{ $order->money($order->amountDue()) }}</span>
                        </div>
                    @endif
                    @if($order->refunded_amount + $order->gift_card_refunded > 0)
                        <div class="flex justify-between">
                            <span>Refunded{{ $order->gift_card_refunded > 0 ? ' (' . $order->money($order->gift_card_refunded) . ' of it to the gift card)' : '' }}:</span>
                            <span class="font-medium text-ink">-{{ $order->money($order->refunded_amount + $order->gift_card_refunded) }}</span>
                        </div>
                    @endif
                </div>
            </div>

            @include('client.orders.returns')

            <!-- Shipping Address -->
            <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
                <h3 class="font-bold text-ink">{{ $order->needsDelivery() ? 'Delivery Address' : ($order->booking ? 'Booked by' : 'Sold in person to') }}</h3>
                @if($order->company_name)<p class="text-sm text-ink">For <strong>{{ $order->company_name }}</strong>{{ $order->po_number ? " · PO number {$order->po_number}" : '' }}</p>@endif
                <div class="text-sm text-muted leading-relaxed bg-surface p-4 rounded-xl border border-line font-mono">
                    {!! nl2br(e($order->shipping_address)) !!}
                </div>
            </div>

            @include('client.orders.timeline')
        </div>

        <!-- Order Management Sidebar -->
        <div class="space-y-6">
            <!-- Payment Card -->
            <div class="bg-white border border-line rounded-2xl p-6">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-ink">Payment</h3>
                    @include('client.orders.payment-status')
                </div>
                @foreach($order->payments as $payment)
                    @if($payment->status === \App\Services\Payments\PaymentStatus::Paid || $payment->refunded_amount > 0)
                        <p class="text-sm text-muted mt-3">Paid online: <strong class="text-ink">{{ $order->money($payment->amount) }}</strong>{{ $payment->refunded_amount > 0 ? ', of which ' . $order->money($payment->refunded_amount) . ' went back' : '' }} <span class="block text-xs font-mono break-all">{{ $payment->reference }}</span></p>
                    @endif
                    @if($payment->problem)<p class="mt-3 p-3 bg-rose-50 border border-rose-100 rounded-lg text-xs text-rose-800">{{ $payment->problem }} <span class="font-mono break-all">{{ $payment->reference }}</span></p>@endif
                @endforeach
                @if($order->status === 'cancelled' && $order->refundableCash() > 0 && \App\Services\Orders\OnlinePayments::refundable($order))
                    <form action="{{ route('client.orders.refund', $order) }}" method="POST" class="mt-4 space-y-3" onsubmit="return confirm('Give {{ $order->money($order->refundableCash()) }} back to the customer?')">
                        @csrf
                        @method('PATCH')
                        <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" name="by_hand" value="1" class="h-4 w-4 accent-ink"> I already gave it back myself</label>
                        <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-semibold rounded-lg">Refund {{ $order->money($order->refundableCash()) }}</button>
                    </form>
                @endif
                @if($order->awaitsOnlinePayment())
                    <p class="text-sm text-muted mt-3">The customer chose to pay online and hasn't yet. Don't send it before it is paid{{ $order->status === 'pending' ? '; it is cancelled by itself if that takes more than ' . \App\Services\Orders\OnlinePayments::HOLD_HOURS . ' hours' : '' }}.</p>
                @elseif($order->due_on)
                    <p class="text-sm text-muted mt-3">By invoice, due <strong class="{{ $order->isOverdue() ? 'text-rose-700' : 'text-ink' }}">{{ $order->due_on->format('M j, Y') }}{{ $order->isOverdue() ? ' (overdue)' : '' }}</strong>.</p>
                @elseif(isset(\App\Models\Order::PAYMENT_METHODS[$order->payment_method]))
                    <p class="text-sm text-muted mt-3">{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] }}, at the counter.</p>
                @endif
                @if($order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <p class="text-sm text-muted mt-3">{{ $order->awaitsOnlinePayment() ? 'Or collect' : 'Collect' }} <strong class="text-ink">{{ $order->money($order->amountDue()) }}</strong> {{ $order->due_on ? 'by bank transfer or as you agreed' : ($order->shipping_method === \App\Models\Order::PICKUP || ! $order->needsDelivery() ? 'in cash' : 'in cash on delivery') }}, then mark the order as paid.</p>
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
            <div class="bg-white border border-line rounded-2xl p-6">
                <h3 class="font-bold text-ink mb-4">Update Order</h3>
                
                <form action="{{ route('client.orders.update', $order) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="status" class="block text-xs font-semibold text-muted mb-1">Order Status</label>
                        <select name="status" id="status" class="w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                            @foreach(\App\Models\Order::STATUSES as $status)
                                @continue($order->booking && $status === 'shipped' && $order->status !== $status)
                                <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-muted mt-1">Cancelling puts the items back in stock.</p>
                    </div>

                    <div>
                        <label for="payment_status" class="block text-xs font-semibold text-muted mb-1">Payment Status</label>
                        <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                            <option value="pending" {{ $order->payment_status === 'pending' ? 'selected' : '' }}>Payment pending</option>
                            <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="failed" {{ $order->payment_status === 'failed' ? 'selected' : '' }}>Payment failed</option>
                        </select>
                    </div>

                    @unless($order->booking)
                    <div>
                        <label for="tracking_number" class="block text-xs font-semibold text-muted mb-1">Tracking Number</label>
                        <input type="text" name="tracking_number" id="tracking_number" maxlength="100" value="{{ old('tracking_number', $order->tracking_number) }}" class="w-full px-3 py-2 border border-field rounded-lg text-sm">
                        @error('tracking_number')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                        <p class="text-xs text-muted mt-1">The customer sees it in their account and in the email about a new status.</p>
                    </div>
                    @endunless

                    <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-semibold rounded-lg shadow-sm transition-colors">
                        Update Order
                    </button>
                </form>
            </div>

            <form action="{{ route('client.orders.note', $order) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-3">
                @csrf
                @method('PATCH')
                <label for="internal_note" class="block font-bold text-ink">Internal Note</label>
                <textarea name="internal_note" id="internal_note" rows="3" maxlength="5000" class="block w-full px-3 py-2 border border-field rounded-lg text-sm">{{ old('internal_note', $order->internal_note) }}</textarea>
                <p class="text-xs text-muted">Only you and your staff see this.</p>
                <button type="submit" class="w-full py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Save Note</button>
            </form>

            <!-- Customer details card -->
            <div class="bg-white border border-line rounded-2xl p-6 text-sm text-muted space-y-4">
                <h3 class="font-bold text-ink">Shopper Profile</h3>
                <div>
                    @if($order->customer && auth('client')->user()->mayUse('customers'))
                        <a href="{{ route('client.customers.show', $order->customer) }}" class="block font-semibold text-accent-text hover:text-ink">{{ $order->customer->name }}</a>
                    @else
                        <span class="block font-semibold text-ink">{{ $order->customer?->name ?? ($order->source === \App\Models\Order::IN_PERSON ? 'Walk-in customer' : 'Guest Customer') }}</span>
                    @endif
                    <span class="block text-xs text-muted mt-0.5">{{ $order->customer ? $order->customer->email : 'No email listed' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
