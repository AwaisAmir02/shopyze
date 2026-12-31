@php $status ??= $order->status; @endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 4px;">{{ $tenant->name }}</h1>
        <p style="font-size:13px; color:#5c655e; margin:0 0 24px;">Order status update</p>

        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <h2 style="font-size:16px; margin:0 0 12px;">Order #{{ $order->order_number }}</h2>
            <p style="font-size:13px; color:#1c211d; margin:0 0 4px;">
                Status changed from <strong>{{ ucfirst($previousStatus) }}</strong> to <strong>{{ ucfirst($status) }}</strong>.
            </p>
            @if($status === 'cancelled' && $order->payment_method === \App\Models\Order::ONLINE && $order->payment_status !== 'paid')
                <p style="font-size:13px; color:#1c211d; margin:12px 0 0;">It was not paid online, so you have not been charged.</p>
            @endif
            @if($order->booking)
                <p style="font-size:13px; color:#1c211d; margin:12px 0 0;">Your appointment: <strong>{{ $order->booking->product->name }}, {{ \App\Support\StoreTime::format($order->booking->starts_at, $tenant) }}</strong> with {{ $order->booking->staff_name }}</p>
            @endif
            @if($order->tracking_number)
                <p style="font-size:13px; color:#1c211d; margin:12px 0 0;">Tracking number: <strong>{{ $order->tracking_number }}</strong></p>
            @endif
            <p style="font-size:13px; color:#5c655e; margin:16px 0 0;">
                Order total: <strong>{{ $order->money($order->total) }}</strong>
            </p>
        </div>

        <p style="font-size:11px; color:#9aa398; margin-top:24px;">This is an automated update from {{ $tenant->name }}.</p>
    </div>
</body>
</html>
