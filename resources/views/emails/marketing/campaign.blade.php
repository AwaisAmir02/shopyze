<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 24px;">{{ $tenant->name }}</h1>
        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px; font-size:14px; line-height:1.6;">
            {!! $body !!}
        </div>
        <p style="font-size:11px; color:#5c655e; margin-top:24px;">
            You get this email because you are a customer of {{ $tenant->name }}.{{ $tenant->footer_address ? ' ' . $tenant->footer_address . '.' : '' }}
            <a href="{{ $unsubscribeUrl ?? '#' }}" style="color:#5c655e;">Unsubscribe</a>
        </p>
    </div>
</body>
</html>
