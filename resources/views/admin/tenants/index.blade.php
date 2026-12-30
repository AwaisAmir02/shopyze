@extends('layouts.admin')

@section('title', 'Manage Tenants')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Tenant Stores</h1>
            <p class="text-sm text-muted">Manage all registered stores, domains, and subscriptions on the platform.</p>
        </div>
        <a href="{{ route('admin.tenants.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors shrink-0">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add New Tenant
        </a>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 border border-line rounded-2xl flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
        <form action="{{ route('admin.tenants.index') }}" method="GET" class="w-full flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input type="text" name="search" placeholder="Search by name, slug, email..." value="{{ request('search') }}"
                    class="w-full pl-10 pr-4 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent">
                <span class="absolute left-3 top-2.5 text-muted">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </span>
            </div>
            <div class="w-full sm:w-48">
                <select name="status" class="w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-ink-soft hover:bg-ink text-white text-sm font-bold rounded-xl transition-colors">
                Apply Filters
            </button>
            @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('admin.tenants.index') }}" class="px-4 py-2 bg-surface hover:bg-line text-ink text-sm font-semibold rounded-lg transition-colors flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Tenants Table -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Store details</th>
                        <th class="px-6 py-4">Owner details</th>
                        <th class="px-6 py-4">Plan & Subscription</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($tenants as $t)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-bold text-ink block">{{ $t->name }}</span>
                                @if($t->organization)
                                    <span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-accent-soft text-accent-text border border-accent-line">Organization: {{ $t->organization->name }}{{ $t->organization->primary_tenant_id === $t->id ? ' (first store)' : '' }}</span>
                                @endif
                                <div class="space-y-0.5 mt-1 text-xs text-muted">
                                    @foreach($t->domains as $d)
                                        <a href="{{ \App\Support\TenantUrl::toHost($d->domain) }}" target="_blank" class="hover:underline flex items-center gap-1 text-accent-text font-medium">
                                            <span>{{ $d->domain }}</span>
                                            <span class="text-[10px] bg-surface text-muted px-1.5 rounded">{{ strtoupper($d->type) }}</span>
                                            @unless($d->isVerified())
                                                <span class="text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-100 px-1.5 rounded">PENDING VERIFICATION</span>
                                            @endunless
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium block text-ink">{{ $t->owner_name }}</span>
                                <span class="text-xs text-muted block mt-0.5">{{ $t->owner_email }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-semibold text-accent-text bg-accent-soft border border-accent-line px-2.5 py-0.5 rounded-md text-xs">{{ $t->plan->name }}</span>
                                <span class="block text-xs text-muted mt-1">Created {{ $t->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                @if($t->status === 'active')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-800 border border-emerald-100">Active</span>
                                @elseif($t->status === 'suspended')
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-100">Suspended</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 border border-rose-100">Expired</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.tenants.edit', $t) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    Edit
                                </a>
                                <form action="{{ route('admin.tenants.destroy', $t) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this tenant store? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-muted">No tenants matching search filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
