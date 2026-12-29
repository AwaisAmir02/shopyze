@extends('layouts.client')

@section('title', 'Manage Products')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Products</h1>
            <p class="text-sm text-muted">Manage store items, pricing, inventory, and variants.</p>
        </div>
        <a href="{{ route('client.products.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Product
        </a>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Product details</th>
                        <th class="px-6 py-4">SKU</th>
                        <th class="px-6 py-4">Price</th>
                        <th class="px-6 py-4">Stock</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($products as $p)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 flex items-center gap-3">
                                @if($p->images->first())
                                    <img src="{{ $p->images->first()->path }}" alt="{{ $p->name }}" class="w-12 h-12 object-cover rounded-lg border border-line">
                                @else
                                    <span class="w-12 h-12 bg-surface rounded-lg flex items-center justify-center text-muted">N/A</span>
                                @endif
                                <div>
                                    <span class="font-semibold text-ink block">{{ $p->name }}</span>
                                    <span class="text-xs text-muted block mt-0.5">{{ $p->category->name ?? 'Uncategorized' }}@if($p->is_featured) · <span class="font-semibold text-accent-text">Featured</span>@endif</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs whitespace-nowrap text-muted">{{ $p->sku }}</td>
                            <td class="px-6 py-4 font-bold text-ink whitespace-nowrap">
                                @money($p->price)
                                @if($p->hasDiscount())<span class="block text-xs font-normal text-muted line-through">@money($p->compare_at_price)</span>@endif
                            </td>
                            <td class="px-6 py-4">
                                @if($p->stock_qty <= 5)
                                    <span class="text-rose-600 font-bold">{{ $p->stock_qty }} left</span>
                                @else
                                    <span class="text-muted whitespace-nowrap">{{ $p->stock_qty }} units</span>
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
                            <td colspan="6" class="px-6 py-12 text-center text-muted">No products created in store yet.</td>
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
