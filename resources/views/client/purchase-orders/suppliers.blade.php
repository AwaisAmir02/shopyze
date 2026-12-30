@extends('layouts.client')

@section('title', 'Suppliers')

@php $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep'; @endphp

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('client.purchase-orders.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Purchase Orders</a>
        <h1 class="text-2xl font-bold text-ink mt-1">Suppliers</h1>
        <p class="text-sm text-muted">Whom you buy your goods from. Only you and your staff see them.</p>
    </div>
    @include('client.partials.form-errors')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white border border-line rounded-2xl overflow-hidden min-w-0 divide-y divide-line">
            @forelse($suppliers as $supplier)
                <details class="px-5 py-4">
                    <summary class="cursor-pointer text-sm">
                        <strong class="text-ink break-words">{{ $supplier->name }}</strong>
                        <span class="text-xs text-muted break-words">{{ collect([$supplier->email, $supplier->phone, $supplier->purchase_orders_count . ' ' . Str::plural('purchase order', $supplier->purchase_orders_count)])->filter()->join(' · ') }}</span>
                    </summary>
                    <form action="{{ route('client.suppliers.update', $supplier) }}" method="POST" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        @include('client.purchase-orders.supplier-fields', ['supplier' => $supplier])
                        <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Save</button>
                    </form>
                    <form action="{{ route('client.suppliers.destroy', $supplier) }}" method="POST" class="mt-3" onsubmit="return confirm('Remove this supplier? Purchase orders keep the name.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Remove supplier</button>
                    </form>
                </details>
            @empty
                <p class="px-6 py-12 text-center text-sm text-muted">No suppliers yet.</p>
            @endforelse
            @if($suppliers->hasPages())<div class="px-6 py-4 bg-surface">{{ $suppliers->links() }}</div>@endif
        </div>
        <form action="{{ route('client.suppliers.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
            @csrf
            <h2 class="font-bold text-ink">Add a supplier</h2>
            @include('client.purchase-orders.supplier-fields', ['supplier' => null])
            <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Add supplier</button>
        </form>
    </div>
</div>
@endsection
