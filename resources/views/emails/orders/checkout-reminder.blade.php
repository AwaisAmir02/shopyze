<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 24px;">{{ $tenant->name }}</h1>
        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <h2 style="font-size:16px; margin:0 0 8px;">You left something in your bag</h2>
            <p style="font-size:13px; color:#5c655e; margin:0 0 16px;">You can still finish your order. Prices and stock may have changed since.</p>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                @foreach($lines as $line)
                    <tr>
                        <td style="padding:8px 0; border-bottom:1px solid #eceee7;">{{ $line['name'] }} <span style="color:#5c655e;">&times; {{ $line['qty'] }}</span></td>
                        <td style="padding:8px 0; border-bottom:1px solid #eceee7; text-align:right;">{{ $line['price'] }}</td>
                    </tr>
                @endforeach
            </table>
            <a href="{{ $url }}" style="display:inline-block; margin-top:20px; padding:10px 20px; background:#1c211d; color:#ffffff; text-decoration:none; border-radius:8px; font-size:13px; font-weight:bold;">Back to my bag</a>
        </div>
        <p style="font-size:11px; color:#5c655e; margin-top:24px;">You get this email because this address was entered at checkout on {{ $tenant->name }}. If you don't want to order, you can ignore it.</p>
    </div>
</body>
</html>
