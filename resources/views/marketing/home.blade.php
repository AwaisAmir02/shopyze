@extends('marketing.layout')

@section('title', 'GetShopyze | Build Your Own Online Store')
@section('description', 'Create your own online store with GetShopyze. Pick a theme, build your pages by drag and drop, add your products and manage orders from one dashboard.')

@php
    $trial = $trialDays . '-day';
    $domainPlans = $plans->where('custom_domain_allowed', true)->pluck('name')->join(', ', ' and ');
    $steps = [
        ['Choose your store name', 'Sign up with your email and you get a store address straight away, with a sample product to look at.'],
        ['Make it yours', 'Pick a theme, set your colors and logo, and add your own products and photos.'],
        ['Share your address', 'Your store is online from the first minute. Send the link to your customers when you are ready.'],
    ];
    $rows = [
        ['variants', 'Sizes, colors and stock that stay right', 'Give a product as many options as it needs. Each one can have its own price change, stock count and photos.', ['Color swatches shoppers can click', 'Stock counted for each option', 'A media library, so you upload a photo once'], 'The product variants screen, with color and size options, prices and stock'],
        ['orders', 'Every order in one list', 'See what was bought, by whom and where it goes. Move each order from pending to shipped to completed.', ['Search by order number, filter by status', 'Coupons with a percentage or fixed discount', 'Limits on how often and how long a coupon works'], 'The orders list in the store dashboard, with customers, totals and statuses'],
        ['blog-post', 'A blog and pages that search engines can read', 'Write posts and pages in a simple editor. Your store handles the technical part of being found.', ['A sitemap that updates itself', 'Clean addresses and search tags on every page', 'Previews that look right when a link is shared'], 'The blog post editor, with title, address, excerpt and formatting tools'],
    ];
    $faqs = array_filter([
        ['Do I need to know how to code?', 'No. You choose a theme, drag blocks onto your pages and fill in forms. There is nothing to install.'],
        ['Do I need a card to start?', "No. The {$trial} trial starts with your name, email and store name. We never charge you automatically."],
        ['What happens when the trial ends?', 'Your store pauses and everything in it is kept. Contact us to choose a plan, we arrange the payment with you, and your store comes back as you left it.'],
        $domainPlans ? ['Can I use my own domain?', "Yes, with {$domainPlans}. You add a record at your domain provider to prove the domain is yours, and we connect it. Every store also has a free GetShopyze address."] : null,
        ['Can I change my theme later?', 'Yes, whenever you like. Your products, pages and orders stay exactly as they are, and you can preview a theme on your own store first.'],
        ['Which currencies can I sell in?', 'Each store shows its prices in one currency: US dollars or Pakistani rupees.'],
    ]);
@endphp

@section('content')
{{-- Hero --}}
<section class="overflow-hidden px-4 pb-16 pt-12 sm:px-6 sm:pt-16 lg:px-8 lg:pb-24">
    <div class="mx-auto grid max-w-7xl items-center gap-12 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-5">
            <h1 class="text-[2.6rem] font-extrabold leading-[1.08] sm:text-6xl">Your own online store, ready in minutes</h1>
            <p class="mt-6 max-w-lg text-lg leading-relaxed text-muted">Pick a theme, add your products and manage every order from one simple dashboard. No code needed.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#pricing" class="btn btn-primary">Start your free trial</a>
                <a href="#features" class="btn btn-secondary">See what you get</a>
            </div>
            <p class="mt-4 text-sm text-muted">Free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}. No card needed.</p>
        </div>
        <div class="relative lg:col-span-7">
            @include('marketing.partials.shot', ['name' => 'store', 'widths' => [800, 1600], 'sizes' => '(min-width: 1024px) 700px, 100vw', 'eager' => true, 'alt' => 'A demo clothing store made with GetShopyze, showing a banner and a row of products with prices in rupees', 'class' => 'rounded-xl border border-line shadow-xl'])
            <img src="/images/marketing/store-phone-480.webp" width="480" height="985" alt="The same store on a phone" decoding="async" class="absolute -bottom-8 right-4 hidden h-auto w-36 rounded-2xl border-4 border-ink shadow-xl sm:block lg:-left-10 lg:right-auto">
        </div>
    </div>
</section>

{{-- Steps --}}
<section class="border-y border-line bg-white px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-3xl font-extrabold sm:text-4xl">Three steps to a live store</h2>
        <ol class="mt-10 grid gap-10 md:grid-cols-3">
            @foreach ($steps as [$title, $text])
                <li>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent font-heading text-lg font-extrabold" aria-hidden="true">{{ $loop->iteration }}</span>
                    <h3 class="mt-5 text-xl font-bold">{{ $title }}</h3>
                    <p class="mt-2 leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Themes --}}
