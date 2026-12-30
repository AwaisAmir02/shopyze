@extends('layouts.storefront')

@section('title', 'My Account')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white border border-slate-100 p-6 sm:p-8 rounded-3xl shadow-sm">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Hello, {{ $customer->name }}!</h1>
            <p class="text-sm text-slate-500">Welcome to your personal dashboard. Manage orders and account profile.</p>
            @if($customer->company)<p class="mt-1 text-sm text-slate-700">You buy for <strong>{{ $customer->company->name }}</strong> and see its prices.{{ $customer->company->paysByInvoice() ? " Payment by invoice: {$customer->company->terms()}." : '' }}</p>@endif
        </div>
        <form action="{{ route('storefront.logout') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex px-4 py-2 border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold rounded-lg shadow-sm transition-colors">
                Sign Out
            </button>
        </form>
    </div>

    @if($subscriptions->isNotEmpty())
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h2 class="font-bold text-slate-900">Your Subscriptions</h2>
                <p class="text-xs text-slate-500">We email you when it is time to order again. Nothing is charged by itself.</p>
            </div>
            <ul class="divide-y divide-slate-100 text-sm text-slate-700">
                @foreach($subscriptions as $subscription)
                    <li class="px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                        <span class="min-w-0"><span class="font-semibold text-slate-900 break-words">{{ $subscription->label() }} × {{ $subscription->qty }}</span> <span class="block text-xs text-slate-500">{{ $subscription->rhythm() }} · next order {{ $subscription->next_on->format('M j, Y') }}</span></span>
                        <span class="flex gap-4 text-xs font-semibold text-indigo-600">
                            <a href="{{ route('storefront.reorder', $subscription->token) }}" class="hover:text-indigo-800">Order now</a>
                            <a href="{{ route('storefront.subscription.stop', $subscription->token) }}" class="hover:text-indigo-800">Cancel</a>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Order History -->
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">Your Order History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Order Details</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Payment</th>
                        <th class="px-6 py-4">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                    @forelse($orders as $o)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-mono font-bold text-indigo-600 block">#{{ $o->order_number }}</span>
                                <span class="text-xs text-slate-400 block mt-0.5">Placed {{ $o->created_at->format('M d, Y') }}</span>
                                @if($o->booking)
                                    <span class="text-xs text-slate-600 block mt-0.5">{{ $o->booking->product->name }}: {{ \App\Support\StoreTime::format($o->booking->starts_at) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($o->status === 'completed')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Completed</span>
                                @elseif($o->status === 'processing')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-50 text-sky-800 border border-sky-100">Processing</span>
                                @elseif($o->status === 'shipped')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-800 border border-indigo-100">Shipped</span>
                                @elseif($o->status === 'cancelled')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Cancelled</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Pending</span>
                                @endif
                                @if($o->tracking_number)
                                    <span class="block text-xs text-slate-500 mt-1.5">Tracking: {{ $o->tracking_number }}</span>
                                @endif
                                @foreach($o->returns as $return)
                                    <span class="block text-xs text-slate-500 mt-1.5">Return {{ $return->status }}{{ $return->refund_amount > 0 ? ': ' . $o->money($return->refund_amount) : '' }}</span>
                                @endforeach
                                @if($o->awaitsOnlinePayment())
                                    <a href="{{ route('storefront.checkout.pay', $o->order_number) }}" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-800 mt-1.5">Pay now</a>
                                @endif
                                @if($o->customerMayReturn())
                                    <a href="{{ route('storefront.account.return', $o->id) }}" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-800 mt-1.5">Request a return</a>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($o->payment_status === 'paid')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Paid</span>
                                @elseif($o->payment_status === 'failed')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Failed</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Pending</span>
                                @endif
                                @if($o->due_on)
                                    <span class="block text-xs {{ $o->isOverdue() ? 'text-rose-700 font-semibold' : 'text-slate-500' }} mt-1.5">Due {{ $o->due_on->format('M j, Y') }}</span>
                                @endif
                                @if($o->company_name)
                                    <a href="{{ route('storefront.account.invoice', $o->id) }}" class="block text-xs font-semibold text-indigo-600 hover:text-indigo-800 mt-1.5">Invoice</a>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-extrabold text-slate-900">{{ $o->money($o->total) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-slate-400">You haven't placed any purchases yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
