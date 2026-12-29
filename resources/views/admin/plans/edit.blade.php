@extends('layouts.admin')

@section('title', 'Edit Plan')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('admin.plans.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Plans
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Edit Plan: {{ $plan->name }}</h1>
        <p class="text-sm text-slate-500">Update features or limits of the subscription plan tier.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
        <form action="{{ route('admin.plans.update', $plan) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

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
                <!-- Name -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Plan Name</label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $plan->name) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Price -->
                <div>
                    <label for="price" class="block text-sm font-semibold text-slate-700">Price (USD)</label>
                    <input type="number" step="0.01" name="price" id="price" required value="{{ old('price', $plan->price) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Price in rupees -->
                <div>
                    <label for="price_pkr" class="block text-sm font-semibold text-slate-700">Price (PKR)</label>
                    <input type="number" step="0.01" min="0" name="price_pkr" id="price_pkr" value="{{ old('price_pkr', $plan->price_pkr) }}" placeholder="0.00" aria-describedby="price_pkr_help"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                    <p id="price_pkr_help" class="mt-1 text-xs text-slate-500">Leave empty to show only the dollar price on the website.</p>
                </div>

                <!-- Billing Cycle -->
                <div>
                    <label for="billing_cycle" class="block text-sm font-semibold text-slate-700">Billing Cycle</label>
                    <select name="billing_cycle" id="billing_cycle" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        <option value="monthly" {{ old('billing_cycle', $plan->billing_cycle) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ old('billing_cycle', $plan->billing_cycle) === 'yearly' ? 'selected' : '' }}>Yearly</option>
                    </select>
                </div>

                <!-- Max Products -->
                <div>
                    <label for="max_products" class="block text-sm font-semibold text-slate-700">Max Products Limit</label>
                    <input type="number" name="max_products" id="max_products" required value="{{ old('max_products', $plan->max_products) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Custom Domain allowed -->
                <div>
                    <label for="custom_domain_allowed" class="block text-sm font-semibold text-slate-700">Custom Domain Integration</label>
                    <select name="custom_domain_allowed" id="custom_domain_allowed" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        <option value="0" {{ old('custom_domain_allowed', $plan->custom_domain_allowed) == 0 ? 'selected' : '' }}>Disabled (Subdomain Only)</option>
                        <option value="1" {{ old('custom_domain_allowed', $plan->custom_domain_allowed) == 1 ? 'selected' : '' }}>Enabled (Allowed)</option>
                    </select>
                </div>
            </div>

            <!-- Features list section -->
            <div class="pt-6 border-t border-slate-100 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Features List</h3>
                    <p class="text-xs text-slate-500">Extra lines for this plan on the website. The product limit and custom domain are shown automatically, so only add what stores on this plan really get.</p>
                </div>

                <div id="features-container" class="space-y-3">
                    @if($plan->features)
                        @foreach($plan->features as $f)
                            <div class="flex gap-2">
                                <input type="text" name="features[]" value="{{ $f }}"
                                    class="flex-1 px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <button type="button" onclick="this.parentElement.remove()" class="px-3 py-2 bg-slate-100 text-slate-400 hover:text-rose-600 rounded-lg transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        @endforeach
                    @else
                        <div class="flex gap-2">
                            <input type="text" name="features[]" placeholder="Feature bullet line..."
                                class="flex-1 px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <button type="button" onclick="this.parentElement.remove()" class="px-3 py-2 bg-slate-100 text-slate-400 hover:text-rose-600 rounded-lg transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    @endif
                </div>
                
                <button type="button" onclick="addFeatureInput()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add Feature Line
                </button>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.plans.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function addFeatureInput() {
        const container = document.getElementById('features-container');
        const div = document.createElement('div');
        div.className = 'flex gap-2';
        div.innerHTML = `
            <input type="text" name="features[]" placeholder="Feature bullet line..."
                class="flex-1 px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <button type="button" onclick="this.parentElement.remove()" class="px-3 py-2 bg-slate-100 text-slate-400 hover:text-rose-600 rounded-lg transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            </button>
        `;
        container.appendChild(div);
    }
</script>
@endsection
