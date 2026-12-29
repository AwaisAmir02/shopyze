@extends('layouts.client')

@section('title', 'Campaigns')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink">Campaigns</h1>
            <p class="text-sm text-muted">Emails with news and offers to all your customers, or to a segment of them.</p>
        </div>
        <a href="{{ route('client.campaigns.create') }}" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Write a campaign</a>
    </div>

    <div class="bg-white border border-line rounded-2xl divide-y divide-line">
        @forelse($campaigns as $campaign)
            <a href="{{ route('client.campaigns.show', $campaign) }}" class="px-6 py-4 flex flex-wrap items-center gap-x-6 gap-y-2 hover:bg-surface">
                <span class="flex-1 min-w-48">
                    <span class="block text-sm font-semibold text-ink break-words">{{ $campaign->subject }}</span>
                    <span class="block text-xs text-muted">{{ $campaign->audienceName() }} · {{ $campaign->sent_at ? 'sent ' . $campaign->sent_at->format('M d, Y H:i') : 'changed ' . $campaign->updated_at->diffForHumans() }}</span>
                </span>
                @include('client.campaigns.status')
            </a>
        @empty
            <p class="px-6 py-12 text-center text-sm text-muted">No campaigns yet.</p>
        @endforelse
        @if($campaigns->hasPages())<div class="px-6 py-4 bg-surface">{{ $campaigns->links() }}</div>@endif
    </div>
</div>
@endsection
