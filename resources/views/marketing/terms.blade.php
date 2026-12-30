@extends('marketing.layout')

@section('title', 'Terms of Service | GetShopyze')
@section('description', 'The rules for running an online store on GetShopyze: free trials, plans, buying themes and plugins, refunds, your duties to customers and acceptable use.')

@php($contact = config('mail.contact_address'))

@section('content')
@component('marketing.partials.legal', ['title' => 'Terms of Service', 'intro' => 'The rules for using GetShopyze to run an online store.', 'updated' => 'December 30, 2026'])
    <h2>Your account</h2>
    <p>You are responsible for giving us correct account details, for keeping your password secure and for everything done in your store's admin with your login.</p>

    <h2>Free trial and plans</h2>
    <p>A new store starts with a free trial. The trial needs no card, and nothing is charged when it ends. To keep the store running after that you choose a paid plan: contact us, and we arrange the payment with you and switch the plan on.</p>
    <p>A plan runs until the date shown on your store's Billing page. If it is not renewed, the storefront and the admin are paused until it is. Everything in your store is kept while it is paused.</p>
    <p>The limits of your plan, such as the number of products, apply while you are on that plan.</p>

    <h2>Buying a theme or a plugin</h2>
    <p>Some themes and plugins may be for sale. Each is paid for once, at the price shown when you buy it, and can then be used on the store it was bought for. You can turn a plugin you bought off and on again without paying again. Payment is made on the page of Safepay, our payment provider. A theme is unlocked, and a plugin turned on, when Safepay confirms the payment.</p>

    <h2 id="refunds">Refunds</h2>
    <ul>
        <li><strong>Themes:</strong> ask within 7 days of buying a theme and we refund the full price. The money goes back through Safepay to the card or account you paid with. The store can then no longer use the theme, and if it was using it, it returns to the free Classic theme. Your products, pages and orders are not affected.</li>
        <li><strong>Plugins:</strong> the same applies: ask within 7 days of buying a plugin and we refund the full price, back through Safepay. The plugin is then turned off, and your store can no longer use it.</li>
        <li><strong>Plans:</strong> payments for a plan are not refunded, neither for the time already used nor for the time that is left. If you decide to stop, your store stays online until the end of the time you paid for.</li>
    </ul>
    <p>To ask for a refund, email <a href="mailto:{{ $contact }}">{{ $contact }}</a> or send a support ticket from your dashboard. Tell us your store address and which theme or plugin it is about.</p>

    <h2>Your store and your customers</h2>
    <p>You are the seller to your customers. Their orders are paid to you, in cash or through your own payment account, and not to us. You are responsible for your products, prices, taxes, deliveries, returns and refunds, and for following the laws that apply to your business, including consumer protection and privacy law.</p>

    <h2>Acceptable use</h2>
    <p>Do not use GetShopyze to sell illegal goods, infringe the rights of others, send spam, or try to disrupt the platform or get into parts of it that are not yours. We may suspend stores that do.</p>

    <h2>Changes and contact</h2>
    <p>We may update these terms and will tell store owners about important changes. Questions? Email <a href="mailto:{{ $contact }}">{{ $contact }}</a> or use our <a href="{{ route('marketing.about') }}#contact">contact form</a>.</p>
@endcomponent
@endsection
