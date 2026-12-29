<!DOCTYPE html>
<html lang="en" class="h-full bg-surface">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin') - GetShopyze</title>
    <link rel="icon" href="/brand/icon.svg" type="image/svg+xml">
    @vite(['resources/css/portal.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col md:flex-row overflow-hidden text-ink antialiased">

    @auth('admin')
    @php
        $menu = [
        '' => [
            ['Dashboard', 'admin.dashboard', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z', 'admin.dashboard'],
        ],
        'Stores' => [
            ['Tenants (Stores)', 'admin.tenants.index', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'admin.tenants.*'],
            ['Subscriptions', 'admin.subscriptions.index', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'admin.subscriptions.*'],
            ['Support Tickets', 'admin.support.index', 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'admin.support.*'],
        ],
        'Catalog' => [
            ['Plans', 'admin.plans.index', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'admin.plans.*'],
            ['Themes', 'admin.themes.index', 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01', 'admin.themes.*'],
            ['Plugins', 'admin.plugins.index', 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z', 'admin.plugins.*'],
        ],
        'Money' => [
            ['Sales', 'admin.sales.index', 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', 'admin.sales.*'],
            ['Invoices', 'admin.invoices.index', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'admin.invoices.*'],
        ],
        ];
    @endphp
    <x-portal.sidebar menu-id="admin-menu" :groups="$menu" :user="auth('admin')->user()" logout="admin.logout">
        <x-slot:brand>
            <span class="flex items-center gap-2">@include('marketing.partials.logo', ['dark' => true]) <span class="text-xs font-semibold">Admin</span></span>
        </x-slot:brand>
    </x-portal.sidebar>
    @endauth

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <!-- Top bar -->
        @auth('admin')
        <header class="h-16 shrink-0 border-b border-line bg-white flex items-center justify-end px-6">
            <div class="flex items-center gap-4">
                <span class="text-xs bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-semibold">System Online</span>
            </div>
        </header>
        @endauth

        <div class="p-6 md:p-8 space-y-6">
            <x-portal.flash />

            @yield('content')
        </div>
    </main>

</body>
</html>
