@extends('layouts.storefront')

@section('title', __('Pay Your Order'))

@section('content')
<div class="max-w-xl mx-auto space-y-6 bg-white border border-slate-100 rounded-3xl p-8 sm:p-12 shadow-sm text-center">
    @if($order->status === 'cancelled')
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('This order was cancelled') }}</h1>
        <p class="text-sm text-slate-500">{{ __('Order :number was not paid in time, so its items can be bought by others again. You have not been charged.', ['number' => $order->order_number]) }}</p>
        <a href="{{ route('storefront.catalog.index') }}" class="block w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg">{{ __('Continue Shopping') }}</a>
    @else
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Your order is not paid yet') }}</h1>
        <p class="text-sm text-slate-500">{{ __('We keep the items of order :number for you for :hours hours.', ['number' => $order->order_number, 'hours' => \App\Services\Orders\OnlinePayments::HOLD_HOURS]) }}</p>
        <p class="text-3xl font-black text-slate-950">{{ $order->money($order->amountDue()) }}</p>
        <div class="space-y-3">
            @if($offered)
                <form action="{{ route('storefront.checkout.pay.start', $order->order_number) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl">{{ __('Pay online now') }}</button>
                </form>
            @endif
            <form action="{{ route('storefront.checkout.pay.cash', $order->order_number) }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-3 border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-bold rounded-xl">{{ __('Pay in cash on delivery instead') }}</button>
            </form>
        </div>
    @endif
</div>
@endsection
