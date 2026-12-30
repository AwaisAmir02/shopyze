@extends('layouts.client')

@section('title', 'Stock')

@php
    $field = 'mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white';
    $name = fn ($variant) => $variant ? "{$variant->name}: {$variant->value}" : $product->name;
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.locations.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Locations</a>
        <h1 class="text-2xl font-bold text-ink mt-1">Stock of {{ $product->name }}</h1>
        <p class="text-sm text-muted">Shoppers can buy what is at {{ $locations->first()->name }}. <a href="{{ route('client.products.edit', $product) }}" class="font-semibold text-accent-text hover:text-ink">Edit the product</a></p>
    </div>
    @include('client.partials.form-errors')

    <form action="{{ route('client.products.stock.update', $product) }}" method="POST" class="bg-white border border-line rounded-2xl overflow-hidden">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-surface text-left text-xs font-semibold text-muted">
                    <tr><th class="px-6 py-3">Item</th>@foreach($locations as $location)<th class="px-4 py-3">{{ $location->name }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($items as $key => $variant)
                        <tr>
                            <td class="px-6 py-3 font-semibold text-ink">{{ $name($variant) }}</td>
                            @foreach($locations as $location)
                                @php($qty = (int) ($variant ?? $product)->stockLevels->firstWhere('location_id', $location->id)?->qty)
                                <td class="px-4 py-3">
                                    <input type="hidden" name="was[{{ $key }}][{{ $location->id }}]" value="{{ $qty }}">
                                    <input type="number" min="0" step="1" required name="stock[{{ $key }}][{{ $location->id }}]" value="{{ $qty }}" aria-label="{{ $name($variant) }} at {{ $location->name }}" class="w-28 px-2 py-1.5 border border-field rounded-lg text-sm">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-line"><button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save stock</button></div>
    </form>

    @if($locations->count() > 1)
        <form action="{{ route('client.products.stock.transfer', $product) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
            @csrf
            <h2 class="font-bold text-ink">Transfer stock</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs font-semibold text-muted">
                @if(! array_key_exists(0, $items))
                    <label class="sm:col-span-2">Item
                        <select name="variant_id" class="{{ $field }} font-normal text-ink">@foreach($items as $key => $variant)<option value="{{ $key }}" @selected((int) old('variant_id') === $key)>{{ $name($variant) }}</option>@endforeach</select>
                    </label>
                @endif
                @foreach(['from' => 'From', 'to' => 'To'] as $end => $label)
                    <label>{{ $label }}
                        <select name="{{ $end }}" class="{{ $field }} font-normal text-ink">@foreach($locations as $i => $location)<option value="{{ $location->id }}" @selected((int) old($end, $end === 'to' ? $locations[1]->id : 0) === $location->id)>{{ $location->name }}</option>@endforeach</select>
                    </label>
                @endforeach
                <label>How many <input type="number" name="qty" min="1" step="1" required value="{{ old('qty') }}" class="{{ $field }} font-normal text-ink"></label>
                <label>Note (optional) <input name="note" maxlength="500" value="{{ old('note') }}" class="{{ $field }} font-normal text-ink"></label>
            </div>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Transfer</button>
        </form>
    @else
        <p class="text-sm text-muted">To keep stock at more than one place, <a href="{{ route('client.locations.index') }}" class="font-semibold text-accent-text hover:text-ink">add a location</a>.</p>
    @endif

    @include('client.locations.transfers')
</div>
@endsection
