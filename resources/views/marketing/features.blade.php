@extends('marketing.layout')

@section('title', 'Online Store Features | GetShopyze')
@section('description', 'Everything a GetShopyze store can do: a drag and drop page builder, product options, stock, orders, coupons, shipping, a blog and built-in SEO.')

@php
    $groups = [
        'design' => ['Design', [
            ['menus', 'Menus you arrange yourself', 'Link to a page, a category, a product or any address, then drag the links into order.', ['Dropdown menus, up to three levels', 'A menu for the header and one for the footer', 'Your own logo, colors and announcement bar', 'Pages for your story, delivery and returns, ready to edit'], 'The navigation screen, with menu links that can be dragged, edited or removed'],
        ]],
        'products' => ['Products', [
            ['product-page', 'Product pages that answer the question', 'Shoppers see the options, the stock and the price before they add to the bag.', ['Click a color to choose it', 'Photos that change with the chosen option', 'Stock shown as it is right now'], 'A product page with photo, price, color swatches and an add to bag button'],
            ['variants', 'Options with their own price and stock', 'Add sizes, colors or anything else. Each option can cost more or less and keeps its own count.', ['A price change for each option', 'Separate stock for each option', 'Categories, sub-categories and tags to keep things tidy', 'Add or change many products at once with a CSV file'], 'The product variants screen, with color and size options, prices and stock'],
        ]],
        'selling' => ['Selling', [
            ['orders', 'Orders that stay organised', 'Every order is in one list with the customer, the total and where it stands.', ['Cash on delivery, or online through your own Safepay account', 'Search by order number, customer or phone, filter by status, payment or date', 'Tracking numbers, packing slips and a CSV export', 'An email to the shopper when an order is placed or its status changes', 'Stock is checked again at checkout, so two shoppers can\'t buy the last one'], 'The orders list in the store dashboard, with customers, totals and statuses'],
            ['coupons', 'Coupons for every occasion', 'Make a code, choose what it gives, and set when it starts and ends.', ['A percentage, a fixed amount, free delivery, or buy some and get some', 'For the whole store or only some products', 'Start and end dates', 'Shoppers enter the code at checkout'], 'The coupons screen, with three discount codes and their dates'],
            ['shipping', 'Delivery and tax on your terms', 'Offer the delivery options you really have and charge the tax rate you need.', ['As many delivery methods as you like, each with its price and time', 'Tax rates by country', 'Show prices in other currencies, at rates you set'], 'The shipping settings, with two delivery methods and their prices'],
        ]],
        'content' => ['Blog and SEO', [
            ['blog-post', 'Write, publish, get found', 'A blog and pages with a simple editor. The technical side of search is already done.', ['A sitemap that updates itself', 'Product prices and stock in a form search engines understand', 'A title, picture and text ready for when a link is shared', 'SEO Tools, a plugin that is free on every plan: search previews, redirects, broken links and a checkup'], 'The blog post editor, with title, address, excerpt and formatting tools'],
        ]],
    ];
    $more = [
        'Appointments' => 'Sell a service, set your opening hours, and let shoppers book a free time on their own.',
        'Email campaigns' => 'Write to all your customers or a group of them. Every email has an unsubscribe link.',
        'Automations' => 'An email that sends itself, such as a thank-you a week after an order was completed.',
        'Gift cards' => 'Make codes with credit that shoppers use at checkout, in one go or bit by bit.',
        'Abandoned checkouts' => 'See who left at checkout and send them a link back to their bag.',
        'Orders you write yourself' => 'Take an order by phone, or record a sale at your counter. Stock and totals stay right.',
        'Returns and refunds' => 'Shoppers ask from their account. You approve, note the refund and put items back in stock.',
        'Products bought again and again' => 'Customers get an email with a link when it is time for their next order. Nothing is charged by itself.',
        'Business customers' => 'Give a company its own prices and let it pay by invoice.',
        'Several countries' => 'Sell to other countries in their currency, with their own delivery options.',
        'Stock in several places' => 'Keep count per shop or warehouse, and move stock between them.',
        'Connect your own software' => 'Send new orders and customers to an address of yours. Our page for developers explains how.',
        'Media library' => 'Upload a photo once and use it on products, pages and posts. You can see where each photo is used.',
        'Sales at a glance' => 'Revenue, orders and top products for the days you choose, next to the days before.',
        'Work with a team' => 'Invite staff to help with products, orders and the blog. You choose what each person can open.',
        'Fit the theme to you' => 'Choose text sizes, button shapes and the page width. Each theme remembers its own.',
        'Customer accounts' => 'Shoppers can sign up, see their orders and keep a wishlist.',
        'Search, filters and sorting' => 'Shoppers can search your catalog and narrow it by price.',
        'Your own domain' => 'Use your own web address on plans that include it. Every store also gets a free one.',
        'Works on phones' => 'Your storefront and your dashboard both adapt to small screens.',
        'Help when you need it' => 'Send us a support ticket from your dashboard and follow the replies there.',
    ];
