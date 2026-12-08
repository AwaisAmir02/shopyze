@extends('layouts.storefront')

@section('title', $pageTitle . ' - ' . $tenant->name)

@php
    $contactLine = collect([
        $tenant->contact_email ? '<a href="mailto:' . e($tenant->contact_email) . '" class="text-indigo-600 font-semibold hover:underline">' . e($tenant->contact_email) . '</a>' : null,
        $tenant->contact_phone ? e($tenant->contact_phone) : null,
    ])->filter()->implode(' · ');
@endphp

@section('content')
<div class="max-w-3xl mx-auto bg-white border border-slate-100 rounded-3xl p-8 sm:p-10 shadow-sm space-y-6 text-sm text-slate-600 leading-relaxed">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $pageTitle }}</h1>

    @switch($page)
        @case('about')
            <p>Welcome to <strong class="text-slate-900">{{ $tenant->name }}</strong>{{ $tenant->tagline ? ' — ' . $tenant->tagline : '' }}.</p>
            @if($tenant->subheadline)
                <p>{{ $tenant->subheadline }}</p>
            @endif
            <p>We hand-pick every product in our catalogue and are here to help before and after you buy.</p>
            @break

        @case('faq')
            <div class="space-y-4">
                <div>
                    <h2 class="font-bold text-slate-900">How do I track my order?</h2>
                    <p><a href="{{ route('storefront.login') }}" class="text-indigo-600 font-semibold hover:underline">Sign in</a> to your account to see every order and its status. Checked out as a guest? Use <a href="{{ route('storefront.password.request') }}" class="text-indigo-600 font-semibold hover:underline">Forgot your password?</a> with the email you ordered with to set a password and access your history.</p>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900">How long does delivery take?</h2>
                    <p>Delivery times depend on the shipping method chosen at checkout; the estimate is shown next to each option.</p>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900">Can I return an item?</h2>
                    <p>Yes. See our <a href="{{ route('storefront.page', 'returns') }}" class="text-indigo-600 font-semibold hover:underline">Returns &amp; Refunds Policy</a>.</p>
                </div>
            </div>
            @break

        @case('returns')
            <p>If you are not happy with your purchase, contact us within <strong class="text-slate-900">14 days</strong> of delivery to arrange a return.</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>Items should be unused and in their original packaging.</li>
                <li>Please include your order number when you contact us.</li>
                <li>Once we receive and check the item, your refund is issued to the original payment method.</li>
            </ul>
            <p>Faulty or incorrect items are always replaced or refunded at no cost to you.</p>
            @break

        @case('privacy')
            <p>{{ $tenant->name }} uses the details you provide (name, email, delivery address) only to process and deliver your orders, provide customer support and, if you subscribe, send our newsletter.</p>
            <p>We never sell your personal information. Payment and account data are handled securely, and we use essential cookies only to keep your cart and sign-in working.</p>
            <p>You can ask us to access, correct or delete your information at any time.</p>
            @break

        @case('terms')
            <p>By placing an order with {{ $tenant->name }} you agree to these terms.</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>Prices and availability can change without notice; your order is confirmed at checkout.</li>
                <li>We may cancel an order if an item turns out to be unavailable, in which case you are fully refunded.</li>
                <li>Returns are handled under our <a href="{{ route('storefront.page', 'returns') }}" class="text-indigo-600 font-semibold hover:underline">Returns &amp; Refunds Policy</a>.</li>
            </ul>
            @break
    @endswitch

    <div class="pt-4 border-t border-slate-100 text-xs text-slate-500">
        Questions? Contact {{ $tenant->name }}
        @if($contactLine)
            : {!! $contactLine !!}
        @endif
        @if($tenant->footer_address)
            <span class="block mt-1">{{ $tenant->footer_address }}</span>
        @endif
    </div>
</div>
@endsection
