{{-- Logo, search box and icons. $part: App\Services\Builder\Blocks\Regions\HeaderMainBlock; not set for the standard header. --}}
@php
    $cartCount = array_sum(array_column(session()->get('cart', []), 'qty'));
    $wishlistCount = auth('customer')->check() ? \App\Models\Wishlist::where('customer_id', auth('customer')->id())->count() : 0;
@endphp
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center gap-4 sm:gap-6">
            <!-- Logo -->
            <a href="{{ route('storefront.catalog.index') }}" class="flex items-center gap-2 shrink-0">
                @if(app('tenant')->logo_path)
                    <img src="{{ app('tenant')->logo_path }}" alt="{{ app('tenant')->name }}" class="{{ ['small' => 'h-7 max-w-[130px]', 'large' => 'h-14 max-w-[240px]'][$part['logo_size'] ?? ''] ?? 'h-10 max-w-[180px]' }} object-contain">
                @else
                    <span class="p-1.5 bg-accent rounded-lg text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </span>
                    <span class="{{ ['small' => 'text-base', 'large' => 'text-3xl'][$part['logo_size'] ?? ''] ?? 'text-xl' }} font-extrabold text-slate-950 tracking-tight">{{ app('tenant')->name }}</span>
                @endif
            </a>

            <!-- Prominent Search Bar (desktop/tablet; a dedicated mobile search bar renders separately below the header) -->
@if(($part['search'] ?? 'show') === 'show')
            <form action="{{ route('storefront.catalog.index') }}" method="GET" role="search" data-live-search="{{ route('storefront.search.suggest') }}" class="hidden md:flex flex-1 min-w-0 max-w-2xl mx-auto relative">
                <div class="relative w-full">
                    <input type="text" name="search" autocomplete="off" placeholder="{{ filled($part['search_text'] ?? null) ? $part['search_text'] : __('Search for products, brands and categories...') }}" value="{{ request('search') }}"
                        class="w-full ps-11 pe-4 py-3 border border-slate-200 rounded-full text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-all">
                    <div class="absolute inset-y-0 start-0 ps-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <button type="submit" class="absolute inset-y-0 end-1.5 my-1.5 px-4 bg-accent hover:bg-accent-hover text-white text-xs font-bold rounded-full transition-colors hidden sm:block">
                        {{ __('Search') }}
                    </button>
                </div>
                <div data-search-results hidden role="region" aria-live="polite" aria-label="{{ __('Search results') }}" class="absolute z-50 top-full inset-x-0 mt-2 max-h-[70vh] overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl divide-y divide-slate-100 text-start"></div>
            </form>
@else
            <div class="flex-1"></div>
@endif

            <!-- Actions -->
            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
@include('storefront.partials.language-switcher', ['class' => 'hidden sm:block p-2 text-xs font-bold text-slate-600 hover:text-accent'])
                <!-- Wishlist -->
@if(($part['wishlist'] ?? 'show') === 'show')
                <a href="{{ auth('customer')->check() ? route('storefront.wishlist.index') : route('storefront.login') }}" class="p-2 text-slate-600 hover:text-accent transition-colors relative" title="{{ __('Wishlist') }}">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    @if($wishlistCount > 0)
                        <span class="absolute -top-1 -end-0.5 bg-accent text-white text-[9px] font-black px-1.5 py-0.5 rounded-full min-w-[17px] text-center border-2 border-white shadow-sm">{{ $wishlistCount }}</span>
                    @endif
                </a>
@endif

                <!-- Cart (opens the mini-cart drawer via JS; href is the graceful no-JS fallback) -->
                <a href="{{ route('storefront.cart.index') }}" id="cart-icon-trigger" class="relative p-2 text-slate-600 hover:text-accent transition-colors" title="{{ __('Cart') }}">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span id="cart-badge-count" class="absolute -top-1 -end-0.5 bg-rose-500 text-white text-[9px] font-black px-1.5 py-0.5 rounded-full min-w-[17px] text-center border-2 border-white shadow-sm {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}</span>
                </a>

                <div class="h-6 w-px bg-slate-200 mx-1 hidden sm:block"></div>

                <!-- Account dropdown (zero-JS via <details>) -->
                <details class="relative">
                    <summary class="p-2 text-slate-600 hover:text-accent transition-colors cursor-pointer flex items-center gap-1" title="{{ __('Account') }}">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </summary>
                    <div class="absolute end-0 mt-2 w-48 bg-white border border-slate-100 rounded-2xl shadow-lg py-2 z-50">
                        @if(auth('customer')->check())
                            <div class="px-4 py-2 text-xs text-slate-400 font-semibold border-b border-slate-50 mb-1">{{ __('Hi, :name', ['name' => auth('customer')->user()->name]) }}</div>
                            <a href="{{ route('storefront.account.index') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('My Orders') }}</a>
                            <form action="{{ route('storefront.logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-start px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">{{ __('Logout') }}</button>
                            </form>
                        @else
                            <a href="{{ route('storefront.login') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('Login') }}</a>
                            <a href="{{ route('storefront.account.index') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('My Orders') }}</a>
                        @endif
                    </div>
                </details>
            </div>
        </div>
