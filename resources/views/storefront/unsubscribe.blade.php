@extends('layouts.storefront')

@section('title', __('Unsubscribe'))

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-sm text-center space-y-5">
    @if($customer->unsubscribed_at)
        <h1 class="text-2xl font-bold text-slate-900">{{ __('You are unsubscribed') }}</h1>
        <p class="text-sm text-slate-500">{{ __(':store won\'t send you offers and news any more. You still get emails about your orders.', ['store' => app('tenant')->name]) }}</p>
    @else
        <h1 class="text-2xl font-bold text-slate-900">{{ __('Unsubscribe?') }}</h1>
        <p class="text-sm text-slate-500">{{ __('You will no longer get offers and news from :store. Emails about your orders still come.', ['store' => app('tenant')->name]) }}</p>
        <form action="{{ $url }}" method="POST">
            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">{{ __('Unsubscribe') }}</button>
        </form>
    @endif
</div>
@endsection
