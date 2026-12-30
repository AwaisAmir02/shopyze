{{-- The invoice of an order, to print or keep as a PDF: for the store and for the customer. --}}
@php $store = app('tenant'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Invoice #{{ $order->order_number }}</title>
    @vite(['resources/css/portal.css'])
    <style>@page { margin: 14mm; }</style>
</head>
<body class="bg-surface print:bg-white font-sans text-ink">
    <div class="print:hidden max-w-3xl mx-auto px-6 pt-6 flex justify-end">
        <button type="button" onclick="window.print()" class="px-5 py-2 bg-ink text-white text-sm font-bold rounded-xl">Print or save as PDF</button>
    </div>
    <main class="max-w-3xl mx-auto my-6 p-6 sm:p-8 bg-white border border-line rounded-2xl print:max-w-none print:m-0 print:p-0 print:border-0 print:rounded-none">
        <header class="flex flex-wrap items-start justify-between gap-6 pb-6 border-b border-line">
            <div class="min-w-0">
                @if($store->logo_path)
                    <img src="{{ $store->logo_path }}" alt="{{ $store->name }}" class="h-10 max-w-48 object-contain object-left">
                @else
                    <p class="text-xl font-bold break-words">{{ $store->name }}</p>
                @endif
                <p class="mt-2 text-xs text-muted">{{ collect([$store->footer_address, $store->contact_phone, $store->contact_email])->filter()->join(' · ') }}</p>
            </div>
            <dl class="text-sm text-right space-y-1">
                <h1 class="text-lg font-bold">Invoice #{{ $order->order_number }}</h1>
                <div><dt class="inline text-muted">Date:</dt> <dd class="inline font-semibold">{{ \App\Support\StoreTime::format($order->created_at, format: 'M j, Y') }}</dd></div>
                @if($order->due_on)<div><dt class="inline text-muted">Due:</dt> <dd class="inline font-bold">{{ $order->due_on->format('M j, Y') }}</dd></div>@endif
                @if($order->po_number)<div><dt class="inline text-muted">PO number:</dt> <dd class="inline font-semibold break-all">{{ $order->po_number }}</dd></div>@endif
            </dl>
        </header>
        <section class="py-6 text-sm">
            <h2 class="text-xs font-bold text-muted mb-1">For</h2>
            @if($order->company_name)<p class="font-bold break-words">{{ $order->company_name }}</p>@endif
            <p class="leading-relaxed break-words">{!! nl2br(e($order->shipping_address)) !!}</p>
        </section>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-muted border-y border-line"><th class="py-2">Item</th><th class="py-2 text-right">Qty</th><th class="py-2 text-right">Price</th><th class="py-2 text-right">Total</th></tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr class="border-b border-line break-inside-avoid">
                        <td class="py-3 font-semibold break-words">{{ $item->label() }}@foreach($item->contents() as $part)<span class="block text-xs font-normal">{{ $part }}</span>@endforeach</td>
                        <td class="py-3 text-right">{{ $item->qty }}</td>
                        <td class="py-3 pl-3 text-right whitespace-nowrap">{{ $order->money($item->price) }}</td>
                        <td class="py-3 pl-3 text-right whitespace-nowrap">{{ $order->money($item->price * $item->qty) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <dl class="ml-auto mt-4 max-w-72 text-sm space-y-1">
            @foreach(array_filter([
                'Subtotal' => $order->subtotal, 'Discount' => -$order->coupon_discount, 'Delivery' => $order->shipping_cost, 'Tax' => $order->tax_cost,
            ], fn ($amount) => $amount != 0) as $label => $amount)
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ $label }}</dt><dd>{{ $order->money($amount) }}</dd></div>
            @endforeach
            <div class="flex justify-between gap-4 pt-2 border-t border-line text-base font-bold"><dt>Total</dt><dd>{{ $order->money($order->total) }}</dd></div>
            @if($order->gift_card_amount > 0)<div class="flex justify-between gap-4"><dt class="text-muted">Gift card</dt><dd>{{ $order->money(-$order->gift_card_amount) }}</dd></div>@endif
            @if($order->refunded_amount + $order->gift_card_refunded > 0)<div class="flex justify-between gap-4"><dt class="text-muted">Refunded</dt><dd>{{ $order->money($order->refunded_amount + $order->gift_card_refunded) }}</dd></div>@endif
        </dl>
        <p class="mt-6 pt-4 border-t border-line text-sm font-semibold">
            @if($order->status === 'cancelled') This order was cancelled.
            @elseif($order->payment_status === 'paid') Paid. Thank you!
            @elseif($order->due_on) Please pay {{ $order->money($order->amountDue()) }} by {{ $order->due_on->format('M j, Y') }}, with the number {{ $order->order_number }}.
            @else To pay: {{ $order->money($order->amountDue()) }}
            @endif
        </p>
    </main>
</body>
</html>
