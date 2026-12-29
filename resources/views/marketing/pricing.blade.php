@extends('marketing.layout')

@section('title', 'Pricing and Plans | GetShopyze')
@section('description', 'See what each GetShopyze plan costs, how many products it includes and whether you can use your own domain, then choose the one that fits your store.')

@section('content')
<section class="px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
    <div class="mx-auto max-w-7xl">
        <h1 class="text-4xl font-extrabold sm:text-5xl">Simple plans for every store</h1>
        <p class="mb-10 mt-4 max-w-2xl text-lg text-muted">Try any plan free for {{ $trialDays }} {{ Str::plural('day', $trialDays) }}. No card needed.</p>
        @include('marketing.partials.plans')
    </div>
</section>
@endsection
