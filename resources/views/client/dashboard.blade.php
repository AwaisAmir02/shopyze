@extends('layouts.client')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-bold text-ink tracking-tight">Store Dashboard</h1>
        <p class="mt-1 text-sm text-muted">Welcome to your store administration portal. Review sales metrics and manage inventory.</p>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Revenue Card -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-20c5.385 0 9.75 4.365 9.75 9.75s-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12 6.615 2.25 12 2.25z"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Total Revenue</p>
                <h3 class="text-xl font-bold text-ink mt-1 whitespace-nowrap">@money($stats['total_revenue'])</h3>
                <p class="text-xs text-muted mt-1">From paid orders. @money($stats['awaiting_payment']) still to collect.</p>
            </div>
        </div>

        <!-- Orders Card -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-accent-soft text-accent-text rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Total Orders</p>
                <h3 class="text-2xl font-bold text-ink mt-1">{{ $stats['total_orders'] }}</h3>
            </div>
        </div>

        <!-- Products Card -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-sky-50 text-sky-600 rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Catalog Products</p>
                <h3 class="text-2xl font-bold text-ink mt-1">{{ $stats['total_products'] }}</h3>
            </div>
        </div>

        <!-- Pending Orders Card -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-amber-50 text-amber-600 rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Pending Orders</p>
                <h3 class="text-2xl font-bold text-ink mt-1">{{ $stats['pending_orders'] }}</h3>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Recent Orders -->
        <div class="lg:col-span-2 bg-white border border-line rounded-2xl p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-lg font-bold text-ink">Recent Orders</h2>
                    <p class="text-xs text-muted">Newly placed orders by shoppers</p>
                </div>
                <a href="{{ route('client.orders.index') }}" class="text-xs font-semibold text-accent-text hover:text-ink transition-colors">View All</a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-muted">
                            <th class="pb-3">Order Number</th>
                            <th class="pb-3">Total Amount</th>
                            <th class="pb-3">Payment Status</th>
                            <th class="pb-3">Placed At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line text-sm text-ink">
                        @forelse($recentOrders as $o)
                            <tr>
                                <td class="py-3.5 font-medium text-ink">
                                    #{{ $o->order_number }}
                                    <span class="block text-xs font-normal text-muted">{{ $o->customer ? $o->customer->name : 'Guest Shopper' }}</span>
                                </td>
                                <td class="py-3.5 font-bold text-ink whitespace-nowrap">{{ $o->money($o->total) }}</td>
                                <td class="py-3.5">
                                    @include('client.orders.payment-status', ['order' => $o])
                                </td>
                                <td class="py-3.5 text-muted">{{ $o->created_at->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-muted">No orders placed yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick actions -->
        <div class="bg-white border border-line rounded-2xl p-6 space-y-6">
            <div>
                <h2 class="text-lg font-bold text-ink">Quick Actions</h2>
                <p class="text-xs text-muted">Easily manage store operations</p>
            </div>
            
            <div class="space-y-3">
                <a href="{{ route('client.products.create') }}" class="flex items-center gap-3 p-3 bg-surface hover:bg-accent-soft border border-line hover:border-accent-line rounded-xl transition-all group">
                    <span class="p-2 bg-white text-accent-text rounded-lg shadow-sm border border-line group-hover:bg-accent group-hover:text-ink transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-semibold text-ink">Add New Product</p>
                        <p class="text-xs text-muted">List an item for sale</p>
                    </div>
                </a>

                <a href="{{ route('client.coupons.create') }}" class="flex items-center gap-3 p-3 bg-surface hover:bg-emerald-50 border border-line hover:border-emerald-100 rounded-xl transition-all group">
                    <span class="p-2 bg-white text-emerald-600 rounded-lg shadow-sm border border-line group-hover:bg-emerald-600 group-hover:text-white transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-semibold text-ink">Create Discount Coupon</p>
                        <p class="text-xs text-muted">Offer deals to customers</p>
                    </div>
                </a>
            </div>

            <!-- Subscription info block -->
            <div class="pt-4 border-t border-line space-y-3 text-sm text-muted">
                <h3 class="font-bold text-ink">Subscription Status</h3>
                <div class="flex items-center justify-between text-xs">
                    <span>Current Plan:</span>
                    <span class="font-bold text-accent-text bg-accent-soft border border-accent-line px-2 py-0.5 rounded">{{ app('tenant')->plan->name }}</span>
                </div>
                @if(($trial = app('tenant')->activeSubscription())?->is_trial)
                    <div class="flex items-center justify-between text-xs">
                        <span>Free trial ends:</span>
                        <a href="{{ route('client.billing') }}" class="font-semibold text-accent-text underline">{{ $trial->ends_at->format('M d, Y') }}</a>
                    </div>
                @endif
                <div class="flex items-center justify-between text-xs">
                    <span>Products Limit:</span>
                    <span class="font-semibold text-ink">{{ $stats['total_products'] }} / {{ app('tenant')->plan->max_products }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
