@extends('layouts.admin')

@section('title', 'Ticket: ' . $ticket->subject)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('admin.support.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Tickets
        </a>
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold text-slate-900">{{ $ticket->subject }}</h1>
                    @if($ticket->status === 'open')
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Open</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">Closed</span>
                    @endif
                </div>
                <p class="text-sm text-slate-500">{{ $ticket->tenant?->name ?? 'Unknown tenant' }} · Raised {{ $ticket->created_at->format('M d, Y \a\t H:i') }}</p>
            </div>
            <form action="{{ route('admin.support.status', $ticket) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="{{ $ticket->status === 'open' ? 'closed' : 'open' }}">
                <button type="submit" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Mark as {{ $ticket->status === 'open' ? 'Closed' : 'Open' }}
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden divide-y divide-slate-100">
        <div class="p-6">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-xs font-bold text-slate-900">{{ $ticket->tenant?->name ?? 'Tenant' }}</span>
                <span class="text-[10px] text-slate-400">{{ $ticket->created_at->format('M d, Y H:i') }}</span>
            </div>
            <p class="text-sm text-slate-700 whitespace-pre-line">{{ $ticket->message }}</p>
        </div>

        @foreach($ticket->replies as $reply)
            <div class="p-6 {{ $reply->author_type === \App\Models\Admin::class ? 'bg-indigo-50/40' : '' }}">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-xs font-bold text-slate-900">{{ $reply->author_type === \App\Models\Admin::class ? 'GetShopyze Support (You)' : ($ticket->tenant?->name ?? 'Tenant') }}</span>
                    <span class="text-[10px] text-slate-400">{{ $reply->created_at->format('M d, Y H:i') }}</span>
                </div>
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $reply->body }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6">
        <form action="{{ route('admin.support.reply', $ticket) }}" method="POST" class="space-y-4">
            @csrf
            <label for="body" class="block text-sm font-semibold text-slate-700">Reply</label>
            <textarea name="body" id="body" required rows="4" placeholder="Type your reply..."
                class="block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm"></textarea>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Send Reply
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
