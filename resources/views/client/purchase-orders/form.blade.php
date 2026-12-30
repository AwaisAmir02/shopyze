@extends('layouts.client')

@section('title', $order->exists ? $order->name() : 'New Purchase Order')

@php
    use App\Models\PurchaseOrder;
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep';
    $supplier = old('supplier_id', $order->supplier_id ?? ($suppliers->isEmpty() ? 'new' : ''));
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('client.purchase-orders.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Purchase Orders</a>
            <h1 class="text-2xl font-bold text-ink mt-1">{{ $order->exists ? $order->name() : 'New Purchase Order' }}</h1>
        </div>
        @if($order->exists)@include('client.purchase-orders.status')@endif
    </div>
    @include('client.partials.form-errors')

    @if($order->isReceived())
        <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
            <p class="text-sm text-ink break-words">From <strong>{{ $order->supplier_name }}</strong>, received {{ $order->received_at->format('M j, Y') }}{{ $order->location ? " at {$order->location->name}" : '' }}. The goods were added to your stock.</p>
            <ul class="divide-y divide-line text-sm text-ink">
                @foreach($order->items as $item)
                    <li class="py-3 flex flex-wrap justify-between gap-3"><span class="min-w-0 break-words">{{ $item->qty }} × {{ $item->name }}</span> <span class="whitespace-nowrap">{{ \App\Support\Currency::format($item->qty * $item->cost) }}</span></li>
                @endforeach
            </ul>
            <p class="pt-3 border-t border-line text-right text-sm font-bold text-ink">Total: {{ \App\Support\Currency::format($order->total()) }}</p>
            @if($order->note)<p class="text-sm text-muted whitespace-pre-line break-words">{{ $order->note }}</p>@endif
        </div>
    @else
        <form action="{{ $order->exists ? route('client.purchase-orders.update', $order) : route('client.purchase-orders.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
            @csrf
            @if($order->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="supplier_id" class="block text-sm font-semibold text-ink">Supplier</label>
                    <select name="supplier_id" id="supplier_id" required class="{{ $input }}">
                        <option value="">Choose…</option>
                        @foreach($suppliers as $one)<option value="{{ $one->id }}" @selected((string) $supplier === (string) $one->id)>{{ $one->name }}</option>@endforeach
                        <option value="new" @selected($supplier === 'new')>A new supplier</option>
                    </select>
                    @if($order->exists && ! $order->supplier_id)<p class="mt-1 text-xs text-muted">It was {{ $order->supplier_name }}, who is no longer in your list.</p>@endif
                </div>
                <div data-show-when="supplier_id=new" @if($supplier !== 'new') hidden @endif>
                    <label for="supplier_name" class="block text-sm font-semibold text-ink">Name of the new supplier</label>
                    <input type="text" name="supplier_name" id="supplier_name" required maxlength="255" value="{{ old('supplier_name') }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="location_id" class="block text-sm font-semibold text-ink">Goods go to</label>
                    <select name="location_id" id="location_id" required class="{{ $input }}">
                        @unless($order->location_id)<option value="">Choose…</option>@endunless
                        @foreach($locations as $location)<option value="{{ $location->id }}" @selected((int) old('location_id', $order->location_id) === $location->id)>{{ $location->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="expected_on" class="block text-sm font-semibold text-ink">Expected on <span class="font-normal text-muted">(optional)</span></label>
                    <input type="date" name="expected_on" id="expected_on" value="{{ old('expected_on', $order->expected_on?->format('Y-m-d')) }}" class="{{ $input }}">
                </div>
            </div>
            <div class="space-y-2">
                <h2 class="text-sm font-semibold text-ink">Products, with what one costs you</h2>
                @include('client.partials.goods-list', ['name' => 'items', 'costs' => true])
            </div>
            <div>
                <label for="note" class="block text-sm font-semibold text-ink">Note <span class="font-normal text-muted">(optional)</span></label>
                <textarea name="note" id="note" rows="2" maxlength="5000" class="{{ $input }}">{{ old('note', $order->note) }}</textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
            </div>
        </form>

        @if($order->exists)
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form action="{{ route('client.purchase-orders.status', $order) }}" method="POST" class="flex flex-wrap items-center gap-3">
                    @csrf
                    @method('PATCH')
                    @if($order->status === PurchaseOrder::DRAFT)
                        <button type="submit" name="status" value="ordered" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Mark as ordered</button>
                    @else
                        <button type="submit" name="status" value="received" onclick="return confirm('Add these goods to your stock? This can\'t be undone.')" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg">Mark as received</button>
                        <button type="submit" name="status" value="draft" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Back to draft</button>
                    @endif
                </form>
                <form action="{{ route('client.purchase-orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Delete this purchase order?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Delete purchase order</button>
                </form>
            </div>
            <p class="text-xs text-muted">Save your changes first. “Mark as received” adds the numbers as they were saved: if fewer pieces came, change them and save before you mark it.</p>
        @endif
    @endif
</div>
@endsection
