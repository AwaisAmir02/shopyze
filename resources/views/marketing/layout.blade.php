@php
    $links = [
        'Features' => route('marketing.features'),
        'Themes' => route('marketing.themes'),
        'Pricing' => route('marketing.pricing'),
        'About' => route('marketing.about'),
        'Contact' => route('marketing.about') . '#contact',
    ];
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth motion-reduce:scroll-auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('marketing.partials.head')
    <link rel="preload" href="{{ Vite::asset('resources/fonts/manrope-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/marketing.css', 'resources/js/marketing.js'])
</head>
<body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased">
    <a href="#main" class="btn btn-primary sr-only z-50 focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:px-5 focus:py-3">Skip to content</a>

    <header class="sticky top-0 z-40 border-b border-line bg-surface">
        <div class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('marketing.home') }}" class="flex shrink-0">@include('marketing.partials.logo')</a>

            <nav aria-label="Main" class="hidden items-center gap-7 lg:flex">
                @foreach ($links as $label => $href)
                    <a href="{{ $href }}" @if (url()->current() === $href) aria-current="page" @endif class="py-2 text-[0.9375rem] font-medium text-muted transition-colors hover:text-ink aria-[current=page]:font-semibold aria-[current=page]:text-ink">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-5 lg:flex">
                <a href="{{ route('marketing.login') }}" class="py-2 text-[0.9375rem] font-semibold hover:text-accent-text">Store login</a>
                <a href="{{ route('marketing.pricing') }}" class="btn btn-primary">Start free trial</a>
            </div>

            <details class="site-menu lg:hidden">
                <summary class="-mr-2 flex h-11 w-11 items-center justify-center rounded-lg" aria-label="Menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </summary>
                <div class="absolute inset-x-0 top-full max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-b border-line bg-surface px-4 pb-6 pt-2 shadow-lg sm:px-6">
                    <nav aria-label="Menu">
                        @foreach ($links + ['Store login' => route('marketing.login')] as $label => $href)
                            <a href="{{ $href }}" class="block border-b border-line py-3.5 font-medium">{{ $label }}</a>
                        @endforeach
                    </nav>
                    <a href="{{ route('marketing.pricing') }}" class="btn btn-primary mt-5 w-full">Start free trial</a>
                </div>
            </details>
        </div>
    </header>

    <main id="main" class="flex-1">
        @if (session('success'))
            <div class="mx-auto mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-900">{{ session('success') }}</p>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-ink text-sm text-[#a3abb8]">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-10 px-4 py-14 sm:px-6 md:grid-cols-5 lg:px-8">
            <div class="col-span-2 space-y-4">
                @include('marketing.partials.logo', ['dark' => true])
                <p class="max-w-xs leading-relaxed">Your own online store, with your brand, your products and your domain.</p>
            </div>
            @foreach ([
                'Product' => ['Features' => $links['Features'], 'Themes' => $links['Themes'], 'Pricing' => $links['Pricing'], 'Developers' => route('marketing.developers')],
                'Company' => ['About' => $links['About'], 'Contact' => $links['Contact'], 'Store login' => route('marketing.login')],
                'Legal' => ['Privacy policy' => route('marketing.privacy'), 'Terms of service' => route('marketing.terms')],
            ] as $heading => $items)
                <nav aria-label="{{ $heading }}">
                    <p class="mb-3 font-heading font-bold text-white">{{ $heading }}</p>
                    <ul>
                        @foreach ($items as $label => $href)
                            <li><a href="{{ $href }}" class="inline-block py-1.5 hover:text-white">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-6 text-xs sm:px-6 lg:px-8">
                <p>&copy; {{ date('Y') }} GetShopyze. All rights reserved.</p>
                <a href="{{ route('admin.login') }}" rel="nofollow" class="py-1 hover:text-white">Super Admin</a>
            </div>
        </div>
    </footer>
</body>
</html>
