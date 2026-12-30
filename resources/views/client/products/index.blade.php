@extends('layouts.client')

@section('title', 'Manage Products')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Products</h1>
            <p class="text-sm text-muted">Manage store items, pricing, inventory, and variants.</p>
        </div>
        <div class="flex flex-wrap gap-2">
        <a href="{{ route('client.products.import') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Import</a>
        <a href="{{ route('client.products.export', $filters) }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">{{ $filters ? 'Export these' : 'Export' }}</a>
        <a href="{{ route('client.products.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Product
        </a>
        </div>
    </div>

    <form action="{{ route('client.products.index') }}" method="GET" class="bg-white p-4 border border-line rounded-2xl flex flex-col sm:flex-row sm:flex-wrap gap-3">
        @if(is_string(request('sort')))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
        <input type="search" name="search" aria-label="Search products" placeholder="Search by name, SKU or tag…" value="{{ is_string(request('search')) ? request('search') : '' }}"
            class="flex-1 min-w-48 px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
        <select name="category" aria-label="Category" class="sm:w-52 px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">All categories</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->parent ? $c->parent->name . ' › ' : '' }}{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status" class="sm:w-40 px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        @if($tags->isNotEmpty())
            <select name="tag" aria-label="Tag" class="sm:w-40 px-3 py-2 border border-field rounded-lg text-sm bg-white">
                <option value="">All tags</option>
                @foreach($tags as $tag)
                    <option value="{{ $tag }}" @selected(mb_strtolower($filters['tag'] ?? '') === mb_strtolower($tag))>{{ $tag }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Apply</button>
        @if($filters)
            <a href="{{ route('client.products.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Reset</a>
        @endif
    </form>

    <x-portal.bulk-bar :action="route('client.products.bulk')">
        <button type="submit" name="action" value="activate" class="px-3 py-1.5 bg-white/10 hover:bg-white/20 rounded-lg text-xs font-semibold">Set active</button>
        <button type="submit" name="action" value="deactivate" class="px-3 py-1.5 bg-white/10 hover:bg-white/20 rounded-lg text-xs font-semibold">Set inactive</button>
        @if(auth('client')->user()->hasRole('Owner'))
            <button type="submit" name="action" value="delete" data-confirm="Delete the {count} selected products? This can't be undone." class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 rounded-lg text-xs font-semibold">Delete</button>
        @endif
    </x-portal.bulk-bar>

    <!-- Table Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="pl-6 py-4 w-4"><input type="checkbox" data-bulk-all aria-label="Select all products on this page" class="w-4 h-4 align-middle accent-accent-deep"></th>
                        <x-portal.sort-th by="name" default="-added">Product details</x-portal.sort-th>
                        <th class="px-6 py-4">SKU</th>
                        <x-portal.sort-th by="price" default="-added">Price</x-portal.sort-th>
                        <x-portal.sort-th by="stock" default="-added">Stock</x-portal.sort-th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($products as $p)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="pl-6 py-4"><input type="checkbox" name="ids[]" value="{{ $p->id }}" form="bulk" data-bulk-item aria-label="Select {{ $p->name }}" class="w-4 h-4 align-middle accent-accent-deep"></td>
                            <td class="px-6 py-4 flex items-center gap-3">
                                @if($p->images->first())
                                    <img src="{{ $p->images->first()->path }}" alt="{{ $p->name }}" class="w-12 h-12 shrink-0 object-cover rounded-lg border border-line">
                                @else
                                    <span class="w-12 h-12 bg-surface rounded-lg flex items-center justify-center text-muted">N/A</span>
                                @endif
                                <div>
                                    <span class="font-semibold text-ink block">{{ $p->name }}</span>
                                    <span class="text-xs text-muted block mt-0.5">{{ $p->category->name ?? 'Uncategorized' }}@if($p->is_featured) · <span class="font-semibold text-accent-text">Featured</span>@endif</span>
                                    @if($p->tags)
                                        <span class="mt-1 flex flex-wrap gap-1">
                                            @foreach($p->tagList() as $tag)<a href="{{ route('client.products.index', ['tag' => $tag]) }}" class="px-2 py-0.5 bg-surface hover:bg-line text-muted text-xs rounded-full">{{ $tag }}</a>@endforeach
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs whitespace-nowrap text-muted">{{ $p->sku }}</td>
                            <td class="px-6 py-4 font-bold text-ink whitespace-nowrap">
                                @money($p->price)
                                @if($p->hasDiscount())<span class="block text-xs font-normal text-muted line-through">@money($p->compare_at_price)</span>@endif
                            </td>
                            <td class="px-6 py-4">
                                @if($p->isService())
                                    <span class="text-muted whitespace-nowrap">Service · {{ \App\Support\StoreTime::length($p->duration_minutes) }}</span>
                                @elseif($p->isBundle())
                                    <span class="whitespace-nowrap {{ $p->stock_qty <= 5 ? 'text-rose-600 font-bold' : 'text-muted' }}">Bundle · {{ $p->stock_qty }} left</span>
                                @elseif($p->stock_qty <= 5)
                                    <a href="{{ route('client.products.stock', $p) }}" class="text-rose-600 font-bold hover:underline">{{ $p->stock_qty }} left</a>
                                @else
                                    <a href="{{ route('client.products.stock', $p) }}" class="text-muted whitespace-nowrap hover:underline">{{ $p->stock_qty }} units</a>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($p->status === 'active')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Active</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-muted border border-line">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('client.products.edit', $p) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    Edit
                                </a>
                                <form action="{{ route('client.products.duplicate', $p) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">Duplicate</button>
                                </form>
                                @if(auth('client')->user()->hasRole('Owner'))
                                    <form action="{{ route('client.products.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to remove this product?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-muted">{{ $filters ? 'No products match these filters.' : 'No products created in store yet.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
