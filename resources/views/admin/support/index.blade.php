@extends('layouts.admin')

@section('title', 'Support Tickets')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Support Tickets</h1>
        <p class="text-sm text-muted">Tickets raised by tenants across the platform.</p>
    </div>

    <div class="bg-white p-4 border border-line rounded-2xl">
        <form action="{{ route('admin.support.index') }}" method="GET" class="flex gap-3">
            <select name="status" class="px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent bg-white">
                <option value="">All Statuses</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-ink-soft hover:bg-ink text-white text-sm font-bold rounded-xl transition-colors">
                Filter
            </button>
        </form>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Subject</th>
                        <th class="px-6 py-4">Tenant</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Raised</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($tickets as $ticket)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-semibold text-ink">{{ $ticket->subject }}</td>
                            <td class="px-6 py-4 text-muted">{{ $ticket->tenant?->name ?? '—' }}</td>
                            <td class="px-6 py-4">
                                @if($ticket->status === 'open')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Open</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-muted border border-line">Closed</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-muted">{{ $ticket->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.support.show', $ticket) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-muted">No support tickets found.</td>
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
