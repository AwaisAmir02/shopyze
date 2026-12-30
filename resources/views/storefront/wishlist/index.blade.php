@extends('layouts.storefront')

@section('title', __('My Wishlist'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-white border border-slate-100 p-6 sm:p-8 rounded-3xl shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">{{ __('My Wishlist') }}</h1>
        <p class="text-sm text-slate-500">{{ __('Products you\'ve saved for later.') }}</p>
    </div>

    @if($wishlist->isEmpty())
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm py-16 text-center text-slate-400 space-y-3">
            <svg class="w-10 h-10 mx-auto text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
            <p>{{ __('Your wishlist is empty.') }}</p>
            <a href="{{ route('storefront.catalog.index') }}" class="inline-flex px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition-colors">
                {{ __('Browse Products') }}
            </a>
        </div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
            @foreach($wishlist as $item)
                @php $product = $item->product; @endphp
                <div class="product-card bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-300 flex flex-col">
                    <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="block relative overflow-hidden bg-slate-50 aspect-square shrink-0">
                        @if($product->images->first())
                            <img src="{{ $product->images->first()->path }}" alt="{{ $product->name }}" class="w-full h-full object-cover object-center">
                        @else
                            <span class="absolute inset-0 flex items-center justify-center text-slate-400 text-xs">{{ __('No Image') }}</span>
                        @endif
                    </a>
                    <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                        <div class="space-y-1">
                            <span class="text-[9px] font-extrabold text-accent bg-accent-light border border-indigo-50 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $product->category->name ?? __('General') }}</span>
                            <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-accent transition-colors line-clamp-2 leading-snug">
                                {{ $product->name }}
                            </a>
                            <span class="block text-sm font-extrabold text-slate-900">@price($product->price)</span>
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-slate-50">
                            <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="flex-1 text-center py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition-colors">
                                {{ __('View') }}
                            </a>
                            <form action="{{ route('storefront.wishlist.remove') }}" method="POST">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" class="p-2 rounded-xl border border-slate-200 text-slate-400 hover:text-rose-600 hover:border-rose-200 transition-colors" title="{{ __('Remove from wishlist') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
