@extends('layouts.client')

@section('title', $company->name)

@php
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm font-normal text-ink bg-white';
    $remove = 'px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg';
    $me = auth('client')->user();
@endphp

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.companies.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Companies</a>
        <h1 class="text-2xl font-bold text-ink break-words">{{ $company->name }}</h1>
        <p class="text-sm text-muted">{{ $company->terms() }}</p>
    </div>
    @include('client.partials.form-errors')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="font-bold text-ink">Customers</h2>
                    <p class="text-xs text-muted">Whoever buys for {{ $company->name }}. They see its prices once they are signed in to your store.</p>
                </div>
                <ul class="divide-y divide-line">
                    @forelse($customers as $customer)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <a href="{{ route('client.customers.show', $customer) }}" class="min-w-0 text-sm font-semibold text-ink hover:text-accent-text break-words">{{ $customer->name }} <span class="block text-xs font-normal text-muted break-all">{{ $customer->email }}</span></a>
                            <form action="{{ route('client.companies.customers.remove', [$company, $customer->id]) }}" method="POST" onsubmit="return confirm('Take them out of this company? They then see your own prices.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="{{ $remove }}">Take out</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-4 text-center text-sm text-muted">Nobody yet.</li>
                    @endforelse
                </ul>
                <form action="{{ route('client.companies.customers.add', $company) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-3 items-end">
                    @csrf
                    <label class="text-xs font-semibold text-muted">Email <input type="email" name="email" required maxlength="255" value="{{ old('email') }}" class="{{ $input }}"></label>
                    <label class="text-xs font-semibold text-muted">Name, if they are new <input name="name" maxlength="255" value="{{ old('email') ? old('name') : '' }}" class="{{ $input }}"></label>
                    <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Add</button>
                </form>
            </div>

            <div id="prices" class="bg-white border border-line rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="font-bold text-ink">Its own prices</h2>
                    <p class="text-xs text-muted">For everything else it pays your price. A variant that costs more or less does so on top of the price here. For a lower price from a quantity on, add the product again with that quantity: it counts for each product and variant by itself.</p>
                </div>
                <ul class="divide-y divide-line">
                    @forelse($prices as $price)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <span class="min-w-0 font-semibold text-ink break-words">{{ $price->product->name }} <span class="block text-xs font-normal text-muted">{{ $price->product->sku }} · your price @money($price->product->price)</span></span>
                            <span class="flex items-center gap-3">
                                <span class="text-right"><strong class="text-ink">@money($price->price)</strong>@if($price->min_qty > 1) <span class="block text-xs text-muted">from {{ $price->min_qty }} pieces</span>@endif</span>
                                <form action="{{ route('client.companies.prices.remove', [$company, $price->id]) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Remove the price of {{ $price->product->name }}{{ $price->min_qty > 1 ? " from {$price->min_qty}" : '' }}" class="{{ $remove }}">Remove</button>
                                </form>
                            </span>
                        </li>
                    @empty
                        <li class="py-4 text-center text-sm text-muted">None yet: it pays your prices.</li>
                    @endforelse
                </ul>
                <form action="{{ route('client.companies.prices.save', $company) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-[1fr_6rem_8rem_auto] gap-3 items-end">
                    @csrf
                    <label class="min-w-0 text-xs font-semibold text-muted">Product
                        <select name="product_id" required class="{{ $input }}">
                            <option value="">Choose…</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} ({{ $product->sku }}) · @money($product->price)</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-muted">From quantity <input type="number" name="min_qty" required min="1" max="1000000" step="1" value="{{ old('min_qty', 1) }}" class="{{ $input }}"></label>
                    <label class="text-xs font-semibold text-muted">Price ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }}) <input type="number" name="price" required min="0" max="99999999.99" step="0.01" value="{{ old('price') }}" class="{{ $input }}"></label>
                    <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Save price</button>
                </form>
            </div>

            <div class="bg-white border border-line rounded-2xl overflow-hidden">
                <h2 class="px-6 py-4 border-b border-line font-bold text-ink">Orders</h2>
                <div class="divide-y divide-line">
                    @forelse($orders as $order)
                        <a @if($me->mayUse('orders')) href="{{ route('client.orders.show', $order) }}" @endif class="px-6 py-4 flex flex-wrap items-center gap-x-4 gap-y-2 hover:bg-surface">
                            <span class="flex-1 min-w-40">
                                <span class="block text-sm font-bold text-accent-text">#{{ $order->order_number }}</span>
                                <span class="block text-xs text-muted">{{ \App\Support\StoreTime::format($order->created_at, null, 'M d, Y') }}{{ $order->due_on ? ' · due ' . $order->due_on->format('M d, Y') : '' }}</span>
                            </span>
                            @include('client.orders.status')
                            @include('client.orders.payment-status')
                            <span class="text-sm font-bold text-ink whitespace-nowrap">{{ $order->money($order->total) }}</span>
                        </a>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-muted">No orders yet.</p>
                    @endforelse
                </div>
                @if($orders->hasPages())<div class="px-6 py-4 border-t border-line bg-surface">{{ $orders->links() }}</div>@endif
            </div>
        </div>
        <div class="space-y-6">
            <form action="{{ route('client.companies.update', $company) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
                @csrf
                @method('PUT')
                @include('client.companies.fields')
                <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
            </form>
            <form action="{{ route('client.companies.destroy', $company) }}" method="POST" onsubmit="return confirm('Remove this company and its prices? Its customers and orders stay.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-semibold text-rose-600 hover:text-rose-800">Remove company</button>
            </form>
        </div>
    </div>
</div>
@endsection
