@extends('layouts.client')

@section('title', 'Locations')

@php $field = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white'; @endphp

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Locations</h1>
        <p class="text-sm text-muted">Where you keep your goods. Orders take theirs from the default location, so shoppers can buy only what is there.</p>
    </div>
    @include('client.partials.form-errors')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white border border-line rounded-2xl divide-y divide-line">
            @foreach($locations as $location)
                <div class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-ink break-words">{{ $location->name }}@if($location->is_default) <span class="ml-1 px-2 py-0.5 bg-surface border border-line text-xs font-semibold rounded-full">Default</span>@endif</p>
                            <p class="text-xs text-muted break-words">{{ $location->address ?: 'No address' }} · {{ number_format((int) $location->stock_levels_sum_qty) }} items</p>
                        </div>
                        @unless($location->is_default)
                            <div class="flex gap-2">
                                <form action="{{ route('client.locations.default', $location) }}" method="POST" onsubmit="return confirm('Sell from this location from now on? Shoppers can then buy only what is here.')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Make default</button>
                                </form>
                                <form action="{{ route('client.locations.destroy', $location) }}" method="POST" onsubmit="return confirm('Remove this location?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Remove</button>
                                </form>
                            </div>
                        @endunless
                    </div>
                    <details>
                        <summary class="text-xs font-semibold text-accent-text cursor-pointer">Edit</summary>
                        <form action="{{ route('client.locations.update', $location) }}" method="POST" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @csrf
                            @method('PUT')
                            <label class="text-xs font-semibold text-muted">Name <input name="name" required maxlength="255" value="{{ $location->name }}" class="{{ $field }} font-normal text-ink"></label>
                            <label class="text-xs font-semibold text-muted">Address <input name="address" maxlength="500" value="{{ $location->address }}" class="{{ $field }} font-normal text-ink"></label>
                            <div><button type="submit" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Save</button></div>
                        </form>
                    </details>
                </div>
            @endforeach
        </div>
        <form action="{{ route('client.locations.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-5 space-y-3">
            @csrf
            <h2 class="font-bold text-ink">Add a location</h2>
            <label class="block text-xs font-semibold text-muted">Name <input name="name" required maxlength="255" placeholder="e.g. Warehouse" class="{{ $field }} font-normal text-ink"></label>
            <label class="block text-xs font-semibold text-muted">Address (optional) <input name="address" maxlength="500" class="{{ $field }} font-normal text-ink"></label>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Add location</button>
        </form>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <form action="{{ route('client.locations.index') }}" method="GET" class="p-5 flex flex-wrap items-center gap-3 border-b border-line">
            <h2 class="font-bold text-ink mr-auto">Stock</h2>
            <input type="search" name="search" value="{{ $search }}" aria-label="Find a product" placeholder="Name, SKU or tag" class="px-3 py-2 border border-field rounded-lg text-sm">
            <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Search</button>
        </form>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-surface text-left text-xs font-semibold text-muted">
                    <tr>
                        <th class="px-6 py-3">Product</th>
                        @foreach($locations as $location)<th class="px-4 py-3 text-right">{{ $location->name }}</th>@endforeach
                        <th class="px-6 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($products as $product)
                        @php($levels = $product->variants->isEmpty() ? $product->stockLevels : $product->variants->flatMap->stockLevels)
                        <tr>
                            <td class="px-6 py-3"><span class="font-semibold text-ink">{{ $product->name }}</span> <span class="block text-xs text-muted">{{ $product->sku }}{{ $product->variants->isEmpty() ? '' : ' · all variants' }}</span></td>
                            @foreach($locations as $location)<td class="px-4 py-3 text-right">{{ number_format($levels->where('location_id', $location->id)->sum('qty')) }}</td>@endforeach
                            <td class="px-6 py-3 text-right"><a href="{{ route('client.products.stock', $product) }}" class="text-xs font-semibold text-accent-text hover:text-ink whitespace-nowrap">Change or transfer</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $locations->count() + 2 }}" class="px-6 py-10 text-center text-muted">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())<div class="px-6 py-4 border-t border-line bg-surface">{{ $products->links() }}</div>@endif
    </div>

    @include('client.locations.transfers')
</div>
@endsection
