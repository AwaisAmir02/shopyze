@extends('layouts.storefront')

@section('title', __('Shopping Bag'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="border-b border-slate-100 pb-4">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('Shopping Bag') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Review your selected items before proceeding to checkout.') }}</p>
    </div>

    @if(count($cart) > 0)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            <!-- Items list -->
            <div class="lg:col-span-2 space-y-4">
                @foreach($cart as $key => $item)
                    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-6 hover:border-slate-200 transition-colors">
                        <div class="flex items-center gap-4 w-full sm:w-auto">
                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-20 h-20 object-cover rounded-2xl border border-slate-100 shrink-0">
                            <div class="space-y-1">
                                <span class="font-bold text-slate-900 text-base block">{{ $item['name'] }}</span>
                                @if($item['variant_name'])
                                    <span class="inline-flex px-2 py-0.5 bg-indigo-50 text-indigo-700 text-[10px] font-bold rounded border border-indigo-100 uppercase tracking-wider">{{ $item['variant_name'] }}</span>
                                @endif
                                <span class="text-xs text-slate-400 block mt-1">@price($item['price']) {{ __('each') }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-6 w-full sm:w-auto pt-4 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                            <div class="text-start sm:text-end">
                                <span class="font-black text-slate-950 text-lg block">{{ \App\Support\Currency::format(\App\Support\Currency::convert($item['price']) * $item['qty'], \App\Support\Currency::shown()) }}</span>
                                <span class="text-xs text-slate-400 block mt-0.5">{{ __('Quantity:') }} <strong class="text-slate-700">{{ $item['qty'] }}</strong></span>
                            </div>

                            <form action="{{ route('storefront.cart.remove') }}" method="POST" class="shrink-0">
                                @csrf
                                <input type="hidden" name="cart_key" value="{{ $key }}">
                                <button type="submit" class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition-all hover:scale-105" title="{{ __('Remove Item') }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Summary panel -->
            <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6 sm:p-8 space-y-6">
                <div>
                    <h3 class="font-bold text-slate-900 text-lg">{{ __('Order Summary') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">{{ __('Shipping options and region taxes will be added during checkout.') }}</p>
                </div>

                <div class="border-t border-slate-150 pt-4 flex justify-between text-sm font-semibold text-slate-600">
                    <span>{{ __('Subtotal:') }}</span>
                    <span class="text-slate-950 font-black text-base">{{ \App\Support\Currency::format(\App\Support\Currency::bagPrice($cart), \App\Support\Currency::shown()) }}</span>
                </div>
                @if(\App\Models\Market::usable()->contains->isForeign())
                    <p class="text-xs text-slate-500">{{ __('The currency you pay in depends on where we deliver to. Checkout shows it before you order.') }}</p>
                @elseif(\App\Support\Currency::isConverted())
                    <p class="text-xs text-slate-500">{{ __('You pay in :currency: :amount before delivery and tax.', ['currency' => \App\Support\Currency::current(), 'amount' => \App\Support\Currency::format($subtotal)]) }}</p>
                @endif

                <a href="{{ route('storefront.checkout.index') }}" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all flex items-center justify-center gap-1.5 transform hover:-translate-y-0.5">
                    {{ __('Proceed to Checkout') }}
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </a>
                
                <a href="{{ route('storefront.catalog.index') }}" class="block w-full py-3 px-4 text-center text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors">
                    {{ __('Continue Shopping') }}
                </a>
            </div>
        </div>
    @else
        <div class="bg-white border border-slate-100 rounded-3xl p-12 text-center text-slate-400 space-y-4 shadow-sm">
            <div class="w-16 h-16 bg-slate-50 border border-slate-150 rounded-full flex items-center justify-center mx-auto text-slate-350">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </div>
            <p class="font-medium text-slate-500">{{ __('Your shopping bag is currently empty.') }}</p>
            <a href="{{ route('storefront.catalog.index') }}" class="inline-flex items-center gap-1.5 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-250 transition-all">
                {{ __('Browse Store Products') }}
            </a>
        </div>
    @endif
</div>
@endsection
