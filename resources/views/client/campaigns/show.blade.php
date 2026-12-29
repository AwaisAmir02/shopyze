@extends('layouts.client')

@section('title', $campaign->subject)

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.campaigns.index') }}" class="text-xs font-semibold text-muted hover:text-ink">← Back to Campaigns</a>
        <h1 class="text-2xl font-bold text-ink mt-1 break-words">{{ $campaign->subject }}</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 bg-white border border-line rounded-2xl overflow-hidden">
            <p class="px-6 py-3 border-b border-line text-xs text-muted">From <strong class="text-ink">{{ app('tenant')->name }}</strong> · Subject: <strong class="text-ink break-words">{{ $campaign->subject }}</strong></p>
            <iframe title="Preview of the email" sandbox srcdoc="{{ $preview }}" class="w-full h-[34rem] bg-white"></iframe>
        </div>

        <div class="bg-white border border-line rounded-2xl p-6 space-y-4 text-sm text-muted">
            @include('client.campaigns.status')
            @if($campaign->isSent())
                <p>To: <strong class="text-ink">{{ $campaign->audienceName() }}</strong><br>On {{ $campaign->sent_at->format('M d, Y H:i') }}</p>
            @else
                <p>To: <strong class="text-ink">{{ $campaign->audienceName() }}</strong><br>
                    @if($campaign->lostSegment())
                        Edit the campaign to choose who gets it.
                    @else
                        <strong class="text-ink">{{ number_format($recipients) }}</strong> {{ Str::plural('customer', $recipients) }} now, without those who unsubscribed.
                    @endif
                </p>
                <div class="space-y-2">
                    @if($recipients)
                        <form action="{{ route('client.campaigns.send', $campaign) }}" method="POST" onsubmit="return confirm(@js('Send this email to ' . number_format($recipients) . ' ' . Str::plural('customer', $recipients) . ' now? It can’t be taken back.'))">
                            @csrf
                            <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-lg">Send to {{ number_format($recipients) }} {{ Str::plural('customer', $recipients) }}</button>
                        </form>
                    @endif
                    <form action="{{ route('client.campaigns.test', $campaign) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface">Send a test to {{ auth('client')->user()->email }}</button>
                    </form>
                    <a href="{{ route('client.campaigns.edit', $campaign) }}" class="block w-full py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface text-center">Edit</a>
                </div>
                <p class="text-xs">Only write to people who bought from you or asked for it. You can send {{ \App\Models\MarketingCampaign::MAX_PER_DAY }} campaigns in 24 hours.</p>
                <form action="{{ route('client.campaigns.destroy', $campaign) }}" method="POST" onsubmit="return confirm('Delete this draft?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">Delete draft</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
