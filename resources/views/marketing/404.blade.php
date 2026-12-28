@extends('marketing.layout')

@section('title', 'Page Not Found | GetShopyze')
@section('description', 'This page does not exist on GetShopyze.')
@section('noindex', '1')

@section('content')
<section class="mx-auto max-w-2xl px-4 py-24 text-center sm:px-6 sm:py-32">
    <p class="font-heading text-lg font-bold text-accent-text">404</p>
    <h1 class="mt-3 text-4xl font-extrabold sm:text-5xl">We can't find that page</h1>
    <p class="mt-5 text-lg text-muted">The link may be old, or the address may have a typo.</p>
    <div class="mt-9 flex flex-wrap justify-center gap-3">
        <a href="{{ route('marketing.home') }}" class="btn btn-primary">Go to the homepage</a>
        <a href="{{ route('marketing.about') }}#contact" class="btn btn-secondary">Contact us</a>
    </div>
    <p class="mt-8 text-sm text-muted">Looking for your own store's admin? <a href="{{ route('marketing.login') }}" class="font-semibold text-accent-text underline underline-offset-2">Store login</a></p>
</section>
@endsection
