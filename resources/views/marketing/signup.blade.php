@extends('marketing.layout')

@section('title', 'Create Your Store: ' . $plan->name . ' | GetShopyze')
@section('description', 'Name your store, choose its address and create your owner account on GetShopyze.')
@section('noindex', '1')

@section('content')
<section class="py-12 bg-surface px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto">
        <!-- Breadcrumb / Plan header -->
        <div class="mb-8 flex items-center justify-between border-b border-line pb-4">
            <div>
                <span class="text-xs text-accent-text font-bold uppercase tracking-wider">Step 2 of 2: Create Store</span>
                <h1 class="text-2xl font-extrabold text-ink mt-1">Configure & Launch</h1>
            </div>
            <div class="text-right">
                <span class="text-xs text-muted">Selected Plan</span>
                <p class="text-sm font-bold text-ink">{{ $plan->name }} (${{ number_format($plan->price, 2) }}/{{ $plan->billing_cycle }})</p>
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
            <div class="bg-white border border-line rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-ink">1. Store Details</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="store_name" class="block text-xs font-semibold text-muted mb-1">Store Name</label>
                        <input type="text" id="store_name" name="store_name" required value="{{ old('store_name') }}" placeholder="e.g. Vintage Apparel" class="w-full px-3 py-2 border border-line rounded-lg text-xs">
                    </div>
                    <div>
                        <label for="slug" class="block text-xs font-semibold text-muted mb-1">Subdomain Slug</label>
                        <div class="flex">
                            <input type="text" id="slug" name="slug" required aria-describedby="slug-help" value="{{ old('slug') }}" placeholder="vintage-apparel" class="flex-1 px-3 py-2 border border-line rounded-l-lg text-xs font-mono">
                            <span class="inline-flex items-center px-3 py-2 border border-l-0 border-line rounded-r-lg bg-surface text-muted text-xs font-mono">.{{ \App\Support\TenantUrl::centralDomain() }}</span>
                        </div>
                        <p id="slug-help" class="text-[10px] text-muted mt-1">This will be your permanent store URL.</p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Owner Credentials -->
            <div class="bg-white border border-line rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-ink">2. Owner Account Details</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="owner_name" class="block text-xs font-semibold text-muted mb-1">Full Name</label>
                        <input type="text" id="owner_name" name="owner_name" required autocomplete="name" value="{{ old('owner_name') }}" placeholder="e.g. John Doe" class="w-full px-3 py-2 border border-line rounded-lg text-xs">
                    </div>
                    <div>
                        <label for="owner_email" class="block text-xs font-semibold text-muted mb-1">Email Address</label>
                        <input type="email" id="owner_email" name="owner_email" required autocomplete="email" value="{{ old('owner_email') }}" placeholder="john@example.com" class="w-full px-3 py-2 border border-line rounded-lg text-xs">
                    </div>
                    <div>
                        <label for="owner_password" class="block text-xs font-semibold text-muted mb-1">Dashboard Password</label>
                        <input type="password" id="owner_password" name="owner_password" required minlength="8" autocomplete="new-password" placeholder="Min 8 characters" class="w-full px-3 py-2 border border-line rounded-lg text-xs">
                    </div>
                </div>
            </div>

            <!-- Section 3: Simulated Payment Gateway -->
            <div class="bg-white border border-line rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-ink">3. Checkout Payment</h2>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-yellow-50 text-yellow-700 text-[10px] font-bold rounded border border-yellow-250">
                        Simulated Payment Mode
                    </span>
                </div>
                
                <div class="space-y-4 p-4 bg-surface border border-line rounded-2xl">
                    <div>
                        <label for="card_name" class="block text-[10px] font-bold text-muted uppercase mb-1">Cardholder Name</label>
                        <input type="text" id="card_name" name="card_name" required value="{{ old('card_name') }}" placeholder="e.g. John Doe" class="w-full px-3 py-2 border border-line rounded-lg text-xs bg-white">
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label for="card_number" class="block text-[10px] font-bold text-muted uppercase mb-1">Credit Card Number</label>
                            <input type="text" id="card_number" name="card_number" required value="{{ old('card_number', '4242424242424242') }}" placeholder="4242 4242 4242 4242" class="w-full px-3 py-2 border border-line rounded-lg text-xs bg-white font-mono">
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-muted uppercase mb-1">Expiry / CVC</span>
                            <div class="flex gap-1.5">
                                <input type="text" aria-label="Expiry date" required placeholder="MM/YY" class="w-16 px-2 py-2 border border-line rounded-lg text-xs bg-white text-center font-mono">
                                <input type="text" aria-label="CVC" required placeholder="CVC" class="w-14 flex-1 px-2 py-2 border border-line rounded-lg text-xs bg-white text-center font-mono">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Panel -->
            <div class="flex items-center justify-between bg-white border border-line rounded-3xl p-6 shadow-sm">
                <span class="text-xs text-muted">Total charge: <strong class="text-ink">${{ number_format($plan->price, 2) }}</strong></span>
                <button type="submit" class="px-6 py-3 bg-accent hover:bg-[#ff8059] text-ink text-sm font-bold rounded-xl transition-colors">
                    Simulate Successful Payment & Launch Store
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
