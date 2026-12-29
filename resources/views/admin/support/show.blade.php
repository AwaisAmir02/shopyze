@extends('layouts.admin')

@section('title', 'Ticket: ' . $ticket->subject)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('admin.support.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Tickets
        </a>
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold text-ink">{{ $ticket->subject }}</h1>
                    @if($ticket->status === 'open')
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Open</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-muted border border-line">Closed</span>
                    @endif
                </div>
                <p class="text-sm text-muted">{{ $ticket->tenant?->name ?? 'Unknown tenant' }} · Raised {{ $ticket->created_at->format('M d, Y \a\t H:i') }}</p>
            </div>
            <form action="{{ route('admin.support.status', $ticket) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="{{ $ticket->status === 'open' ? 'closed' : 'open' }}">
                <button type="submit" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">
                    Mark as {{ $ticket->status === 'open' ? 'Closed' : 'Open' }}
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden divide-y divide-line">
        <div class="p-6">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-xs font-bold text-ink">{{ $ticket->tenant?->name ?? 'Tenant' }}</span>
                <span class="text-[10px] text-muted">{{ $ticket->created_at->format('M d, Y H:i') }}</span>
            </div>
            <p class="text-sm text-ink whitespace-pre-line">{{ $ticket->message }}</p>
        </div>

        @foreach($ticket->replies as $reply)
            <div class="p-6 {{ $reply->author_type === \App\Models\Admin::class ? 'bg-accent-soft' : '' }}">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-xs font-bold text-ink">{{ $reply->author_type === \App\Models\Admin::class ? 'GetShopyze Support (You)' : ($ticket->tenant?->name ?? 'Tenant') }}</span>
                    <span class="text-[10px] text-muted">{{ $reply->created_at->format('M d, Y H:i') }}</span>
                </div>
                <p class="text-sm text-ink whitespace-pre-line">{{ $reply->body }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6">
        <form action="{{ route('admin.support.reply', $ticket) }}" method="POST" class="space-y-4">
            @csrf
            <label for="body" class="block text-sm font-semibold text-ink">Reply</label>
            <textarea name="body" id="body" required rows="4" placeholder="Type your reply..."
                class="block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm"></textarea>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Send Reply
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
