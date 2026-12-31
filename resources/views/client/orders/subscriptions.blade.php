@extends('layouts.client')

@section('title', 'Subscriptions')

@php $me = auth('client')->user(); @endphp

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Subscriptions</h1>
        <p class="text-sm text-muted">Customers who buy a product again and again. On the day the next order is due they get an email with a link to order it. Nothing is charged by itself. You turn this on for a product under Products.</p>
    </div>
    <form method="GET" class="flex flex-wrap gap-3">
        <input type="search" name="search" value="{{ $search }}" aria-label="Find a customer or product" placeholder="Customer or product…" class="flex-1 min-w-48 px-3 py-2 border border-field rounded-lg text-sm bg-white">
        <select name="status" aria-label="Which subscriptions" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="active">Active</option>
            <option value="ended" @selected($status === 'ended')>Ended</option>
        </select>
        <button type="submit" class="px-4 py-2 bg-white border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Show</button>
    </form>
    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($subscriptions as $subscription)
            <div class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="flex-1 min-w-52">
                    <p class="text-sm font-bold text-ink break-words">{{ $subscription->label() }} × {{ $subscription->qty }}</p>
                    <p class="text-xs text-muted break-all">
                        @if($me->mayUse('customers'))<a href="{{ route('client.customers.show', $subscription->customer) }}" class="font-semibold text-accent-text hover:text-ink">{{ $subscription->customer->name }}</a>@else{{ $subscription->customer->name }}@endif
                        · {{ $subscription->customer->email }}
                    </p>
                </div>
                <div class="text-sm text-ink">
                    @if($status === 'active')
                        <p>@if($subscription->paused_at)<strong>Paused</strong> by the customer @else Next order <strong>{{ $subscription->next_on->format('M j, Y') }}</strong>@endif</p>
                    @elseif($subscription->cancelled_at)
                        <p>Ended {{ \App\Support\StoreTime::format($subscription->cancelled_at, null, 'M j, Y') }}</p>
                    @else
                        <p>Its order was cancelled</p>
                    @endif
                    <p class="text-xs text-muted">{{ $subscription->rhythm() }}{{ $subscription->reminded_on ? " · reminded {$subscription->reminders}×, last on " . $subscription->reminded_on->format('M j') : '' }}
                        @if($subscription->lastOrder) · last order <a href="{{ route('client.orders.show', $subscription->lastOrder) }}" class="font-semibold text-accent-text hover:text-ink">#{{ $subscription->lastOrder->order_number }}</a>@endif
                    </p>
                </div>
                @if($status === 'active')
                    <form action="{{ route('client.subscriptions.destroy', $subscription) }}" method="POST" onsubmit="return confirm('Cancel this subscription? The customer gets no more reminders.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Cancel</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">{{ $search !== '' ? 'Nothing found.' : ($status === 'ended' ? 'None have ended.' : 'No subscriptions yet.') }}</p>
        @endforelse
        @if($subscriptions->hasPages())<div class="px-6 py-4 bg-surface">{{ $subscriptions->links() }}</div>@endif
    </div>
</div>
@endsection
