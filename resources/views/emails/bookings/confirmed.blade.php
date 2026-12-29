<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 24px;">{{ $tenant->name }}</h1>
        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px; font-size:13px;">
            <h2 style="font-size:16px; margin:0 0 16px;">Your appointment is booked</h2>
            <table style="width:100%; border-collapse:collapse;">
                @foreach(array_filter([
                    'Service' => $order->booking->product->name . ' (' . $order->booking->length() . ')',
                    'When' => \App\Support\StoreTime::format($order->booking->starts_at, $tenant) . ' (' . \App\Support\StoreTime::name($tenant) . ')',
                    'With' => $order->booking->staff_name,
                    'Where' => $tenant->footer_address,
                    'Phone' => $tenant->contact_phone,
                    'To pay at your appointment' => $order->payment_status === 'paid' ? null : $order->money($order->total),
                    'Booking number' => $order->order_number,
                ]) as $label => $value)
                    <tr>
                        <td style="padding:6px 12px 6px 0; color:#5c655e; vertical-align:top;">{{ $label }}</td>
                        <td style="padding:6px 0; font-weight:bold;">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
            <p style="color:#5c655e; margin:16px 0 0;">Can't make it? Please tell us{{ $tenant->contact_email || $tenant->contact_phone ? ' at ' . ($tenant->contact_phone ?: $tenant->contact_email) : '' }}, so that someone else can have the time.</p>
        </div>
    </div>
</body>
</html>
