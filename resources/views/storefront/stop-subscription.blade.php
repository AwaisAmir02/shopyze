@extends('layouts.storefront')

@section('title', __('Your Subscription'))

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-sm text-center space-y-5">
    @if(! $subscription->isActive())
        <h1 class="text-2xl font-bold text-slate-900">{{ __('No more reminders') }}</h1>
        <p class="text-sm text-slate-500">{{ __('You will get no more emails to order :product again. If you buy it again, they start again.', ['product' => $subscription->label()]) }}</p>
    @else
        <h1 class="text-2xl font-bold text-slate-900">{{ __('Stop the reminders?') }}</h1>
        <p class="text-sm text-slate-500">{{ $subscription->label() }}, {{ lcfirst(__($subscription->rhythm())) }}. {{ __('The next reminder is for :date. Orders you made already are not cancelled.', ['date' => $subscription->next_on->translatedFormat('M j, Y')]) }}</p>
        <p class="text-sm text-slate-500">{{ __('Only need a break? In') }} <a href="{{ route('storefront.account.index') }}#subscriptions" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ __('your account') }}</a> {{ __('you can skip the next order, or pause.') }}</p>
        <form action="{{ route('storefront.subscription.stop.store', $subscription->token) }}" method="POST">
            @csrf
            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">{{ __('Stop reminding me') }}</button>
        </form>
    @endif
</div>
@endsection
