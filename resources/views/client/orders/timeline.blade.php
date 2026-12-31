{{-- What happened to $order, newest first. $timeline: its ActivityLog entries. --}}
<div class="bg-white border border-line rounded-2xl p-6">
    <h2 class="font-bold text-ink mb-4">Timeline</h2>
    <ol class="space-y-4 border-l border-line ml-1.5">
        @foreach($timeline as $entry)
            <li class="relative pl-5">
                <span class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-accent" aria-hidden="true"></span>
                <p class="text-sm text-ink break-words">{{ Str::ucfirst(Str::after($entry->description, "Order #{$order->order_number} ")) }}</p>
                <p class="text-xs text-muted">{{ \App\Support\StoreTime::format($entry->created_at, null, 'M d, Y H:i') }}@if($entry->causer?->name) · {{ $entry->causer->name }}@endif</p>
            </li>
        @endforeach
        <li class="relative pl-5">
            <span class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-ink" aria-hidden="true"></span>
            <p class="text-sm text-ink">{{ $order->source === 'online' ? 'Order placed' : 'Order created' }}</p>
            <p class="text-xs text-muted">{{ \App\Support\StoreTime::format($order->created_at, null, 'M d, Y H:i') }}@if($order->customer) · {{ $order->customer->name }}@endif</p>
        </li>
    </ol>
</div>
