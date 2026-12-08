@extends('layouts.client')

@section('title', 'Billing & Subscriptions')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Billing & Subscriptions</h1>
        <p class="text-sm text-slate-500 font-medium">Manage your subscription packages, renew plans, or check past invoice histories.</p>
    </div>

    <!-- Active Subscription Details -->
    <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
        <div class="space-y-1">
            <span class="text-xs text-slate-400 font-bold uppercase tracking-wider">Current Plan</span>
            <h3 class="text-xl font-bold text-slate-900">{{ $tenant->plan->name }}</h3>
            <p class="text-xs text-slate-500">Max Products: {{ $tenant->plan->max_products }}</p>
        </div>

        <div class="space-y-1">
            <span class="text-xs text-slate-400 font-bold uppercase tracking-wider">Subscription Status</span>
            <div>
                @if($isOperational)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-250">
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 text-xs font-bold rounded-full border border-rose-250 animate-pulse">
                        Suspended / Expired
                    </span>
                @endif
            </div>
            @if($subscription)
                <p class="text-xs text-slate-500 mt-2">Renews/Expires on: <strong>{{ \Carbon\Carbon::parse($subscription->ends_at)->format('M d, Y') }}</strong></p>
            @endif
        </div>

        <div class="text-right">
            @if($isOwner)
                <form action="{{ route('client.billing.pay') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full md:w-auto px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all">
                        Simulate Payment to Renew (1 Month)
                    </button>
                </form>
                <p class="text-[10px] text-slate-400 mt-2 font-medium">Adds 30 days to your current subscription.</p>
            @else
                <p class="text-xs text-slate-500 font-medium text-left md:text-right">
                    Only the store owner can renew the subscription.
                    @unless($isOperational)
                        <span class="block mt-1 text-rose-700 font-semibold">The store admin is locked until the owner renews. Please contact them.</span>
                    @endunless
                </p>
            @endif
        </div>
    </div>

    <!-- Invoice Logs -->
    <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
        <h3 class="text-base font-bold text-slate-900">Subscription Billing History</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="border-b border-slate-150 text-slate-400 uppercase font-semibold text-[10px] tracking-wider">
                        <th class="py-3 font-semibold">Transaction ID</th>
                        <th class="py-3 font-semibold">Gateway</th>
                        <th class="py-3 font-semibold">Amount Paid</th>
                        <th class="py-3 font-semibold">Paid Date</th>
                        <th class="py-3 font-semibold text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        // Fetch invoices for tenant
                        $invoices = \App\Models\SubscriptionInvoice::whereHas('subscription', function($q) use ($tenant) {
                            $q->where('tenant_id', $tenant->id);
                        })->orderBy('created_at', 'desc')->get();
                    @endphp
                    @forelse($invoices as $inv)
                        <tr>
                            <td class="py-3.5 font-mono text-slate-900 font-bold">{{ $inv->transaction_id }}</td>
                            <td class="py-3.5 capitalize">{{ $inv->gateway }}</td>
                            <td class="py-3.5 font-semibold text-slate-900">${{ number_format($inv->amount, 2) }}</td>
                            <td class="py-3.5 text-slate-400">{{ \Carbon\Carbon::parse($inv->paid_at)->format('M d, Y H:i') }}</td>
                            <td class="py-3.5 text-right">
                                <span class="inline-flex px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded">
                                    {{ strtoupper($inv->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">No payment invoices found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
