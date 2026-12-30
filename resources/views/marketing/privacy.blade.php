@extends('marketing.layout')

@section('title', 'Privacy Policy | GetShopyze')
@section('description', 'What information GetShopyze collects from store owners and shoppers, how payments are handled, and how to ask us to correct or delete your data.')

@php($contact = config('mail.contact_address'))

@section('content')
@component('marketing.partials.legal', ['title' => 'Privacy Policy', 'intro' => 'How GetShopyze collects, uses and protects information.', 'updated' => 'December 30, 2026'])
    <h2>Information we collect</h2>
    <ul>
        <li><strong>When you create a store:</strong> your name, email address, password (stored in a form we can't read) and store name, and then whatever you add to your store.</li>
        <li><strong>When you contact us:</strong> your message, your name and the address you send it from.</li>
        <li><strong>When you visit:</strong> your IP address and browser type, which are part of keeping you signed in and the site secure.</li>
    </ul>

    <h2>Shoppers</h2>
    <p>Each store on GetShopyze is run by an independent merchant. What shoppers give to a store, such as their name, email, phone number, delivery address and orders, is collected by that merchant. We store and process it for them. Shoppers pay the store in cash, or online on the page of Safepay if the store offers it. They enter their card or account details there, not on GetShopyze: we only receive whether the payment went through, its amount and its reference number.</p>
    <p>A merchant can connect their store to Meta, Google or TikTok to measure their ads. On such a store those services use cookies, and we tell them which pages are visited, what is added to the cart and what is ordered, but not the shopper's name, email, phone number or address. What they collect themselves depends on the merchant's settings there and on their own privacy policies.</p>
    <p>A merchant can also have new orders and customers sent to their own software, with the shopper's name, contact details and address. We send them only to the address that the merchant gives, and the merchant is responsible for what happens to them there.</p>

    <h2 id="payments">Payments</h2>
    <p>When a store owner buys a theme or a plugin, the payment is made on the page of Safepay, our payment provider. You enter your card or account details there, not on GetShopyze, and we never receive your full card number. Safepay handles those details under its own privacy policy.</p>
    <p>Safepay tells us whether the payment went through. We keep a record of what was bought, the amount, the payment's reference number and status, and any refund. We need it to unlock the theme or plugin, to give refunds and for our accounts. For a paid plan we keep a record of the plan, its dates and its payments.</p>

    <h2>How we use information</h2>
    <ul>
        <li>To provide, secure and support your store and account.</li>
        <li>To process payments and refunds.</li>
        <li>To send emails the service needs, such as order updates and password resets.</li>
        <li>To answer your questions and improve the platform.</li>
    </ul>
    <p>We do not sell personal information. We share it only with the companies that help us run the service, such as Safepay and our hosting and email providers, or when the law requires it.</p>

    <h2>Cookies</h2>
    <p>We use essential cookies to keep you signed in and to protect forms from misuse. We do not use advertising cookies. A store that measures its ads does, as described under Shoppers.</p>

    <h2>Keeping and deleting information</h2>
    <p>We keep a store's information while the store is active or paused, and afterwards for as long as the law requires. You can ask us to show, correct or delete your personal information at any time. If you are a shopper, please ask the store you bought from first.</p>

    <h2>Contact</h2>
    <p>Questions about this policy? Email <a href="mailto:{{ $contact }}">{{ $contact }}</a> or use our <a href="{{ route('marketing.about') }}#contact">contact form</a>.</p>
@endcomponent
@endsection
