@extends('layouts.client')

@section('title', 'Gift Cards')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Gift Cards</h1>
            <p class="text-sm text-muted">Credit you give to customers as a code. They can still spend <strong class="text-ink">@money($open)</strong>.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('client.gift-cards.export') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Export CSV</a>
            <a href="{{ route('client.gift-cards.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">New gift card</a>
        </div>
    </div>

    <form action="{{ route('client.gift-cards.index') }}" method="GET" class="bg-white p-4 border border-line rounded-2xl flex flex-col sm:flex-row gap-3">
        <input type="search" name="search" aria-label="Search gift cards" placeholder="Search by code or note…" value="{{ $search }}" class="flex-1 px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
        <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Search</button>
        @if($search !== '')<a href="{{ route('client.gift-cards.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Reset</a>@endif
    </form>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Code</th>
                        <x-portal.sort-th by="left" default="-issued" first="desc">Left</x-portal.sort-th>
                        <th class="px-6 py-4">Status</th>
                        <x-portal.sort-th by="expires" default="-issued">Last day</x-portal.sort-th>
                        <x-portal.sort-th by="issued" default="-issued" first="desc">Made</x-portal.sort-th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($cards as $card)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4">
                                <a href="{{ route('client.gift-cards.show', $card) }}" class="font-mono font-bold text-accent-text hover:text-ink whitespace-nowrap">{{ $card->code }}</a>
                                @if($card->note)<span class="block text-xs text-muted mt-0.5">{{ $card->note }}</span>@endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="font-bold">{{ $card->money($card->remaining_balance) }}</span> <span class="text-xs text-muted">of {{ $card->money($card->initial_balance) }}</span></td>
                            <td class="px-6 py-4">@include('client.gift-cards.status')</td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $card->expires_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $card->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-muted">{{ $search !== '' ? 'No gift cards match this search.' : 'No gift cards yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($cards->hasPages())<div class="px-6 py-4 border-t border-line bg-surface">{{ $cards->links() }}</div>@endif
    </div>
</div>
@endsection
