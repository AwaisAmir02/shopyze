@extends('layouts.client')

@section('title', 'Abandoned Checkouts')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Abandoned Checkouts</h1>
        <p class="text-sm text-muted">Shoppers who gave their email at checkout and left without ordering, at least an hour ago. They stay here for {{ \App\Models\AbandonedCheckout::KEEP_DAYS }} days. {{ app('tenant')->auto_checkout_reminder ? 'The first reminder goes out by itself after an hour.' : 'You can have the first reminder go out by itself: Settings → General.' }}</p>
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($checkouts as $checkout)
            <div class="px-6 py-5 flex flex-wrap items-start gap-x-6 gap-y-3">
                <div class="flex-1 min-w-60">
                    <p class="text-sm font-semibold text-ink break-all">{{ $checkout->email }}</p>
                    <p class="text-xs text-muted" title="{{ \App\Support\StoreTime::format($checkout->last_active_at, null, 'M d, Y H:i') }}">{{ $checkout->last_active_at->diffForHumans() }}</p>
                    <ul class="mt-2 text-sm text-muted space-y-0.5">
                        @foreach(array_slice($checkout->cart, 0, 5) as $line)
                            <li>{{ $line['qty'] }} × {{ $line['name'] }}{{ $line['variant_name'] ? " ({$line['variant_name']})" : '' }}</li>
                        @endforeach
                        @if(count($checkout->cart) > 5)<li>and {{ count($checkout->cart) - 5 }} more</li>@endif
                    </ul>
                </div>
                <div class="sm:text-right space-y-2">
                    <p class="text-base font-bold text-ink whitespace-nowrap">{{ $checkout->money($checkout->value) }}</p>
                    @if($checkout->recovered_at)
                        <span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Ordered after a reminder</span>
                        @if($checkout->order)<a href="{{ route('client.orders.show', $checkout->order) }}" class="block text-xs font-semibold text-accent-text hover:text-ink">#{{ $checkout->order->order_number }}</a>@endif
                    @else
                        @if($checkout->reminded_at)<p class="text-xs text-muted">Reminded {{ $checkout->reminders }}×, last {{ $checkout->reminded_at->diffForHumans() }}</p>@endif
                        <div class="flex flex-wrap sm:justify-end gap-2">
                            @if($checkout->reminderProblem() === null)
                                <form action="{{ route('client.abandoned.remind', $checkout) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-accent hover:bg-accent-hover text-ink text-xs font-bold rounded-lg">Send reminder</button>
                                </form>
                            @endif
                            <form action="{{ route('client.abandoned.destroy', $checkout) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Remove {{ $checkout->email }} from the list" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Remove</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">Nobody left at checkout.</p>
        @endforelse
        @if($checkouts->hasPages())<div class="px-6 py-4 bg-surface">{{ $checkouts->links() }}</div>@endif
    </div>
</div>
@endsection
