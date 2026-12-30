@extends('layouts.client')

@section('title', 'Purchase Orders')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Purchase Orders</h1>
            <p class="text-sm text-muted">What you order from your suppliers. When it arrives, it is added to your stock.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('client.suppliers.index') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Suppliers</a>
            <a href="{{ route('client.purchase-orders.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">New purchase order</a>
        </div>
    </div>
    <nav aria-label="Status" class="flex flex-wrap gap-2 text-sm">
        @foreach(['' => 'All'] + \App\Models\PurchaseOrder::STATUSES as $value => $label)
            <a href="{{ route('client.purchase-orders.index', array_filter(['status' => $value])) }}" @if($status === $value) aria-current="page" @endif class="px-3 py-1.5 rounded-full border font-semibold {{ $status === $value ? 'bg-accent-soft border-accent-line text-accent-text' : 'bg-white border-line text-muted hover:text-ink' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="divide-y divide-line">
            @forelse($orders as $order)
                <a href="{{ route('client.purchase-orders.edit', $order) }}" class="px-5 py-4 flex flex-wrap items-center gap-x-6 gap-y-2 hover:bg-surface">
                    <span class="flex-1 min-w-48">
                        <span class="block font-bold text-ink break-words">{{ $order->name() }} · {{ $order->supplier_name }}</span>
                        <span class="block text-xs text-muted">{{ $order->items->sum('qty') }} {{ Str::plural('piece', $order->items->sum('qty')) }} for {{ $order->location?->name ?? 'no location' }}@if($order->isReceived()), received {{ $order->received_at->format('M j, Y') }}@elseif($order->expected_on), expected {{ $order->expected_on->format('M j, Y') }}@endif</span>
                    </span>
                    <span class="text-sm font-semibold text-ink whitespace-nowrap">{{ \App\Support\Currency::format($order->total()) }}</span>
                    @include('client.purchase-orders.status')
                </a>
            @empty
                <p class="px-6 py-12 text-center text-sm text-muted">No purchase orders{{ $status === '' ? ' yet' : ' with this status' }}.</p>
            @endforelse
        </div>
        @if($orders->hasPages())<div class="px-6 py-4 border-t border-line bg-surface">{{ $orders->links() }}</div>@endif
    </div>
</div>
@endsection
