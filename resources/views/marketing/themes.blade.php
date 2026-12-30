@extends('marketing.layout')

@section('title', 'Online Store Themes | GetShopyze')
@section('description', 'See the GetShopyze themes on a real demo store, on a computer and on a phone. Preview any theme on your own store and switch without losing anything.')

@php
    // What each theme suits. A theme added later still shows, without this line.
    $suits = [
        'classic' => 'A safe start for any shop. It keeps out of the way and lets your own colors lead.',
        'boutique' => 'Jewelry, home decor, handmade goods: anything where the mood matters as much as the price.',
        'fresh' => 'Skincare, food, children\'s things and other friendly, everyday brands.',
        'bold' => 'Streetwear, sports and sales. Prices and buttons are hard to miss.',
        'minimal' => 'Fashion, art and electronics with strong photos that need no decoration.',
        'artisan' => 'Pottery, leather, woodwork, coffee: things made slowly and by hand.',
        'luxe' => 'Perfume, watches, bridal wear and gifts that should feel like an occasion.',
        'playful' => 'Toys, stationery, sweets and clothes for children.',
        'circuit' => 'Phones, computers, gadgets and spare parts.',
        'garden' => 'Plants, organic food, natural cosmetics and things for the home.',
        'editorial' => 'Books, fashion and brands that tell a story with every product.',
    ];
    $font = fn (?array $font) => $font ? trim(explode(',', $font['family'])[0], "' ") : null;
@endphp

@section('content')
<section class="px-4 pb-6 pt-14 sm:px-6 sm:pt-20 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <h1 class="max-w-3xl text-4xl font-extrabold leading-tight sm:text-5xl">{{ count($themes) }} themes for your online store</h1>
        <p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">Same demo store, same products, {{ count($themes) }} different looks. Every theme works on computers and phones, and you can change its colors.</p>
        <nav aria-label="Themes" class="mt-8 flex flex-wrap gap-2">
            @foreach ($themes as $theme)
                <a href="#{{ $theme->key }}" class="flex items-center gap-2.5 rounded-lg border border-line bg-white px-4 py-2 font-semibold hover:border-muted"><span class="h-3.5 w-3.5 rounded-full" style="background: {{ $theme->colors['primary_color'] }}" aria-hidden="true"></span>{{ $theme->name }}</a>
            @endforeach
        </nav>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    @foreach ($themes as $theme)
        @php($listing = $listings[$theme->key])
        <section id="{{ $theme->key }}" class="scroll-mt-18 border-b border-line py-14 last:border-0 lg:py-20">
            <div class="grid gap-6 lg:grid-cols-3 lg:gap-12">
                <div>
                    <h2 class="text-3xl font-extrabold sm:text-4xl">{{ $theme->name }}</h2>
                    <p class="mt-2 font-semibold text-accent-text">{{ $listing->is_for_sale ? $listing->formattedPrice() . ', paid once' : 'Free' }}</p>
                </div>
                <div>
                    <p class="text-lg leading-relaxed">{{ $theme->description }}</p>
                    @isset($suits[$theme->key])
                        <p class="mt-2 leading-relaxed text-muted">{{ $suits[$theme->key] }}</p>
                    @endisset
                </div>
                <dl class="grid grid-cols-[auto_1fr] content-start gap-x-6 gap-y-2">
                    <dt class="text-muted">Headings</dt><dd class="font-semibold">{{ $font($theme->headingFont ?? $theme->font) }}</dd>
                    <dt class="text-muted">Text</dt><dd class="font-semibold">{{ $font($theme->font) }}</dd>
                    <dt class="text-muted">Starting colors</dt>
                    <dd class="flex gap-1.5">
                        @foreach (['primary_color', 'background_color', 'text_color'] as $color)
                            <span class="h-6 w-6 rounded-md border border-line" style="background: {{ $theme->colors[$color] }}"><span class="sr-only">{{ $theme->colors[$color] }}</span></span>
                        @endforeach
                    </dd>
                </dl>
            </div>
            <div class="mt-8 grid items-start gap-4 sm:grid-cols-[3.05fr_1fr] sm:gap-6">
                @include('marketing.partials.shot', ['name' => 'theme-' . $theme->key, 'widths' => [600, 1100], 'sizes' => '(min-width: 1280px) 900px, (min-width: 640px) 75vw, 100vw', 'eager' => $loop->first, 'alt' => "The demo store's homepage in the {$theme->name} theme", 'class' => 'rounded-xl border border-line'])
                @include('marketing.partials.shot', ['name' => 'theme-' . $theme->key . '-phone', 'widths' => [300, 600], 'sizes' => '(min-width: 1280px) 290px, (min-width: 640px) 25vw, 200px', 'eager' => $loop->first, 'alt' => "A product page in the {$theme->name} theme on a phone", 'class' => 'hidden rounded-xl border border-line sm:block'])
            </div>
        </section>
    @endforeach
</div>

<section class="border-t border-line bg-white px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-3xl font-extrabold sm:text-4xl">Changing themes is safe</h2>
        <div class="mt-10 grid gap-10 md:grid-cols-3">
            @foreach ([
                'Look before you switch' => 'Preview any theme on your own store, with your own products. Shoppers see nothing until you choose it.',
                'Nothing gets lost' => 'Your products, pages, orders and menus stay as they are. Only the look changes.',
                'Go back any time' => 'Return to a theme you used before and the colors you had there come back too.',
            ] as $title => $text)
                <div>
                    <h3 class="text-xl font-bold">{{ $title }}</h3>
                    <p class="mt-2 leading-relaxed text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@include('marketing.partials.cta', ['title' => 'See your products in any theme'])
@endsection
