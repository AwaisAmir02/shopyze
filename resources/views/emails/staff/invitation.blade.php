<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 24px;">{{ $storeName }}</h1>
        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <p style="font-size:14px; margin:0 0 12px;">Hi {{ $staffName }},</p>
            <p style="font-size:14px; margin:0 0 20px;">{{ $inviterName }} invited you to help run the store {{ $storeName }}. Choose a password to open the store's admin.</p>
            <a href="{{ $url }}" style="display:inline-block; padding:10px 20px; background:#1c211d; color:#ffffff; text-decoration:none; border-radius:8px; font-size:13px; font-weight:bold;">Choose a password</a>
            <p style="font-size:12px; color:#5c655e; margin:20px 0 0;">The link works once and for {{ \App\Models\ClientUser::INVITE_DAYS }} days. If you don't know this store, you can ignore this email.</p>
        </div>
    </div>
</body>
</html>
