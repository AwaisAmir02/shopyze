@extends('layouts.storefront')

@section('title', __('Welcome to :store', ['store' => app('tenant')->name]))

@section('content')
@php
    $currentCategory ??= null;
    $isFiltering = $currentCategory || request()->filled('search') || request()->filled('price_min') || request()->filled('price_max') || request()->filled('sort');
@endphp

@if(!$isFiltering)
    <!-- ==================== HOMEPAGE LAYOUT ==================== -->
    <div class="space-y-16">
        
        <!-- 1. Hero Carousel Banner Area -->
        <div class="relative rounded-3xl overflow-hidden shadow-lg bg-slate-900 min-h-[380px] sm:min-h-[440px] flex items-center">
            <!-- Carousel Container -->
            <div id="hero-carousel" class="absolute inset-0 w-full h-full">
                <!-- Slide 1 (Store Custom Banner) -->
                <div class="carousel-slide absolute inset-0 transition-opacity duration-700 ease-in-out opacity-100" data-index="0">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ app('tenant')->banner_path ?? 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&auto=format&fit=crop&q=80' }}');"></div>
                    <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-slate-950/80 via-slate-950/50 to-transparent"></div>
                    <div class="max-w-xl mx-8 sm:mx-16 relative z-10 text-white space-y-4">
                        <span class="inline-flex px-2.5 py-0.5 bg-accent text-white text-[10px] font-bold rounded-full uppercase tracking-widest border border-white/20">{{ __('New Season') }}</span>
                        <h1 class="text-3xl sm:text-5xl font-black leading-tight tracking-tight">
                            {{ app('tenant')->tagline ?? __('Welcome to :store', ['store' => app('tenant')->name]) }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-medium">
                            {{ app('tenant')->subheadline ?? __('Explore our premium selection of handpicked products and curated apparel styled just for you.') }}
                        </p>
                        <div class="pt-4">
                            <a href="#featured-products" class="inline-flex px-6 py-2.5 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-full transition-all shadow-md">
                                {{ __('Shop Collection') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Slide 2 (Summer / Deal Banner) -->
                <div class="carousel-slide absolute inset-0 transition-opacity duration-700 ease-in-out opacity-0" data-index="1">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=1600&auto=format&fit=crop&q=80');"></div>
                    <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-slate-950/80 via-slate-950/50 to-transparent"></div>
                    <div class="max-w-xl mx-8 sm:mx-16 relative z-10 text-white space-y-4">
                        <span class="inline-flex px-2.5 py-0.5 bg-emerald-600 text-white text-[10px] font-bold rounded-full uppercase tracking-widest border border-white/20">{{ __('Exclusive Deal') }}</span>
                        <h1 class="text-3xl sm:text-5xl font-black leading-tight tracking-tight">
                            {{ __('Summer Essentials Up to 40% Off') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-medium">
                            {{ __('Upgrade your wardrobe with hot deals on lightweight accessories, activewear, and daily essentials.') }}
                        </p>
                        <div class="pt-4">
                            <a href="#deals" class="inline-flex px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-full transition-all shadow-md">
                                {{ __('View Today\'s Deals') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Slide 3 (Technology / Gadgets Banner) -->
                <div class="carousel-slide absolute inset-0 transition-opacity duration-700 ease-in-out opacity-0" data-index="2">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=1600&auto=format&fit=crop&q=80');"></div>
                    <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-slate-950/80 via-slate-950/50 to-transparent"></div>
                    <div class="max-w-xl mx-8 sm:mx-16 relative z-10 text-white space-y-4">
                        <span class="inline-flex px-2.5 py-0.5 bg-indigo-600 text-white text-[10px] font-bold rounded-full uppercase tracking-widest border border-white/20">{{ __('Tech & Living') }}</span>
                        <h1 class="text-3xl sm:text-5xl font-black leading-tight tracking-tight">
                            {{ __('Smart Gadgets & Devices') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-medium">
                            {{ __('Find top performing headphones, wireless accessories, and home electronic setups.') }}
                        </p>
                        <div class="pt-4">
                            <a href="{{ \App\Models\Category::where('name', 'like', '%Electronic%')->first()?->url() ?? route('storefront.catalog.index') }}" class="inline-flex px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-full transition-all shadow-md">
                                {{ __('Browse Gadgets') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dots Indicator Navigation -->
            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2 z-25">
                <button onclick="setSlide(0)" class="carousel-dot w-2.5 h-2.5 rounded-full bg-white transition-all scale-125" data-index="0"></button>
                <button onclick="setSlide(1)" class="carousel-dot w-2.5 h-2.5 rounded-full bg-white/40 transition-all" data-index="1"></button>
                <button onclick="setSlide(2)" class="carousel-dot w-2.5 h-2.5 rounded-full bg-white/40 transition-all" data-index="2"></button>
            </div>

            <!-- Arrow Navigation -->
            <button onclick="prevSlide()" class="absolute start-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full transition-colors z-25 hidden sm:block">
                <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </button>
            <button onclick="nextSlide()" class="absolute end-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full transition-colors z-25 hidden sm:block">
                <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
            </button>
        </div>

        <!-- 2. Category Quick-Links Strip -->
        <div class="space-y-4">
            <div class="flex items-baseline justify-between">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ __('Shop by Category') }}</h3>
                <a href="{{ route('storefront.catalog.index') }}" class="text-xs font-bold text-accent hover:underline">{{ __('View All') }}</a>
            </div>
            
            <div class="flex gap-4 overflow-x-auto pb-2 scrollbar-hide no-scrollbar justify-start sm:justify-center">
                @php
                    $quickCategories = \App\Models\Category::take(6)->get();
                    $placeholderImages = [
                        'Apparel' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=200&auto=format&fit=crop&q=80',
                        'Electronics' => 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=200&auto=format&fit=crop&q=80',
                        'Men\'s Clothing' => 'https://images.unsplash.com/photo-1488161628813-04466f872be2?w=200&auto=format&fit=crop&q=80',
                        'Shoes & Sneakers' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=200&auto=format&fit=crop&q=80',
                        'Fashion & Apparel' => 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=200&auto=format&fit=crop&q=80',
                    ];
                @endphp

                @foreach($quickCategories as $qc)
                    @php
                        $imgUrl = $placeholderImages[$qc->name] ?? 'https://images.unsplash.com/photo-1523381210434-271e8be1f52b?w=200&auto=format&fit=crop&q=80';
                    @endphp
                    <a href="{{ $qc->url() }}" class="flex flex-col items-center gap-2 group shrink-0 min-w-[90px]">
                        <div class="w-16 h-16 rounded-full overflow-hidden border border-slate-100 shadow-sm transition-transform duration-300 group-hover:scale-110">
                            <img src="{{ $imgUrl }}" alt="{{ $qc->name }}" class="w-full h-full object-cover">
                        </div>
                        <span class="text-[11px] font-bold text-slate-700 group-hover:text-accent transition-colors text-center max-w-[80px] truncate">{{ $qc->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- 3. Deals / Featured Products Row -->
        <div id="deals" class="space-y-6 bg-slate-50 border border-slate-100 rounded-3xl p-6 sm:p-8">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                    <h3 class="text-xl font-extrabold text-slate-900 tracking-tight">{{ __('Today\'s Hot Deals') }}</h3>
                </div>
                <span class="text-xs font-bold text-rose-600 bg-rose-50 border border-rose-100 px-2 py-0.5 rounded uppercase tracking-wider">{{ __('Limited Offers') }}</span>
            </div>

            <!-- Horizontal / Grid Layout of Product Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6" id="featured-products">
                @php
                    $deals = \App\Models\Product::where('status', 'active')->orderBy('price', 'desc')->take(4)->get();
                @endphp

                @foreach($deals as $idx => $p)
                    @php
                        // Simulate discount for two items
                        $hasDiscount = $idx % 2 === 0;
                        $discountPercentage = 15;
                        $originalPrice = $p->price / (1 - ($discountPercentage / 100));
                    @endphp
                    
                    <!-- Upgraded Product Card -->
                    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-300 flex flex-col justify-between group relative">
                        <!-- Badges -->
                        <div class="absolute top-3 start-3 z-10 flex flex-col gap-1">
                            @if($hasDiscount)
                                <span class="px-2 py-0.5 bg-rose-500 text-white text-[9px] font-black rounded-md shadow-sm uppercase tracking-wide">{{ __('Save :percent%', ['percent' => $discountPercentage]) }}</span>
                            @endif
                            @if($idx === 0)
                                <span class="px-2 py-0.5 bg-accent text-white text-[9px] font-black rounded-md shadow-sm uppercase tracking-wide">{{ __('Popular') }}</span>
                            @endif
                        </div>

                        <!-- Image -->
                        <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="block relative overflow-hidden aspect-w-4 aspect-h-3 bg-slate-50 shrink-0">
                            @if($p->images->first())
                                <img src="{{ $p->images->first()->path }}" alt="{{ $p->name }}" class="w-full h-44 object-cover object-center group-hover:scale-105 transition-transform duration-500">
                            @else
                                <span class="w-full h-44 flex items-center justify-center text-slate-400 text-xs">{{ __('No Image') }}</span>
                            @endif
                        </a>

                        <!-- Body -->
                        <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div class="space-y-1">
                                <span class="text-[9px] font-extrabold text-accent bg-accent-light border border-indigo-50 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $p->category->name ?? __('General') }}</span>
                                <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-accent transition-colors line-clamp-1">
                                    {{ $p->name }}
                                </a>
                                
                                @if($p->rating_count > 0)
                                    <x-storefront.stars :rating="$p->rating_avg" size="w-3.5 h-3.5" class="text-[10px] font-semibold text-slate-500">({{ $p->rating_count }})</x-storefront.stars>
                                @endif
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-50 pt-2 shrink-0">
                                <div class="flex flex-col">
                                    @if($hasDiscount)
                                        <span class="text-[10px] text-slate-400 line-through">@price($originalPrice)</span>
                                        <span class="text-base font-extrabold text-rose-600">@price($p->price)</span>
                                    @else
                                        <span class="text-base font-extrabold text-slate-900">@price($p->price)</span>
                                    @endif
                                </div>

                                <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="p-2 rounded-xl bg-accent-light text-accent hover:bg-accent hover:text-white transition-colors" title="{{ __('Select Options') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 4. Promotional Banner Strip -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Promo 1 -->
            <div class="relative rounded-3xl overflow-hidden min-h-[200px] flex items-center p-8 bg-slate-900 shadow-sm group">
                <div class="absolute inset-0 bg-cover bg-center transition-transform duration-500 group-hover:scale-105" style="background-image: url('https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=600&auto=format&fit=crop&q=80');"></div>
                <div class="absolute inset-0 bg-slate-950/70"></div>
                <div class="relative z-10 space-y-2 text-white">
                    <span class="text-[9px] font-extrabold bg-accent px-2 py-0.5 rounded uppercase tracking-wider">{{ __('New Arrivals') }}</span>
                    <h4 class="text-xl font-bold">{{ __('Denim & Outerwear Style') }}</h4>
                    <p class="text-xs text-slate-300">{{ __('Perfect streetwear collection for active lifestyles.') }}</p>
                    <div class="pt-2">
                        <a href="{{ \App\Models\Category::where('name', 'like', '%Apparel%')->first()?->url() ?? route('storefront.catalog.index') }}" class="inline-flex px-4 py-2 bg-white text-slate-900 text-[10px] font-bold rounded-lg hover:bg-slate-100 transition-colors">
                            {{ __('Explore Fashion') }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- Promo 2 -->
            <div class="relative rounded-3xl overflow-hidden min-h-[200px] flex items-center p-8 bg-slate-900 shadow-sm group">
                <div class="absolute inset-0 bg-cover bg-center transition-transform duration-500 group-hover:scale-105" style="background-image: url('https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=600&auto=format&fit=crop&q=80');"></div>
                <div class="absolute inset-0 bg-slate-950/70"></div>
                <div class="relative z-10 space-y-2 text-white">
                    <span class="text-[9px] font-extrabold bg-emerald-600 px-2 py-0.5 rounded uppercase tracking-wider">{{ __('Active Promo') }}</span>
                    <h4 class="text-xl font-bold">{{ __('Premium Sound Acoustics') }}</h4>
                    <p class="text-xs text-slate-300">{{ __('Save up to :amount on wireless devices & accessories.', ['amount' => \App\Support\Currency::format(30)]) }}</p>
                    <div class="pt-2">
                        <a href="{{ \App\Models\Category::where('name', 'like', '%Electronic%')->first()?->url() ?? route('storefront.catalog.index') }}" class="inline-flex px-4 py-2 bg-white text-slate-900 text-[10px] font-bold rounded-lg hover:bg-slate-100 transition-colors">
                            {{ __('Explore Accessories') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Best Sellers / New Arrivals Row -->
        <div class="space-y-6">
            <div class="flex items-baseline justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ __('Best Selling Collections') }}</h3>
                <span class="text-xs text-slate-400 font-semibold">{{ __('Latest Trends') }}</span>
            </div>

            <!-- Product Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                @php
                    $bestSellers = \App\Models\Product::where('status', 'active')->orderBy('created_at', 'asc')->take(4)->get();
                @endphp

                @foreach($bestSellers as $idx => $p)
                    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-300 flex flex-col justify-between group relative">
                        <div class="absolute top-3 start-3 z-10">
                            <span class="px-2 py-0.5 bg-slate-800 text-white text-[9px] font-black rounded-md shadow-sm uppercase tracking-wide">{{ __('Bestseller') }}</span>
                        </div>

                        <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="block relative overflow-hidden aspect-w-4 aspect-h-3 bg-slate-50 shrink-0">
                            @if($p->images->first())
                                <img src="{{ $p->images->first()->path }}" alt="{{ $p->name }}" class="w-full h-44 object-cover object-center group-hover:scale-105 transition-transform duration-550">
                            @else
                                <span class="w-full h-44 flex items-center justify-center text-slate-400 text-xs">{{ __('No Image') }}</span>
                            @endif
                        </a>

                        <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div class="space-y-1">
                                <span class="text-[9px] font-extrabold text-accent bg-accent-light border border-indigo-50 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $p->category->name ?? __('General') }}</span>
                                <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-accent transition-colors line-clamp-1">
                                    {{ $p->name }}
                                </a>

                                @if($p->rating_count > 0)
                                    <x-storefront.stars :rating="$p->rating_avg" size="w-3.5 h-3.5" class="text-[10px] font-semibold text-slate-500">({{ $p->rating_count }})</x-storefront.stars>
                                @endif
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-50 pt-2 shrink-0">
                                <span class="text-base font-extrabold text-slate-900">@price($p->price)</span>
                                <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="p-2 rounded-xl bg-accent-light text-accent hover:bg-accent hover:text-white transition-colors" title="{{ __('Select Options') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 6. Trust/Value Strip -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 py-8 border-y border-slate-100 bg-white rounded-3xl p-6 shadow-sm">
            <!-- Item 1 -->
            <div class="flex items-center gap-3">
                <span class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </span>
                <div>
                    <h5 class="text-xs font-bold text-slate-900">{{ __('Free Shipping') }}</h5>
                    <p class="text-[10px] text-slate-400 font-medium">{{ __('On all orders above :amount', ['amount' => \App\Support\Currency::format(50)]) }}</p>
                </div>
            </div>

            <!-- Item 2 -->
            <div class="flex items-center gap-3">
                <span class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </span>
                <div>
                    <h5 class="text-xs font-bold text-slate-900">{{ __('Secure Payments') }}</h5>
                    <p class="text-[10px] text-slate-400 font-medium">{{ __('Fully SSL secured checks') }}</p>
                </div>
            </div>

            <!-- Item 3 -->
            <div class="flex items-center gap-3">
                <span class="p-3 bg-rose-50 text-rose-600 rounded-2xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89H18v3z"></path></svg>
                </span>
                <div>
                    <h5 class="text-xs font-bold text-slate-900">{{ __('Easy Returns') }}</h5>
                    <p class="text-[10px] text-slate-400 font-medium">{{ __('30 days refund guarantee') }}</p>
                </div>
            </div>

            <!-- Item 4 -->
            <div class="flex items-center gap-3">
                <span class="p-3 bg-amber-50 text-amber-600 rounded-2xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </span>
                <div>
                    <h5 class="text-xs font-bold text-slate-900">{{ __('24/7 Support') }}</h5>
                    <p class="text-[10px] text-slate-400 font-medium">{{ __('Live chat and phone help') }}</p>
                </div>
            </div>
        </div>

        <!-- 7. Newsletter Signup -->
        <div class="bg-gradient-to-r rtl:bg-gradient-to-l from-slate-900 to-indigo-950 text-white rounded-3xl p-8 sm:p-12 text-center space-y-6 relative overflow-hidden shadow-md">
            <div class="absolute -end-16 -top-16 w-48 h-48 rounded-full bg-accent/10 blur-xl"></div>
            <div class="absolute -start-16 -bottom-16 w-48 h-48 rounded-full bg-indigo-650/15 blur-xl"></div>
            
            <div class="max-w-md mx-auto space-y-3 relative z-10">
                <h4 class="text-2xl font-black tracking-tight">{{ __('Keep Up with New Launches') }}</h4>
                <p class="text-xs text-slate-300 font-medium">{{ __('Subscribe for updates and offers') }}</p>
            </div>

            <form action="{{ route('storefront.newsletter.subscribe') }}" method="POST" class="max-w-md mx-auto flex gap-2 relative z-10">
                @csrf
                <input type="email" name="email" required placeholder="buyer@email.com" class="flex-1 px-4 py-2.5 rounded-xl text-xs bg-white/10 text-white placeholder-slate-400 border border-white/20 focus:outline-none focus:ring-2 focus:ring-accent">
                <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-xl transition-all shadow-md">
                    {{ __('Subscribe') }}
                </button>
            </form>
        </div>

    </div>

    <!-- Carousel Switcher Script -->
    <script>
        let currentSlideIdx = 0;
        const slides = document.querySelectorAll('.carousel-slide');
        const dots = document.querySelectorAll('.carousel-dot');

        function setSlide(idx) {
            currentSlideIdx = idx;
            slides.forEach((slide, i) => {
                if (i === idx) {
                    slide.classList.remove('opacity-0');
                    slide.classList.add('opacity-100');
                    dots[i].classList.remove('bg-white/40');
                    dots[i].classList.add('bg-white', 'scale-125');
                } else {
                    slide.classList.add('opacity-0');
                    slide.classList.remove('opacity-100');
                    dots[i].classList.add('bg-white/40');
                    dots[i].classList.remove('bg-white', 'scale-125');
                }
            });
        }

        function nextSlide() {
            let next = (currentSlideIdx + 1) % slides.length;
            setSlide(next);
        }

        function prevSlide() {
            let prev = (currentSlideIdx - 1 + slides.length) % slides.length;
            setSlide(prev);
        }

        // Auto rotate slides every 5 seconds
        setInterval(nextSlide, 5000);
    </script>
@else
    <!-- ==================== CATEGORY / FILTER LISTING LAYOUT ==================== -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        
        <!-- Left Sidebar filters; below lg a panel that the Filter button opens -->
        <div data-drawer-backdrop="filters" class="fixed inset-0 bg-slate-950/50 z-50 lg:hidden"></div>
        <aside id="filters" data-drawer="left" data-drawer-until-lg aria-labelledby="filters-title" class="space-y-6 max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:z-50 max-lg:w-80 max-lg:max-w-[85vw] max-lg:overflow-y-auto max-lg:bg-white max-lg:shadow-2xl">
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-6 max-lg:border-0 max-lg:rounded-none max-lg:shadow-none">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h4 id="filters-title" class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Filters') }}</h4>
                    @if($isFiltering)
                        <a href="{{ route('storefront.catalog.index') }}" class="text-[10px] font-bold text-rose-600 hover:underline max-lg:ms-auto">{{ __('Reset All') }}</a>
                    @endif
                    <button type="button" data-drawer-close class="lg:hidden ms-3 -me-1.5 p-1.5 text-slate-500 hover:text-slate-800" aria-label="{{ __('Close filters') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Form for filters -->
                <form action="{{ route('storefront.catalog.index') }}" method="GET" class="space-y-6">
                    <!-- Keep existing search -->
                    @if(request('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif

                    <!-- Category checkboxes -->
                    <div class="space-y-3">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ __('Category') }}</label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-slate-600 hover:text-slate-900">
                                <input type="radio" name="category" value="" {{ ! $currentCategory ? 'checked' : '' }} class="h-3.5 w-3.5 text-accent focus:ring-accent border-slate-300">
                                <span>{{ __('All Categories') }}</span>
                            </label>
                            @foreach($categories as $cat)
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-slate-600 hover:text-slate-900">
                                    <input type="radio" name="category" value="{{ $cat->id }}" {{ $currentCategory?->id === $cat->id ? 'checked' : '' }} class="h-3.5 w-3.5 text-accent focus:ring-accent border-slate-300">
                                    <span>{{ $cat->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Price range -->
                    <div class="space-y-3 pt-4 border-t border-slate-50">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ __('Price Range (:currency)', ['currency' => \App\Support\Currency::symbol(\App\Support\Currency::shown())]) }}</label>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <input type="number" name="price_min" placeholder="{{ __('Min') }}" value="{{ request('price_min') }}" min="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-accent focus:outline-none">
                            </div>
                            <div>
                                <input type="number" name="price_max" placeholder="{{ __('Max') }}" value="{{ request('price_max') }}" min="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-accent focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Sort -->
                    <div class="space-y-3 pt-4 border-t border-slate-50">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ __('Sort By') }}</label>
                        <select name="sort" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-accent focus:outline-none">
                            <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>{{ __('Newest Arrivals') }}</option>
                            <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>{{ __('Price: Low to High') }}</option>
                            <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>{{ __('Price: High to Low') }}</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-xl transition-all shadow-sm">
                        {{ __('Apply Filters') }}
                    </button>
                </form>
            </div>
        </aside>

        <!-- Right Side product catalog grid -->
        <div class="lg:col-span-3 space-y-6">
            <button type="button" data-drawer-open="filters" aria-controls="filters" aria-expanded="false" class="lg:hidden w-full py-2.5 flex items-center justify-center gap-2 bg-white border border-slate-200 rounded-xl text-sm font-bold text-slate-800 shadow-sm hover:border-slate-300">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M10 18h4"></path></svg>
                {{ __('Filter') }}
            </button>

            <!-- Top search context / count -->
            <div class="bg-white border border-slate-100 rounded-2xl px-6 py-3 flex items-center justify-between text-xs font-semibold text-slate-500 shadow-sm">
                <div>
                    @if(request('search'))
                        <span>{{ __('Search results for:') }} "<strong class="text-slate-850">{{ request('search') }}</strong>"</span>
                    @elseif($currentCategory)
                        @php $currentCatName = $currentCategory->name; @endphp
                        <span>{{ __('Browsing:') }} <strong class="text-slate-850">{{ $currentCatName }}</strong></span>
                    @else
                        <span>{{ __('All Products') }}</span>
                    @endif
                </div>
                <span>{{ __(':count results found', ['count' => $products->total()]) }}</span>
            </div>

            <!-- Product Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                @forelse($products as $idx => $p)
                    <!-- Upgraded Card -->
                    <div class="product-card bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-300 flex flex-col justify-between group relative">
                        @php $pInWishlist = in_array($p->id, $wishlistProductIds ?? []); @endphp
                        <form action="{{ route($pInWishlist ? 'storefront.wishlist.remove' : 'storefront.wishlist.add') }}" method="POST" class="absolute top-3 end-3 z-10">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                            <button type="submit" class="p-1.5 rounded-full bg-white/90 shadow-sm hover:bg-white transition-colors {{ $pInWishlist ? 'text-rose-500' : 'text-slate-400 hover:text-rose-500' }}" title="{{ $pInWishlist ? __('Remove from wishlist') : __('Add to wishlist') }}">
                                <svg class="w-4 h-4" fill="{{ $pInWishlist ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                            </button>
                        </form>
                        <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="block relative overflow-hidden aspect-w-4 aspect-h-3 bg-slate-50 shrink-0">
                            @if($p->images->first())
                                <img src="{{ $p->images->first()->path }}" alt="{{ $p->name }}" class="w-full h-48 object-cover object-center group-hover:scale-105 transition-transform duration-500">
                            @else
                                <span class="w-full h-48 flex items-center justify-center text-slate-400 text-xs">{{ __('No Image') }}</span>
                            @endif
                        </a>

                        <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div class="space-y-1">
                                <span class="text-[9px] font-extrabold text-accent bg-accent-light border border-indigo-50 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $p->category->name ?? __('General') }}</span>
                                <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-accent transition-colors line-clamp-1">
                                    {{ $p->name }}
                                </a>

                                @if($p->rating_count > 0)
                                    <x-storefront.stars :rating="$p->rating_avg" size="w-3.5 h-3.5" class="text-[10px] font-semibold text-slate-500">({{ $p->rating_count }})</x-storefront.stars>
                                @endif
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-50 pt-2 shrink-0">
                                <span class="text-base font-extrabold text-slate-900">@price($p->price)</span>
                                <a href="{{ route('storefront.catalog.show', $p->slug) }}" class="p-2 rounded-xl bg-accent-light text-accent hover:bg-accent hover:text-white transition-colors" title="{{ __('Select Options') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-16 text-center text-slate-400 bg-white border border-slate-100 rounded-3xl shadow-sm">
                        {{ __('No products are currently available in the catalog matching your search criteria.') }}
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($products->hasPages())
                <div class="pt-6 border-t border-slate-100">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
@endif
@endsection
