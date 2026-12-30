<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\StoreLanguage::direction() }}" class="h-full bg-slate-50"{{ $theme->attributes() }}>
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
@isset($regionCanvas)
    @vite('resources/css/builder-canvas.css')
@endisset
@if(filled($customCss = $customCode['custom_css'] ?? app('tenant')->custom_css))
    <style data-custom-css>{{ \App\Support\StoreCode::css($customCss) }}</style>
@endif
</head>
<body class="h-full flex flex-col justify-between text-slate-800 antialiased">

    @php
        // An owner who took the search box out of the header doesn't want the one for phones either.
        $hideSearch = collect($headerSections)->contains(fn ($section) => ($section['data']['part']['search'] ?? null) === 'hide');
    @endphp

    <!-- Store Header -->
    <header class="bg-white border-b border-slate-100 shadow-sm">
@if($headerSections || isset($regionCanvas['header']))
@include('storefront.region', ['region' => 'header', 'sections' => $headerSections])
@else
        <!-- Tier 1: Announcement / Utility Bar -->
        @if(app('tenant')->announcement_bar_enabled)
@include('storefront.header.announcement')
        @endif

        <!-- Tier 2: Main Header Row -->
@include('storefront.header.main')

        <!-- Tier 3: Category Navigation Bar -->
@include('storefront.header.menu')

        <!-- Offer Marquee Strip -->
        @if(app('tenant')->offer_marquee_enabled && app('tenant')->offer_marquee_text)
@include('storefront.header.offer')
        @endif
@endif
    </header>

    <!-- All Categories Drawer -->
    <div id="categories-drawer-overlay" onclick="document.getElementById('categories-drawer').classList.add('hidden', '-translate-x-full'); this.classList.add('hidden');" class="hidden fixed inset-0 bg-slate-950/50 z-50"></div>
    <aside id="categories-drawer" class="hidden fixed top-0 left-0 h-full w-80 max-w-[85vw] bg-white z-50 shadow-2xl transform -translate-x-full transition-transform duration-300 ease-in-out overflow-y-auto">
        <div class="flex items-center justify-between p-5 border-b border-slate-100 sticky top-0 bg-white z-10">
            <h3 class="font-extrabold text-slate-900 text-sm">{{ __('Menu') }}</h3>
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
                            <a href="{{ $grandchild['url'] }}" class="block ps-10 pe-6 py-1.5 text-xs font-medium text-slate-500 hover:text-accent">{{ $grandchild['label'] }}</a>
                        @endforeach
                    @endforeach
                </details>
            @empty
                <p class="px-3 py-4 text-xs text-slate-400">{{ __('No menu items yet.') }}</p>
            @endforelse
@include('storefront.partials.language-switcher', ['class' => 'block px-3 py-3 text-sm font-bold text-slate-800 hover:text-accent'])
        </div>
    </aside>

    <!-- Mobile Search Form (only visible on small screens under header) -->
@unless($hideSearch)
    <div class="bg-white border-b border-slate-100 px-4 py-3 md:hidden">
        <form action="{{ route('storefront.catalog.index') }}" method="GET" class="relative w-full">
            <input type="text" name="search" placeholder="{{ __('Search catalog...') }}" value="{{ request('search') }}"
                class="w-full ps-10 pe-4 py-2 border border-slate-200 rounded-full text-xs focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-all">
            <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
        </form>
    </div>
@endunless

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
@if($footerSections || isset($regionCanvas['footer']))
@include('storefront.region', ['region' => 'footer', 'sections' => $footerSections])
@else
@include('storefront.footer.main')

        <!-- Payment Icons & Copyright -->
@include('storefront.footer.bottom')
@endif
@if(\App\Support\StoreLanguage::choices())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 text-center md:text-end">@include('storefront.partials.language-switcher', ['class' => 'inline-block px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-bold text-slate-700 hover:text-accent'])</div>
@endif
@include('storefront.partials.currency-switcher')
    </footer>

@unless(isset($regionCanvas))
@include('storefront.partials.whatsapp-button')
@endunless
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

            // Same output as App\Support\Currency::format() in the shopper's currency.
            var moneyPrefix = @js(\App\Support\Currency::prefix(\App\Support\Currency::shown()));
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
                    body.innerHTML = '<div class="py-16 text-center text-slate-400 text-sm"></div>';
                    body.firstElementChild.textContent = @js(__('Your cart is empty.'));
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
{{-- Not while the page is being built: the canvas is a still picture of it. --}}
@if(! isset($canvas) && ! isset($regionCanvas) && filled($customJs = $customCode['custom_js'] ?? app('tenant')->custom_js))
    <script data-custom-js>
{{ \App\Support\StoreCode::js($customJs) }}
    </script>
@endif
</body>
</html>
