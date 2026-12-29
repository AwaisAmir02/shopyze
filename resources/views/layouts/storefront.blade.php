<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50"{{ $theme->attributes() }}>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@include('storefront.partials.seo-head')
@if(app('tenant')->favicon_path)
    <link rel="icon" href="{{ app('tenant')->favicon_path }}">
@endif
@include('storefront.partials.plugin-head')
    @stack('head')
    @include('storefront.partials.theme-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col justify-between text-slate-800 antialiased">

    @php
        // Footer "Shop" column only; the header/drawer use the owner's menu ($headerMenu, view composer).
        $footerCategories = \App\Models\Category::whereNull('parent_id')->orderBy('name')->get();
        $allCategoriesFlat = \App\Models\Category::orderBy('name')->get();
        $cart = session()->get('cart', []);
        $cartCount = array_sum(array_column($cart, 'qty'));
        $wishlistCount = auth('customer')->check()
            ? \App\Models\Wishlist::where('customer_id', auth('customer')->id())->count()
            : 0;
    @endphp

    <!-- Store Header -->
    <header class="bg-white border-b border-slate-100 shadow-sm">
        <!-- Tier 1: Announcement / Utility Bar -->
        @if(app('tenant')->announcement_bar_enabled)
            <div class="bg-slate-900 text-white text-[11px] font-medium py-2 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
                    <div class="truncate">
                        {{ app('tenant')->announcement_bar_text ?? app('tenant')->promo_text ?? 'Welcome to ' . app('tenant')->name . '!' }}
                    </div>
                    <div class="flex items-center gap-4 text-slate-300 shrink-0">
                        <a href="{{ auth('customer')->check() ? route('storefront.account.index') : route('storefront.login') }}" class="hover:text-white transition-colors hidden sm:inline">Track Order</a>
                        <span class="w-1 h-1 rounded-full bg-slate-700 hidden sm:inline"></span>
                        <a href="#footer-contact" class="hover:text-white transition-colors hidden sm:inline">Help &amp; Contact</a>
                        <span class="w-1 h-1 rounded-full bg-slate-700"></span>
                        @if(auth('customer')->check())
                            <a href="{{ route('storefront.account.index') }}" class="hover:text-white transition-colors font-bold text-accent">Hello, {{ auth('customer')->user()->name }}</a>
                        @else
                            <a href="{{ route('storefront.login') }}" class="hover:text-white transition-colors">Login / My Account</a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- Tier 2: Main Header Row -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center gap-4 sm:gap-6">
            <!-- Logo -->
            <a href="{{ route('storefront.catalog.index') }}" class="flex items-center gap-2 shrink-0">
                @if(app('tenant')->logo_path)
                    <img src="{{ app('tenant')->logo_path }}" alt="{{ app('tenant')->name }}" class="h-10 max-w-[180px] object-contain">
                @else
                    <span class="p-1.5 bg-accent rounded-lg text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </span>
                    <span class="text-xl font-extrabold text-slate-950 tracking-tight">{{ app('tenant')->name }}</span>
                @endif
            </a>

            <!-- Prominent Search Bar (desktop/tablet; a dedicated mobile search bar renders separately below the header) -->
            <form action="{{ route('storefront.catalog.index') }}" method="GET" class="hidden md:flex flex-1 min-w-0 max-w-2xl mx-auto relative">
                <div class="relative w-full">
                    <input type="text" name="search" placeholder="Search for products, brands and categories..." value="{{ request('search') }}"
                        class="w-full pl-11 pr-4 py-3 border border-slate-200 rounded-full text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-all">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <button type="submit" class="absolute inset-y-0 right-1.5 my-1.5 px-4 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-full transition-colors hidden sm:block">
                        Search
                    </button>
                </div>
            </form>

            <!-- Actions -->
            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                <!-- Wishlist -->
                <a href="{{ auth('customer')->check() ? route('storefront.wishlist.index') : route('storefront.login') }}" class="p-2 text-slate-600 hover:text-accent transition-colors relative" title="Wishlist">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    @if($wishlistCount > 0)
                        <span class="absolute -top-1 -right-0.5 bg-accent text-white text-[9px] font-black px-1.5 py-0.5 rounded-full min-w-[17px] text-center border-2 border-white shadow-sm">{{ $wishlistCount }}</span>
                    @endif
                </a>

                <!-- Cart (opens the mini-cart drawer via JS; href is the graceful no-JS fallback) -->
                <a href="{{ route('storefront.cart.index') }}" id="cart-icon-trigger" class="relative p-2 text-slate-600 hover:text-accent transition-colors" title="Cart">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span id="cart-badge-count" class="absolute -top-1 -right-0.5 bg-rose-500 text-white text-[9px] font-black px-1.5 py-0.5 rounded-full min-w-[17px] text-center border-2 border-white shadow-sm {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
                </a>

                <div class="h-6 w-px bg-slate-200 mx-1 hidden sm:block"></div>

                <!-- Account dropdown (zero-JS via <details>) -->
                <details class="relative">
                    <summary class="p-2 text-slate-600 hover:text-accent transition-colors cursor-pointer flex items-center gap-1" title="Account">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </summary>
                    <div class="absolute right-0 mt-2 w-48 bg-white border border-slate-100 rounded-2xl shadow-lg py-2 z-50">
                        @if(auth('customer')->check())
                            <div class="px-4 py-2 text-xs text-slate-400 font-semibold border-b border-slate-50 mb-1">Hi, {{ auth('customer')->user()->name }}</div>
                            <a href="{{ route('storefront.account.index') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">My Orders</a>
                            <form action="{{ route('storefront.logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">Logout</button>
                            </form>
                        @else
                            <a href="{{ route('storefront.login') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Login</a>
                            <a href="{{ route('storefront.account.index') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">My Orders</a>
                        @endif
                    </div>
                </details>
            </div>
        </div>

        <!-- Tier 3: Category Navigation Bar -->
        <div class="border-t border-slate-100 bg-white sticky top-0 z-40 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2">
                <!-- All Categories drawer trigger -->
                <button type="button" onclick="document.getElementById('categories-drawer').classList.remove('hidden', '-translate-x-full'); document.getElementById('categories-drawer-overlay').classList.remove('hidden');"
                    class="flex items-center gap-1.5 py-3 pr-4 border-r border-slate-100 text-xs font-bold text-slate-700 hover:text-accent transition-colors shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    Menu
                </button>

                {{-- A scrolling bar would cut the dropdowns off, so with dropdowns it wraps instead. --}}
                <nav class="flex items-center gap-1 overflow-x-auto{{ collect($headerMenu)->contains(fn ($item) => $item['children']) ? ' md:flex-wrap md:overflow-visible' : '' }} py-1 no-scrollbar text-xs font-bold text-slate-600 min-w-0">
                    @foreach($headerMenu as $navItem)
                        <div class="relative group shrink-0">
                            <a{!! $navItem['url'] ? ' href="' . e($navItem['url']) . '"' : '' !!} class="flex items-center gap-1.5 px-3 py-2.5 hover:text-accent transition-colors whitespace-nowrap {{ $navItem['active'] ? 'text-accent' : '' }}">
                                {{ $navItem['label'] }}
                                @if($navItem['badge'])
                                    <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-rose-500 text-white leading-none">{{ $navItem['badge'] }}</span>
                                @endif
                                @if($navItem['children'])
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                                @endif
                            </a>
                            @if($navItem['children'])
                                <div class="absolute left-0 top-full hidden group-hover:block group-focus-within:block bg-white border border-slate-100 rounded-xl shadow-lg py-2 min-w-[180px] z-50">
                                    @foreach($navItem['children'] as $child)
                                        <a{!! $child['url'] ? ' href="' . e($child['url']) . '"' : '' !!} class="flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-accent whitespace-nowrap {{ $child['active'] ? 'text-accent' : '' }}">
                                            {{ $child['label'] }}
                                            @if($child['badge'])
                                                <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-rose-500 text-white leading-none">{{ $child['badge'] }}</span>
                                            @endif
                                        </a>
                                        @foreach($child['children'] as $grandchild)
                                            <a href="{{ $grandchild['url'] }}" class="block pl-8 pr-4 py-1.5 text-xs font-medium text-slate-500 hover:bg-slate-50 hover:text-accent whitespace-nowrap {{ $grandchild['active'] ? 'text-accent' : '' }}">{{ $grandchild['label'] }}</a>
                                        @endforeach
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </nav>
                <div class="hidden lg:flex items-center text-xs font-bold text-emerald-600 shrink-0 gap-1.5 ml-auto pl-4">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ app('tenant')->trust_badge_1 ?? 'Fast Delivery' }}</span>
                </div>
            </div>
        </div>

        <!-- Offer Marquee Strip -->
        @if(app('tenant')->offer_marquee_enabled && app('tenant')->offer_marquee_text)
            <div class="bg-brand-primary text-white py-1.5 overflow-hidden" style="background-color: var(--brand-primary);">
                <div class="flex whitespace-nowrap">
                    <div class="marquee-track flex shrink-0">
                        @for($i = 0; $i < 8; $i++)
                            <span class="text-[11px] font-bold uppercase tracking-wider px-6">{{ app('tenant')->offer_marquee_text }}</span>
                        @endfor
                    </div>
                    <div class="marquee-track flex shrink-0" aria-hidden="true">
                        @for($i = 0; $i < 8; $i++)
                            <span class="text-[11px] font-bold uppercase tracking-wider px-6">{{ app('tenant')->offer_marquee_text }}</span>
                        @endfor
                    </div>
                </div>
            </div>
        @endif
    </header>

    <!-- All Categories Drawer -->
    <div id="categories-drawer-overlay" onclick="document.getElementById('categories-drawer').classList.add('hidden', '-translate-x-full'); this.classList.add('hidden');" class="hidden fixed inset-0 bg-slate-950/50 z-50"></div>
    <aside id="categories-drawer" class="hidden fixed top-0 left-0 h-full w-80 max-w-[85vw] bg-white z-50 shadow-2xl transform -translate-x-full transition-transform duration-300 ease-in-out overflow-y-auto">
        <div class="flex items-center justify-between p-5 border-b border-slate-100 sticky top-0 bg-white z-10">
            <h3 class="font-extrabold text-slate-900 text-sm">Menu</h3>
            <button type="button" onclick="document.getElementById('categories-drawer').classList.add('hidden', '-translate-x-full'); document.getElementById('categories-drawer-overlay').classList.add('hidden');" class="p-1.5 text-slate-400 hover:text-slate-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="p-3">
            @forelse($headerMenu as $navItem)
                <details class="border-b border-slate-50" @if(! $navItem['children']) open @endif>
                    <summary class="flex items-center justify-between px-3 py-3 cursor-pointer text-sm font-bold text-slate-800 hover:text-accent">
                        <a{!! $navItem['url'] ? ' href="' . e($navItem['url']) . '"' : '' !!} class="hover:text-accent flex items-center gap-1.5">
                            {{ $navItem['label'] }}
                            @if($navItem['badge'])
                                <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-rose-500 text-white leading-none">{{ $navItem['badge'] }}</span>
                            @endif
                        </a>
                        @if($navItem['children'])
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                        @endif
                    </summary>
                    @foreach($navItem['children'] as $child)
                        <a{!! $child['url'] ? ' href="' . e($child['url']) . '"' : '' !!} class="flex items-center gap-1.5 px-6 py-2 text-xs font-semibold text-slate-500 hover:text-accent">
                            {{ $child['label'] }}
                            @if($child['badge'])
                                <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-rose-500 text-white leading-none">{{ $child['badge'] }}</span>
                            @endif
                        </a>
                        @foreach($child['children'] as $grandchild)
                            <a href="{{ $grandchild['url'] }}" class="block pl-10 pr-6 py-1.5 text-xs font-medium text-slate-500 hover:text-accent">{{ $grandchild['label'] }}</a>
                        @endforeach
                    @endforeach
                </details>
            @empty
                <p class="px-3 py-4 text-xs text-slate-400">No menu items yet.</p>
            @endforelse
        </div>
    </aside>

    <!-- Mobile Search Form (only visible on small screens under header) -->
    <div class="bg-white border-b border-slate-100 px-4 py-3 md:hidden">
        <form action="{{ route('storefront.catalog.index') }}" method="GET" class="relative w-full">
            <input type="text" name="search" placeholder="Search catalog..." value="{{ request('search') }}"
                class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-full text-xs focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-all">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
        </form>
    </div>

    <!-- Main Storefront Body -->
    <main class="flex-1 w-full">
        @yield('hero')
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-10">
            <!-- Session Alerts -->
            @if(session('success'))
                <div class="p-4 mb-6 bg-emerald-50 border border-emerald-150 rounded-xl flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-xs font-semibold text-emerald-850">{{ session('success') }}</p>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 mb-6 bg-rose-50 border border-rose-150 rounded-xl flex items-center gap-3">
                    <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <p class="text-xs font-semibold text-rose-850">{{ session('error') }}</p>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Deep Multi-Column Store Footer -->
    <footer id="footer-contact" class="bg-white border-t border-slate-100 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Column 1: Store Intro -->
            <div class="space-y-4">
                <a href="{{ route('storefront.catalog.index') }}" class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2">
                    @if(app('tenant')->logo_path)
                        <img src="{{ app('tenant')->logo_path }}" alt="{{ app('tenant')->name }}" class="h-8 max-w-[150px] object-contain">
                    @else
                        <span class="p-1 bg-accent rounded text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        </span>
                        <span class="font-extrabold text-slate-950">{{ app('tenant')->name }}</span>
                    @endif
                </a>
                <p class="text-xs text-slate-400 font-medium leading-relaxed">
                    {{ app('tenant')->about_text ?? (app('tenant')->tagline ?? 'Premium shopping experience powered by GetShopyze.') }}
                </p>
                <div class="flex gap-3 text-slate-400">
                    @if(app('tenant')->facebook_url)
                        <a href="{{ app('tenant')->facebook_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->instagram_url)
                        <a href="{{ app('tenant')->instagram_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->whatsapp_url)
                        <a href="{{ app('tenant')->whatsapp_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.297-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.29.173-1.414-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884M20.52 3.449C18.24 1.245 15.196 0 11.945 0 5.36 0 .001 5.373.001 11.978c0 2.096.546 4.142 1.585 5.945L0 24l6.335-1.652a11.882 11.882 0 005.605 1.428h.005c6.585 0 11.945-5.373 11.945-11.978 0-3.194-1.247-6.199-3.37-8.349"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->youtube_url)
                        <a href="{{ app('tenant')->youtube_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                        </a>
                    @endif
                    @if(app('tenant')->tiktok_url)
                        <a href="{{ app('tenant')->tiktok_url }}" target="_blank" rel="noopener" class="hover:text-accent transition-colors">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                        </a>
                    @endif
                </div>
                @if($footerMenu && (app('tenant')->footer_address || app('tenant')->contact_phone || app('tenant')->contact_email))
                    <div class="text-xs text-slate-400 font-medium">
                        <span class="block font-semibold text-slate-500">Contact Us</span>
                        @foreach(array_filter([app('tenant')->footer_address, app('tenant')->contact_phone, app('tenant')->contact_email]) as $line)
                            <span class="block break-words">{{ $line }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($footerMenu)
                @php
                    // The store's footer menu: a column per item that has links under it, and one for the rest.
                    [$footerColumns, $footerLinks] = collect($footerMenu)->partition(fn ($item) => $item['children']);
                    $footerColumns = $footerLinks->isEmpty() ? $footerColumns : $footerColumns->push(['label' => 'Quick Links', 'url' => null, 'children' => $footerLinks->all()]);
                @endphp
                @foreach($footerColumns as $column)
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">@if($column['url'])<a href="{{ $column['url'] }}" class="hover:text-accent transition-colors">{{ $column['label'] }}</a>@else{{ $column['label'] }}@endif</h4>
                        <ul class="space-y-2 text-xs font-semibold text-slate-500">
                            @foreach($column['children'] as $link)
                                <li>
                                    @if($link['url'])<a href="{{ $link['url'] }}" class="hover:text-accent transition-colors">{{ $link['label'] }}</a>@else{{ $link['label'] }}@endif
                                    @if($link['children'])
                                        <ul class="mt-2 pl-3 space-y-2 font-medium text-slate-400">
                                            @foreach($link['children'] as $sub)
                                                <li><a href="{{ $sub['url'] }}" class="hover:text-accent transition-colors">{{ $sub['label'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @else
            <!-- Column 2: Shop -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">Shop</h4>
                <ul class="space-y-2 text-xs font-semibold text-slate-500">
                    @forelse($footerCategories as $navCat)
                        <li><a href="{{ $navCat->url() }}" class="hover:text-accent transition-colors">{{ $navCat->name }}</a></li>
                    @empty
                        <li><a href="{{ route('storefront.catalog.index') }}" class="hover:text-accent transition-colors">All Products</a></li>
                    @endforelse
                </ul>
            </div>

            <!-- Column 3: Customer Service -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">Customer Service</h4>
                <ul class="space-y-2 text-xs font-semibold text-slate-500">
                    <li><a href="{{ auth('customer')->check() ? route('storefront.account.index') : route('storefront.login') }}" class="hover:text-accent transition-colors">Track Your Order</a></li>
                    <li><a href="{{ route('storefront.page', 'returns') }}" class="hover:text-accent transition-colors">Returns &amp; Refunds Policy</a></li>
                    <li>
                        <span class="block text-slate-500">Contact Us</span>
                        @if(app('tenant')->footer_address)
                            <span class="block text-slate-400 font-medium normal-case">{{ app('tenant')->footer_address }}</span>
                        @endif
                        @if(app('tenant')->contact_phone)
                            <span class="block text-slate-400 font-medium normal-case">{{ app('tenant')->contact_phone }}</span>
                        @endif
                        @if(app('tenant')->contact_email)
                            <span class="block text-slate-400 font-medium normal-case">{{ app('tenant')->contact_email }}</span>
                        @endif
                    </li>
                    <li><a href="{{ route('storefront.page', 'faq') }}" class="hover:text-accent transition-colors">Frequently Asked Questions</a></li>
                </ul>
            </div>

            <!-- Column 4: Company Info -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-widest">Company</h4>
                <ul class="space-y-2 text-xs font-semibold text-slate-500">
                    <li><a href="{{ route('storefront.page', 'about') }}" class="hover:text-accent transition-colors">About Us</a></li>
                    <li><a href="{{ route('storefront.page', 'privacy') }}" class="hover:text-accent transition-colors">Privacy Policy</a></li>
                    <li><a href="{{ route('storefront.page', 'terms') }}" class="hover:text-accent transition-colors">Terms &amp; Conditions</a></li>
                </ul>
            </div>
            @endif
        </div>

        <!-- Payment Icons & Copyright -->
        <div class="border-t border-slate-100 bg-slate-50/50 py-8 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-400 font-semibold">&copy; {{ date('Y') }} {{ app('tenant')->name }}. Powered by <span class="font-bold text-slate-650">GetShopyze</span>.</p>

                <!-- Trust Payment Icons -->
                <div class="flex items-center gap-2.5 opacity-80">
                    <span class="w-12 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[9px] text-[#eb5b25] font-sans">JazzCash</span>
                    <span class="w-12 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[9px] text-[#0a8c42] font-sans">Easypaisa</span>
                    <span class="w-10 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[9px] text-[#1A1F71] font-sans">VISA</span>
                    <span class="w-10 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[9px] text-[#EB001B] font-sans">MC</span>
                    <span class="w-10 h-6 bg-white border border-slate-200 rounded flex items-center justify-center font-bold text-[8px] text-slate-650 font-sans tracking-wide">COD</span>
                </div>
            </div>
        </div>
    </footer>

    <x-storefront.cart-drawer />

    <script>
        (function() {
            var csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            var drawer = document.getElementById('cart-drawer');
            var backdrop = document.getElementById('cart-drawer-backdrop');
            var body = document.getElementById('cart-drawer-body');
            var footer = document.getElementById('cart-drawer-footer');
            var subtotalEl = document.getElementById('cart-drawer-subtotal');
            var badge = document.getElementById('cart-badge-count');
            var rowTemplate = document.getElementById('cart-drawer-row-template');
            var cartLoaded = false;

            window.openCartDrawer = function() {
                drawer.classList.remove('hidden', 'translate-x-full');
                backdrop.classList.remove('hidden');
                drawer.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                if (!cartLoaded) {
                    refreshCartDrawer();
                }
            };

            window.closeCartDrawer = function() {
                drawer.classList.add('translate-x-full');
                backdrop.classList.add('hidden');
                drawer.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
                setTimeout(function() { drawer.classList.add('hidden'); }, 300);
            };

            // Same output as App\Support\Currency::format() in the store's currency.
            var moneyPrefix = @js(\App\Support\Currency::prefix());
            function formatMoney(n) {
                return moneyPrefix + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function jsonHeaders() {
                return {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                };
            }

            function renderCart(data) {
                cartLoaded = true;

                // Stock notice (e.g. "Only 2 left"): shown until the next cart change
                var notice = document.getElementById('cart-drawer-notice');
                if (notice) {
                    notice.textContent = data.notice || '';
                    notice.classList.toggle('hidden', !data.notice);
                }

                // Badge
                if (data.item_count > 0) {
                    badge.textContent = data.item_count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }

                // Items
                body.innerHTML = '';
                if (data.items.length === 0) {
                    body.innerHTML = '<div class="py-16 text-center text-slate-400 text-sm">Your cart is empty.</div>';
                    footer.classList.add('hidden');
                    return;
                }

                data.items.forEach(function(item) {
                    var row = rowTemplate.content.cloneNode(true);
                    var el = row.querySelector('.cart-drawer-row');
                    el.dataset.cartKey = item.cart_key;
                    row.querySelector('.cart-row-image').src = item.image;
                    row.querySelector('.cart-row-image').alt = item.name;
                    row.querySelector('.cart-row-name').textContent = item.name;
                    if (item.variant_name) {
                        var v = row.querySelector('.cart-row-variant');
                        v.textContent = item.variant_name;
                        v.classList.remove('hidden');
                    }
                    row.querySelector('.cart-row-qty').textContent = item.qty;
                    row.querySelector('.cart-row-total').textContent = formatMoney(item.line_total);
                    body.appendChild(row);
                });

                subtotalEl.textContent = formatMoney(data.subtotal);
                footer.classList.remove('hidden');
            }

            window.refreshCartDrawer = function() {
                fetch('{{ route('storefront.cart.index') }}', { headers: jsonHeaders() })
                    .then(function(r) { return r.json(); })
                    .then(renderCart);
            };

            function postCart(url, params) {
                return fetch(url, {
                    method: 'POST',
                    headers: Object.assign(jsonHeaders(), { 'Content-Type': 'application/x-www-form-urlencoded' }),
                    body: new URLSearchParams(params),
                }).then(function(r) { return r.json(); });
            }

            // Intercept every "Add to Cart" form (product cards + product detail page).
            document.addEventListener('submit', function(e) {
                var form = e.target.closest('.add-to-cart-form');
                if (!form) return;
                e.preventDefault();

                var formData = new URLSearchParams(new FormData(form));
                fetch(form.action, {
                    method: 'POST',
                    headers: jsonHeaders(),
                    body: formData,
                })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        renderCart(data);
                        openCartDrawer();
                        // For the scripts of the store's plugins (Plugin::shopEvent).
                        for (var plugin in data.plugin_events) {
                            document.dispatchEvent(new CustomEvent('plugin:' + plugin, { detail: data.plugin_events[plugin] }));
                        }
                    });
            });

            // Header cart icon opens the drawer instead of navigating.
            document.getElementById('cart-icon-trigger').addEventListener('click', function(e) {
                e.preventDefault();
                openCartDrawer();
            });

            backdrop.addEventListener('click', closeCartDrawer);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !drawer.classList.contains('hidden')) {
                    closeCartDrawer();
                }
            });

            // Quantity +/- and remove inside the drawer (event delegation - rows are rebuilt on every render).
            body.addEventListener('click', function(e) {
                var row = e.target.closest('.cart-drawer-row');
                if (!row) return;
                var cartKey = row.dataset.cartKey;
                var qtyEl = row.querySelector('.cart-row-qty');
                var currentQty = parseInt(qtyEl.textContent, 10);

                if (e.target.closest('.cart-row-remove')) {
                    postCart('{{ route('storefront.cart.remove') }}', { cart_key: cartKey }).then(renderCart);
                } else if (e.target.closest('.cart-row-increment')) {
                    postCart('{{ route('storefront.cart.update') }}', { cart_key: cartKey, qty: currentQty + 1 }).then(renderCart);
                } else if (e.target.closest('.cart-row-decrement')) {
                    postCart('{{ route('storefront.cart.update') }}', { cart_key: cartKey, qty: currentQty - 1 }).then(renderCart);
                }
            });
        })();
    </script>
</body>
</html>
