@extends('layouts.admin')

@section('title', 'Add New Tenant')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('admin.tenants.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Tenants
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Provision Tenant Store</h1>
        <p class="text-sm text-slate-500">Configure a brand new tenant store. This will automatically set up the store subdomain, assign their subscription plan, and create the primary client owner account.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
        <form action="{{ route('admin.tenants.store') }}" method="POST" class="space-y-6">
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

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Store Name -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Store Name</label>
                    <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="e.g. My Apparel Shop"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Subdomain slug -->
                <div>
                    <label for="slug" class="block text-sm font-semibold text-slate-700">Subdomain Prefix</label>
                    <div class="mt-1 flex rounded-md shadow-sm">
                        <input type="text" name="slug" id="slug" required value="{{ old('slug') }}" placeholder="e.g. my-apparel"
                            class="flex-1 block w-full px-3.5 py-2 border border-slate-200 rounded-l-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                        <span class="inline-flex items-center px-3 rounded-r-lg border border-l-0 border-slate-200 bg-slate-50 text-slate-500 text-sm">
                            .{{ \App\Support\TenantUrl::centralDomain() }}
                        </span>
                    </div>
                </div>

                <!-- Subscription Plan -->
                <div>
                    <label for="plan_id" class="block text-sm font-semibold text-slate-700">Subscription Plan</label>
                    <select name="plan_id" id="plan_id" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        <option value="">Choose a plan</option>
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ old('plan_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} (${{ $p->price }}/mo)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Optional custom domain -->
                <div class="sm:col-span-2">
                    <label for="custom_domain" class="block text-sm font-semibold text-slate-700">Custom Domain <span class="font-normal text-slate-400">(optional)</span></label>
                    <input type="text" name="custom_domain" id="custom_domain" value="{{ old('custom_domain') }}" placeholder="e.g. shop.mystore.com"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                    <p class="text-xs text-slate-400 mt-1">
                        Needs a plan that includes custom domains. It's added as <strong>pending</strong> and only goes live after the
                        owner adds a DNS TXT record and it's verified; the store's subdomain works immediately.
                    </p>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 space-y-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Owner Credentials</h3>
                    <p class="text-xs text-slate-500">The primary user details for managing this specific storefront.</p>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Owner Name -->
                    <div>
                        <label for="owner_name" class="block text-sm font-semibold text-slate-700">Full Name</label>
                        <input type="text" name="owner_name" id="owner_name" required value="{{ old('owner_name') }}" placeholder="e.g. John Doe"
                            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                    </div>

                    <!-- Owner Email -->
                    <div>
                        <label for="owner_email" class="block text-sm font-semibold text-slate-700">Email Address</label>
                        <input type="email" name="owner_email" id="owner_email" required value="{{ old('owner_email') }}" placeholder="e.g. john@domain.com"
                            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                    </div>

                    <!-- Password -->
                    <div class="sm:col-span-2">
                        <label for="owner_password" class="block text-sm font-semibold text-slate-700">Initial Password</label>
                        <input type="password" name="owner_password" id="owner_password" required placeholder="Minimum 8 characters"
                            class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.tenants.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Provision Store
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