<section id="themes" class="scroll-mt-18 px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-3xl font-extrabold sm:text-4xl">{{ count($themes) }} themes, one store</h2>
        <p class="mt-4 max-w-2xl text-lg text-muted">This is the same demo store in each theme. Switch whenever you like: your products, pages and orders stay as they are.</p>
        <ul class="mt-10 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-6">
            @foreach ($themes as $theme)
                <li class="{{ $loop->index < 2 ? 'lg:col-span-3' : 'lg:col-span-2' }}">
                    @include('marketing.partials.shot', ['name' => 'theme-' . $theme->key, 'widths' => [600, 1100], 'sizes' => '(min-width: 1024px) ' . ($loop->index < 2 ? '600px' : '400px') . ', (min-width: 640px) 50vw, 100vw', 'alt' => "The demo store in the {$theme->name} theme", 'class' => 'rounded-xl border border-line'])
                    <h3 class="mt-4 text-lg font-bold">{{ $theme->name }}</h3>
                    <p class="mt-1 text-muted">{{ $theme->description }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- Features --}}
<section id="features" class="scroll-mt-18 bg-ink px-4 py-16 text-white sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-extrabold sm:text-4xl">Build your pages by drag and drop</h2>
            <p class="mt-4 text-lg leading-relaxed text-[#c3c9d2]">Drop in product grids, galleries, videos, text and more, and see the real page as you work. Nothing changes for shoppers until you press Publish.</p>
        </div>
        @include('marketing.partials.shot', ['name' => 'page-builder', 'widths' => [800, 1600], 'sizes' => '(min-width: 1280px) 1216px, 100vw', 'alt' => 'The page builder: blocks on the left, the page in the middle and settings for the selected block on the right', 'class' => 'mt-10 rounded-xl'])
    </div>
</section>

<section class="bg-white px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl space-y-16 lg:space-y-24">
        @foreach ($rows as [$image, $title, $text, $points, $alt])
            <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-16">
                <div class="{{ $loop->even ? 'lg:order-2' : '' }}">
                    <h2 class="text-2xl font-extrabold sm:text-3xl">{{ $title }}</h2>
                    <p class="mt-4 text-lg leading-relaxed text-muted">{{ $text }}</p>
                    <ul class="mt-6 space-y-3">
                        @foreach ($points as $point)
                            <li class="flex gap-3">
                                <svg class="mt-1 h-4 w-4 shrink-0 text-accent-text" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>
                @include('marketing.partials.shot', ['name' => $image, 'widths' => [600, 1200], 'sizes' => '(min-width: 1024px) 580px, 100vw', 'alt' => $alt, 'class' => 'rounded-xl border border-line'])
            </div>
        @endforeach
    </div>
</section>

{{-- Pricing --}}
<section id="pricing" class="scroll-mt-18 border-t border-line px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-3xl font-extrabold sm:text-4xl">Pick a plan by the size of your catalog</h2>
        <p class="mb-10 mt-4 max-w-2xl text-lg text-muted">Every plan starts with a free {{ $trial }} trial.</p>
        @include('marketing.partials.plans')
    </div>
</section>

{{-- FAQ --}}
<section class="border-t border-line bg-white px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto grid max-w-7xl gap-8 lg:grid-cols-3">
        <div>
            <h2 class="text-3xl font-extrabold sm:text-4xl">Questions people ask first</h2>
            <p class="mt-4 text-muted">Something else? <a href="{{ route('marketing.about') }}#contact" class="font-semibold text-accent-text underline underline-offset-2">Send us a message</a></p>
        </div>
        <div class="border-t border-line lg:col-span-2">
            @foreach ($faqs as [$question, $answer])
                <details class="faq group border-b border-line">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 py-5 font-heading text-lg font-bold">
                        {{ $question }}
                        <svg class="h-5 w-5 shrink-0 text-muted transition-transform group-open:rotate-45 motion-reduce:transition-none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </summary>
                    <p class="max-w-2xl pb-6 leading-relaxed text-muted">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- Final call --}}
<section class="bg-accent px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-8">
        <div>
            <h2 class="text-3xl font-extrabold sm:text-4xl">Open your store today</h2>
            <p class="mt-3 text-lg">Try everything free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}. No card needed.</p>
        </div>
        <a href="#pricing" class="btn bg-ink px-7 py-4 text-white hover:bg-black">Start your free trial</a>
    </div>
</section>
@endsection
