@extends('layouts.client')

@section('title', 'In-Person Sale')

@php
    $input = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep';
    $none = \App\Http\Controllers\Client\InPersonSaleController::NO_TAX;
    $tax = old('country_code', $taxes->has($country) ? $country : $none);
@endphp

@section('content')
<form action="{{ route('client.orders.in-person.store') }}" method="POST" data-order-form data-quote="{{ route('client.orders.quote', [], false) }}" data-offline="{{ route('client.orders.in-person.data', [], false) }}" data-money="{{ \App\Support\Currency::prefix() }}" class="max-w-5xl mx-auto space-y-6">
    @csrf
    <input type="hidden" name="key" value="{{ $key }}">
    <div>
        <a href="{{ route('client.orders.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Orders</a>
        <h1 class="text-2xl font-bold text-ink mt-1">In-Person Sale</h1>
        <p class="text-sm text-muted">Write down what you sold at the counter. It is paid at once and goes out of stock.</p>
    </div>
    @if($last)
        <div role="status" class="px-5 py-4 bg-emerald-50 border border-emerald-100 rounded-2xl text-sm text-emerald-900 flex flex-wrap items-center justify-between gap-2">
            <span>Sale recorded: <strong>{{ $last->money($last->total) }}</strong>, {{ strtolower(\App\Models\Order::PAYMENT_METHODS[$last->payment_method]) }}.</span>
            <span class="flex items-center gap-4">
                <a href="{{ route('client.orders.show', $last) }}" class="font-semibold underline">Order #{{ $last->order_number }}</a>
                <a href="{{ route('client.orders.receipt', [$last, 'print' => 1]) }}" target="_blank" class="px-3 py-1.5 bg-white border border-emerald-200 rounded-lg font-semibold">Print receipt</a>
            </span>
        </div>
    @endif
    @include('client.partials.form-errors')
    <div data-sales hidden role="status" class="px-5 py-4 bg-amber-50 border border-amber-200 rounded-2xl text-sm text-amber-950 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p data-sales-text class="font-semibold"></p>
            <button type="button" data-sales-send class="px-3 py-1.5 bg-white border border-amber-200 rounded-lg font-semibold">Send now</button>
        </div>
        <ul data-sales-list class="divide-y divide-amber-200"></ul>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-line rounded-2xl p-6">
                <label for="scan" class="block text-sm font-semibold text-ink">Scan a barcode, or type a SKU and press Enter</label>
                <input type="text" id="scan" data-scan autofocus autocomplete="off" maxlength="255" class="{{ $input }} font-mono">
                <p data-scan-text role="status" class="mt-1 text-xs text-muted">Works with any scanner that types like a keyboard. The number is looked up among the SKUs of your products and variants.</p>
            </div>
            @include('client.orders.lines', ['lines' => \App\Services\Orders\OrderForm::typedLines(old('lines')) ?? []])

            <details class="bg-white border border-line rounded-2xl p-6" @if(old('name') || old('email') || old('phone') || old('note')) open @endif>
                <summary class="cursor-pointer font-bold text-ink">Customer and note (optional)</summary>
                <div class="mt-4 space-y-4">
                    <div data-find-customer data-lookup="{{ route('client.orders.customers', [], false) }}" class="relative">
                        <input type="search" autocomplete="off" aria-label="Find a customer" placeholder="Find a customer…" class="block w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                        <div data-found hidden class="absolute z-30 left-0 right-0 mt-1 max-h-80 overflow-y-auto bg-white border border-line rounded-xl shadow-xl divide-y divide-line text-sm text-ink"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @foreach([['name', 'Name', 'text', 255], ['email', 'Email', 'email', 255], ['phone', 'Phone', 'tel', 50]] as [$field, $label, $kind, $max])
                            <div>
                                <label for="{{ $field }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
                                <input type="{{ $kind }}" name="{{ $field }}" id="{{ $field }}" maxlength="{{ $max }}" autocomplete="off" value="{{ old($field) }}" class="{{ $input }}">
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-muted">With an email, the sale shows in the customer's history and they get a receipt.</p>
                    <div>
                        <label for="note" class="block text-sm font-semibold text-ink">Internal note</label>
                        <textarea name="note" id="note" rows="2" maxlength="5000" class="{{ $input }}">{{ old('note') }}</textarea>
                    </div>
                </div>
            </details>
        </div>

        <div class="bg-white border border-line rounded-2xl p-6 space-y-5">
            <h2 class="font-bold text-ink">Payment</h2>
            <div>
                <label for="discount" class="block text-sm font-semibold text-ink">Discount ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }})</label>
                <input type="number" name="discount" id="discount" min="0" max="9999999" step="0.01" value="{{ old('discount', 0) }}" class="{{ $input }}">
            </div>
            <div>
                <label for="country_code" class="block text-sm font-semibold text-ink">Tax</label>
                <select name="country_code" id="country_code" class="{{ $input }}">
                    <option value="{{ $none }}" @selected($tax === $none)>No tax on top of the prices</option>
                    @foreach($taxes as $code => $rate)
                        <option value="{{ $code }}" data-rate="{{ (float) $rate }}" @selected($tax === $code)>{{ $code }}: {{ (float) $rate }}%</option>
                    @endforeach
                </select>
            </div>
            <fieldset>
                <legend class="text-sm font-semibold text-ink">Paid with</legend>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach(['cash' => 'Cash', 'card' => 'Card'] as $value => $label)
                        <label class="flex items-center justify-center gap-2 px-3 py-2 border border-field rounded-lg text-sm font-semibold text-ink cursor-pointer has-checked:bg-accent-soft has-checked:border-accent">
                            <input type="radio" name="payment_method" value="{{ $value }}" required @checked(old('payment_method', 'cash') === $value) class="accent-ink"> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-muted">Take card payments on your own card machine; this only writes it down.</p>
            </fieldset>
            @include('client.orders.totals', ['rows' => ['subtotal' => 'Subtotal', 'discount' => 'Discount', 'tax' => 'Tax', 'total' => 'Total']])
            <button type="submit" class="w-full py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Record sale</button>
        </div>
    </div>
</form>
@endsection
