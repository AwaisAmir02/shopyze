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
        $isOwner = auth('client')->user()->hasRole('Owner');
        $menu = [
        '' => [
            ['Dashboard', 'client.dashboard', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z', 'client.dashboard'],
        ],
        'Catalog' => [
            ['Products', 'client.products.index', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'client.products.*'],
            ['Categories', 'client.categories.index', 'M4 6h16M4 12h16M4 18h7', 'client.categories.*'],
        ],
        'Sales' => [
            ['Orders', 'client.orders.index', 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', 'client.orders.*'],
            ['Customers', 'client.customers.index', 'M17 20h5v-2a4 4 0 00-5-3.87M9 20H2v-2a4 4 0 014-4h3a4 4 0 014 4v2H9zm3-13a4 4 0 11-8 0 4 4 0 018 0zm9 1a3 3 0 11-6 0 3 3 0 016 0z', 'client.customers.*'],
            ['Coupons', 'client.coupons.index', 'M7 7h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', 'client.coupons.*'],
        ],
        'Content' => array_filter([
            $isOwner ? ['Pages', 'client.pages.index', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'client.pages.*'] : null,
            ['Blog', 'client.posts.index', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z', 'client.posts.*'],
            $isOwner ? ['Navigation', 'client.navigation.index', 'M4 6h16M4 12h10M4 18h16', 'client.navigation.*'] : null,
            ['Media Library', 'client.media.index', 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', 'client.media.*'],
        ]),
        'Store' => array_filter([
            $isOwner ? ['Appearance', 'client.appearance.edit', 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01', 'client.appearance.*'] : null,
            $isOwner ? ['Plugins', 'client.plugins.index', 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z', 'client.plugins.*'] : null,
            ['Store Settings', 'client.settings.index', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z', 'client.settings.*'],
            $isOwner ? ['Billing / Plans', 'client.billing', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'client.billing'] : null,
            ['Support', 'client.support.index', 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'client.support.*'],
        ]),
        ];
    @endphp
    <x-portal.sidebar menu-id="client-menu" :groups="$menu" :user="auth('client')->user()" logout="client.logout">
        <x-slot:brand>
            <span class="min-w-0 flex items-center gap-2.5 font-heading text-lg font-bold text-white">
                <span class="p-1.5 bg-accent rounded-lg text-ink">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </span>
                <span class="truncate">{{ app('tenant')->name }}</span>
            </span>
        </x-slot:brand>
    </x-portal.sidebar>
    @endauth

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <!-- Top bar -->
        @auth('client')
        <header class="h-16 shrink-0 border-b border-line bg-white flex items-center justify-between px-6">
            <div class="flex-1"></div>
            <div class="flex items-center gap-4">
                @php
                    $storefrontUrl = \App\Support\TenantUrl::forTenant(app('tenant'));
                @endphp
                <a href="{{ $storefrontUrl }}" target="_blank" class="inline-flex items-center gap-1 text-xs text-accent-text hover:text-ink font-semibold border border-accent-line hover:border-accent-line px-3 py-1.5 rounded-lg bg-accent-soft transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    Visit Storefront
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
