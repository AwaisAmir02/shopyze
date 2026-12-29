@extends('marketing.layout')

@section('title', 'Create Your Store: ' . $plan->name . ' | GetShopyze')
@section('description', 'Name your store, choose its address and create your owner account on GetShopyze.')
@section('noindex', '1')

@section('content')
<section class="mx-auto max-w-2xl px-4 py-12 sm:px-6 sm:py-16">
    <h1 class="text-3xl font-extrabold sm:text-4xl">Create your store</h1>
    <p class="mt-3 text-lg text-muted">Free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}. No card needed.</p>

    @if ($errors->any())
        <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <p class="font-semibold">Please check these details:</p>
            <ul class="mt-1 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('signup.submit', $plan) }}" method="POST" class="mt-8 space-y-8 rounded-2xl border border-line bg-white p-6 sm:p-8">
        @csrf
        <fieldset class="space-y-5">
            <legend class="mb-4 font-heading text-lg font-bold">Your store</legend>
            <div>
                <label for="store_name" class="field-label">Store name</label>
                <input type="text" id="store_name" name="store_name" required maxlength="255" value="{{ old('store_name') }}" class="field">
            </div>
            <div>
                <label for="slug" class="field-label">Store address</label>
                <div class="flex">
                    <input type="text" id="slug" name="slug" required maxlength="255" value="{{ old('slug') }}" autocapitalize="none" autocorrect="off" spellcheck="false" aria-describedby="slug-help" class="field min-w-0 flex-1 rounded-r-none">
                    <span class="inline-flex max-w-[55%] items-center break-all rounded-r-[0.625rem] border border-l-0 border-[#8b919c] bg-surface px-3 text-sm text-muted">.{{ \App\Support\TenantUrl::centralDomain() }}</span>
                </div>
                <p id="slug-help" class="mt-2 text-sm text-muted">Letters, numbers and hyphens. This address stays with your store.</p>
            </div>
        </fieldset>

        <fieldset class="space-y-5 border-t border-line pt-8">
            <legend class="float-left mb-4 w-full font-heading text-lg font-bold">Your account</legend>
            <div class="clear-left">
                <label for="owner_name" class="field-label">Your name</label>
                <input type="text" id="owner_name" name="owner_name" required maxlength="255" autocomplete="name" value="{{ old('owner_name') }}" class="field">
            </div>
            <div>
                <label for="owner_email" class="field-label">Email</label>
                <input type="email" id="owner_email" name="owner_email" required maxlength="255" autocomplete="email" value="{{ old('owner_email') }}" class="field">
            </div>
            <div>
                <label for="owner_password" class="field-label">Password</label>
                <input type="password" id="owner_password" name="owner_password" required minlength="8" maxlength="255" autocomplete="new-password" aria-describedby="password-help" class="field">
                <p id="password-help" class="mt-2 text-sm text-muted">At least 8 characters.</p>
            </div>
        </fieldset>

        <div class="border-t border-line pt-6">
            <p class="text-sm text-muted"><strong class="text-ink">{{ $plan->name }}</strong>, {{ implode(' or ', $plan->prices()) }} per {{ $plan->period() }} after the trial. We don't charge you automatically. <a href="{{ route('marketing.pricing') }}" class="font-semibold text-accent-text underline underline-offset-2">Change plan</a></p>
            <button type="submit" class="btn btn-primary mt-5 w-full py-3.5">Start my free trial</button>
            <p class="mt-4 text-sm text-muted">By creating a store you agree to our <a href="{{ route('marketing.terms') }}" class="underline underline-offset-2">Terms of service</a> and <a href="{{ route('marketing.privacy') }}" class="underline underline-offset-2">Privacy policy</a>.</p>
        </div>
    </form>
</section>
@endsection
