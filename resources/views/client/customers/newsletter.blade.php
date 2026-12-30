@extends('layouts.client')

@section('title', 'Newsletter Subscribers')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex-1 min-w-60">
            <h1 class="text-2xl font-bold text-ink">Newsletter Subscribers</h1>
            <p class="text-sm text-muted">Who left their email in the newsletter form of your storefront. Campaigns go to your customers, not to this list: export it to write to them with another program.</p>
        </div>
        <a href="{{ route('client.customers.newsletter.export', array_filter(['search' => $search])) }}" class="px-4 py-2 bg-white border border-line hover:bg-surface text-ink text-sm font-semibold rounded-xl">Export CSV</a>
    </div>
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <form method="GET" class="p-4 border-b border-line">
            <input type="search" name="search" value="{{ $search }}" aria-label="Find an email" placeholder="Find an email…" class="w-full px-3 py-2 border border-field rounded-lg text-sm">
        </form>
        <ul class="divide-y divide-line">
            @forelse($subscribers as $subscriber)
                <li class="px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                    <span class="min-w-0 text-sm font-semibold text-ink break-all">{{ $subscriber->email }}
                        <span class="block text-xs font-normal text-muted">{{ $subscriber->created_at?->format('M j, Y') }}{{ $subscriber->has_left ? ' · has unsubscribed from your emails since' : '' }}</span>
                    </span>
                    <form action="{{ route('client.customers.newsletter.destroy', $subscriber) }}" method="POST" onsubmit="return confirm('Remove this email from the list?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Remove {{ $subscriber->email }}" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Remove</button>
                    </form>
                </li>
            @empty
                <li class="px-6 py-12 text-center text-sm text-muted">{{ $search === '' ? 'Nobody has signed up yet.' : 'Nothing found.' }}</li>
            @endforelse
        </ul>
        @if($subscribers->hasPages())<div class="px-6 py-4 border-t border-line bg-surface">{{ $subscribers->links() }}</div>@endif
    </div>
</div>
@endsection