@endphp

@section('content')
<section class="px-4 pb-14 pt-14 sm:px-6 sm:pt-20 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <h1 class="max-w-3xl text-4xl font-extrabold leading-tight sm:text-5xl">Everything you need to run an online store</h1>
        <p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">Design, products, orders and marketing in one dashboard. The screens below are the real ones, from a demo store.</p>
        <nav aria-label="On this page" class="mt-8 flex flex-wrap gap-2">
            @foreach ($groups as $id => [$label])
                <a href="#{{ $id }}" class="rounded-lg border border-line bg-white px-4 py-2 font-semibold hover:border-muted">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</section>

@foreach ($groups as $id => [$label, $items])
    @if ($id === 'design')
        <section id="design" class="scroll-mt-18 bg-ink px-4 py-16 text-white sm:px-6 lg:px-8 lg:py-24">
            <div class="mx-auto max-w-7xl">
                <h2 class="text-3xl font-extrabold sm:text-4xl">{{ $label }}</h2>
                <div class="mt-6 grid gap-6 lg:grid-cols-2 lg:gap-16">
                    <div>
                        <h3 class="text-xl font-bold">Build pages by drag and drop</h3>
                        <p class="mt-3 text-lg leading-relaxed text-[#c3c9d2]">Drag blocks onto the page and see the result as you go. Work on a draft for as long as you like: shoppers see it only when you publish.</p>
                    </div>
                    <ul class="grid content-start gap-3 sm:grid-cols-2">
                        @foreach (['Sliders, galleries and video', 'Product grids and category tiles', 'Text, buttons and testimonials', 'Colors and spacing for each block', 'Your header and footer too', 'Undo and redo, also after publishing'] as $point)
                            <li class="flex gap-3"><svg class="mt-1 h-4 w-4 shrink-0 text-accent" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
                @include('marketing.partials.shot', ['name' => 'page-builder', 'widths' => [800, 1600], 'sizes' => '(min-width: 1280px) 1216px, 100vw', 'alt' => 'The page builder: blocks on the left, the page in the middle and settings for the selected block on the right', 'class' => 'mt-10 rounded-xl'])
            </div>
        </section>
    @endif
    <section @if ($id !== 'design') id="{{ $id }}" @endif class="scroll-mt-18 border-b border-line px-4 py-16 sm:px-6 lg:px-8 lg:py-20 {{ $loop->odd ? 'bg-white' : '' }}">
        <div class="mx-auto max-w-7xl space-y-14 lg:space-y-20">
            @if ($id !== 'design')
                <h2 class="text-3xl font-extrabold sm:text-4xl">{{ $label }}</h2>
            @endif
            @foreach ($items as [$image, $title, $text, $points, $alt])
                @include('marketing.partials.feature', compact('image', 'title', 'text', 'points', 'alt') + ['flip' => $loop->even, 'tag' => 'h3'])
            @endforeach
        </div>
    </section>
@endforeach

<section class="px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-3xl font-extrabold sm:text-4xl">Also included</h2>
        <dl class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($more as $name => $text)
                <div class="border-t-2 border-ink pt-4">
                    <dt class="font-heading text-lg font-bold">{{ $name }}</dt>
                    <dd class="mt-2 leading-relaxed text-muted">{{ $text }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

@include('marketing.partials.cta', ['title' => 'Try all of it on your own store'])
@endsection
