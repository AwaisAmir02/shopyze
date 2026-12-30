@extends('layouts.storefront')

@section('title', 'Your Subscription')

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-sm text-center space-y-5">
    @if(! $subscription->isActive())
        <h1 class="text-2xl font-bold text-slate-900">No more reminders</h1>
        <p class="text-sm text-slate-500">You will get no more emails to order {{ $subscription->label() }} again. If you buy it again, they start again.</p>
    @else
        <h1 class="text-2xl font-bold text-slate-900">Stop the reminders?</h1>
        <p class="text-sm text-slate-500">{{ $subscription->label() }}, {{ lcfirst($subscription->rhythm()) }}. The next reminder is for {{ $subscription->next_on->format('M j, Y') }}. Orders you made already are not cancelled.</p>
        <p class="text-sm text-slate-500">Only need a break? In <a href="{{ route('storefront.account.index') }}#subscriptions" class="font-semibold text-indigo-600 hover:text-indigo-800">your account</a> you can skip the next order, or pause.</p>
        <form action="{{ route('storefront.subscription.stop.store', $subscription->token) }}" method="POST">
            @csrf
            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Stop reminding me</button>
        </form>
    @endif
</div>
@endsection
