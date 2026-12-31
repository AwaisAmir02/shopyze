{{-- At the bottom of the screen while the product's own button is not on it. The button sends that same form: the chosen option and quantity. --}}
<div id="buy-bar" hidden role="region" aria-label="{{ $product->name }}" class="fixed inset-x-0 bottom-0 z-30 bg-white border-t border-slate-200 shadow-[0_-4px_16px_rgb(0_0_0/0.08)] print:hidden" style="padding-bottom:env(safe-area-inset-bottom)">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center gap-3">
        @if($image)<img data-bar-image src="{{ $image }}" alt="" class="w-11 h-11 shrink-0 rounded-lg object-cover border border-slate-100">@endif
        <div class="flex-1">
            <p class="w-0 min-w-full truncate text-sm font-bold text-slate-900">{{ $product->name }}</p>
            <p class="whitespace-nowrap text-sm font-black text-slate-950">{{ \App\Support\Currency::prefix(\App\Support\Currency::shown()) }}<span data-bar-price>{{ number_format(\App\Support\Currency::convert($product->price), 2) }}</span></p>
        </div>
        @if($product->isService())
            <a href="#booking" class="shrink-0 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl">{{ __('Book Now') }}</a>
        @else
            <button type="submit" form="buy-form" data-buy class="px-4 sm:px-8 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed text-white text-sm font-bold rounded-xl"><span data-buy-text>{{ __('Add to Shopping Bag') }}</span></button>
        @endif
    </div>
</div>
<script>
    new IntersectionObserver((entries) => {
        const isGone = !entries[entries.length - 1].isIntersecting;
        document.getElementById('buy-bar').hidden = !isGone;
        document.documentElement.toggleAttribute('data-buy-bar', isGone);
    }).observe(document.getElementById('add-to-bag') || document.getElementById('booking'));
</script>
