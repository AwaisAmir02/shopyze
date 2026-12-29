@extends('layouts.storefront')

@section('title', 'Request a Return')

@section('content')
@php
    $left = $order->returnable();
@endphp
<div class="max-w-xl mx-auto bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
    <div>
        <a href="{{ route('storefront.account.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">← Back to my account</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Request a return</h1>
        <p class="text-sm text-slate-500">Order #{{ $order->order_number }}. The store looks at your request and answers by email.</p>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-xs rounded-r-md">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form action="{{ route('storefront.account.return.store', $order->id) }}" method="POST" class="space-y-5">
        @csrf
        <fieldset class="space-y-3">
            <legend class="text-sm font-semibold text-slate-700 mb-2">How many do you want to return?</legend>
            @foreach($order->items as $item)
                @continue($left[$item->id] < 1)
                <label class="flex items-center gap-3 text-sm text-slate-700">
                    <input type="number" name="items[{{ $item->id }}]" min="0" max="{{ $left[$item->id] }}" value="{{ old("items.{$item->id}", $loop->count === 1 ? 1 : 0) }}" class="w-20 px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    <span>of {{ $left[$item->id] }} × {{ $item->label() }}</span>
                </label>
            @endforeach
        </fieldset>
        <div>
            <label for="reason" class="block text-sm font-semibold text-slate-700">Why do you want to return it?</label>
            <textarea name="reason" id="reason" rows="4" required maxlength="1000" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">{{ old('reason') }}</textarea>
        </div>
        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">Send request</button>
    </form>
</div>
@endsection
