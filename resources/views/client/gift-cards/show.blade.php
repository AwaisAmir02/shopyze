@extends('layouts.client')

@section('title', 'Gift Card')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.gift-cards.index') }}" class="text-xs font-semibold text-muted hover:text-ink inline-block mb-2">&larr; Back to Gift Cards</a>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-ink font-mono break-all">{{ $card->code }}</h1>
            @include('client.gift-cards.status')
        </div>
        <p class="mt-1 text-sm text-muted">{{ $card->money($card->remaining_balance) }} left of {{ $card->money($card->initial_balance) }}. Made on {{ $card->created_at->format('M d, Y') }}.</p>
    </div>

    <form action="{{ route('client.gift-cards.update', $card) }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
        @csrf
        @method('PUT')
        @include('client.partials.form-errors')
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="is_active" class="block text-sm font-semibold text-ink">It can be used</label>
                <select name="is_active" id="is_active" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg bg-white text-sm">
                    <option value="1" @selected($card->is_active)>Yes</option>
                    <option value="0" @selected(! $card->is_active)>No, it is off</option>
                </select>
            </div>
            <div>
                <label for="expires_at" class="block text-sm font-semibold text-ink">Last day <span class="font-normal text-muted">(empty: no end)</span></label>
                <input type="date" name="expires_at" id="expires_at" value="{{ old('expires_at', $card->expires_at?->format('Y-m-d')) }}" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
            </div>
            <div class="sm:col-span-2">
                <label for="note" class="block text-sm font-semibold text-ink">Note</label>
                <input type="text" name="note" id="note" maxlength="255" value="{{ old('note', $card->note) }}" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm">
            </div>
        </div>
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save</button>
    </form>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <h2 class="px-6 py-4 border-b border-line font-bold text-ink">Used for</h2>
        <div class="divide-y divide-line">
            @forelse($orders as $order)
                <div class="px-6 py-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                    <span class="flex-1 min-w-40">
                        @if(auth('client')->user()->mayUse('orders'))
                            <a href="{{ route('client.orders.show', $order) }}" class="font-bold text-accent-text hover:text-ink">#{{ $order->order_number }}</a>
                        @else
                            <span class="font-bold text-ink">#{{ $order->order_number }}</span>
                        @endif
                        <span class="block text-xs text-muted">{{ \App\Support\StoreTime::format($order->created_at, null, 'M d, Y') }}{{ $order->customer ? " · {$order->customer->name}" : '' }}</span>
                    </span>
                    @if($order->gift_card_returned_at)<span class="text-xs text-muted">Cancelled: the credit came back</span>@endif
                    <span class="font-bold text-ink whitespace-nowrap {{ $order->gift_card_returned_at ? 'line-through' : '' }}">{{ $order->money($order->gift_card_amount) }}</span>
                </div>
            @empty
                <p class="px-6 py-10 text-center text-sm text-muted">Not used yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
