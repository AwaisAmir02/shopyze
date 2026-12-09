<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Launch Your Online Store') - GetShopyze</title>
    <!-- Inter & Outfit Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Outfit', sans-serif;
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">

    <!-- Header Navigation -->
    <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('marketing.home') }}" class="flex items-center gap-2">
                <span class="p-2 bg-indigo-600 rounded-xl text-white shadow-md shadow-indigo-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </span>
                <span class="text-xl font-extrabold text-slate-900 tracking-tight">GetShopyze</span>
            </a>
            
            <nav class="hidden md:flex items-center gap-8">
                <a href="{{ route('marketing.home') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600 transition-colors {{ request()->routeIs('marketing.home') ? 'text-indigo-600' : '' }}">Home</a>
                <a href="{{ route('marketing.pricing') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600 transition-colors {{ request()->routeIs('marketing.pricing') ? 'text-indigo-600' : '' }}">Pricing Plans</a>
                <a href="{{ route('marketing.about') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600 transition-colors {{ request()->routeIs('marketing.about') ? 'text-indigo-600' : '' }}">About & Contact</a>
            </nav>

            <div class="flex items-center gap-4">
                <a href="{{ route('admin.login') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600 transition-colors">Super Admin</a>
                <a href="{{ route('marketing.pricing') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all transform hover:-translate-y-0.5">
                    Get Started
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1">
        @if(session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 border-t border-slate-800 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 bg-indigo-600 rounded-lg text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    </span>
                    <span class="text-lg font-bold text-white tracking-tight">GetShopyze</span>
                </div>
                <p class="text-sm text-slate-500">The easiest way to launch, run, and scale your independent online shop.</p>
            </div>
            
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">Platform</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('marketing.pricing') }}" class="hover:text-white transition-colors">Pricing Plans</a></li>
                    <li><a href="{{ route('marketing.home') }}#features" class="hover:text-white transition-colors">Features Tour</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">Support</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('marketing.about') }}" class="hover:text-white transition-colors">Contact Support</a></li>
                    <li><a href="{{ route('marketing.privacy') }}" class="hover:text-white transition-colors">Privacy Policy</a></li>
                    <li><a href="{{ route('marketing.terms') }}" class="hover:text-white transition-colors">Terms of Service</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">Company</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('marketing.about') }}" class="hover:text-white transition-colors">About Us</a></li>
                    <li><a href="{{ route('admin.login') }}" class="hover:text-white transition-colors">Super Admin Portal</a></li>
                </ul>
            </div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-12 pt-8 border-t border-slate-800 text-center text-xs text-slate-600">
            <p>&copy; {{ date('Y') }} GetShopyze SaaS. All rights reserved. Created for independent businesses globally.</p>
        </div>
    </footer>

</body>
</html>
