<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 24px;">{{ $tenant->name }}</h1>
        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <h2 style="font-size:16px; margin:0 0 8px;">How do you like it, {{ $order->customer->name }}?</h2>
            <p style="font-size:13px; color:#5c655e; margin:0 0 16px;">Your review helps others to choose. It takes a minute, and you need no account.</p>
            @foreach($items as $name)
                <p style="font-size:14px; margin:0 0 4px;"><strong>{{ $name }}</strong></p>
            @endforeach
            <a href="{{ $url }}" style="display:inline-block; margin-top:20px; padding:10px 20px; background:#1c211d; color:#ffffff; text-decoration:none; border-radius:8px; font-size:13px; font-weight:bold;">Write a review</a>
        </div>
        <p style="font-size:11px; color:#5c655e; margin-top:24px;">About your order #{{ $order->order_number }}. <a href="{{ $unsubscribeUrl }}" style="color:#5c655e;">No more emails like this</a></p>
    </div>
</body>
</html>
