@extends('layouts.client')

@section('title', 'Deliveries')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex-1 min-w-60">
            <h1 class="text-2xl font-bold text-ink">Deliveries</h1>
            <p class="text-sm text-muted">What was sent to your address in the last {{ \App\Models\WebhookDelivery::KEPT_DAYS }} days. If it doesn't answer, we try again after a minute, ten minutes, an hour and six hours.</p>
        </div>
        <form action="{{ route('client.plugins.webhook.deliveries.test') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Send a test</button>
        </form>
    </div>
    @include('client.plugins._tabs')

    <ul class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($deliveries as $delivery)
            <li class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-2">
                <div class="flex-1 min-w-48">
                    <p class="text-sm font-semibold text-ink break-words">{{ $delivery->event }}{{ $delivery->about ? " · {$delivery->about}" : '' }}</p>
                    <p class="text-xs text-muted">{{ \App\Support\StoreTime::format($delivery->created_at) }} · {{ $delivery->attempts }} {{ Str::plural('try', $delivery->attempts) }} · ID {{ $delivery->id }}</p>
                    @if($delivery->error)<p class="mt-1 text-xs text-rose-700">{{ $delivery->error }}</p>@endif
                </div>
                @php
                    [$label, $color] = match (true) {
                        $delivery->delivered_at !== null => ["Delivered ({$delivery->status_code})", 'bg-emerald-50 text-emerald-700'],
                        $delivery->failed_at !== null => ['Failed', 'bg-rose-50 text-rose-700'],
                        default => [$delivery->attempts ? 'Will try again' : 'Waiting', 'bg-surface text-muted'],
                    };
                @endphp
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $color }}">{{ $label }}</span>
            </li>
        @empty
            <li class="p-10 text-center text-sm text-muted">Nothing was sent yet.</li>
        @endforelse
        @if($deliveries->hasPages())<li class="px-6 py-4 bg-surface">{{ $deliveries->links() }}</li>@endif
    </ul>
</div>
@endsection
