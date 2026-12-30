@extends('layouts.admin')

@section('title', 'Subscriptions')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-ink">Subscriptions</h1>
        <p class="text-sm text-muted">Track and manage SaaS client plan durations, active statuses, and expiration dates.</p>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Tenant Store</th>
                        <th class="px-6 py-4">Current Plan</th>
                        <th class="px-6 py-4">Starts At</th>
                        <th class="px-6 py-4">Ends At</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($subscriptions as $sub)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4 font-semibold text-ink">
                                {{ $sub->tenant->name }}
                                <span class="block text-xs font-normal text-muted mt-0.5">{{ \App\Support\TenantUrl::subdomainFor($sub->tenant->slug) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-ink">{{ $sub->plan->name }}</span>
                                <span class="block text-xs text-muted mt-0.5">{{ implode(' / ', $sub->prices()) }} per {{ $sub->plan->period() }}{{ $sub->discount_percent ? " ({$sub->discount_percent}% off)" : '' }}</span>
                            </td>
                            <td class="px-6 py-4 text-muted">{{ $sub->starts_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4">
                                @if($sub->ends_at->isPast())
                                    <span class="text-rose-600 font-semibold flex items-center gap-1">
                                        {{ $sub->ends_at->format('M d, Y') }}
                                        <span class="text-[10px] bg-rose-50 text-rose-800 border border-rose-100 px-1.5 rounded">PASSED</span>
                                    </span>
                                @else
                                    <span class="text-ink font-medium">{{ $sub->ends_at->format('M d, Y') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($sub->is_trial)
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-accent-soft text-accent-text border border-accent-line">Trial</span>
                                @endif
                                @if($sub->status === 'active')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Active</span>
                                @elseif($sub->status === 'suspended')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Suspended</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Expired</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.subscriptions.edit', $sub) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-muted">No subscription records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($subscriptions->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $subscriptions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
