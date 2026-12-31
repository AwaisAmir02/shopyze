@extends('layouts.storefront')

@section('title', __('Track My Order'))

@section('content')
<div class="max-w-xl mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-sm space-y-6">
    @if($order)
        @php
            // Goods that are handed over at once, and appointments, aren't sent.
            $steps = $order->needsDelivery() ? ['pending' => __('Order received'), 'processing' => __('Being prepared'), 'shipped' => $order->shipping_method === \App\Models\Order::PICKUP ? __('Ready for you') : __('On its way'), 'completed' => __('Completed')] : ['pending' => __('Received'), 'processing' => __('Confirmed'), 'completed' => __('Completed')];
            $at = array_search($order->status, array_keys($steps), true);
        @endphp
        <div class="space-y-1">
            <h1 class="text-2xl font-bold text-slate-900 break-words">{{ __('Order #:number', ['number' => $order->order_number]) }}</h1>
            <p class="text-sm text-slate-500">{{ __('Placed :date', ['date' => \App\Support\StoreTime::shown($order->created_at, 'M j, Y')]) }} · {{ $order->money($order->total) }} · {{ $order->payment_status === 'paid' ? __('Paid') : __('Not paid yet') }}</p>
        </div>
        @if($order->status === 'cancelled')
            <p class="p-4 bg-rose-50 border border-rose-100 rounded-xl text-sm font-semibold text-rose-800">{{ __('This order was cancelled.') }}</p>
        @else
            <ol class="space-y-3 text-sm">
                @foreach(array_values($steps) as $i => $step)
                    <li class="flex items-center gap-3 {{ $at !== false && $i <= $at ? 'font-semibold text-slate-900' : 'text-slate-400' }}" @if($i === $at) aria-current="step" @endif>
                        <span class="shrink-0 w-6 h-6 rounded-full flex items-center justify-center text-xs {{ $at !== false && $i <= $at ? 'bg-emerald-600 text-white' : 'bg-slate-100' }}" aria-hidden="true">{{ $at !== false && $i <= $at ? '✓' : $i + 1 }}</span>
                        <span>{{ $step }}@if($i === $at && $order->status_since)<span class="block text-xs font-medium text-slate-500">{{ __('Since :date', ['date' => \App\Support\StoreTime::shown($order->status_since, 'M j, Y')]) }}</span>@endif</span>
                    </li>
                @endforeach
            </ol>
        @endif
        @if($order->tracking_number)
            <p class="p-4 bg-slate-50 border border-slate-100 rounded-xl text-sm text-slate-700">{{ __('Tracking number:') }} <strong class="font-mono break-all">{{ $order->tracking_number }}</strong></p>
        @endif
        @if($order->booking)
            <p class="text-sm text-slate-700">{{ $order->booking->product->name }}: {{ \App\Support\StoreTime::shown($order->booking->starts_at) }}</p>
        @endif
        <ul class="border-t border-slate-100 pt-4 space-y-2 text-sm text-slate-700">
            @foreach($order->items as $item)
                <li class="break-words">{{ $item->label() }} × {{ $item->qty }}</li>
            @endforeach
        </ul>
        @foreach($order->returns as $return)
            <p class="text-sm text-slate-500">{{ __('Return ' . $return->status) }}{{ $return->refund_amount > 0 ? ': ' . $order->money($return->refund_amount) : '' }}</p>
        @endforeach
        <a href="{{ route('storefront.track') }}" class="inline-block text-sm font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Look up another order') }}</a>
    @else
        <div class="space-y-1">
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Track My Order') }}</h1>
            <p class="text-sm text-slate-500">{{ __('You need no account: enter the order number from your email, and the email you ordered with.') }}</p>
        </div>
        @if($errors->any())
            <p role="alert" class="p-4 bg-rose-50 border border-rose-100 rounded-xl text-sm text-rose-800">{{ $errors->first() }}</p>
        @endif
        <form action="{{ route('storefront.track.find') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="order_number" class="block text-sm font-semibold text-slate-700">{{ __('Order number') }}</label>
                <input type="text" name="order_number" id="order_number" required maxlength="50" autocomplete="off" value="{{ old('order_number', $number) }}" placeholder="{{ __('ORD-AB12CD34') }}"
                    class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm uppercase placeholder:normal-case focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>
            <div>
                <label for="track_email" class="block text-sm font-semibold text-slate-700">{{ __('Email') }}</label>
                <input type="email" name="email" id="track_email" required maxlength="255" autocomplete="email" value="{{ old('email') }}"
                    class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm">{{ __('Show my order') }}</button>
        </form>
    @endif
</div>
@endsection
