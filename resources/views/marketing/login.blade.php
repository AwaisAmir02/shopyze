@extends('marketing.layout')

@section('title', 'Store Login | GetShopyze')
@section('description', 'Enter your store address to open your GetShopyze store admin.')
@section('noindex', '1')

@section('content')
<section class="mx-auto max-w-md px-4 py-16 sm:px-6 sm:py-24">
    <h1 class="text-3xl font-extrabold">Log in to your store</h1>
    <p class="mt-3 text-muted">Every store has its own login page. Tell us your store address and we'll take you there.</p>

    <form action="{{ route('marketing.login.find') }}" method="POST" class="mt-8 rounded-2xl border border-line bg-white p-6 sm:p-8">
        @csrf
        <label for="store" class="field-label">Store address</label>
        <input type="text" id="store" name="store" required maxlength="255" value="{{ old('store') }}" autocapitalize="none" autocorrect="off" spellcheck="false"
               aria-describedby="store-help @error('store') store-error @enderror" @error('store') aria-invalid="true" @enderror class="field">
        <p id="store-help" class="mt-2 text-sm text-muted">For example: my-store.{{ \App\Support\TenantUrl::centralDomain() }}, just my-store, or your own domain.</p>
        @error('store')
            <p id="store-error" role="alert" class="mt-2 text-sm font-medium text-rose-700">{{ $message }}</p>
        @enderror
        <button type="submit" class="btn btn-primary mt-6 w-full">Continue to login</button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">Don't have a store yet? <a href="{{ route('marketing.pricing') }}" class="font-semibold text-accent-text underline underline-offset-2">See the plans</a></p>
</section>
@endsection
