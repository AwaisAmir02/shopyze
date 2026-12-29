{{-- The status of $order. --}}
@php($colors = [
    'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-100',
    'processing' => 'bg-sky-50 text-sky-800 border-sky-100',
    'shipped' => 'bg-teal-50 text-teal-800 border-teal-100',
    'cancelled' => 'bg-rose-50 text-rose-800 border-rose-100',
][$order->status] ?? 'bg-amber-50 text-amber-800 border-amber-100')
<span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $colors }}">{{ ucfirst($order->status) }}</span>
