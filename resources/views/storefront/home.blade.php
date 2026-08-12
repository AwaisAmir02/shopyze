@extends('layouts.storefront')

@section('title', 'Welcome to ' . $tenant->name)

@php($heroSection = collect($resolvedSections)->firstWhere('type', 'hero_slider'))

@section('hero')
    @if($heroSection)
        <x-storefront.hero-slider :title="$heroSection['title']" :subtitle="$heroSection['subtitle']" :slides="$heroSection['data']['slides']" />
    @endif
@endsection

@section('content')
<div class="space-y-16">

    @foreach($resolvedSections as $section)
        @switch($section['type'])
            @case('hero_slider')
                {{-- rendered separately via @yield('hero'), full-bleed --}}
                @break

            @case('product_carousel')
                <x-storefront.product-carousel :title="$section['title']" :subtitle="$section['subtitle']" :products="$section['data']['products']" :wishlist-product-ids="$wishlistProductIds" />
                @break

            @case('category_showcase')
                <x-storefront.category-showcase :title="$section['title']" :subtitle="$section['subtitle']" :items="$section['data']['items']" />
                @break

            @case('tabbed_product_group')
                <x-storefront.tabbed-product-group :title="$section['title']" :subtitle="$section['subtitle']" :tabs="$section['data']['tabs']" :wishlist-product-ids="$wishlistProductIds" />
                @break

            @case('testimonials')
                <x-storefront.testimonials-carousel :title="$section['title']" :subtitle="$section['subtitle']" :testimonials="$section['data']['testimonials']" />
                @break

            @case('image_gallery')
                <x-storefront.image-gallery :title="$section['title']" :subtitle="$section['subtitle']" :images="$section['data']['images']" />
                @break

            @case('seo_block')
                <x-storefront.seo-block :tenant="$tenant" />
                @break
        @endswitch
    @endforeach

    <!-- Trust & Value Strip -->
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

    <!-- Newsletter Signup -->
    @if($tenant->newsletter_enabled)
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
    @endif

</div>
@endsection
