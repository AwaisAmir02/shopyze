<!DOCTYPE html>
<html lang="en" class="h-full bg-surface">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Store Manager') - {{ app('tenant')->name }}</title>
    @vite(['resources/css/portal.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col md:flex-row overflow-hidden text-ink antialiased">

    @auth('client')
    @php
        $me = auth('client')->user();
        $isOwner = $me->isOwner();
        $organization = $isOwner ? app('tenant')->organization : null;
        $mayAddStore = $isOwner && app('tenant')->isOperational() && \App\Services\ExtraStores::refusal(app('tenant')) === null;
        $menu = array_filter(array_map('array_filter', [
        '' => [
            ['Dashboard', 'client.dashboard', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z', 'client.dashboard'],
            $me->mayUse('analytics') ? ['Analytics', 'client.analytics', 'M4 20V10M10 20V4M16 20v-7M22 20H2', 'client.analytics'] : null,
        ],
        'Catalog' => [
            $me->mayUse('products') ? ['Products', 'client.products.index', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'client.products.*'] : null,
            $me->mayUse('products') ? ['Purchase Orders', 'client.purchase-orders.index', 'M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm10 0a1.5 1.5 0 100-3 1.5 1.5 0 000 3z', ['client.purchase-orders.*', 'client.suppliers.*']] : null,
            $me->mayUse('products') ? ['Locations', 'client.locations.index', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11zm0-8.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z', 'client.locations.*'] : null,
            $me->mayUse('products') ? ['Categories', 'client.categories.index', 'M4 6h16M4 12h16M4 18h7', 'client.categories.*'] : null,
            $me->mayUse('products') ? ['Reviews', 'client.reviews.index', 'M12 4l2.4 5 5.6.8-4 3.9.9 5.5L12 16.6 7.1 19.2l.9-5.5-4-3.9 5.6-.8L12 4z', 'client.reviews.*'] : null,
        ],
        'Sales' => [
            $me->mayUse('orders') ? ['Orders', 'client.orders.index', 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', 'client.orders.*'] : null,
            $me->mayUse('orders') ? ['Bookings', 'client.bookings.index', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', ['client.bookings.*', 'client.availability.*']] : null,
            $me->mayUse('orders') ? ['Subscriptions', 'client.subscriptions.index', 'M4 4v5h5M20 20v-5h-5M5.5 15a7 7 0 0012 2.5L20 15M4 9l2.5-2.5a7 7 0 0112 2.5', 'client.subscriptions.*'] : null,
            $me->mayUse('orders') ? ['Abandoned Checkouts', 'client.abandoned.index', 'M3 3h2l2.5 12h11L21 7H6M9 20h.01M18 20h.01M12 9v3m0 2h.01', 'client.abandoned.*'] : null,
            $me->mayUse('customers') ? ['Customers', 'client.customers.index', 'M17 20h5v-2a4 4 0 00-5-3.87M9 20H2v-2a4 4 0 014-4h3a4 4 0 014 4v2H9zm3-13a4 4 0 11-8 0 4 4 0 018 0zm9 1a3 3 0 11-6 0 3 3 0 016 0z', ['client.customers.index', 'client.customers.show', 'client.customers.segments.*']] : null,
            $me->mayUse('customers') ? ['Newsletter', 'client.customers.newsletter.index', 'M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z', 'client.customers.newsletter.*'] : null,
            $me->mayUse('customers') ? ['Companies', 'client.companies.index', 'M4 21V5a2 2 0 012-2h7a2 2 0 012 2v16m0-11h3a2 2 0 012 2v9M2 21h20M8 7h3M8 11h3M8 15h3', 'client.companies.*'] : null,
            $me->mayUse('coupons') ? ['Coupons', 'client.coupons.index', 'M7 7h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', 'client.coupons.*'] : null,
            $me->mayUse('coupons') ? ['Gift Cards', 'client.gift-cards.index', 'M20 12v9H4v-9M2 7h20v5H2V7zm10 14V7m0 0H7.5a2.5 2.5 0 110-5C11 2 12 7 12 7zm0 0h4.5a2.5 2.5 0 100-5C13 2 12 7 12 7z', 'client.gift-cards.*'] : null,
            $me->mayUse('campaigns') ? ['Campaigns', 'client.campaigns.index', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'client.campaigns.*'] : null,
            $me->mayUse('campaigns') ? ['Automations', 'client.automations.index', 'M13 10V3L4 14h7v7l9-11h-7z', 'client.automations.*'] : null,
        ],
        'Content' => [
            $isOwner ? ['Pages', 'client.pages.index', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'client.pages.*'] : null,
            $me->mayUse('posts') ? ['Blog', 'client.posts.index', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z', 'client.posts.*'] : null,
            $isOwner ? ['Navigation', 'client.navigation.index', 'M4 6h16M4 12h10M4 18h16', 'client.navigation.*'] : null,
            $me->mayUse('media') ? ['Media Library', 'client.media.index', 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', 'client.media.*'] : null,
        ],
        'Store' => [
            $isOwner ? ['Appearance', 'client.appearance.edit', 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01', 'client.appearance.*'] : null,
            $isOwner ? ['Plugins', 'client.plugins.index', 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z', 'client.plugins.*'] : null,
            $isOwner ? ['Staff', 'client.staff.index', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'client.staff.*'] : null,
            $me->mayUse('settings') ? ['Store Settings', 'client.settings.index', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z', 'client.settings.*'] : null,
            $isOwner ? ['Billing / Plans', 'client.billing', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'client.billing'] : null,
            $mayAddStore && ! $organization ? ['Add a Store', 'client.stores.create', 'M4 4h16l1 5a3 3 0 01-6 0 3 3 0 01-6 0 3 3 0 01-6 0l1-5zM5 12v8h7M18 15v6m-3-3h6', 'client.stores.*'] : null,
            $me->mayUse('support') ? ['Support', 'client.support.index', 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'client.support.*'] : null,
        ],
        ]));
    @endphp
    <x-portal.sidebar menu-id="client-menu" :groups="$menu" :user="auth('client')->user()" logout="client.logout">
        <x-slot:brand>
            @if($organization)
                @include('client.partials.store-switcher')
            @else
                <span class="min-w-0 flex items-center gap-2.5 font-heading text-lg font-bold text-white">
                    <span class="p-1.5 bg-accent rounded-lg text-ink">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </span>
                    <span class="truncate">{{ app('tenant')->name }}</span>
                </span>
            @endif
        </x-slot:brand>
    </x-portal.sidebar>
    @endauth

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <!-- Top bar -->
        @auth('client')
        <header class="h-16 shrink-0 border-b border-line bg-white flex items-center justify-between gap-3 px-4 md:px-6">
            @if($searches = array_keys(array_filter(['orders' => $me->mayUse('orders'), 'products' => $me->mayUse('products'), 'customers' => $me->mayUse('customers')])))
            <form action="{{ route('client.search') }}" method="GET" role="search" data-live-search="{{ route('client.search') }}" class="relative flex-1 max-w-md">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                <input type="search" name="q" autocomplete="off" aria-label="Search {{ \Illuminate\Support\Arr::join($searches, ', ', ' and ') }}" placeholder="Search {{ implode(', ', $searches) }}" value="{{ request()->routeIs('client.search') && is_string(request('q')) ? request('q') : '' }}"
                    class="block w-full pl-9 pr-3 py-2 border border-field rounded-xl text-sm text-ink placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep">
                <div data-search-results hidden aria-live="polite" class="absolute z-40 left-0 mt-2 w-full min-w-72 max-h-[70vh] overflow-y-auto bg-white border border-line rounded-2xl shadow-xl divide-y divide-line"></div>
            </form>
            @else
            <span></span>
            @endif
            <div class="flex items-center gap-4">
                @php
                    $storefrontUrl = \App\Support\TenantUrl::forTenant(app('tenant'));
                @endphp
                <a href="{{ $storefrontUrl }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-accent-text hover:text-ink font-semibold border border-accent-line hover:border-accent-line px-3 py-1.5 rounded-lg bg-accent-soft transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    <span class="sr-only sm:not-sr-only">Visit Storefront</span>
                </a>
            </div>
        </header>
        @endauth

        <div class="p-6 md:p-8 space-y-6">
            <x-portal.flash />

            @yield('content')
        </div>
    </main>

    @include('client.partials.media-picker')
</body>
</html>
