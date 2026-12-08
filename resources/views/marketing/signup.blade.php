@extends('marketing.layout')

@section('title', 'Set Up Your Store - ' . $plan->name)

@section('content')
<section class="py-12 bg-slate-50 px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto">
        <!-- Breadcrumb / Plan header -->
        <div class="mb-8 flex items-center justify-between border-b border-slate-200 pb-4">
            <div>
                <span class="text-xs text-indigo-600 font-bold uppercase tracking-wider">Step 2 of 2: Create Store</span>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Configure & Launch</h1>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-400">Selected Plan</span>
                <p class="text-sm font-bold text-slate-900">{{ $plan->name }} (${{ number_format($plan->price, 2) }}/{{ $plan->billing_cycle }})</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-xs rounded-r-xl">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('signup.submit', $plan) }}" method="POST" class="space-y-6">
            @csrf

            <!-- Section 1: Store Setup -->
            <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-slate-900">1. Store Details</h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Store Name</label>
                        <input type="text" id="store_name" name="store_name" required value="{{ old('store_name') }}" placeholder="e.g. Vintage Apparel" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Subdomain Slug</label>
                        <div class="flex">
                            <input type="text" id="slug" name="slug" required value="{{ old('slug') }}" placeholder="vintage-apparel" class="flex-1 px-3 py-2 border border-slate-200 rounded-l-lg text-xs font-mono">
                            <span class="inline-flex items-center px-3 py-2 border border-l-0 border-slate-200 rounded-r-lg bg-slate-50 text-slate-400 text-xs font-mono">.{{ \App\Support\TenantUrl::centralDomain() }}</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">This will be your permanent store URL.</p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Owner Credentials -->
            <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-slate-900">2. Owner Account Details</h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                        <input type="text" name="owner_name" required value="{{ old('owner_name') }}" placeholder="e.g. John Doe" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email Address</label>
                        <input type="email" name="owner_email" required value="{{ old('owner_email') }}" placeholder="john@example.com" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Dashboard Password</label>
                        <input type="password" name="owner_password" required placeholder="Min 8 characters" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                    </div>
                </div>
            </div>

            <!-- Section 3: Simulated Payment Gateway -->
            <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">3. Checkout Payment</h3>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-yellow-50 text-yellow-700 text-[10px] font-bold rounded border border-yellow-250">
                        Simulated Payment Mode
                    </span>
                </div>
                
                <div class="space-y-4 p-4 bg-slate-50 border border-slate-150 rounded-2xl">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Cardholder Name</label>
                        <input type="text" name="card_name" required value="{{ old('card_name') }}" placeholder="e.g. John Doe" class="w-full px-3 py-2 border border-slate-250 rounded-lg text-xs bg-white">
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Credit Card Number</label>
                            <input type="text" name="card_number" required value="{{ old('card_number', '4242424242424242') }}" placeholder="4242 4242 4242 4242" class="w-full px-3 py-2 border border-slate-250 rounded-lg text-xs bg-white font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Expiry / CVC</label>
                            <div class="flex gap-1.5">
                                <input type="text" required placeholder="MM/YY" class="w-16 px-2 py-2 border border-slate-250 rounded-lg text-xs bg-white text-center font-mono">
                                <input type="text" required placeholder="CVC" class="w-14 flex-1 px-2 py-2 border border-slate-250 rounded-lg text-xs bg-white text-center font-mono">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Panel -->
            <div class="flex items-center justify-between bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
                <span class="text-xs text-slate-400">Total charge: <strong class="text-slate-900">${{ number_format($plan->price, 2) }}</strong></span>
                <button type="submit" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-150 transition-colors">
                    Simulate Successful Payment & Launch Store
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Auto Slug Generation Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const storeNameInput = document.getElementById('store_name');
        const slugInput = document.getElementById('slug');

        storeNameInput.addEventListener('input', function() {
            // Slugify the store name value
            const slugValue = storeNameInput.value
                .toLowerCase()
                .trim()
                .replace(/[^\w\s-]/g, '') // remove non-alphanumeric chars
                .replace(/[\s_]+/g, '-')   // replace spaces/underscores with hyphens
                .replace(/^-+|-+$/g, '');  // trim leading/trailing hyphens

            slugInput.value = slugValue;
        });
    });
</script>
@endsection
