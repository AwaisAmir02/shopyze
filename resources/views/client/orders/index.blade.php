@extends('layouts.client')

@section('title', 'Manage Orders')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-ink">Orders</h1>
        <p class="text-sm text-muted">Track and manage customer shopping purchases, shipments, and billing.</p>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 border border-line rounded-2xl flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
        <form action="{{ route('client.orders.index') }}" method="GET" class="w-full flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input type="text" name="search" placeholder="Search by Order #..." value="{{ request('search') }}"
                    class="w-full pl-10 pr-4 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent">
                <span class="absolute left-3 top-2.5 text-muted">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </span>
            </div>
            
            <div class="w-full sm:w-44">
                <select name="status" class="w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent bg-white">
                    <option value="">All Order Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="shipped" {{ request('status') === 'shipped' ? 'selected' : '' }}>Shipped</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <select name="payment_status" class="w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent bg-white">
                    <option value="">All Payment Statuses</option>
                    <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>Payment pending</option>
                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="failed" {{ request('payment_status') === 'failed' ? 'selected' : '' }}>Payment failed</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2 bg-ink-soft hover:bg-ink text-white text-sm font-bold rounded-xl transition-colors">
                Apply Filters
            </button>
            @if(request()->anyFilled(['search', 'status', 'payment_status']))
                <a href="{{ route('client.orders.index') }}" class="px-4 py-2 bg-surface hover:bg-line text-ink text-sm font-semibold rounded-lg transition-colors flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Orders Table -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Order Details</th>
                        <th class="px-6 py-4">Customer</th>
                        <th class="px-6 py-4">Total Price</th>
                        <th class="px-6 py-4">Order Status</th>
                        <th class="px-6 py-4">Payment</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($orders as $o)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-bold text-accent-text">
                                #{{ $o->order_number }}
                                <span class="block text-[10px] font-normal text-muted mt-0.5">Placed {{ $o->created_at->format('M d, Y H:i') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-ink">{{ $o->customer ? $o->customer->name : 'Guest Customer' }}</span>
                                <span class="block text-xs text-muted mt-0.5">{{ $o->customer ? $o->customer->email : 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 font-bold text-ink whitespace-nowrap">{{ $o->money($o->total) }}</td>
                            <td class="px-6 py-4">
                                @if($o->status === 'completed')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Completed</span>
                                @elseif($o->status === 'processing')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-50 text-sky-800 border border-sky-100">Processing</span>
                                @elseif($o->status === 'shipped')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-teal-50 text-teal-800 border border-teal-100">Shipped</span>
                                @elseif($o->status === 'cancelled')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Cancelled</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Pending</span>
                                @endif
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
                            <td colspan="6" class="px-6 py-12 text-center text-muted">No orders found in database matching criteria.</td>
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
