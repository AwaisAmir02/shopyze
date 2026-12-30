@extends('marketing.layout')

@section('title', 'Pricing and Plans | GetShopyze')
@section('description', 'See what each GetShopyze plan costs, how many products it includes and whether you can use your own domain, then choose the one that fits your store.')

@php
    // true/false become a tick or a dash. Only limits the app enforces differ between plans.
    // The period goes in the row's name when it is the same for every plan.
    $period = $plans->map->period()->unique();
    $per = $period->count() === 1 ? ' per ' . $period->first() : '';
    $price = fn (string $code) => $plans->map(fn ($plan) => isset($plan->prices()[$code]) ? $plan->prices()[$code] . ($per ? '' : ' per ' . $plan->period()) : 'Ask us');
    $differences = array_filter([
        'US dollars' . $per => $price('USD'),
        'Rupees' . $per => $plans->contains(fn ($plan) => $plan->price_pkr !== null) ? $price('PKR') : null,
        'Products' => $plans->map(fn ($plan) => 'Up to ' . number_format($plan->max_products)),
        'Your own domain' => $plans->map(fn ($plan) => $plan->custom_domain_allowed),
    ]);
    $everywhere = [
        'Free GetShopyze address', $freeThemes . ' free ' . Str::plural('theme', $freeThemes), 'Drag and drop page builder', 'Product options with their own stock',
        'Orders and customer emails', 'Cash on delivery and online payment', 'Coupons and gift cards', 'Email campaigns and automations', 'Appointments for services', 'Returns and refunds', 'Delivery methods and tax rates', 'Blog and pages', 'Built-in SEO', 'Media library', 'Support tickets',
    ];
    $faqs = [
        ['Will I be charged when the trial ends?', 'No. We never charge you automatically. When the trial ends your store pauses, and everything in it is kept.'],
        ['How do I pay for a plan?', 'Contact us before or after your trial ends. We arrange the payment with you and switch your plan on.'],
        ['What if I reach my product limit?', 'The products you have stay online. To add more, move to a bigger plan: contact us and we will change it.'],
        ['Can I change my plan later?', 'Yes. Send us a message and we will move your store to another plan. Nothing in your store is lost.'],
        ['Can I get a refund?', 'Payments for a plan are not refunded. A theme or plugin you bought is: ask within 7 days and you get the full price back. The details are in our terms of service.'],
        ['What if I want to stop?', 'Just don\'t renew. Your store stays online until the end of the time you paid for, then it pauses.'],
    ];
@endphp

@section('content')
<section class="px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <h1 class="text-4xl font-extrabold sm:text-5xl">Simple plans for every store</h1>
        <p class="mb-10 mt-4 max-w-2xl text-lg text-muted">Try any plan free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}. No card needed.</p>
        <h2 class="sr-only">Plans</h2>
        @include('marketing.partials.plans')
    </div>
</section>

@if ($plans->isNotEmpty())
    <section class="border-t border-line bg-white px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
        <div class="mx-auto max-w-7xl">
            <h2 id="compare" class="text-3xl font-extrabold sm:text-4xl">Compare the plans</h2>
            <p class="mt-4 max-w-2xl text-lg text-muted">The plans differ in catalog size and domain. The tools are the same on all of them.</p>
            <div class="mt-10 overflow-x-auto" tabindex="0" role="region" aria-labelledby="compare">
                <table class="w-full text-left text-sm sm:text-base">
                    <thead>
                        <tr class="border-b-2 border-ink align-bottom font-heading">
                            <td class="w-[34%] py-4 pr-3"></td>
                            @foreach ($plans as $plan)
                                <th scope="col" class="px-2 py-4 font-bold sm:px-4 sm:text-lg">{{ $plan->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($differences as $name => $values)
                            <tr class="border-b border-line">
                                <th scope="row" class="py-4 pr-3 font-semibold">{{ $name }}</th>
                                @foreach ($values as $value)
                                    <td class="px-2 py-4 sm:px-4">@include('marketing.partials.cell')</td>
                                @endforeach
                            </tr>
                        @endforeach
                        @foreach ($everywhere as $name)
                            <tr class="border-b border-line">
                                <th scope="row" class="py-4 pr-3 font-normal text-muted">{{ $name }}</th>
                                @foreach ($plans as $plan)
                                    <td class="px-2 py-4 sm:px-4">@include('marketing.partials.cell', ['value' => true])</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-8"><a href="{{ route('marketing.features') }}" class="font-semibold text-accent-text underline underline-offset-2">See what each tool does</a></p>
        </div>
    </section>
@endif

<section class="border-t border-line px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto grid max-w-7xl gap-8 lg:grid-cols-3">
        <div>
            <h2 class="text-3xl font-extrabold sm:text-4xl">Paying and plans</h2>
            <p class="mt-4 text-muted">Something else? <a href="{{ route('marketing.about') }}#contact" class="font-semibold text-accent-text underline underline-offset-2">Send us a message</a></p>
        </div>
        @include('marketing.partials.faqs', ['class' => 'lg:col-span-2'])
    </div>
</section>
@endsection
