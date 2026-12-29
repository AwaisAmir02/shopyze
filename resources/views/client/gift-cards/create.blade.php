@extends('layouts.client')

@section('title', 'New Gift Card')

@php($input = 'mt-1 block w-full px-3.5 py-2 border border-field rounded-lg bg-white text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.gift-cards.index') }}" class="text-xs font-semibold text-muted hover:text-ink inline-block mb-2">&larr; Back to Gift Cards</a>
        <h1 class="text-2xl font-bold text-ink">New gift card</h1>
        <p class="text-sm text-muted">Nobody pays for it here: it is a present from your store. Whoever has the code can spend it at checkout, in parts too.</p>
    </div>

    @include('client.partials.form-errors')

    <form action="{{ route('client.gift-cards.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="amount" class="block text-sm font-semibold text-ink">Credit ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }})</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="amount" required value="{{ old('amount') }}" class="{{ $input }}">
            </div>
            <div>
                <label for="expires_at" class="block text-sm font-semibold text-ink">Last day <span class="font-normal text-muted">(optional)</span></label>
                <input type="date" name="expires_at" id="expires_at" min="{{ today()->format('Y-m-d') }}" value="{{ old('expires_at') }}" class="{{ $input }}">
            </div>
            <div>
                <label for="code" class="block text-sm font-semibold text-ink">Code <span class="font-normal text-muted">(optional)</span></label>
                <input type="text" name="code" id="code" minlength="8" maxlength="40" value="{{ old('code') }}" autocomplete="off" class="{{ $input }} uppercase font-mono">
                <p class="mt-1 text-xs text-muted">Leave it empty for one that nobody can guess.</p>
            </div>
            <div>
                <label for="count" class="block text-sm font-semibold text-ink">How many</label>
                <input type="number" step="1" min="1" max="100" name="count" id="count" value="{{ old('count', 1) }}" class="{{ $input }}">
            </div>
            <div class="sm:col-span-2">
                <label for="note" class="block text-sm font-semibold text-ink">Note <span class="font-normal text-muted">(optional)</span></label>
                <input type="text" name="note" id="note" maxlength="255" value="{{ old('note') }}" placeholder="Who it is for, and why" class="{{ $input }}">
                <p class="mt-1 text-xs text-muted">Shoppers don't see this.</p>
            </div>
        </div>
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Make gift card</button>
    </form>

    <form action="{{ route('client.gift-cards.import') }}" method="POST" enctype="multipart/form-data" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
        @csrf
        <div>
            <h2 class="font-bold text-ink">Many at once, from a CSV file</h2>
            <p class="mt-1 text-sm text-muted">One card per row, with the columns Amount, Code, Expires (2027-12-31) and Note. Only Amount is required. If anything in the file is wrong, no card is made.</p>
        </div>
        <input type="file" name="file" aria-label="CSV file" required accept=".csv,text/csv" class="block w-full border border-field rounded-lg text-sm text-ink file:mr-3 file:px-4 file:py-2 file:border-0 file:bg-surface file:text-ink file:font-semibold">
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="px-5 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Import</button>
            <a href="{{ route('client.gift-cards.import.example') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Download an example file</a>
        </div>
    </form>
</div>
@endsection
