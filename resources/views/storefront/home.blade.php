@extends('layouts.storefront')

@section('title', 'Welcome to ' . $tenant->name)

@section('content')
<div class="space-y-16">

    <!-- ============ Section 1: Hero Carousel Banner ============ -->
    <div class="relative rounded-3xl overflow-hidden shadow-lg bg-slate-900 min-h-[380px] sm:min-h-[440px] flex items-center">
        <div id="hero-carousel" class="absolute inset-0 w-full h-full">
            @foreach($heroBanners as $idx => $banner)
                <div class="hero-slide absolute inset-0 transition-opacity duration-700 ease-in-out {{ $idx === 0 ? 'opacity-100' : 'opacity-0' }}" data-index="{{ $idx }}">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ $banner }}');"></div>
                    <div class="absolute inset-0 bg-gradient-to-r from-slate-950/80 via-slate-950/50 to-transparent"></div>
                    <div class="max-w-xl mx-8 sm:mx-16 relative z-10 text-white space-y-4">
                        <span class="inline-flex px-2.5 py-0.5 bg-accent text-white text-[10px] font-bold rounded-full uppercase tracking-widest border border-white/20">Welcome</span>
                        <h1 class="text-3xl sm:text-5xl font-black leading-tight tracking-tight">
                            {{ $tenant->tagline ?? 'Welcome to ' . $tenant->name }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed font-medium">
                            {{ $tenant->subheadline ?? 'Explore our premium selection of handpicked products curated just for you.' }}
                        </p>
                        <div class="pt-4">
                            <a href="{{ route('storefront.catalog.index', ['sort' => 'newest']) }}" class="inline-flex px-6 py-2.5 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-full transition-all shadow-md">
                                Shop Now
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if(count($heroBanners) > 1)
            <!-- Dots Indicator Navigation -->
            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex gap-2 z-20">
                @foreach($heroBanners as $idx => $banner)
                    <button onclick="setHeroSlide({{ $idx }})" class="hero-dot w-2.5 h-2.5 rounded-full transition-all {{ $idx === 0 ? 'bg-white scale-125' : 'bg-white/40' }}" data-index="{{ $idx }}"></button>
                @endforeach
            </div>

            <!-- Arrow Navigation -->
            <button onclick="prevHeroSlide()" class="absolute left-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full transition-colors z-20 hidden sm:block">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </button>
            <button onclick="nextHeroSlide()" class="absolute right-4 p-2 bg-black/20 hover:bg-black/40 text-white rounded-full transition-colors z-20 hidden sm:block">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
            </button>
        @endif
    </div>

    <!-- ============ Section 2: Category Quick Icons ============ -->
    @if($categoryTiles->isNotEmpty())
        <div class="space-y-4">
            <div class="flex items-baseline justify-between">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">Shop by Category</h3>
                <a href="{{ route('storefront.catalog.index', ['sort' => 'newest']) }}" class="text-xs font-bold text-accent hover:underline">View All</a>
            </div>

            <div class="flex gap-5 overflow-x-auto pb-2 no-scrollbar">
                @foreach($categoryTiles as $cat)
                    <a href="{{ route('storefront.catalog.index', ['category' => $cat->id]) }}" class="flex flex-col items-center gap-2 group shrink-0 min-w-[92px]">
                        <div class="w-18 h-18 sm:w-20 sm:h-20 rounded-full overflow-hidden border border-slate-100 shadow-sm transition-transform duration-300 group-hover:scale-110 bg-accent-light flex items-center justify-center">
                            @if($cat->image_path)
                                <img src="{{ $cat->image_path }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                            @else
                                <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                            @endif
                        </div>
                        <span class="text-[11px] font-bold text-slate-700 group-hover:text-accent transition-colors text-center max-w-[88px] truncate">{{ $cat->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- ============ Section 3: Flash Deals ============ -->
    @if($flashDeals->isNotEmpty())
        <div class="space-y-6 bg-slate-50 border border-slate-100 rounded-3xl p-6 sm:p-8">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                    <h3 class="text-xl font-extrabold text-slate-900 tracking-tight">Flash Deals</h3>
                    <span class="text-[10px] font-bold text-rose-600 bg-rose-50 border border-rose-100 px-2 py-0.5 rounded uppercase tracking-wider ml-1">Ends Soon</span>
                </div>
                <a href="{{ route('storefront.catalog.index', ['sort' => 'newest']) }}" class="text-xs font-bold text-accent hover:underline shrink-0">View All</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
                @foreach($flashDeals as $product)
                    <x-product-card :product="$product" :in-wishlist="in_array($product->id, $wishlistProductIds)" />
                @endforeach
            </div>
        </div>
    @endif

    <!-- ============ Section 4: Promotional Banner Strip ============ -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        @php
            $promoCat1 = $categoryTiles->first();
            $promoCat2 = $categoryTiles->skip(1)->first();
        @endphp
        <div class="relative rounded-3xl overflow-hidden min-h-[200px] flex items-center p-8 bg-slate-900 shadow-sm group">
            <div class="absolute inset-0 bg-cover bg-center transition-transform duration-500 group-hover:scale-105" style="background-image: url('https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80');"></div>
            <div class="absolute inset-0 bg-slate-950/70"></div>
            <div class="relative z-10 space-y-2 text-white">
                <span class="text-[9px] font-extrabold bg-accent px-2 py-0.5 rounded uppercase tracking-wider">New Arrivals</span>
                <h4 class="text-xl font-bold">Fresh Styles Just Landed</h4>
                <p class="text-xs text-slate-300">Discover the newest additions to our catalog.</p>
                <div class="pt-2">
                    <a href="{{ $promoCat1 ? route('storefront.catalog.index', ['category' => $promoCat1->id]) : route('storefront.catalog.index', ['sort' => 'newest']) }}" class="inline-flex px-4 py-2 bg-white text-slate-900 text-[10px] font-bold rounded-lg hover:bg-slate-100 transition-colors">
                        Explore Now
                    </a>
                </div>
            </div>
        </div>

        <div class="relative rounded-3xl overflow-hidden min-h-[200px] flex items-center p-8 bg-slate-900 shadow-sm group">
            <div class="absolute inset-0 bg-cover bg-center transition-transform duration-500 group-hover:scale-105" style="background-image: url('https://images.unsplash.com/photo-1607083206869-4c7672e72a8a?w=800&auto=format&fit=crop&q=80');"></div>
            <div class="absolute inset-0 bg-slate-950/70"></div>
            <div class="relative z-10 space-y-2 text-white">
                <span class="text-[9px] font-extrabold bg-emerald-600 px-2 py-0.5 rounded uppercase tracking-wider">Special Offers</span>
                <h4 class="text-xl font-bold">Save on Today's Picks</h4>
                <p class="text-xs text-slate-300">Limited-time savings across select items.</p>
                <div class="pt-2">
                    <a href="{{ $promoCat2 ? route('storefront.catalog.index', ['category' => $promoCat2->id]) : route('storefront.catalog.index', ['sort' => 'newest']) }}" class="inline-flex px-4 py-2 bg-white text-slate-900 text-[10px] font-bold rounded-lg hover:bg-slate-100 transition-colors">
                        View Offers
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ============ Section 5: New Arrivals ============ -->
    @if($newArrivals->isNotEmpty())
        <div class="space-y-6">
            <div class="flex items-baseline justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">New Arrivals</h3>
                <a href="{{ route('storefront.catalog.index', ['sort' => 'newest']) }}" class="text-xs font-bold text-accent hover:underline">View All</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
                @foreach($newArrivals as $product)
                    <x-product-card :product="$product" :in-wishlist="in_array($product->id, $wishlistProductIds)" />
                @endforeach
            </div>
        </div>
    @endif

    <!-- ============ Section 6: Trust & Value Strip ============ -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 py-8 bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
        <div class="flex items-center gap-3">
            <span class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl shrink-0 text-xl leading-none">🚚</span>
            <div>
                <h5 class="text-xs font-bold text-slate-900">{{ $tenant->trust_badge_1 ?? 'Fast Delivery' }}</h5>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0 text-xl leading-none">✅</span>
            <div>
                <h5 class="text-xs font-bold text-slate-900">{{ $tenant->trust_badge_2 ?? 'Genuine Products' }}</h5>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="p-3 bg-rose-50 text-rose-600 rounded-2xl shrink-0 text-xl leading-none">🔒</span>
            <div>
                <h5 class="text-xs font-bold text-slate-900">{{ $tenant->trust_badge_3 ?? 'Secure Payment' }}</h5>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="p-3 bg-amber-50 text-amber-600 rounded-2xl shrink-0 text-xl leading-none">📞</span>
            <div>
                <h5 class="text-xs font-bold text-slate-900">{{ $tenant->trust_badge_4 ?? '24/7 Support' }}</h5>
            </div>
        </div>
    </div>

    <!-- ============ Section 7: Newsletter Signup ============ -->
    <div class="bg-gradient-to-r from-slate-900 to-indigo-950 text-white rounded-3xl p-8 sm:p-12 text-center space-y-6 relative overflow-hidden shadow-md">
        <div class="absolute -right-16 -top-16 w-48 h-48 rounded-full bg-accent/10 blur-xl"></div>
        <div class="absolute -left-16 -bottom-16 w-48 h-48 rounded-full bg-indigo-650/15 blur-xl"></div>

        <div class="max-w-md mx-auto space-y-3 relative z-10">
            <h4 class="text-2xl font-black tracking-tight">Subscribe &amp; Get 10% Off Your First Order</h4>
            <p class="text-xs text-slate-300 font-medium">Join our list for exclusive deals and new arrival alerts.</p>
        </div>

        <form action="{{ route('storefront.newsletter.subscribe') }}" method="POST" class="max-w-md mx-auto flex gap-2 relative z-10">
            @csrf
            <input type="email" name="email" required placeholder="you@email.com" class="flex-1 px-4 py-2.5 rounded-xl text-xs bg-white/10 text-white placeholder-slate-400 border border-white/20 focus:outline-none focus:ring-2 focus:ring-accent">
            <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-xl transition-all shadow-md">
                Subscribe
            </button>
        </form>
    </div>

</div>

@if(count($heroBanners) > 1)
<script>
    (function() {
        let currentHeroIdx = 0;
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.hero-dot');

        window.setHeroSlide = function(idx) {
            currentHeroIdx = idx;
            slides.forEach((slide, i) => {
                slide.classList.toggle('opacity-0', i !== idx);
                slide.classList.toggle('opacity-100', i === idx);
                dots[i].classList.toggle('bg-white/40', i !== idx);
                dots[i].classList.toggle('bg-white', i === idx);
                dots[i].classList.toggle('scale-125', i === idx);
            });
        };

        window.nextHeroSlide = function() {
            setHeroSlide((currentHeroIdx + 1) % slides.length);
        };

        window.prevHeroSlide = function() {
            setHeroSlide((currentHeroIdx - 1 + slides.length) % slides.length);
        };

        setInterval(window.nextHeroSlide, 4000);
    })();
</script>
@endif
@endsection
