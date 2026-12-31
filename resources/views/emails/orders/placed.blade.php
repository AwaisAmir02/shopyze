<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 4px;">{{ $tenant->name }}</h1>
        <p style="font-size:13px; color:#5c655e; margin:0 0 24px;">{{ ! empty($invoice) ? 'Invoice' : ($order->source === \App\Models\Order::IN_PERSON ? 'Receipt' : 'Order confirmation') }}</p>

        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <h2 style="font-size:16px; margin:0 0 4px;">{{ empty($invoice) ? 'Thanks for your order' : 'Here is your order' }}, {{ $order->customer?->name ?? 'valued customer' }}!</h2>
            <p style="font-size:13px; color:#5c655e; margin:0 0 20px;">
                Order <strong>#{{ $order->order_number }}</strong> was placed on {{ \App\Support\StoreTime::format($order->created_at, $tenant, 'M d, Y \a\t H:i') }}.
            </p>

            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                @foreach($order->items as $item)
                    <tr>
                        <td style="padding:8px 0; border-bottom:1px solid #eceee7;">
                            {{ $item->product->name ?? 'Product' }}
                            @if($item->variant) <span style="color:#5c655e;">({{ $item->variant->name }}: {{ $item->variant->value }})</span> @endif
                            <span style="color:#5c655e;"> &times; {{ $item->qty }}</span>
                            @foreach($item->contents() as $part)<br><span style="color:#5c655e; font-size:12px;">{{ $part }}</span>@endforeach
                        </td>
                        <td style="padding:8px 0; border-bottom:1px solid #eceee7; text-align:right;">{{ $order->money($item->price * $item->qty) }}</td>
                    </tr>
                @endforeach
            </table>

            <table style="width:100%; border-collapse:collapse; font-size:13px; margin-top:12px;">
                <tr><td style="padding:2px 0; color:#5c655e;">Subtotal</td><td style="padding:2px 0; text-align:right;">{{ $order->money($order->subtotal) }}</td></tr>
                @if($order->coupon_discount > 0)
                    <tr><td style="padding:2px 0; color:#5c655e;">Discount</td><td style="padding:2px 0; text-align:right;">-{{ $order->money($order->coupon_discount) }}</td></tr>
                @endif
                @if($order->needsDelivery())
                <tr><td style="padding:2px 0; color:#5c655e;">Shipping ({{ $order->shipping_method ?? 'Standard' }})</td><td style="padding:2px 0; text-align:right;">{{ $order->money($order->shipping_cost) }}</td></tr>
                @endif
                <tr><td style="padding:2px 0; color:#5c655e;">Tax</td><td style="padding:2px 0; text-align:right;">{{ $order->money($order->tax_cost) }}</td></tr>
                <tr><td style="padding:8px 0 0; font-weight:bold; border-top:1px solid #eceee7;">Total</td><td style="padding:8px 0 0; text-align:right; font-weight:bold; border-top:1px solid #eceee7;">{{ $order->money($order->total) }}</td></tr>
                @if($order->gift_card_amount > 0)
                    <tr><td style="padding:2px 0; color:#5c655e;">Paid with your gift card</td><td style="padding:2px 0; text-align:right;">-{{ $order->money($order->gift_card_amount) }}</td></tr>
                @endif
            </table>
            @if($order->payment_status === 'paid' && $order->payment_method === \App\Models\Order::ONLINE)
                <p style="font-size:13px; margin:16px 0 0;">We received your online payment of <strong>{{ $order->money($order->amountDue()) }}</strong>.</p>
            @endif
            @if($order->payment_status === 'pending')
                @if($order->due_on)
                    <p style="font-size:13px; margin:16px 0 0;">On the account of {{ $order->company_name }}: please pay <strong>{{ $order->money($order->amountDue()) }}</strong> by <strong>{{ $order->due_on->format('M j, Y') }}</strong>. Your invoice is under this order in your account.</p>
                @elseif($order->shipping_method === \App\Models\Order::PICKUP)
                    <p style="font-size:13px; margin:16px 0 0;">Please pay <strong>{{ $order->money($order->amountDue()) }}</strong> in cash when you collect your order.</p>
                @else
                    <p style="font-size:13px; margin:16px 0 0;">Cash on Delivery: please have <strong>{{ $order->money($order->amountDue()) }}</strong> ready when your order arrives.</p>
                @endif
            @endif
        </div>

        @if($order->needsDelivery())
        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px; margin-top:16px; font-size:13px;">
            <h2 style="font-size:14px; margin:0 0 8px;">{{ $order->shipping_method === \App\Models\Order::PICKUP ? 'For' : 'Delivering to' }}</h2>
            {!! nl2br(e($order->shipping_address)) !!}
        </div>
        @endif

        <p style="font-size:11px; color:#9aa398; margin-top:24px;">This is an automated confirmation from {{ $tenant->name }}.</p>
    </div>
</body>
</html>
