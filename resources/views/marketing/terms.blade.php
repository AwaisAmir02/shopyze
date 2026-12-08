@extends('marketing.layout')

@section('title', 'Terms of Service - ' . config('app.name'))

@php($contact = config('mail.contact_address') ?: config('mail.from.address'))

@section('content')
<section class="py-16 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto space-y-8 text-slate-600 leading-relaxed text-sm">
        <div class="space-y-2">
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Terms of Service</h1>
            <p class="text-xs text-slate-400">The rules for using {{ config('app.name') }} to run an online store.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Your account</h2>
            <p>You are responsible for the accuracy of your account details, for keeping your password secure and for all activity in your store's admin, including by staff you invite.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Subscriptions</h2>
            <p>Stores run on a monthly subscription for the plan you choose. If a subscription is not renewed, the store's admin and storefront are paused until it is. Plan limits (such as the number of products) apply while you are on that plan.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Your store and your customers</h2>
            <p>You are the seller to your customers. You are responsible for your products, pricing, taxes, fulfilment, refunds and for complying with the laws that apply to your business, including consumer-protection and privacy law.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Acceptable use</h2>
            <p>Do not use {{ config('app.name') }} to sell illegal goods, infringe others' rights, send spam or attempt to disrupt or gain unauthorized access to the platform. We may suspend stores that do.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Changes and contact</h2>
            <p>We may update these terms and will notify store owners of material changes. Questions? Email <a href="mailto:{{ $contact }}" class="text-indigo-600 font-semibold hover:underline">{{ $contact }}</a>.</p>
        </div>
    </div>
</section>
@endsection
