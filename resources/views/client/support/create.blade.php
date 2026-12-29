@extends('layouts.client')

@section('title', 'New Support Ticket')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.support.index') }}" class="text-xs font-semibold text-muted hover:text-muted transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Tickets
        </a>
        <h1 class="text-2xl font-bold text-ink">New Support Ticket</h1>
        <p class="text-sm text-muted">Describe what you need help with and GetShopyze will respond.</p>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.support.store') }}" method="POST" class="space-y-6">
            @csrf

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="subject" class="block text-sm font-semibold text-ink">Subject</label>
                <input type="text" name="subject" id="subject" required value="{{ old('subject') }}" placeholder="e.g. Payout question"
                    class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
            </div>

            <div>
                <label for="message" class="block text-sm font-semibold text-ink">Message</label>
                <textarea name="message" id="message" required rows="6" placeholder="Describe the issue..."
                    class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">{{ old('message') }}</textarea>
            </div>

            <div class="pt-4 border-t border-line flex items-center justify-end gap-3">
                <a href="{{ route('client.support.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
                    Submit Ticket
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
