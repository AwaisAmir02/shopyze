@extends('layouts.client')

@section('title', 'Customer Segments')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.customers.index') }}" class="text-xs font-semibold text-muted hover:text-ink inline-flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Customers
        </a>
        <h1 class="text-2xl font-bold text-ink">Segments</h1>
        <p class="text-sm text-muted">Groups of customers, always up to date. To make one, filter the customers list and save the filters.</p>
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($segments as $segment)
            <div class="px-6 py-4 flex flex-wrap items-center gap-x-4 gap-y-3">
                <div class="flex-1 min-w-56">
                    <a href="{{ route('client.customers.index', ['segment' => $segment->id]) }}" class="font-semibold text-ink hover:text-accent-text break-words">{{ $segment->name }}</a>
                    <p class="text-xs text-muted mt-0.5">{{ $segment->filters()->describe() }}</p>
                </div>
                @php($count = $segment->customers()->count())
                <span class="text-sm text-muted whitespace-nowrap">{{ $count }} {{ Str::plural('customer', $count) }}</span>
                <a href="{{ route('client.customers.export', ['segment' => $segment->id]) }}" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Export CSV</a>
                <form action="{{ route('client.customers.segments.destroy', $segment) }}" method="POST" onsubmit="return confirm('Delete this segment? The customers stay.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Delete</button>
                </form>
            </div>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">No segments yet.</p>
        @endforelse
    </div>
</div>
@endsection
