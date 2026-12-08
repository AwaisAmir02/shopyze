@extends('layouts.admin')

@section('title', 'Edit Tenant')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('admin.tenants.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Tenants
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Manage Tenant: {{ $tenant->name }}</h1>
        <p class="text-sm text-slate-500">Modify store information and status, and manage the domains the store answers on.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
        <form action="{{ route('admin.tenants.update', $tenant) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            @if ($errors->default->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->default->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Store Name -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Store Name</label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $tenant->name) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Subdomain slug (Read Only) -->
                <div>
                    <label class="block text-sm font-semibold text-slate-400">Subdomain Prefix (Immutable)</label>
                    <div class="mt-1 flex rounded-md shadow-sm">
                        <input type="text" disabled value="{{ $tenant->slug }}"
                            class="flex-1 block w-full px-3.5 py-2 border border-slate-200 rounded-l-lg bg-slate-50 text-slate-400 text-sm">
                        <span class="inline-flex items-center px-3 rounded-r-lg border border-l-0 border-slate-200 bg-slate-100 text-slate-400 text-sm">
                            .{{ \App\Support\TenantUrl::centralDomain() }}
                        </span>
                    </div>
                </div>

                <!-- Subscription Plan -->
                <div>
                    <label for="plan_id" class="block text-sm font-semibold text-slate-700">Subscription Plan</label>
                    <select name="plan_id" id="plan_id" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ old('plan_id', $tenant->plan_id) == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} (${{ $p->price }}/mo)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-700">Account Status</label>
                    <select name="status" id="status" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        <option value="active" {{ old('status', $tenant->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ old('status', $tenant->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.tenants.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
    <!-- Domains -->
    @php
        $domains = $tenant->domains->sortBy(fn ($d) => [$d->isCustom() ? 1 : 0, $d->id]);
        $planAllowsCustom = (bool) optional($tenant->plan)->custom_domain_allowed;
    @endphp
    <div id="domains" class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-base font-bold text-slate-900">Domains</h2>
            <p class="text-xs text-slate-500">
                A custom domain only routes to this store after its owner proves control of the domain's DNS with a TXT record.
                To replace a domain, add the new one, verify it, then remove the old one.
            </p>
        </div>

        <ul class="divide-y divide-slate-100 border border-slate-100 rounded-xl">
            @foreach($domains as $d)
                <li class="p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            @if($d->isVerified())
                                <a href="{{ \App\Support\TenantUrl::toHost($d->domain) }}" target="_blank" class="font-semibold text-indigo-600 hover:underline break-all">{{ $d->domain }}</a>
                            @else
                                <span class="font-semibold text-slate-800 break-all">{{ $d->domain }}</span>
                            @endif
                            <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 rounded">{{ $d->isCustom() ? 'CUSTOM' : 'PLATFORM SUBDOMAIN' }}</span>
                            @include('partials.domains.status-badge', ['domain' => $d])
                        </div>
                        @if($d->isCustom())
                            <div class="flex items-center gap-2">
                                @unless($d->isVerified())
                                    <form action="{{ route('admin.tenants.domains.verify', [$tenant, $d]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                                            {{ $d->last_checked_at ? 'Re-check verification' : 'Verify Domain' }}
                                        </button>
                                    </form>
                                @endunless
                                <form action="{{ route('admin.tenants.domains.destroy', [$tenant, $d]) }}" method="POST"
                                      onsubmit="return confirm('Remove {{ $d->domain }}? It will stop routing to this store.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold rounded-lg transition-colors">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                    @if($d->isCustom() && ! $d->isVerified())
                        @include('partials.domains.txt-instructions', ['domain' => $d])
                    @elseif($d->isCustom())
                        <p class="mt-2 text-xs text-slate-500">
                            Verified {{ $d->verified_at->toDayDateTimeString() }}. Also make sure the domain is added in the hosting panel with SSL (see DEPLOYMENT.md).
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>

        <form action="{{ route('admin.tenants.domains.store', $tenant) }}" method="POST" class="space-y-2">
            @csrf
            <label for="custom_domain" class="block text-sm font-semibold text-slate-700">Add a custom domain</label>
            <div class="flex gap-2">
                <input type="text" name="custom_domain" id="custom_domain" value="{{ old('custom_domain') }}" placeholder="e.g. shop.mystore.com"
                    @disabled(! $planAllowsCustom)
                    class="flex-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm disabled:bg-slate-50">
                <button type="submit" @disabled(! $planAllowsCustom)
                    class="px-4 py-2 bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Add Domain
                </button>
            </div>
            @if($errors->domain->any())
                <p class="text-xs text-rose-600">{{ $errors->domain->first('custom_domain') }}</p>
            @endif
            <p class="text-xs text-slate-400">
                @if($planAllowsCustom)
                    The domain is added as pending. You'll get a TXT record for the store owner to create.
                @else
                    The {{ optional($tenant->plan)->name ?? 'current' }} plan does not include custom domains. Change the plan above first.
                @endif
            </p>
        </form>
    </div>
</div>
@endsection
