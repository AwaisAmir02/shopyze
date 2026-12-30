{{-- Whether $order was paid. Always says "payment", so it is not mistaken for the order's own status beside it. --}}
@php
    [$label, $colors] = match (true) {
        $order->refunded_amount + $order->gift_card_refunded > 0 => [$order->refundable() > 0 ? 'Partly refunded' : 'Refunded', 'bg-surface text-ink border-line'],
        $order->payment_status === 'paid' => ['Paid', 'bg-emerald-50 text-emerald-800 border-emerald-100'],
        $order->payment_status === 'failed' => ['Payment failed', 'bg-rose-50 text-rose-800 border-rose-100'],
        $order->status === 'cancelled' => ['No payment due', 'bg-surface text-ink border-line'],
        $order->isOverdue() => ['Payment overdue', 'bg-rose-50 text-rose-800 border-rose-100'],
        default => ['Payment pending', 'bg-amber-50 text-amber-800 border-amber-100'],
    };
@endphp
<span class="inline-block whitespace-nowrap px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $colors }}">{{ $label }}</span>
