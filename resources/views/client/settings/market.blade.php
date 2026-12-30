@extends('layouts.client')

@section('title', $market->exists ? $market->name : 'Add market')

@php
    use App\Support\Currency;
    $rows = old('_token') ? (is_array(old('rows')) ? old('rows') : []) : $market->delivery;
    $picked = old('_token') ? (array) old('countries', []) : $market->countries;
    $extras = Currency::extras();
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.settings.index', 'markets') }}" class="text-xs font-semibold text-muted hover:text-ink">← Markets</a>
        <h1 class="text-2xl font-bold text-ink break-words">{{ $market->exists ? $market->name : 'Add market' }}</h1>
    </div>
    @include('client.partials.form-errors')
    <form action="{{ $market->exists ? route('client.settings.markets.update', $market) : route('client.settings.markets.store') }}" method="POST" data-rows class="space-y-6">
        @csrf
        @if($market->exists) @method('PUT') @endif
        <div class="bg-white border border-line rounded-2xl p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <label class="block text-sm font-semibold text-ink">Name
                <input name="name" required maxlength="100" value="{{ old('name', $market->name) }}" placeholder="e.g. Gulf" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm font-normal">
            </label>
            <div>
                <label for="currency_code" class="block text-sm font-semibold text-ink">Currency</label>
                <select name="currency_code" id="currency_code" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    @foreach([Currency::current(), ...array_keys($extras)] as $code)
                        <option value="{{ $code }}" @selected(old('currency_code', $market->currency_code) === $code)>{{ $code }} · {{ Currency::CURRENCIES[$code]['name'] ?? $code }}{{ isset($extras[$code]) ? " (1 " . Currency::current() . " = {$extras[$code]['rate']})" : '' }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">Prices are converted at the rate you set. For another currency, first <a href="{{ route('client.settings.index') }}#currencies" class="font-semibold text-accent-text hover:text-ink">enter its rate</a>.</p>
            </div>
        </div>
        <div class="bg-white border border-line rounded-2xl p-6 space-y-3">
            <h2 class="font-bold text-ink">Countries</h2>
            @include('client.partials.check-list', ['name' => 'countries', 'label' => 'Countries', 'rows' => $countries, 'ticked' => $picked])
            @if($taken)
                <p class="text-xs text-muted">Not in the list, because they are in another market: {{ implode(', ', array_map(\App\Support\Countries::name(...), array_keys($taken))) }}.</p>
            @endif
        </div>
        <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-bold text-ink">Delivery options</h2>
                    <p class="text-xs text-muted">What shoppers in these countries choose from. The costs are in the currency of this market.</p>
                </div>
                <button type="button" data-rows-add class="shrink-0 px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Add Option</button>
            </div>
            <div data-rows-list class="space-y-3">
                @foreach($rows as $i => $row)
                    @include('client.settings.sections.shipping-row', ['costIn' => 'market currency'])
                @endforeach
            </div>
            <p data-rows-empty class="py-6 text-center text-muted text-sm {{ $rows ? 'hidden' : '' }}">None yet. Add at least one.</p>
            <template>@include('client.settings.sections.shipping-row', ['i' => '__i__', 'row' => [], 'costIn' => 'market currency'])</template>
        </div>
        <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save market</button>
    </form>
</div>
@endsection
