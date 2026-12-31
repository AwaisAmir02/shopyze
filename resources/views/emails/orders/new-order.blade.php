<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 4px;">{{ $tenant->name }}</h1>
        <p style="font-size:13px; color:#5c655e; margin:0 0 24px;">You have a new order</p>

        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                @foreach(['Order' => '#' . $order->order_number, 'Amount' => $order->money($order->total), 'Customer' => $order->customer?->name ?? 'Walk-in customer'] as $label => $value)
                    <tr>
                        <td style="padding:4px 0; color:#5c655e;">{{ $label }}</td>
                        <td style="padding:4px 0; text-align:right; font-weight:bold;">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
        </div>

        <p style="font-size:11px; color:#5c655e; margin-top:24px;">You find it under Orders in the dashboard of your store.</p>
    </div>
</body>
</html>
