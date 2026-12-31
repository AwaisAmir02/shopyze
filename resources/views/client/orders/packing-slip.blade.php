<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packing slip{{ $orders->count() === 1 ? ' #' . $orders->first()->order_number : 's' }}</title>
    @vite(['resources/css/portal.css'])
    <style>@page { margin: 14mm; }</style>
</head>
<body class="bg-surface print:bg-white font-sans text-ink">
    <div class="print:hidden max-w-3xl mx-auto px-6 pt-6 flex justify-end">
        <button type="button" onclick="window.print()" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Print</button>
    </div>
    @foreach($orders as $order)
        <section class="max-w-3xl mx-auto my-6 p-8 bg-white border border-line rounded-2xl print:max-w-none print:m-0 print:p-0 print:border-0 print:rounded-none {{ $loop->last ? '' : 'print:break-after-page' }}">
            <header class="flex items-start justify-between gap-6 pb-6 border-b border-line">
                <div class="min-w-0">
                    @if(app('tenant')->logo_path)
                        <img src="{{ app('tenant')->logo_path }}" alt="{{ app('tenant')->name }}" class="h-10 max-w-48 object-contain object-left">
                    @else
                        <p class="text-xl font-bold">{{ app('tenant')->name }}</p>
                    @endif
                    <p class="mt-2 text-xs text-muted">{{ collect([app('tenant')->footer_address, app('tenant')->contact_phone, app('tenant')->contact_email])->filter()->join(' · ') }}</p>
                </div>
                <div class="text-right shrink-0">
                    <h1 class="text-lg font-bold">Packing slip</h1>
                    <p class="text-sm font-semibold">#{{ $order->order_number }}</p>
                    <p class="text-xs text-muted">{{ \App\Support\StoreTime::format($order->created_at, null, 'M d, Y') }}</p>
                    @if($order->po_number)<p class="text-xs text-muted">PO number: <strong class="text-ink break-all">{{ $order->po_number }}</strong></p>@endif
                </div>
            </header>
            <div class="grid grid-cols-2 gap-6 py-6 text-sm">
                <div>
                    <h2 class="text-xs font-bold text-muted mb-1">Deliver to</h2>
                    <p class="leading-relaxed break-words">{!! nl2br(e($order->shipping_address)) !!}</p>
                </div>
                <div class="space-y-1">
                    <h2 class="text-xs font-bold text-muted mb-1">Delivery</h2>
                    <p>{{ $order->shipping_method ?? 'Standard' }}</p>
                    @if($order->tracking_number)<p>Tracking: <strong>{{ $order->tracking_number }}</strong></p>@endif
                    @if($order->payment_status === 'paid')
                        <p>Already paid</p>
                    @elseif($order->due_on)
                        <p>Paid by invoice: nothing to collect</p>
                    @elseif($order->status !== 'cancelled')
                        <p>To collect in cash: <strong>{{ $order->money($order->amountDue()) }}</strong></p>
                    @endif
                </div>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-muted border-y border-line">
                        <th class="py-2 w-8"><span class="sr-only">Packed</span></th>
                        <th class="py-2">Item</th>
                        <th class="py-2">SKU</th>
                        <th class="py-2 text-right">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr class="border-b border-line break-inside-avoid">
                            <td class="py-3"><span class="block w-4 h-4 border border-field rounded-sm"></span></td>
                            <td class="py-3 font-semibold">{{ $item->label() }}@foreach($item->contents() as $part)<span class="block font-normal">{{ $part }}</span>@endforeach</td>
                            <td class="py-3 font-mono text-xs">{{ $item->variant?->sku ?: $item->product?->sku }}</td>
                            <td class="py-3 text-right font-bold">{{ $item->qty }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endforeach
</body>
</html>
