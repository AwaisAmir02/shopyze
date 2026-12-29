@extends('layouts.client')

@section('title', 'Billing & Subscriptions')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-ink">Billing & Subscriptions</h1>
        <p class="text-sm text-muted font-medium">Your plan, when it ends and your past invoices.</p>
    </div>

    <!-- Active Subscription Details -->
    <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
        <div class="space-y-1">
            <span class="text-xs text-muted font-bold">Current Plan</span>
            <h3 class="text-xl font-bold text-ink">{{ $tenant->plan->name }}</h3>
            <p class="text-xs text-muted">Max Products: {{ $tenant->plan->max_products }}</p>
            <p class="text-xs text-muted">{{ implode(' / ', $tenant->plan->prices()) }} per {{ $tenant->plan->period() }}</p>
        </div>

        <div class="space-y-1">
            <span class="text-xs text-muted font-bold">Subscription Status</span>
            <div>
                @if($isOperational)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-250">
                        {{ $subscription?->is_trial ? 'Free trial' : 'Active' }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 text-xs font-bold rounded-full border border-rose-250 animate-pulse">
                        {{ $tenant->status !== 'suspended' && $subscription?->is_trial ? 'Free trial ended' : 'Suspended / Expired' }}
                    </span>
                @endif
            </div>
            @if($subscription)
                <p class="text-xs text-muted mt-2">{{ $subscription->ends_at->isPast() ? 'Ended on' : ($subscription->is_trial ? 'Trial ends on' : 'Active until') }}: <strong>{{ $subscription->ends_at->format('M d, Y') }}</strong></p>
            @endif
        </div>

        <div class="text-right">
            @if($isOwner)
                <a href="{{ \App\Support\TenantUrl::toHost(\App\Support\TenantUrl::centralDomain(), '/about') }}#contact" class="inline-block px-5 py-3 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Contact us to {{ $subscription?->is_trial ? 'start your plan' : 'renew' }}
                </a>
                <p class="text-xs text-muted mt-2">We'll arrange the payment with you and switch your plan on.</p>
            @else
                <p class="text-xs text-muted font-medium text-left md:text-right">
                    Only the store owner can arrange the plan.
                    @unless($isOperational)
                        <span class="block mt-1 text-rose-700 font-semibold">The store admin is locked until the plan is active. Please contact the owner.</span>
                    @endunless
                </p>
            @endif
        </div>
    </div>

    <!-- Invoice Logs -->
    <div class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
        <h3 class="text-base font-bold text-ink">Subscription Billing History</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-muted">
                <thead>
                    <tr class="border-b border-line text-muted uppercase font-semibold text-[10px]">
                        <th class="py-3 font-semibold">Transaction ID</th>
                        <th class="py-3 font-semibold">Gateway</th>
                        <th class="py-3 font-semibold">Amount Paid</th>
                        <th class="py-3 font-semibold">Paid Date</th>
                        <th class="py-3 font-semibold text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @php
                        // Fetch invoices for tenant
                        $invoices = \App\Models\SubscriptionInvoice::whereHas('subscription', function($q) use ($tenant) {
                            $q->where('tenant_id', $tenant->id);
                        })->orderBy('created_at', 'desc')->get();
                    @endphp
                    @forelse($invoices as $inv)
                        <tr>
                            <td class="py-3.5 font-mono text-ink font-bold">{{ $inv->transaction_id }}</td>
                            <td class="py-3.5 capitalize">{{ $inv->gateway }}</td>
                            <td class="py-3.5 font-semibold text-ink">{{ $inv->formattedAmount() }}</td>
                            <td class="py-3.5 text-muted">{{ $inv->paid_at?->format('M d, Y H:i') }}</td>
                            <td class="py-3.5 text-right">
                                <span class="inline-flex px-2 py-0.5 {{ $inv->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-surface text-ink' }} text-[10px] font-bold rounded">
                                    {{ strtoupper($inv->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-muted">No payment invoices found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
