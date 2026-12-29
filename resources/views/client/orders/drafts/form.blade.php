@extends('layouts.client')

@section('title', $draft->exists ? 'Draft Order' : 'Create Order')

@php
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep';
    // After a mistake the page comes back with what was typed.
    $lines = array_map([\App\Http\Controllers\Client\DraftOrderController::class, 'formLine'], array_values($draft->cart));
    $typed = old('lines');
    if (is_array($typed)) {
        try {
            $lines = array_map([\App\Http\Controllers\Client\DraftOrderController::class, 'formLine'], array_values(\App\Services\Orders\OrderForm::cart($typed)));
        } catch (\Throwable) {
            // A line that can't be read is left out with the others: the message says what is wrong.
        }
    }
    $method = old('_token') ? old('shipping_method_id') : $draft->shipping_method_id;
@endphp

@section('content')
<form action="{{ $draft->exists ? route('client.orders.drafts.update', $draft) : route('client.orders.drafts.store') }}" method="POST" data-order-form data-quote="{{ route('client.orders.quote', [], false) }}" class="max-w-5xl mx-auto space-y-6">
    @csrf
    @if($draft->exists) @method('PUT') @endif
    <div>
        <a href="{{ route('client.orders.drafts.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Drafts</a>
        <h1 class="text-2xl font-bold text-ink mt-1">{{ $draft->exists ? 'Draft Order' : 'Create Order' }}</h1>
        <p class="text-sm text-muted">For a customer who orders by phone or chat. Change a price to give them their own.</p>
    </div>
    @include('client.partials.form-errors')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6">
            @include('client.orders.lines')

            <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
                <h2 class="font-bold text-ink">Customer</h2>
                <div data-find-customer data-lookup="{{ route('client.orders.customers', [], false) }}" class="relative">
                    <input type="search" autocomplete="off" aria-label="Find a customer" placeholder="Find a customer, or fill in a new one below…" class="block w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                    <div data-found hidden class="absolute z-30 left-0 right-0 mt-1 max-h-80 overflow-y-auto bg-white border border-line rounded-xl shadow-xl divide-y divide-line text-sm text-ink"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach([['name', 'Name', 'text', true, 255], ['email', 'Email', 'email', true, 255], ['phone', 'Phone', 'tel', false, 50], ['country_code', 'Country (2 letters)', 'text', true, 2]] as [$field, $label, $kind, $required, $max])
                        <div>
                            <label for="{{ $field }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
                            <input type="{{ $kind }}" name="{{ $field }}" id="{{ $field }}" @required($required) maxlength="{{ $max }}" autocomplete="off" value="{{ old($field, $draft->$field) }}" class="{{ $input }} {{ $field === 'country_code' ? 'uppercase' : '' }}">
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-semibold text-ink">Delivery address</label>
                        <textarea name="address" id="address" rows="2" maxlength="1000" class="{{ $input }}">{{ old('address', $draft->address) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="note" class="block text-sm font-semibold text-ink">Internal note</label>
                        <textarea name="note" id="note" rows="2" maxlength="5000" class="{{ $input }}">{{ old('note', $draft->note) }}</textarea>
                        <p class="mt-1 text-xs text-muted">Only you and your staff see this.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white border border-line rounded-2xl p-6 space-y-5">
            <h2 class="font-bold text-ink">Total</h2>
            <div>
                <label for="shipping_method_id" class="block text-sm font-semibold text-ink">Delivery</label>
                <select name="shipping_method_id" id="shipping_method_id" class="{{ $input }}">
                    @foreach($shippingMethods as $option)
                        <option value="{{ $option->id }}" @selected((int) $method === $option->id)>{{ $option->name }} (@money($option->cost))</option>
                    @endforeach
                    <option value="" @selected(! $method)>The customer collects it</option>
                </select>
            </div>
            <div>
                <label for="discount" class="block text-sm font-semibold text-ink">Discount ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }})</label>
                <input type="number" name="discount" id="discount" min="0" max="9999999" step="0.01" value="{{ old('discount', (float) $draft->discount) }}" class="{{ $input }}">
            </div>
            @include('client.orders.totals', ['rows' => ['subtotal' => 'Subtotal', 'discount' => 'Discount', 'shipping' => 'Delivery', 'tax' => 'Tax', 'total' => 'Total']])
            <div class="space-y-2">
                <button type="submit" name="then" value="invoice" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Send invoice</button>
                <button type="submit" name="then" value="paid" class="w-full py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg">Mark as paid</button>
                <button type="submit" class="w-full py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Save draft</button>
                <p class="text-xs text-muted">“Send invoice” and “Mark as paid” turn this into an order, take the goods out of stock and email the customer.</p>
            </div>
        </div>
    </div>
</form>
@if($draft->exists)
    <form action="{{ route('client.orders.drafts.destroy', $draft) }}" method="POST" class="max-w-5xl mx-auto mt-4 text-right" onsubmit="return confirm('Delete this draft?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Delete draft</button>
    </form>
@endif
@endsection
