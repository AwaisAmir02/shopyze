@extends('marketing.layout')

@section('title', 'GetShopyze | Build Your Own Online Store')
@section('description', 'Create your own online store with GetShopyze. Pick a theme, build your pages by drag and drop, add your products and manage orders from one dashboard.')

@section('content')
<!-- Hero Section -->
<section class="px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
    <div class="mx-auto max-w-3xl text-center">
        <h1 class="text-4xl font-extrabold leading-tight sm:text-6xl">Your own online store, ready in minutes</h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-muted sm:text-xl">Pick a theme, add your products and manage every order from one simple dashboard. No code needed.</p>
        <div class="mt-9 flex flex-wrap justify-center gap-3">
            <a href="{{ route('marketing.pricing') }}" class="btn btn-primary">See the plans</a>
            <a href="#features" class="btn btn-secondary">What you get</a>
        </div>
    </div>
</section>

<!-- Features Grid -->
<section id="features" class="scroll-mt-18 py-20 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-ink">Everything You Need to Sell Online</h2>
            <p class="text-muted">GetShopyze packs premium store builder tools inside an intuitive dashboard.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Feature 1 -->
            <div class="p-8 bg-surface rounded-2xl border border-line space-y-4">
                <span class="inline-flex p-3 bg-accent-soft text-accent-text rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </span>
                <h3 class="text-lg font-bold text-ink">Dynamic Inventory & Variants</h3>
                <p class="text-sm text-muted leading-relaxed">Manage your catalog, stock counts, and setup variants like size or color adjustments easily.</p>
            </div>

            <!-- Feature 2 -->
            <div class="p-8 bg-surface rounded-2xl border border-line space-y-4">
                <span class="inline-flex p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </span>
                <h3 class="text-lg font-bold text-ink">Custom Brand Appearance</h3>
                <p class="text-sm text-muted leading-relaxed">Personalize your storefront. Upload store logos, custom homepage hero banners, and configure matching brand colors.</p>
            </div>

            <!-- Feature 3 -->
            <div class="p-8 bg-surface rounded-2xl border border-line space-y-4">
                <span class="inline-flex p-3 bg-rose-50 text-rose-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </span>
                <h3 class="text-lg font-bold text-ink">Subdomains & Custom Domains</h3>
                <p class="text-sm text-muted leading-relaxed">Get a free subdomain <code>yourstore.{{ \App\Support\TenantUrl::centralDomain() }}</code> immediately or hook up custom domains under premium plans.</p>
            </div>
        </div>
    </div>
</section>

<!-- Themes -->
<section id="themes" class="scroll-mt-18 border-t border-line bg-surface px-4 py-20 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-center text-3xl font-extrabold sm:text-4xl">{{ count($themes) }} themes to start from</h2>
        <p class="mx-auto mt-4 max-w-2xl text-center text-muted">Switch any time. Your products, pages and orders stay as they are.</p>
        <ul class="mt-12 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($themes as $theme)
                <li class="rounded-2xl border border-line bg-white p-6">
                    <h3 class="text-lg font-bold">{{ $theme->name }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $theme->description }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<!-- Pricing / Plan Showcase -->
<section class="py-20 bg-surface px-4 sm:px-6 lg:px-8 border-t border-line">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-ink">Choose a Plan to Start Selling</h2>
            <p class="text-muted">Pick the tier that fits your catalog size. All plans offer instant self-service activation.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @forelse($plans as $plan)
                <div class="bg-white border border-line rounded-3xl shadow-sm hover:shadow-lg transition-all p-8 flex flex-col justify-between relative overflow-hidden">
                    @if($plan->name == 'Pro Plan')
                        <div class="absolute top-0 right-0 bg-accent text-ink text-[10px] font-bold uppercase tracking-widest px-4 py-1 rounded-bl-xl">Popular</div>
                    @endif
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-xl font-bold text-ink">{{ $plan->name }}</h3>
                            <div class="mt-4 flex items-baseline">
                                <span class="text-4xl font-extrabold text-ink">${{ number_format($plan->price, 0) }}</span>
                                <span class="ml-1 text-sm text-muted">/{{ $plan->billing_cycle }}</span>
                            </div>
                        </div>

                        <ul class="space-y-3.5 border-t border-line pt-6">
                            <li class="flex items-center gap-2.5 text-sm text-muted">
                                <svg class="w-4 h-4 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Max Products: <strong class="text-ink">{{ $plan->max_products }}</strong>
                            </li>
                            <li class="flex items-center gap-2.5 text-sm text-muted">
                                <svg class="w-4 h-4 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                Custom Domain: <strong class="text-ink">{{ $plan->custom_domain_allowed ? 'Allowed' : 'Not Allowed' }}</strong>
                            </li>
                            @if(is_array($plan->features))
                                @foreach($plan->features as $feature)
                                    <li class="flex items-center gap-2.5 text-sm text-muted">
                                        <svg class="w-4 h-4 text-accent-text shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                        {{ $feature }}
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <div class="mt-8">
                        <a href="{{ route('signup', $plan) }}" class="block w-full py-3 px-4 text-center text-sm font-bold rounded-xl border {{ $plan->name == 'Pro Plan' ? 'bg-accent hover:bg-[#ff8059] text-ink border-transparent' : 'bg-surface hover:bg-line text-ink border-line' }} transition-colors">
                            Choose {{ $plan->name }}
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-12 text-muted">Plans are being updated. Please check back soon.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
