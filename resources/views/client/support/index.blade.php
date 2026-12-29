@extends('layouts.client')

@section('title', 'Support')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Support Tickets</h1>
            <p class="text-sm text-muted">Get help from GetShopyze about your store.</p>
        </div>
        <a href="{{ route('client.support.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            New Ticket
        </a>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Subject</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Raised</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($tickets as $ticket)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-semibold text-ink">{{ $ticket->subject }}</td>
                            <td class="px-6 py-4">
                                @if($ticket->status === 'open')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Open</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-muted border border-line">Closed</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-muted">{{ $ticket->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('client.support.show', $ticket) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-muted">No support tickets yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tickets->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
