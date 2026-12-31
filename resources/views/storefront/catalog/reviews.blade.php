{{-- What customers say of the product. Without reviews there is nothing to show. --}}
@if($product->rating_count > 0)
    @php $reviews = $product->reviews()->approved()->latest()->latest('id')->paginate(10, pageName: 'reviews')->withQueryString()->fragment('reviews'); @endphp
    <section id="reviews" data-tab="{{ __('Reviews') }} ({{ $product->rating_count }})" class="scroll-mt-20 space-y-6" aria-labelledby="reviews-title">
        <div class="space-y-1">
            <h2 id="reviews-title" class="text-xl font-bold text-slate-900">{{ __('Customer Reviews') }}</h2>
            <x-storefront.stars :rating="$product->rating_avg" size="w-5 h-5" class="text-sm text-slate-600"><span aria-hidden="true">{{ __(':rating out of 5', ['rating' => number_format($product->rating_avg, 1)]) }}</span> · {{ trans_choice(':count review|:count reviews', $product->rating_count) }}</x-storefront.stars>
        </div>
        <ul class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($reviews as $review)
                <li class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm space-y-2 min-w-0">
                    <x-storefront.stars :rating="$review->rating" />
                    @if($review->body)<p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line break-words">{{ $review->body }}</p>@endif
                    <p class="text-xs text-slate-500 break-words"><strong class="text-slate-700">{{ $review->name }}</strong> · {{ \App\Support\StoreTime::shown($review->created_at, 'M j, Y') }} · {{ __('bought it here') }}</p>
                </li>
            @endforeach
        </ul>
        @if($reviews->hasPages()){{ $reviews->links() }}@endif
    </section>
@endif
