@extends('layouts.client')

@section('title', 'Bookings')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Bookings</h1>
            <p class="text-sm text-muted">Appointments for your services, in {{ \App\Support\StoreTime::name() }}. Cancel one by cancelling its order.</p>
        </div>
        @if(auth('client')->user()->isOwner())
            <a href="{{ route('client.availability.edit') }}" class="px-4 py-2 border border-line bg-white text-ink text-sm font-semibold rounded-lg hover:bg-surface">Opening hours</a>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @foreach([[false, 'Upcoming'], [true, 'Past']] as [$isPast, $label])
            <a href="{{ route('client.bookings.index', array_filter(['when' => $isPast ? 'past' : null, 'person' => $person ?: null])) }}" @if($past === $isPast) aria-current="page" @endif
                class="px-4 py-2 text-sm font-semibold rounded-xl border {{ $past === $isPast ? 'bg-ink border-ink text-white' : 'bg-white border-line text-ink hover:bg-surface' }}">{{ $label }}</a>
        @endforeach
        @if($people->count() > 1)
            <form action="{{ route('client.bookings.index') }}" method="GET" class="flex gap-2">
                @if($past)<input type="hidden" name="when" value="past">@endif
                <select name="person" aria-label="With" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    <option value="">Everybody</option>
                    @foreach($people as $one)<option value="{{ $one->id }}" @selected($person === $one->id)>{{ $one->name }}</option>@endforeach
                </select>
                <button type="submit" class="px-4 py-2 bg-ink hover:bg-ink-soft text-white text-sm font-bold rounded-xl">Apply</button>
            </form>
        @endif
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($bookings as $booking)
            <a href="{{ route('client.orders.show', $booking->order) }}" class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-2 hover:bg-surface">
                <span class="w-44">
                    <span class="block text-sm font-bold text-ink">{{ \App\Support\StoreTime::format($booking->starts_at, null, 'D, M j, Y') }}</span>
                    <span class="block text-sm text-muted">{{ \App\Support\StoreTime::format($booking->starts_at, null, 'g:i A') }} – {{ \App\Support\StoreTime::format($booking->ends_at, null, 'g:i A') }}</span>
                </span>
                <span class="flex-1 min-w-48">
                    <span class="block text-sm font-semibold text-ink">{{ $booking->product->name }}</span>
                    <span class="block text-xs text-muted">with {{ $booking->staff_name }}</span>
                </span>
                <span class="flex-1 min-w-48">
                    <span class="block text-sm text-ink">{{ $booking->order->customer?->name }}</span>
                    <span class="block text-xs text-muted">{{ $booking->order->phone() }}</span>
                </span>
                @include('client.orders.status', ['order' => $booking->order])
                @include('client.orders.payment-status', ['order' => $booking->order])
            </a>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">{{ $past ? 'No past appointments.' : 'No upcoming appointments. Shoppers book them on the page of a product whose type is Service.' }}</p>
        @endforelse
        @if($bookings->hasPages())<div class="px-6 py-4 bg-surface">{{ $bookings->links() }}</div>@endif
    </div>
</div>
@endsection
