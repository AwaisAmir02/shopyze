@extends('layouts.admin')

@section('title', 'Subscription Invoices')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-ink">Invoices</h1>
        <p class="text-sm text-muted">What stores paid for their plans. Record a payment under Subscriptions → Manage.</p>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Tenant Store</th>
                        <th class="px-6 py-4">Billing Plan</th>
                        <th class="px-6 py-4">Transaction ID</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Paid At</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-semibold text-ink">
                                {{ $inv->subscription->tenant->name }}
                                <span class="block text-xs font-normal text-muted mt-0.5">{{ \App\Support\TenantUrl::subdomainFor($inv->subscription->tenant->slug) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-ink">{{ $inv->subscription->plan->name }}</span>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-muted">{{ $inv->transaction_id }}</td>
                            <td class="px-6 py-4 font-bold text-ink whitespace-nowrap">{{ $inv->formattedAmount() }}</td>
                            <td class="px-6 py-4">
                                @if($inv->status === 'paid')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Paid</span>
                                @elseif($inv->status === 'pending')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Pending</span>
                                @elseif($inv->status === 'cancelled')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-ink border border-line">Cancelled</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Failed</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-muted">
                                {{ $inv->paid_at ? $inv->paid_at->format('M d, Y H:i') : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($inv->isCancellable())
                                    <form action="{{ route('admin.invoices.cancel', $inv) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Cancel this payment? Do this only if it was recorded by mistake: it stops counting as revenue. No money is sent back.')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-lg transition-colors">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-muted">No invoice billing records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
