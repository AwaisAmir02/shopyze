@extends('layouts.client')

@section('title', 'Manage Orders')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Orders</h1>
            <p class="text-sm text-muted">Track and manage customer shopping purchases, shipments, and billing.</p>
        </div>
        <div class="flex flex-wrap gap-2">
        <a href="{{ route('client.orders.drafts.index') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Drafts{{ $drafts ? " ({$drafts})" : '' }}</a>
        <a href="{{ route('client.orders.export', $filters) }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">{{ $filters ? 'Export these orders (CSV)' : 'Export CSV' }}</a>
        <a href="{{ route('client.orders.in-person') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Record a sale</a>
        <a href="{{ route('client.orders.drafts.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Create order</a>
        </div>
    </div>

    @if($openReturns)
        <a href="{{ route('client.orders.index', ['returns' => 'requested']) }}" class="block px-5 py-3 bg-accent-soft border border-accent-line rounded-2xl text-sm font-semibold text-ink hover:border-accent">
            {{ $openReturns }} {{ Str::plural('return request', $openReturns) }} waiting for your answer →
        </a>
    @endif

    <form action="{{ route('client.orders.index') }}" method="GET" class="bg-white p-4 border border-line rounded-2xl flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-3">
        @if(is_string(request('sort')))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
        <input type="search" name="search" aria-label="Search orders" placeholder="Order #, customer, phone, tracking…" value="{{ $filters['search'] ?? '' }}"
            class="flex-1 min-w-56 px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
        <select name="status" aria-label="Order status" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">All order statuses</option>
            @foreach(\App\Models\Order::STATUSES as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <select name="payment_status" aria-label="Payment status" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">All payment statuses</option>
            @foreach(['pending' => 'Payment pending', 'paid' => 'Paid', 'failed' => 'Payment failed', 'overdue' => 'Invoice overdue'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="source" aria-label="Where the order was made" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">Made anywhere</option>
            @foreach(\App\Models\Order::SOURCES as $value => $label)
                <option value="{{ $value }}" @selected(($filters['source'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="returns" aria-label="Returns" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">With or without returns</option>
            @foreach(['open' => 'Open returns', 'requested' => 'Return requested', 'approved' => 'Return approved', 'rejected' => 'Return rejected', 'refunded' => 'Return refunded'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['returns'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex flex-wrap gap-3">
            <label class="text-xs font-semibold text-muted">From <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="block sm:inline-block w-full sm:w-auto sm:ml-1 px-3 py-2 border border-field rounded-lg text-sm font-normal text-ink bg-white"></label>
            <label class="text-xs font-semibold text-muted">To <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="block sm:inline-block w-full sm:w-auto sm:ml-1 px-3 py-2 border border-field rounded-lg text-sm font-normal text-ink bg-white"></label>
        </div>
        <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Apply</button>
        @if($filters)
            <a href="{{ route('client.orders.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Reset</a>
        @endif
    </form>

    <x-portal.bulk-bar :action="route('client.orders.bulk')">
        <label for="bulk-status">Set status to</label>
        <select id="bulk-status" name="status" class="px-3 py-1.5 border border-white/25 rounded-lg text-xs bg-ink text-white">
            @foreach(\App\Models\Order::STATUSES as $status)
                <option value="{{ $status }}" @selected($status === 'processing')>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button type="submit" data-confirm="Change the status of {count} orders? Each customer gets an email about it." class="px-3 py-1.5 bg-accent hover:bg-accent-hover text-ink rounded-lg text-xs font-bold">Update</button>
        <button type="submit" formaction="{{ route('client.orders.packing-slips') }}" formtarget="_blank" class="px-3 py-1.5 bg-white/10 hover:bg-white/20 rounded-lg text-xs font-semibold">Packing slips</button>
    </x-portal.bulk-bar>

    <!-- Orders Table -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="pl-6 py-4 w-4"><input type="checkbox" data-bulk-all aria-label="Select all orders on this page" class="w-4 h-4 align-middle accent-accent-deep"></th>
                        <x-portal.sort-th by="placed" default="-placed" first="desc">Order Details</x-portal.sort-th>
                        <th class="px-6 py-4">Customer</th>
                        <x-portal.sort-th by="total" default="-placed" first="desc">Total Price</x-portal.sort-th>
                        <th class="px-6 py-4">Order Status</th>
                        <th class="px-6 py-4">Payment</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($orders as $o)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="pl-6 py-4"><input type="checkbox" name="ids[]" value="{{ $o->id }}" form="bulk" data-bulk-item aria-label="Select order {{ $o->order_number }}" class="w-4 h-4 align-middle accent-accent-deep"></td>
                            <td class="px-6 py-4 font-bold text-accent-text">
                                <span class="whitespace-nowrap">#{{ $o->order_number }}</span>
                                <span class="block text-[10px] font-normal text-muted mt-0.5">Placed {{ \App\Support\StoreTime::format($o->created_at, null, 'M d, Y H:i') }}</span>
                                @if($o->source !== 'online')<span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-surface text-ink border border-line">{{ \App\Models\Order::SOURCES[$o->source] ?? $o->source }}</span>@endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-ink">{{ $o->customer ? $o->customer->name : ($o->source === \App\Models\Order::IN_PERSON ? strtok($o->shipping_address, "\n") : 'Guest Customer') }}</span>
                                <span class="block text-xs text-muted mt-0.5">{{ $o->customer ? $o->customer->email : ($o->source === \App\Models\Order::IN_PERSON ? $o->phone() : 'N/A') }}</span>
                            </td>
                            <td class="px-6 py-4 font-bold text-ink whitespace-nowrap">{{ $o->money($o->total) }}</td>
                            <td class="px-6 py-4">
                                @include('client.orders.status', ['order' => $o])
                            </td>
                            <td class="px-6 py-4">
                                @include('client.orders.payment-status', ['order' => $o])
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('client.orders.show', $o) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-muted">{{ $filters ? 'No orders match these filters.' : 'No orders yet.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
