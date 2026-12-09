@extends('marketing.layout')

@section('title', 'Build and Launch Your Multi-Tenant E-Commerce Shop')

@section('content')
<!-- Hero Section -->
<section class="relative bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white overflow-hidden py-24 px-4 sm:px-6 lg:px-8">
    <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#3b82f6_1px,transparent_1px)] [background-size:16px_16px]"></div>
    <div class="max-w-7xl mx-auto text-center relative z-10 space-y-8">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-indigo-500/10 text-indigo-400 text-xs font-bold tracking-wider uppercase rounded-full border border-indigo-400/20">
            Now Powered by GetShopyze SaaS
        </span>
        <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight max-w-4xl mx-auto leading-tight bg-gradient-to-r from-white via-slate-100 to-indigo-200 bg-clip-text text-transparent">
            Launch Your E-Commerce Store in Minutes
        </h1>
        <p class="text-lg sm:text-xl text-slate-300 max-w-2xl mx-auto leading-relaxed">
            GetShopyze gives you the inventory management, order processing, and theme customization tools you need to run a professional online storefront.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-4">
            <a href="{{ route('marketing.pricing') }}" class="px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-base font-bold rounded-2xl shadow-xl shadow-indigo-900/30 hover:shadow-indigo-900/50 transition-all transform hover:-translate-y-0.5">
                Explore Subscription Plans
            </a>
            <a href="#features" class="px-8 py-3 bg-white/10 hover:bg-white/15 text-white text-base font-bold rounded-2xl border border-white/20 transition-all">
                Learn More
            </a>
        </div>
    </div>
</section>

<!-- Features Grid -->
<section id="features" class="py-20 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900">Everything You Need to Sell Online</h2>
            <p class="text-slate-500">GetShopyze packs premium store builder tools inside an intuitive dashboard.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Feature 1 -->
            <div class="p-8 bg-slate-50 rounded-2xl border border-slate-100 space-y-4">
                <span class="inline-flex p-3 bg-indigo-50 text-indigo-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </span>
                <h3 class="text-lg font-bold text-slate-900">Dynamic Inventory & Variants</h3>
                <p class="text-sm text-slate-500 leading-relaxed">Manage your catalog, stock counts, and setup variants like size or color adjustments easily.</p>
            </div>

            <!-- Feature 2 -->
            <div class="p-8 bg-slate-50 rounded-2xl border border-slate-100 space-y-4">
                <span class="inline-flex p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </span>
                <h3 class="text-lg font-bold text-slate-900">Custom Brand Appearance</h3>
                <p class="text-sm text-slate-500 leading-relaxed">Personalize your storefront. Upload store logos, custom homepage hero banners, and configure matching brand colors.</p>
            </div>

            <!-- Feature 3 -->
            <div class="p-8 bg-slate-50 rounded-2xl border border-slate-100 space-y-4">
                <span class="inline-flex p-3 bg-rose-50 text-rose-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </span>
                <h3 class="text-lg font-bold text-slate-900">Subdomains & Custom Domains</h3>
                <p class="text-sm text-slate-500 leading-relaxed">Get a free subdomain <code>yourstore.{{ \App\Support\TenantUrl::centralDomain() }}</code> immediately or hook up custom domains under premium plans.</p>
            </div>
        </div>
    </div>
</section>

<!-- Pricing / Plan Showcase -->
<section class="py-20 bg-slate-50 px-4 sm:px-6 lg:px-8 border-t border-slate-100">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900">Choose a Plan to Start Selling</h2>
            <p class="text-slate-500">Pick the tier that fits your catalog size. All plans offer instant self-service activation.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @forelse($plans as $plan)
                <div class="bg-white border border-slate-100 rounded-3xl shadow-sm hover:shadow-lg transition-all p-8 flex flex-col justify-between relative overflow-hidden">
                    @if($plan->name == 'Pro Plan')
                        <div class="absolute top-0 right-0 bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-widest px-4 py-1 rounded-bl-xl">Popular</div>
                    @endif
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">{{ $plan->name }}</h3>
                            <div class="mt-4 flex items-baseline">
                                <span class="text-4xl font-extrabold text-slate-900">${{ number_format($plan->price, 0) }}</span>
                                <span class="ml-1 text-sm text-slate-400">/{{ $plan->billing_cycle }}</span>
                            </div>
                        </div>

                        <ul class="space-y-3.5 border-t border-slate-100 pt-6">
                            <li class="flex items-center gap-2.5 text-sm text-slate-600">
                                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Max Products: <strong class="text-slate-900">{{ $plan->max_products }}</strong>
                            </li>
                            <li class="flex items-center gap-2.5 text-sm text-slate-600">
                                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Custom Domain: <strong class="text-slate-900">{{ $plan->custom_domain_allowed ? 'Allowed' : 'Not Allowed' }}</strong>
                            </li>
                            @if(is_array($plan->features))
                                @foreach($plan->features as $feature)
                                    <li class="flex items-center gap-2.5 text-sm text-slate-600">
                                        <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                        {{ $feature }}
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <div class="mt-8">
                        <a href="{{ route('signup', $plan) }}" class="block w-full py-3 px-4 text-center text-sm font-bold rounded-xl border {{ $plan->name == 'Pro Plan' ? 'bg-indigo-600 hover:bg-indigo-700 text-white border-transparent' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-200' }} transition-colors">
                            Choose {{ $plan->name }}
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-12 text-slate-400">No subscription plans found. Please seed the database.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
