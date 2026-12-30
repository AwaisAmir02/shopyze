@extends('marketing.layout')

@section('title', 'About Us and Contact | GetShopyze')
@section('description', 'Learn what GetShopyze is and how we work, or send us a message with your questions about plans, themes, domains and your online store.')

@php
    $contact = config('mail.contact_address');
    $promises = [
        'No code, no installing' => 'You choose a theme, drag blocks onto your pages and fill in forms. We look after the hosting side.',
        'Your store is yours' => 'Your name, your logo, your products and your own web address if your plan includes it. Your products, orders and customers are kept apart from every other store.',
        'Paid the way your customers pay' => 'Shoppers pay cash on delivery, or online if you connect your own Safepay account. The money goes straight to you, not through us.',
        'No surprise charges' => 'The trial needs no card and nothing is charged automatically. When it ends, your store pauses and waits for you.',
        'The same tools for everyone' => 'Every plan has the page builder, orders, coupons, blog and SEO tools. Bigger plans add room for more products.',
        'What you see is what you get' => 'The screens on this website are real ones from a demo store. If we don\'t have a feature, we don\'t list it.',
    ];
@endphp

@section('content')
<section class="px-4 pb-14 pt-14 sm:px-6 sm:pt-20 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <h1 class="max-w-3xl text-4xl font-extrabold leading-tight sm:text-5xl">Selling online should not need a developer</h1>
        <p class="mt-5 max-w-2xl text-lg leading-relaxed text-muted">GetShopyze gives you an online store you can run yourself. You bring the products. We provide the storefront your customers see and the dashboard where you manage it.</p>
    </div>
</section>

<section class="border-y border-line bg-white px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto max-w-7xl">
        <h2 class="text-3xl font-extrabold sm:text-4xl">How we work</h2>
        <dl class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($promises as $name => $text)
                <div class="border-t-2 border-ink pt-4">
                    <dt class="font-heading text-lg font-bold">{{ $name }}</dt>
                    <dd class="mt-2 leading-relaxed text-muted">{{ $text }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-10"><a href="{{ route('marketing.features') }}" class="btn btn-secondary">See every feature</a></p>
    </div>
</section>

<section id="contact" class="scroll-mt-18 px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
    <div class="mx-auto grid max-w-7xl gap-8 lg:grid-cols-5 lg:gap-16">
        <div class="lg:col-span-2">
            <h2 class="text-3xl font-extrabold sm:text-4xl">Contact us</h2>
            <p class="mt-4 text-lg leading-relaxed text-muted">Ask about plans, themes, your own domain or anything else. We reply by email.</p>
            <p class="mt-4 text-muted">You can also write to <a href="mailto:{{ $contact }}" class="break-words font-semibold text-accent-text underline underline-offset-2">{{ $contact }}</a>.</p>
            <p class="mt-4 text-muted">Already have a store? Send a support ticket from your dashboard, so we know which store it is about.</p>
        </div>

        <form action="{{ route('marketing.contact') }}" method="POST" class="space-y-5 rounded-2xl border border-line bg-white p-6 sm:p-8 lg:col-span-3">
            @csrf
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    <p class="font-semibold">Your message was not sent:</p>
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            {{-- Honeypot: hidden from people, bots tend to fill it --}}
            <div class="hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="contact_name" class="field-label">Your name</label>
                    <input type="text" id="contact_name" name="name" required maxlength="100" autocomplete="name" value="{{ old('name') }}" class="field">
                </div>
                <div>
                    <label for="contact_email" class="field-label">Email</label>
                    <input type="email" id="contact_email" name="email" required maxlength="255" autocomplete="email" value="{{ old('email') }}" class="field">
                </div>
            </div>
            <div>
                <label for="contact_message" class="field-label">Message</label>
                <textarea id="contact_message" name="message" rows="6" required minlength="10" maxlength="5000" class="field">{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary w-full sm:w-auto">Send message</button>
        </form>
    </div>
</section>
@endsection
