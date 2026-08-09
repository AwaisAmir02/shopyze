@extends('layouts.admin')

@section('title', 'Support Tickets')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Support Tickets</h1>
        <p class="text-sm text-slate-500">Tickets raised by tenants across the platform.</p>
    </div>

    <div class="bg-white p-4 border border-slate-100 rounded-2xl shadow-sm">
        <form action="{{ route('admin.support.index') }}" method="GET" class="flex gap-3">
            <select name="status" class="px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent bg-white">
                <option value="">All Statuses</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition-colors">
                Filter
            </button>
        </form>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Subject</th>
                        <th class="px-6 py-4">Tenant</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Raised</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                    @forelse($tickets as $ticket)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 font-semibold text-slate-800">{{ $ticket->subject }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $ticket->tenant?->name ?? '—' }}</td>
                            <td class="px-6 py-4">
                                @if($ticket->status === 'open')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Open</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">Closed</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-500">{{ $ticket->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.support.show', $ticket) }}" class="inline-flex px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">No support tickets found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tickets->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
