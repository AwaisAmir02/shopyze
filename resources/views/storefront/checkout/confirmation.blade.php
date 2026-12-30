@extends('layouts.storefront')

@section('title', 'Order Confirmed')

@section('content')
<div class="max-w-xl mx-auto text-center space-y-6 bg-white border border-slate-100 rounded-3xl p-8 sm:p-12 shadow-xl shadow-slate-100/50">
    <div class="flex justify-center">
        <span class="p-4 bg-emerald-50 text-emerald-600 rounded-full shadow-lg shadow-emerald-50">
            <svg class="w-12 h-12 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
        </span>
    </div>

    <div class="space-y-2">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $order->booking ? 'You are booked!' : 'Order Confirmed!' }}</h1>
        <p class="text-sm text-slate-500 font-medium">{{ $order->booking ? 'We look forward to seeing you. The details are in your email too.' : 'Thank you for your purchase. Your order has been placed successfully.' }}</p>
    </div>

    <!-- Order Summary Card -->
    <div class="p-6 bg-slate-50 border border-slate-100 rounded-2xl text-left text-sm text-slate-600 space-y-4 font-medium">
        @if($order->booking)
            <div class="pb-4 border-b border-slate-200">
                <p class="text-base font-bold text-slate-950">{{ \App\Support\StoreTime::format($order->booking->starts_at) }}</p>
                <p>{{ $order->booking->product->name }}, {{ $order->booking->length() }}, with {{ $order->booking->staff_name }}</p>
                <p class="text-xs">{{ \App\Support\StoreTime::name() }}{{ app('tenant')->footer_address ? ' · ' . app('tenant')->footer_address : '' }}</p>
            </div>
        @endif
        <div class="flex justify-between">
            <span>{{ $order->booking ? 'Booking' : 'Order' }} Number:</span>
            <span class="font-bold text-indigo-600 font-mono">{{ $order->order_number }}</span>
        </div>
        <div class="flex justify-between">
            <span>Payment:</span>
            @if($order->payment_status === 'paid')
                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100 uppercase tracking-wide">Paid</span>
            @else
                <span class="font-bold text-slate-950">{{ $order->due_on ? 'By invoice, due ' . $order->due_on->format('M j, Y') : ($order->booking ? 'Cash at your appointment' : 'Cash on Delivery') }}</span>
            @endif
        </div>
        <div class="flex justify-between">
            <span>Date Placed:</span>
            <span class="text-slate-950 font-semibold">{{ $order->created_at->format('M d, Y H:i') }}</span>
        </div>
        @if($order->gift_card_amount > 0)
            <div class="flex justify-between">
                <span>Gift Card:</span>
                <span class="text-slate-950 font-semibold">-{{ $order->money($order->gift_card_amount) }}</span>
            </div>
        @endif
        <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-bold text-slate-950">
            <span>{{ $order->payment_status === 'paid' ? 'Amount Paid:' : ($order->due_on ? 'To Pay:' : ($order->booking ? 'To Pay at Your Appointment:' : 'To Pay on Delivery:')) }}</span>
            <span class="text-indigo-600">{{ $order->money($order->payment_status === 'paid' ? $order->total : $order->amountDue()) }}</span>
        </div>

        <div class="pt-4 border-t border-slate-200 space-y-2">
            <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">{{ $order->booking ? 'Your Details' : 'Shipping To' }}</span>
            <div class="text-xs text-slate-500 bg-white p-3 rounded-lg border border-slate-100 font-mono leading-relaxed">
                {!! nl2br(e($order->shipping_address)) !!}
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="pt-4 flex flex-col gap-3">
        <a href="{{ route('storefront.catalog.index') }}" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
            Continue Shopping
        </a>
    </div>
</div>
@endsection
