@extends('layouts.client')

@section('title', 'Draft Orders')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('client.orders.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Orders</a>
            <h1 class="text-2xl font-bold text-ink mt-1">Draft Orders</h1>
            <p class="text-sm text-muted">Orders you are putting together for a customer. They take no stock yet.</p>
        </div>
        <a href="{{ route('client.orders.drafts.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Create order</a>
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($drafts as $draft)
            <a href="{{ route('client.orders.drafts.edit', $draft) }}" class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-1 hover:bg-surface">
                <span class="flex-1 min-w-48">
                    <span class="block text-sm font-semibold text-ink">{{ $draft->name }}</span>
                    <span class="block text-xs text-muted break-all">{{ $draft->email }}</span>
                </span>
                <span class="text-xs text-muted">{{ array_sum(array_column($draft->cart, 'qty')) }} items · {{ $draft->updated_at->diffForHumans() }}</span>
                <span class="text-sm font-bold text-ink whitespace-nowrap">{{ $draft->money($draft->total) }}</span>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-ink border border-line">Draft</span>
            </a>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">No drafts.</p>
        @endforelse
        @if($drafts->hasPages())<div class="px-6 py-4 bg-surface">{{ $drafts->links() }}</div>@endif
    </div>
</div>
@endsection
