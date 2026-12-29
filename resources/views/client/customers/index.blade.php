@extends('layouts.client')

@section('title', 'Customers')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Customers</h1>
        <p class="text-sm text-muted">Everyone who ordered from your store or made an account.</p>
    </div>

    <form action="{{ route('client.customers.index') }}" method="GET" class="bg-white p-4 border border-line rounded-2xl flex flex-col sm:flex-row gap-3">
        <input type="search" name="search" aria-label="Search customers" placeholder="Search by name, email or phone…" value="{{ $search }}"
            class="flex-1 px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
        <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Search</button>
        @if($search !== '')
            <a href="{{ route('client.customers.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Reset</a>
        @endif
    </form>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <x-portal.sort-th by="name" default="-joined">Customer</x-portal.sort-th>
                        <th class="px-6 py-4">Phone</th>
                        <x-portal.sort-th by="orders" default="-joined" first="desc">Orders</x-portal.sort-th>
                        <th class="px-6 py-4">Last order</th>
                        <x-portal.sort-th by="joined" default="-joined" first="desc">Since</x-portal.sort-th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($customers as $c)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4">
                                <a href="{{ route('client.customers.show', $c) }}" class="font-semibold text-ink hover:text-accent-text">{{ $c->name }}</a>
                                <span class="block text-xs text-muted mt-0.5">{{ $c->email }}</span>
                            </td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $c->phone ?: '—' }}</td>
                            <td class="px-6 py-4 font-semibold">{{ $c->orders_count }}</td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $c->orders_max_created_at ? \Illuminate\Support\Carbon::parse($c->orders_max_created_at)->format('M d, Y') : '—' }}</td>
                            <td class="px-6 py-4 text-muted whitespace-nowrap">{{ $c->created_at?->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('client.customers.show', $c) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-muted">{{ $search !== '' ? 'No customers match this search.' : 'No customers yet. They appear here after their first order or sign-up.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">{{ $customers->links() }}</div>
        @endif
    </div>
</div>
@endsection
