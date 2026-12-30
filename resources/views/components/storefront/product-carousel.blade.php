@props(['title' => null, 'subtitle' => null, 'products' => collect(), 'wishlistProductIds' => []])

@if($products->isNotEmpty())
<div class="space-y-6">
    @if($title || $subtitle)
        <div class="flex items-baseline justify-between border-b border-slate-100 pb-3">
            <div>
                @if($title)<h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $title }}</h3>@endif
                @if($subtitle)<p class="text-xs text-slate-400 mt-1">{{ $subtitle }}</p>@endif
            </div>
            <a href="{{ route('storefront.catalog.index', ['sort' => 'newest']) }}" class="text-xs font-bold text-accent hover:underline shrink-0">{{ __('View All') }}</a>
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
        @foreach($products as $product)
            <x-product-card :product="$product" :in-wishlist="in_array($product->id, $wishlistProductIds)" />
        @endforeach
    </div>
</div>
@endif
