@extends('layouts.storefront')

@section('title', __('Write a Review'))

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <h1 class="text-2xl font-bold text-slate-900">{{ __('How do you like it?') }}</h1>
    @if($errors->any())
        <p role="alert" class="p-4 bg-rose-50 border border-rose-100 rounded-xl text-sm text-rose-800">{{ $errors->first() }}</p>
    @endif
    @forelse($products as $product)
        @php
            $mine = $reviews->get($product->id);
            $isThis = old('product_id') == $product->id;
            $rating = (int) ($isThis ? old('rating') : $mine?->rating);
        @endphp
        <form action="{{ $url }}" method="POST" class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-4">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <div class="flex items-center gap-4">
                @if($product->images->first())<img src="{{ $product->images->first()->path }}" alt="" class="w-14 h-14 rounded-xl object-cover shrink-0">@endif
                <h2 class="font-bold text-slate-900 min-w-0 break-words">{{ $product->name }}</h2>
            </div>
            @if($mine)<p class="text-xs text-slate-500">{{ __('You reviewed this on :date. You can change it.', ['date' => \App\Support\StoreTime::shown($mine->updated_at, 'M j, Y')]) }}</p>@endif
            <fieldset>
                <legend class="text-sm font-semibold text-slate-700">{{ __('Your rating') }}</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach([1, 2, 3, 4, 5] as $stars)
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="{{ $stars }}" required @checked($rating === $stars) class="sr-only peer">
                            <span class="block px-3 py-2 border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 peer-checked:bg-amber-100 peer-checked:border-amber-500 peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500">{{ $stars }} <span aria-hidden="true">★</span><span class="sr-only">{{ Str::plural('star', $stars) }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="block text-sm font-semibold text-slate-700">{{ __('Your review') }} <span class="font-normal text-slate-500">{{ __('(optional)') }}</span>
                <textarea name="body" rows="4" maxlength="2000" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm font-normal text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">{{ $isThis ? old('body') : $mine?->body }}</textarea>
            </label>
            <label class="block text-sm font-semibold text-slate-700">{{ __('Your name') }} <span class="font-normal text-slate-500">{{ __('(everybody sees it)') }}</span>
                <input type="text" name="name" required maxlength="60" value="{{ $isThis ? old('name') : ($mine?->name ?? $name) }}" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm font-normal text-slate-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </label>
            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">{{ $mine ? __('Save my review') : __('Send my review') }}</button>
        </form>
    @empty
        <p class="text-sm text-slate-500">{{ __('What you ordered is no longer in this store.') }}</p>
    @endforelse
</div>
@endsection
