@php $store = app('tenant'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #{{ $order->order_number }}</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        body { width: 72mm; margin: 0 auto; padding: 4mm; box-sizing: content-box; font: 12px/1.45 Arial, sans-serif; color: #000; background: #fff; overflow-wrap: anywhere; }
        header, footer { text-align: center; }
        h1 { font-size: 16px; margin: 0 0 1mm; }
        p { margin: 0; }
        table { width: 100%; border-collapse: collapse; margin: 3mm 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; }
        td { padding: 1mm 0; vertical-align: top; }
        td:last-child, dd { text-align: right; white-space: nowrap; padding-left: 2mm; }
        dl { margin: 0 0 3mm; }
        dl div { display: flex; justify-content: space-between; }
        dd { margin: 0; }
        .total { font-size: 15px; font-weight: bold; margin-top: 1mm; }
        button { display: block; margin: 4mm auto; padding: 8px 20px; font: inherit; font-weight: bold; cursor: pointer; }
        @media print { button { display: none; } body { width: auto; padding: 3mm; } }
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">Print</button>
    <header>
        <h1>{{ $store->name }}</h1>
        @foreach(array_filter([$store->footer_address, $store->contact_phone]) as $line)<p>{{ $line }}</p>@endforeach
        <p style="margin-top: 2mm">#{{ $order->order_number }}<br>{{ \App\Support\StoreTime::format($order->created_at, format: 'M j, Y g:i A') }}</p>
        @if($order->customer)<p>{{ $order->customer->name }}</p>@endif
    </header>
    <table>
        @foreach($order->items as $item)
            <tr>
                <td>{{ $item->label() }}<br>@foreach($item->contents() as $part){{ $part }}<br>@endforeach{{ $item->qty }} × {{ $order->money($item->price) }}</td>
                <td>{{ $order->money($item->price * $item->qty) }}</td>
            </tr>
        @endforeach
    </table>
    <dl>
        <div><dt>Subtotal</dt><dd>{{ $order->money($order->subtotal) }}</dd></div>
        @if($order->coupon_discount > 0)<div><dt>Discount</dt><dd>-{{ $order->money($order->coupon_discount) }}</dd></div>@endif
        @if($order->shipping_cost > 0)<div><dt>Delivery</dt><dd>{{ $order->money($order->shipping_cost) }}</dd></div>@endif
        @if($order->tax_cost > 0)<div><dt>Tax</dt><dd>{{ $order->money($order->tax_cost) }}</dd></div>@endif
        <div class="total"><dt>Total</dt><dd>{{ $order->money($order->total) }}</dd></div>
        @if($order->gift_card_amount > 0)<div><dt>Gift card</dt><dd>-{{ $order->money($order->gift_card_amount) }}</dd></div>@endif
        <div><dt>{{ $order->payment_status === 'paid' ? 'Paid' : 'Not paid yet' }}</dt><dd>{{ $order->payment_status === 'paid' ? (\App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? '') : '' }}</dd></div>
        @if($order->refunded_amount + $order->gift_card_refunded > 0)<div><dt>Refunded</dt><dd>{{ $order->money($order->refunded_amount + $order->gift_card_refunded) }}</dd></div>@endif
    </dl>
    <footer><p>Thank you!</p></footer>
    @if($print)<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
