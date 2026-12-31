@php $status ??= $return->status; @endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0; padding:0; background:#f4f5f1; font-family: -apple-system, Segoe UI, Arial, sans-serif; color:#1c211d;">
    <div style="max-width:560px; margin:0 auto; padding:32px 24px;">
        <h1 style="font-size:20px; margin:0 0 4px;">{{ $tenant->name }}</h1>
        <p style="font-size:13px; color:#5c655e; margin:0 0 24px;">Your return</p>

        <div style="background:#ffffff; border:1px solid #e3e5df; border-radius:12px; padding:24px; font-size:13px;">
            <h2 style="font-size:16px; margin:0 0 12px;">Order #{{ $return->order->order_number }}</h2>
            <p style="margin:0 0 12px;">
                @if($status === 'approved')
                    Your return was <strong>approved</strong>.
                @elseif($status === 'rejected')
                    Your return was <strong>not approved</strong>.
                @elseif($return->refund_amount > 0)
                    Your return is complete. We refunded <strong>{{ $return->order->money($return->refund_amount) }}</strong>.
                @else
                    Your return is complete.
                @endif
            </p>
            <ul style="margin:0; padding-left:18px; color:#5c655e;">
                @foreach($return->lines() as $line)
                    <li>{{ $line['item']->label() }} &times; {{ $line['qty'] }}</li>
                @endforeach
            </ul>
            @if($return->note && $status !== 'refunded')
                <p style="margin:16px 0 0; padding:12px; background:#f4f5f1; border-radius:8px;">{!! nl2br(e($return->note)) !!}</p>
            @endif
        </div>

        <p style="font-size:11px; color:#5c655e; margin-top:24px;">This is an automated update from {{ $tenant->name }}.</p>
    </div>
</body>
</html>
