@extends('layouts.client')

@section('title', $customer->name)

@section('content')
@php
    $me = auth('client')->user();
@endphp
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.customers.index') }}" class="text-xs font-semibold text-muted hover:text-ink inline-flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Customers
        </a>
        <h1 class="text-2xl font-bold text-ink break-words">{{ $customer->name }}</h1>
        <p class="text-sm text-muted">Customer since {{ $customer->created_at?->format('F d, Y') }}{{ $customer->unsubscribed_at ? ' · unsubscribed from campaigns on ' . $customer->unsubscribed_at->format('M d, Y') : '' }}</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="bg-white border border-line rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-line flex items-center justify-between gap-3">
                    <h2 class="font-bold text-ink">Orders</h2>
                    <span class="text-sm text-muted">{{ $orders->total() }}</span>
                </div>
                <div class="divide-y divide-line">
                    @forelse($orders as $order)
                        <a @if($me->mayUse('orders')) href="{{ route('client.orders.show', $order) }}" @endif class="px-6 py-4 flex flex-wrap items-center gap-x-4 gap-y-2 hover:bg-surface">
                            <span class="flex-1 min-w-40">
                                <span class="block text-sm font-bold text-accent-text">#{{ $order->order_number }}</span>
                                <span class="block text-xs text-muted">{{ \App\Support\StoreTime::format($order->created_at, null, 'M d, Y') }} · {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}</span>
                            </span>
                            @include('client.orders.status')
                            @include('client.orders.payment-status')
                            <span class="text-sm font-bold text-ink whitespace-nowrap">{{ $order->money($order->total) }}</span>
                        </a>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-muted">No orders yet.</p>
                    @endforelse
                </div>
                @if($orders->hasPages())
                    <div class="px-6 py-4 border-t border-line bg-surface">{{ $orders->links() }}</div>
                @endif
            </div>

            <div class="bg-white border border-line rounded-2xl overflow-hidden">
                <h2 class="px-6 py-4 border-b border-line font-bold text-ink">Wishlist</h2>
                <div class="divide-y divide-line">
                    @forelse($wishlist as $wish)
                        <a @if($me->mayUse('products')) href="{{ route('client.products.edit', $wish->product) }}" @endif class="px-6 py-3 flex items-center gap-3 hover:bg-surface">
                            @if($wish->product->images->first())
                                <img src="{{ $wish->product->images->first()->path }}" alt="" class="w-10 h-10 shrink-0 object-cover rounded-lg border border-line">
                            @endif
                            <span class="flex-1 min-w-0 text-sm font-semibold text-ink truncate">{{ $wish->product->name }}</span>
                            <span class="text-sm text-muted whitespace-nowrap">@money($wish->product->price)</span>
                        </a>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-muted">Nothing on the wishlist.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6 min-w-0">
            <div class="bg-white border border-line rounded-2xl p-6 text-sm space-y-3">
                <h2 class="font-bold text-ink">Contact</h2>
                <a href="mailto:{{ $customer->email }}" class="block text-accent-text font-semibold break-all">{{ $customer->email }}</a>
                @if($phone = $customer->contactPhone())<a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}" class="block text-ink">{{ $phone }}</a>@endif
                @if($customer->company)<p class="text-muted">Buys for <a href="{{ route('client.companies.show', $customer->company) }}" class="font-semibold text-accent-text">{{ $customer->company->name }}</a></p>@endif
                <p class="pt-3 border-t border-line text-muted">Paid so far: <strong class="text-ink">{{ $paid }}</strong></p>
            </div>

            <form action="{{ route('client.customers.update', $customer) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-3">
                @csrf
                @method('PUT')
                <label for="tags" class="block font-bold text-ink">Tags</label>
                <input type="text" name="tags" id="tags" value="{{ old('tags', $customer->tags) }}" placeholder="VIP, wholesale" class="block w-full px-3 py-2 border border-field rounded-lg text-sm">
                @error('tags')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="text-xs text-muted">Separate them with commas.{{ $tags->isNotEmpty() ? ' In use: ' . $tags->take(12)->join(', ') . ($tags->count() > 12 ? '…' : '') . '.' : '' }}</p>
                <label for="note" class="block font-bold text-ink pt-2">Note</label>
                <textarea name="note" id="note" rows="5" maxlength="5000" class="block w-full px-3 py-2 border border-field rounded-lg text-sm">{{ old('note', $customer->note) }}</textarea>
                @error('note')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="text-xs text-muted">Only you and your staff see the tags and the note.</p>
                <button type="submit" class="w-full px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
            </form>
        </div>
    </div>
</div>
@endsection
