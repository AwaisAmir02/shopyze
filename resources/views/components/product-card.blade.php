@props(['product', 'inWishlist' => false])

@php
    $hasDiscount = $product->hasDiscount();
    $isNew = $product->isNew();
    $hasVariants = $product->variants->isNotEmpty();
    $image = $product->images->first();
@endphp

<div class="product-card bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 flex flex-col group relative">
    <!-- Badge -->
    @if($hasDiscount || $isNew)
        <div class="absolute top-3 start-3 z-10">
            @if($hasDiscount)
                <span dir="ltr" class="px-2 py-0.5 bg-rose-500 text-white text-[9px] font-black rounded-md shadow-sm uppercase tracking-wide">-{{ $product->discountPercent() }}%</span>
            @elseif($isNew)
                <span class="px-2 py-0.5 bg-emerald-500 text-white text-[9px] font-black rounded-md shadow-sm uppercase tracking-wide">{{ __('New') }}</span>
            @endif
        </div>
    @endif

    <!-- Wishlist Toggle -->
    <form action="{{ route($inWishlist ? 'storefront.wishlist.remove' : 'storefront.wishlist.add') }}" method="POST" class="absolute top-3 end-3 z-10">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="p-1.5 rounded-full bg-white/90 shadow-sm hover:bg-white transition-colors {{ $inWishlist ? 'text-rose-500' : 'text-slate-400 hover:text-rose-500' }}" title="{{ $inWishlist ? __('Remove from wishlist') : __('Add to wishlist') }}">
            <svg class="w-4 h-4" fill="{{ $inWishlist ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
        </button>
    </form>

    <!-- Image -->
    <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="block relative overflow-hidden bg-slate-50 shrink-0 aspect-square">
        @if($image)
            <img src="{{ $image->path }}" alt="{{ $product->name }}" class="w-full h-full object-cover object-center group-hover:scale-110 transition-transform duration-500">
        @else
            <span class="absolute inset-0 flex items-center justify-center text-slate-400 text-xs">{{ __('No Image') }}</span>
        @endif
    </a>

    <!-- Body -->
    <div class="p-4 flex-1 flex flex-col justify-between space-y-2.5">
        <div class="space-y-1">
            <span class="text-[9px] font-extrabold text-accent bg-accent-light border border-indigo-50 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $product->category->name ?? __('General') }}</span>

            <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-accent transition-colors line-clamp-2 leading-snug min-h-[2.5rem]">
                {{ $product->name }}
            </a>

            @if($summary = $product->short_description ?: $product->description)
                <p class="text-[11px] text-slate-400 font-medium line-clamp-1">{{ $summary }}</p>
            @endif

            <!-- Rating row: grey until there are reviews -->
            @if($product->rating_count > 0)
                <x-storefront.stars :rating="$product->rating_avg" size="w-3.5 h-3.5" class="pt-0.5 text-[10px] font-semibold text-slate-500">({{ $product->rating_count }})</x-storefront.stars>
            @else
            <div class="flex items-center text-slate-200 text-[10px] gap-0.5 pt-0.5">
                @for($i = 0; $i < 5; $i++)
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                @endfor
                <span class="text-slate-400 font-semibold ms-1">(0)</span>
            </div>
            @endif
        </div>

        <div class="space-y-2.5 pt-2 border-t border-slate-50">
            <div class="flex items-baseline gap-2">
                @if($hasDiscount)
                    <span class="text-base font-extrabold text-rose-600">@price($product->price)</span>
                    <span class="text-[11px] text-slate-400 line-through">@price($product->compare_at_price)</span>
                @else
                    <span class="text-base font-extrabold text-slate-900">@price($product->price)</span>
                @endif
            </div>

            @if($product->isService())
                <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="flex items-center justify-center w-full py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition-colors shadow-sm">{{ __('Book Now') }}</a>
            @elseif($hasVariants)
                <a href="{{ route('storefront.catalog.show', $product->slug) }}" class="flex items-center justify-center gap-1.5 w-full py-2 rounded-xl bg-accent-light text-accent hover:bg-accent hover:text-white text-xs font-bold transition-colors">
                    <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    {{ __('Select Options') }}
                </a>
            @else
                <form action="{{ route('storefront.cart.add') }}" method="POST" class="add-to-cart-form w-full">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="qty" value="1">
                    <button type="submit" class="flex items-center justify-center gap-1.5 w-full py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17"></path></svg>
                        {{ __('Add to Cart') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
