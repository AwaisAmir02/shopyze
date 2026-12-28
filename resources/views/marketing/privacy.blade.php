@extends('marketing.layout')

@section('title', 'Privacy Policy | GetShopyze')
@section('description', 'What information GetShopyze collects from store owners and shoppers, how we use and protect it, and how to ask us to correct or delete it.')

@php($contact = config('mail.contact_address') ?: config('mail.from.address'))

@section('content')
<section class="py-16 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto space-y-8 text-muted leading-relaxed text-sm">
        <div class="space-y-2">
            <h1 class="text-4xl font-extrabold text-ink tracking-tight">Privacy Policy</h1>
            <p class="text-xs text-muted">How {{ config('app.name') }} collects, uses and protects information.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-ink">Information we collect</h2>
            <p>When you create a store we collect your name, email address, store details and billing information needed to run your subscription. When you contact us we keep the message and the address you send it from.</p>
            <p>Each store on {{ config('app.name') }} is run by an independent merchant. Information that shoppers give to a store (such as their name, email and delivery address) is collected by that merchant and processed by us on the merchant's behalf.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-ink">How we use it</h2>
            <ul class="list-disc pl-5 space-y-1">
                <li>To provide, secure and support your store and account.</li>
                <li>To process subscription payments and send service emails such as receipts and password resets.</li>
                <li>To answer your questions and improve the platform.</li>
            </ul>
            <p>We do not sell personal information.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-ink">Cookies</h2>
            <p>We use essential cookies to keep you signed in and to protect forms against forgery. We do not use advertising cookies.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-ink">Data retention and your rights</h2>
            <p>We keep account data for as long as your store is active and as required by law afterwards. You can ask us to access, correct or delete your personal information at any time.</p>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-ink">Contact</h2>
            <p>Questions about this policy? Email <a href="mailto:{{ $contact }}" class="text-accent-text font-semibold hover:underline">{{ $contact }}</a> or use our <a href="{{ route('marketing.about') }}#contact" class="text-accent-text font-semibold hover:underline">contact form</a>.</p>
        </div>
    </div>
</section>
@endsection
