@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-bold text-ink tracking-tight">Overview</h1>
        <p class="mt-1 text-sm text-muted">Welcome to your GetShopyze management dashboard. Here is a summary of the platform's current status.</p>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Stat Item 1: Total Revenue -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-emerald-50 text-emerald-600 rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-20c5.385 0 9.75 4.365 9.75 9.75s-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12 6.615 2.25 12 2.25z"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Total Revenue</p>
                @foreach($stats['total_revenue'] as $currency => $amount)
                    <h3 class="{{ count($stats['total_revenue']) > 1 ? 'text-base' : 'text-2xl' }} font-bold text-ink mt-1 whitespace-nowrap">{{ \App\Support\Currency::format($amount, $currency) }}</h3>
                @endforeach
                <p class="text-xs text-muted mt-1">Plans, themes and plugins</p>
            </div>
        </div>

        <!-- Stat Item 2: Total Tenants -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-accent-soft text-accent-text rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Total Stores</p>
                <h3 class="text-2xl font-bold text-ink mt-1">{{ $stats['total_tenants'] }}</h3>
            </div>
        </div>

        <!-- Stat Item 3: Active Subscriptions -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-sky-50 text-sky-600 rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">Active Subscriptions</p>
                <h3 class="text-2xl font-bold text-ink mt-1">{{ $stats['active_subscriptions'] }}</h3>
            </div>
        </div>

        <!-- Stat Item 4: Plans Available -->
        <div class="bg-white overflow-hidden border border-line rounded-2xl p-6 flex items-center gap-4 transition-transform hover:-translate-y-0.5">
            <span class="p-3.5 bg-accent-soft text-accent-text rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </span>
            <div>
                <p class="text-sm font-medium text-muted">System Plans</p>
                <h3 class="text-2xl font-bold text-ink mt-1">{{ $stats['total_plans'] }}</h3>
            </div>
        </div>
    </div>

    <!-- Detailed Section Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Recent Tenants list -->
        <div class="lg:col-span-2 bg-white border border-line rounded-2xl p-6">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-lg font-bold text-ink">Recent Tenants</h2>
                    <p class="text-xs text-muted">Newly registered client stores</p>
                </div>
                <a href="{{ route('admin.tenants.index') }}" class="text-xs font-semibold text-accent-text hover:text-ink transition-colors">View All</a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-muted">
                            <th class="pb-3">Store Name</th>
                            <th class="pb-3">Plan</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3">Created At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line text-sm text-ink">
                        @forelse($recentTenants as $t)
                            <tr>
                                <td class="py-3.5 font-medium text-ink">
                                    {{ $t->name }}
                                    <span class="block text-xs font-normal text-muted">{{ \App\Support\TenantUrl::subdomainFor($t->slug) }}</span>
                                </td>
                                <td class="py-3.5">{{ $t->plan->name }}</td>
                                <td class="py-3.5">
                                    @if($t->status === 'active')
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Active</span>
                                    @elseif($t->status === 'suspended')
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Suspended</span>
                                    @else
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Expired</span>
                                    @endif
                                </td>
                                <td class="py-3.5 text-muted">{{ $t->created_at->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-muted">No tenants registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick actions & overview ratio -->
        <div class="bg-white border border-line rounded-2xl p-6 space-y-6">
            <div>
                <h2 class="text-lg font-bold text-ink">Quick Actions</h2>
                <p class="text-xs text-muted">Frequently used operations</p>
            </div>
            
            <div class="space-y-3">
                <a href="{{ route('admin.tenants.create') }}" class="flex items-center gap-3 p-3 bg-surface hover:bg-accent-soft border border-line hover:border-accent-line rounded-xl transition-all group">
                    <span class="p-2 bg-white text-accent-text rounded-lg shadow-sm border border-line group-hover:bg-accent group-hover:text-ink transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-semibold text-ink">Add New Tenant</p>
                        <p class="text-xs text-muted">Provision a new store</p>
                    </div>
                </a>

                <a href="{{ route('admin.plans.create') }}" class="flex items-center gap-3 p-3 bg-surface hover:bg-accent-soft border border-line hover:border-accent-line rounded-xl transition-all group">
                    <span class="p-2 bg-white text-accent-text rounded-lg shadow-sm border border-line group-hover:bg-accent group-hover:text-white transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    </span>
                    <div class="text-left">
                        <p class="text-sm font-semibold text-ink">Create System Plan</p>
                        <p class="text-xs text-muted">Design a subscription tier</p>
                    </div>
                </a>
            </div>

            <div class="pt-4 border-t border-line">
                <h3 class="text-sm font-bold text-ink mb-3">Store Status Distribution</h3>
                <div class="flex items-center gap-2">
                    @php
                        $total = max($stats['total_tenants'], 1);
                        $activePct = round(($stats['active_tenants'] / $total) * 100);
                        $suspPct = round(($stats['suspended_tenants'] / $total) * 100);
                        $expPct = 100 - $activePct - $suspPct;
                    @endphp
                    <div class="h-3 rounded-full bg-emerald-500" style="width: {{ $activePct }}%" title="Active ({{ $activePct }}%)"></div>
                    <div class="h-3 rounded-full bg-amber-500" style="width: {{ $suspPct }}%" title="Suspended ({{ $suspPct }}%)"></div>
                    @if($expPct > 0)
                        <div class="h-3 rounded-full bg-rose-500" style="width: {{ $expPct }}%" title="Expired ({{ $expPct }}%)"></div>
                    @endif
                </div>
                <div class="flex items-center justify-between text-xs text-muted mt-3">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></span> {{ $stats['active_tenants'] }} Active</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-amber-500 rounded-full"></span> {{ $stats['suspended_tenants'] }} Suspended</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
