@extends('layouts.client')

@section('title', 'Dashboard')

@section('content')
@php
    $me = auth('client')->user();
    $figures = $me->mayUse('analytics');
@endphp
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-ink tracking-tight">Store Dashboard</h1>
            @if($figures)
            <p class="mt-1 text-sm text-muted">{{ $report->from->format('M j, Y') }} – {{ $report->to->format('M j, Y') }}, compared with the {{ $report->days }} days before.</p>
            @else
            <p class="mt-1 text-sm text-muted">Welcome, {{ $me->name }}.</p>
            @endif
        </div>
        @includeWhen($figures, 'client.partials.report-period', ['route' => 'client.dashboard'])
    </div>

    @if($setupSteps)
        @include('client.setup.guide', ['steps' => $setupSteps])
    @elseif($me->isOwner() && app('tenant')->setup_hidden_at)
        <form action="{{ route('client.setup.hide') }}" method="POST" class="-mt-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="hidden" value="0">
            <button type="submit" class="text-xs font-semibold text-accent-text hover:text-ink">Show the setup guide</button>
        </form>
    @endif

    @if($figures)
    <!-- Figures of the period, and what waits now -->
    @php
        $totals = $report->totals();
    @endphp
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([['Revenue', 'revenue', \App\Support\Currency::format($totals['revenue']), 'From paid orders'], ['Orders placed', 'orders', number_format($totals['orders']), null], ['Average paid order', 'average', \App\Support\Currency::format($totals['average']), null]] as [$label, $figure, $value, $hint])
            <div class="bg-white border border-line rounded-2xl p-6">
                <p class="text-sm font-medium text-muted">{{ $label }}</p>
                <p class="text-2xl font-bold text-ink mt-1 whitespace-nowrap">{{ $value }}</p>
                <p class="text-xs text-muted mt-1">
                    @if(($change = $report->change($figure)) === null)
                        Nothing in the days before
                    @else
                        <span class="font-semibold {{ $change > 0 ? 'text-emerald-700' : ($change < 0 ? 'text-rose-700' : 'text-ink') }}">{{ $change > 0 ? '↑' : ($change < 0 ? '↓' : '') }} {{ abs($change) }}%</span> vs the days before
                    @endif
                    @if($hint) · {{ $hint }}@endif
                </p>
            </div>
        @endforeach
        <a @if($me->mayUse('orders')) href="{{ route('client.orders.index', ['status' => 'pending']) }}" @endif class="bg-white border border-line rounded-2xl p-6 hover:border-accent-line">
            <p class="text-sm font-medium text-muted">Pending orders now</p>
            <p class="text-2xl font-bold text-ink mt-1">{{ $stats['pending_orders'] }}</p>
            <p class="text-xs text-muted mt-1">@money($stats['awaiting_payment']) still to collect.</p>
        </a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        @include('client.partials.sales-chart', ['title' => 'Revenue', 'figure' => 'revenue', 'isMoney' => true])
        @include('client.partials.sales-chart', ['title' => 'Orders placed', 'figure' => 'orders', 'isMoney' => false])
    </div>

    @endif

    <!-- Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-8 min-w-0">
        @if($figures)
        <!-- Top products -->
        <div class="bg-white border border-line rounded-2xl p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-ink">Top Products</h2>
                <a href="{{ route('client.analytics', ['from' => $report->from->format('Y-m-d'), 'to' => $report->to->format('Y-m-d')]) }}" class="text-xs font-semibold text-accent-text hover:text-ink">More in Analytics</a>
            </div>
            <p class="text-xs text-muted mb-4">Most sold in these days, without cancelled orders</p>
            <ol class="divide-y divide-line">
                @forelse($report->topProducts() as $top)
                    <li class="py-3 flex items-center gap-3">
                        @if($top->product?->images->first())
                            <img src="{{ $top->product->images->first()->path }}" alt="" class="w-10 h-10 shrink-0 object-cover rounded-lg border border-line">
                        @endif
                        <span class="flex-1 min-w-0 text-sm font-semibold text-ink truncate">{{ $top->product?->name ?? 'Deleted Product' }}</span>
                        <span class="text-sm text-muted whitespace-nowrap">{{ $top->qty }} sold</span>
                        <span class="text-sm font-bold text-ink whitespace-nowrap">@money($top->revenue)</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">Nothing sold in these days.</li>
                @endforelse
            </ol>
        </div>

        @endif
        @if($lowStock->isNotEmpty())
        <!-- Low stock -->
        <div class="bg-white border border-line rounded-2xl p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-ink">Low Stock</h2>
                <a href="{{ route('client.purchase-orders.create', ['goods' => $lowStock->map(fn ($good) => "{$good->product->id}_{$good->variant?->id}")->join(',')]) }}" class="text-xs font-semibold text-accent-text hover:text-ink">Order all of these</a>
            </div>
            <p class="text-xs text-muted mb-4">{{ \App\Services\Inventory\LowStock::LIMIT }} or fewer left for sale, the scarcest first</p>
            <ul class="divide-y divide-line">
                @foreach($lowStock as $good)
                    <li class="py-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                        <a href="{{ route('client.products.stock', $good->product) }}" class="flex-1 min-w-40 font-semibold text-ink break-words hover:underline">{{ $good->label }}</a>
                        <span class="whitespace-nowrap font-bold {{ $good->qty > 0 ? 'text-amber-800' : 'text-rose-700' }}">{{ $good->qty > 0 ? "{$good->qty} left" : 'Sold out' }}</span>
                        @if($good->coming)<span class="whitespace-nowrap text-xs text-muted">{{ $good->coming }} on the way</span>@endif
                        <a href="{{ route('client.purchase-orders.create', ['goods' => "{$good->product->id}_{$good->variant?->id}"]) }}" aria-label="Order more {{ $good->label }}" class="px-3 py-1.5 border border-line text-ink text-xs font-semibold rounded-lg hover:bg-surface whitespace-nowrap">Order more</a>
                    </li>
                @endforeach
            </ul>
        </div>
        @endif

        @if($me->mayUse('orders'))
        <!-- Recent Orders -->
        <div class="bg-white border border-line rounded-2xl p-6">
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
                                    <a href="{{ route('client.orders.show', $o) }}" class="hover:text-accent-text">#{{ $o->order_number }}</a>
                                    <span class="block text-xs font-normal text-muted">{{ $o->customer ? $o->customer->name : 'Guest Shopper' }}</span>
                                </td>
                                <td class="py-3.5 font-bold text-ink whitespace-nowrap">{{ $o->money($o->total) }}</td>
                                <td class="py-3.5">
                                    @include('client.orders.payment-status', ['order' => $o])
                                </td>
                                <td class="py-3.5 text-muted">{{ \App\Support\StoreTime::format($o->created_at, null, 'M d, Y') }}</td>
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
        @endif

        </div>

        <!-- Quick actions -->
        <div class="self-start bg-white border border-line rounded-2xl p-6 space-y-6">
            <div>
                <h2 class="text-lg font-bold text-ink">Quick Actions</h2>
                <p class="text-xs text-muted">Easily manage store operations</p>
            </div>
            
            <div class="space-y-3">
                @if($me->mayUse('products'))
                <a href="{{ route('client.products.create') }}" class="flex items-center gap-3 p-3 bg-surface hover:bg-accent-soft border border-line hover:border-accent-line rounded-xl transition-all group">
                    <span class="p-2 bg-white text-accent-text rounded-lg shadow-sm border border-line group-hover:bg-accent group-hover:text-ink transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-semibold text-ink">Add New Product</p>
                        <p class="text-xs text-muted">List an item for sale</p>
                    </div>
                </a>

                @endif
                @if($me->mayUse('coupons'))
                <a href="{{ route('client.coupons.create') }}" class="flex items-center gap-3 p-3 bg-surface hover:bg-emerald-50 border border-line hover:border-emerald-100 rounded-xl transition-all group">
                    <span class="p-2 bg-white text-emerald-600 rounded-lg shadow-sm border border-line group-hover:bg-emerald-600 group-hover:text-white transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-semibold text-ink">Create Discount Coupon</p>
                        <p class="text-xs text-muted">Offer deals to customers</p>
                    </div>
                </a>
                @endif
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
