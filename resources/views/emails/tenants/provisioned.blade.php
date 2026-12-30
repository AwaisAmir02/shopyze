<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 24px;">Welcome to GetShopyze</h1>

        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px;">
            <h2 style="font-size:16px; margin:0 0 12px;">Your store "{{ $tenant->name }}" is live</h2>
            <p style="font-size:13px; color:#5c655e; margin:0 0 20px;">
                Hi {{ $owner->name }}, your store has been provisioned and is ready to manage.
            </p>

            <a href="{{ $loginUrl }}" style="display:inline-block; padding:10px 20px; background:#1f6f5c; color:#ffffff; text-decoration:none; border-radius:8px; font-size:13px; font-weight:bold;">
                Go to your Store Admin
            </a>

            <p style="font-size:12px; color:#5c655e; margin-top:20px;">
                Your store's address is <strong>{{ \App\Support\TenantUrl::primaryHost($tenant) }}</strong>. You can change it under Settings, Store address.
            </p>
            <p style="font-size:12px; color:#5c655e; margin-top:12px;">
                Log in with <strong>{{ $owner->email }}</strong> and {{ $tenant->organization_id ? 'the same password as in your other stores' : 'the password you set during signup' }}.
            </p>
        </div>

        <p style="font-size:11px; color:#9aa398; margin-top:24px;">This is an automated message from GetShopyze.</p>
    </div>
</body>
</html>
