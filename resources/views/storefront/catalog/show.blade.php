@extends('layouts.storefront')

@section('title', $product->name)

@section('content')
<div class="max-w-6xl mx-auto space-y-12">
    <!-- Breadcrumbs -->
    <nav class="flex text-xs font-semibold text-slate-400 gap-2 items-center">
        <a href="{{ route('storefront.catalog.index') }}" class="hover:text-slate-600 transition-colors">{{ __('Home') }}</a>
        <span>/</span>
        @if($product->category)
            @if($product->category->parent)
                <a href="{{ $product->category->parent->url() }}" class="hover:text-slate-600 transition-colors">{{ $product->category->parent->name }}</a>
                <span>/</span>
            @endif
            <a href="{{ $product->category->url() }}" class="hover:text-slate-600 transition-colors">{{ $product->category->name }}</a>
            <span>/</span>
        @endif
        <span class="text-slate-600 truncate">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-12 bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm">
        <!-- Image Gallery: the product's images, or the chosen variant's own images if it has any -->
        @php
            $defaultGallery = $product->images->pluck('path')->values()->all();
            $variantGalleries = $product->variants->filter(fn ($v) => $v->images->isNotEmpty())
                ->mapWithKeys(fn ($v) => [$v->id => $v->images->pluck('path')->values()->all()])->all();
            // The first option that can be bought.
            $startVariant = $product->variants->first(fn ($v) => $v->stock_qty > 0) ?? $product->variants->first();
            $gallery = ($startVariant && isset($variantGalleries[$startVariant->id])) ? $variantGalleries[$startVariant->id] : $defaultGallery;
        @endphp
        <div class="space-y-4">
            <div class="overflow-hidden rounded-2xl border border-slate-100 aspect-w-4 aspect-h-3 bg-slate-50 relative">
                <img id="main-product-image" src="{{ $gallery[0] ?? '' }}" alt="{{ $product->name }}" class="w-full h-[400px] object-cover object-center transition-all duration-300 {{ $gallery ? '' : 'hidden' }}">
                <div id="main-product-placeholder" class="w-full h-[400px] flex items-center justify-center text-slate-400 {{ $gallery ? 'hidden' : '' }}">{{ __('No Image Available') }}</div>
            </div>

            <!-- Thumbnail List -->
            <div id="product-thumbs" class="flex gap-2.5 overflow-x-auto pb-2 {{ count($gallery) > 1 ? '' : 'hidden' }}">
                @if(count($gallery) > 1)
                    @foreach($gallery as $idx => $path)
                        <button type="button" onclick="setMainImage(this.dataset.path, this)" data-path="{{ $path }}" class="w-16 h-16 rounded-xl border border-slate-200 overflow-hidden shrink-0 transition-all {{ $idx == 0 ? 'ring-2 ring-indigo-600 border-transparent' : 'opacity-70 hover:opacity-100' }}">
                            <img src="{{ $path }}" alt="{{ __('Thumbnail') }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                @endif
            </div>
        </div>

        <!-- Details & Actions -->
        <div class="flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-xs font-bold rounded-full border border-indigo-100 uppercase tracking-wider">
                    {{ $product->category->name ?? __('General') }}
                </span>
                
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">{{ $product->name }}</h1>
                @if($product->rating_count > 0)
                    <a href="#reviews" class="inline-flex"><x-storefront.stars :rating="$product->rating_avg" class="text-xs font-semibold text-slate-600">({{ trans_choice(':count review|:count reviews', $product->rating_count) }})</x-storefront.stars></a>
                @endif

                <!-- Price and dynamic calculator -->
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-baseline gap-2">
                    <span class="text-3xl font-black text-slate-950">{{ \App\Support\Currency::prefix(\App\Support\Currency::shown()) }}<span id="final-price">{{ number_format(\App\Support\Currency::convert($product->price), 2) }}</span></span>
                    @if($product->hasDiscount())
                        <span class="text-lg text-slate-400 line-through"><span class="sr-only">{{ __('Was') }} </span>{{ \App\Support\Currency::prefix(\App\Support\Currency::shown()) }}<span id="compare-price">{{ number_format(\App\Support\Currency::convert($product->compare_at_price), 2) }}</span></span>
                        <span id="discount-percent" class="px-2 py-0.5 bg-rose-500 text-white text-xs font-bold rounded-md" dir="ltr">-{{ $product->discountPercent() }}%</span>
                    @endif
                    <span id="adjustment-label" class="text-xs font-medium text-slate-400 hidden">{{ __('Adjusted Price') }}</span>
                </div>
                @if($more = \App\Services\Companies\CompanyPrices::forMore($product))
                    <ul class="text-sm text-slate-700" data-quantity-prices>
                        @foreach($more as $from => $price)
                            <li>{{ __(':count or more:', ['count' => $from]) }} <strong class="text-slate-950">@price($price)</strong> {{ $product->variants->contains(fn ($v) => $v->price_adjustment != 0) ? __('each, and what the option adds') : __('each') }}</li>
                        @endforeach
                    </ul>
                @endif

                <!-- Availability: of the chosen option -->
                @php
                    $stock = $product->availableStock();
                    $shownStock = $startVariant ? (int) $startVariant->stock_qty : $stock;
                    $canHurry = $product->hasDiscount() && ! $product->isService();
                    $isFew = $canHurry && $shownStock > 0 && $shownStock <= \App\Models\Product::FEW_LEFT;
                @endphp
                <div class="space-y-1.5 text-sm">
                    @if($product->isService())
                        <span class="inline-flex px-3 py-1 bg-slate-100 text-slate-700 text-xs font-bold rounded-full">{{ __(':length, by appointment', ['length' => \App\Support\StoreTime::shownLength($product->duration_minutes)]) }}</span>
                    @else
                        <p class="text-slate-600" aria-live="polite">
                            {{ __('Availability:') }}
                            <strong id="stock-in" class="text-emerald-700" @if(! $shownStock) hidden @endif>{{ __('In Stock (:count)', ['count' => $shownStock]) }}</strong>
                            <strong id="stock-out" class="text-rose-700" @if($shownStock) hidden @endif>{{ __('Out of Stock') }}</strong>
                        </p>
                    @endif
                    @if($canHurry)
                        <p id="stock-few" class="font-bold text-rose-700" @if(! $isFew) hidden @endif>{{ __('Only :count left! Hurry up', ['count' => $shownStock]) }}</p>
                    @endif
                    @if($product->sku)<p class="text-xs text-slate-500 font-mono">SKU: {{ $product->sku }}</p>@endif
                </div>

                @if($shortDescription = \App\Support\RichText::sanitize($product->short_description))<div dir="auto" class="cms-content text-sm text-slate-600 leading-relaxed break-words">{!! $shortDescription !!}</div>@endif

                @if($product->isBundle())
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700">
                        <h2 class="font-bold text-slate-900">{{ __('In this bundle') }}</h2>
                        <ul class="mt-2 space-y-1">
                            @foreach($product->bundleItems->filter->isThere() as $item)
                                <li class="break-words">{{ $item->qty }} × @if($item->product->status === 'active')<a href="{{ route('storefront.catalog.show', $item->product->slug) }}" class="font-semibold text-slate-900 underline hover:no-underline">{{ $item->label() }}</a>@else{{ $item->label() }}@endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            @if($product->isService())
                @include('storefront.catalog.booking')
            @else
            <!-- Form -->
            <form action="{{ route('storefront.cart.add') }}" method="POST" id="buy-form" class="add-to-cart-form pt-6 border-t border-slate-100 space-y-6">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">

                <!-- Variants: color options as swatches, text options in a dropdown; one choice (variant_id) -->
                @if($product->variants->count() > 0)
                    @php
                        $defaultVariant = $startVariant;
                        $colorGroups = $product->variants->filter->isColor()->groupBy('name');
                        $textVariants = $product->variants->reject->isColor();
                        // In the shopper's currency: the difference of two converted prices, so that it adds up to what the bag says.
                        $shift = fn ($v) => \App\Support\Currency::isConverted() ? round(\App\Support\Currency::convert($product->price + $v->price_adjustment) - \App\Support\Currency::convert($product->price), 2) : $v->price_adjustment;
                        $adjust = fn ($v) => $v->price_adjustment != 0 ? ' (' . ($v->price_adjustment > 0 ? '+' : '-') . \App\Support\Currency::format(abs($shift($v)), \App\Support\Currency::shown()) . ')' : '';
                    @endphp
                    <input type="hidden" name="variant_id" id="variant_id" value="{{ $defaultVariant->id }}">
                    <div class="space-y-4">
                        @foreach($colorGroups as $groupName => $swatches)
                            <div class="space-y-2" data-swatch-group>
                                <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ $groupName }}</span>
                                <div class="flex flex-wrap gap-2.5">
                                    @foreach($swatches as $v)
                                        <button type="button" data-variant-swatch data-variant-id="{{ $v->id }}" data-adjustment="{{ $shift($v) }}"
                                            title="{{ $v->value . $adjust($v) }}" aria-label="{{ $v->name }} {{ $v->value . $adjust($v) }}" aria-pressed="{{ $v->is($defaultVariant) ? 'true' : 'false' }}"
                                            class="w-8 h-8 rounded-full border border-slate-300 shadow-sm transition-all {{ $v->is($defaultVariant) ? 'ring-2 ring-offset-2 ring-indigo-600' : 'hover:scale-110' }}"
                                            style="background-color: {{ $v->value }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                        @if($textVariants->isNotEmpty())
                            <div class="space-y-2">
                                <label for="variant_select" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ __('Choose Options') }}</label>
                                <select id="variant_select" data-variant-select class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-shadow">
                                    @if($colorGroups->isNotEmpty())
                                        <option value="" data-adjustment="0" @selected($defaultVariant->isColor())>{{ $defaultVariant->isColor() ? __('Color chosen above') : __('Choose…') }}</option>
                                    @endif
                                    @foreach($textVariants as $v)
                                        <option value="{{ $v->id }}" data-adjustment="{{ $shift($v) }}" @selected($v->is($defaultVariant))>{{ $v->name }}: {{ $v->value . $adjust($v) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                @if($product->repeat_months)
                    <p class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600"><strong class="text-slate-800">{{ __('Subscription, :rhythm.', ['rhythm' => lcfirst(__(\App\Models\Product::REPEATS[$product->repeat_months]))]) }}</strong> {{ __('When it is time for your next order, we email you a link to place it. Nothing is ordered or charged by itself, and you can stop the emails at any time.') }}</p>
                @endif
                <!-- Quantity & Add to Cart -->
                <div class="grid grid-cols-3 gap-4 items-end">
                    <div class="col-span-1">
                        <label for="qty" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Quantity') }}</label>
                        <input type="number" name="qty" id="qty" min="1" value="1" max="{{ max(1, $shownStock) }}" required class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-sm text-center focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="col-span-2">
                        @if($stock > 0)
                            <button type="submit" id="add-to-bag" data-buy class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-500 disabled:shadow-none disabled:cursor-not-allowed text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                <span data-buy-text>{{ __('Add to Shopping Bag') }}</span>
                            </button>
                        @else
                            <button type="button" disabled class="w-full py-2.5 bg-slate-100 text-slate-400 text-sm font-bold rounded-xl border border-slate-200 cursor-not-allowed">
                                {{ __('Out of Stock') }}
                            </button>
                        @endif
                    </div>
                </div>
            </form>
            @endif

            <form action="{{ route($inWishlist ? 'storefront.wishlist.remove' : 'storefront.wishlist.add') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <button type="submit" class="w-full py-2.5 border text-sm font-bold rounded-xl transition-all flex items-center justify-center gap-2 {{ $inWishlist ? 'border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100' : 'border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="{{ $inWishlist ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    {{ $inWishlist ? __('Remove from Wishlist') : __('Add to Wishlist') }}
                </button>
            </form>

            <!-- Delivery and returns, as the store set them -->
            @php
                $delivery = $product->isService() ? null : \App\Support\DeliveryPromise::delivery();
                $returns = $product->isService() ? null : \App\Support\DeliveryPromise::returns();
                $returnsUrl = $returns ? \App\Support\DeliveryPromise::returnsUrl() : null;
            @endphp
            @if($delivery || $returns)
                <p data-delivery-promise class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600">
                    <svg class="w-5 h-5 shrink-0 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h11v10H3zM14 10h4l3 3v3h-7M7.5 18.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm12 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"></path></svg>
                    @if($delivery)<span>{{ $delivery }}</span>@endif
                    @if($delivery && $returns)<span aria-hidden="true">•</span>@endif
                    @if($returnsUrl)<a href="{{ $returnsUrl }}" class="underline hover:no-underline">{{ $returns }}</a>@elseif($returns)<span>{{ $returns }}</span>@endif
                </p>
            @endif
        </div>
    </div>

    @include('storefront.catalog.tabs')

    <!-- Related Products -->
    @php
        $relatedProducts = \App\Models\Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->take(4)
            ->get();
    @endphp

    @if($relatedProducts->count() > 0)
        <div class="space-y-6 pt-8 border-t border-slate-100">
            <h3 class="text-xl font-bold text-slate-900">{{ __('You May Also Like') }}</h3>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                @foreach($relatedProducts as $rel)
                    <div class="product-card bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between group">
                        <a href="{{ route('storefront.catalog.show', $rel->slug) }}" class="block relative overflow-hidden aspect-w-4 aspect-h-3 bg-slate-100">
                            @if($rel->images->first())
                                <img src="{{ $rel->images->first()->path }}" alt="{{ $rel->name }}" class="w-full h-40 object-cover object-center group-hover:scale-105 transition-transform duration-300">
                            @else
                                <span class="w-full h-40 flex items-center justify-center text-slate-400 text-xs">{{ __('No Image') }}</span>
                            @endif
                        </a>
                        <div class="p-4 space-y-2">
                            <span class="text-[9px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $rel->category->name ?? __('General') }}</span>
                            <a href="{{ route('storefront.catalog.show', $rel->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-indigo-600 transition-colors line-clamp-1">
                                {{ $rel->name }}
                            </a>
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-sm font-black text-slate-950">@price($rel->price)</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@if($product->isService() ? $product->staff->isNotEmpty() : $stock > 0)
    @include('storefront.catalog.buy-bar', ['image' => $gallery[0] ?? null])
@endif

<!-- Price updates & Gallery Scripts -->
<script>
    const basePrice = {{ \App\Support\Currency::convert($product->price) }};
    const finalPriceElement = document.getElementById('final-price');
    const adjustmentLabel = document.getElementById('adjustment-label');
    const variantInput = document.getElementById('variant_id');
    const variantSelect = document.querySelector('[data-variant-select]');
    const swatches = [...document.querySelectorAll('[data-variant-swatch]')];
    let currentAdjustment = 0;

    // Stock is that of the chosen option.
    const variantStock = @json((object) $product->variants->pluck('stock_qty', 'id')->all());
    function showStock(id) {
        @if($product->variants->isNotEmpty() && $stock > 0)
        const left = Number(variantStock[id]) || 0;
        const say = (name, text, isShown) => {
            const el = document.getElementById(name);
            if (!el) return;
            if (text) el.textContent = text.replace(':count', left);
            el.hidden = !isShown;
        };
        say('stock-in', @js(__('In Stock (:count)')), left > 0);
        say('stock-out', '', left < 1);
        say('stock-few', @js(__('Only :count left! Hurry up')), left > 0 && left <= {{ \App\Models\Product::FEW_LEFT }});
        const qty = document.getElementById('qty');
        qty.max = Math.max(1, left);
        if (Number(qty.value) > qty.max) qty.value = qty.max;
        document.querySelectorAll('[data-buy]').forEach((buy) => {
            buy.disabled = left < 1;
            buy.querySelector('[data-buy-text]').textContent = left < 1 ? @js(__('Out of Stock')) : @js(__('Add to Shopping Bag'));
        });
        @endif
    }

    // One choice across swatches and the dropdown: the hidden variant_id.
    function chooseVariant(id, adjustment) {
        variantInput.value = id;
        currentAdjustment = parseFloat(adjustment) || 0;
        swatches.forEach((s) => {
            const on = s.dataset.variantId === String(id);
            s.setAttribute('aria-pressed', on ? 'true' : 'false');
            s.classList.toggle('ring-2', on); s.classList.toggle('ring-offset-2', on); s.classList.toggle('ring-indigo-600', on);
        });
        showVariantGallery(id);
        if (variantSelect && variantSelect.value !== String(id)) variantSelect.value = [...variantSelect.options].some((o) => o.value === String(id)) ? String(id) : '';
        calculatePrice();
        showStock(id);
    }
    // Gallery: a variant with its own images shows them; any other choice shows the product's images.
    const defaultGallery = @json($defaultGallery);
    const variantGalleries = @json((object) $variantGalleries);
    let galleryKey = @json(($startVariant && isset($variantGalleries[$startVariant->id])) ? 'v' . $startVariant->id : 'default');
    function showVariantGallery(id) {
        const own = variantGalleries[id];
        const key = own ? 'v' + id : 'default';
        if (key === galleryKey) return; // same images already showing: keep the shopper's thumbnail choice
        galleryKey = key;
        const paths = own || defaultGallery;
        const main = document.getElementById('main-product-image');
        main.classList.toggle('hidden', !paths.length);
        document.getElementById('main-product-placeholder').classList.toggle('hidden', paths.length > 0);
        if (paths.length) main.src = paths[0];
        const barImage = document.querySelector('[data-bar-image]');
        if (barImage && paths.length) barImage.src = paths[0];
        const thumbs = document.getElementById('product-thumbs');
        thumbs.replaceChildren();
        thumbs.classList.toggle('hidden', paths.length < 2);
        if (paths.length < 2) return;
        paths.forEach((path, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.dataset.path = path;
            b.className = 'w-16 h-16 rounded-xl border border-slate-200 overflow-hidden shrink-0 transition-all ' + (i === 0 ? 'ring-2 ring-indigo-600 border-transparent' : 'opacity-70 hover:opacity-100');
            b.addEventListener('click', () => setMainImage(path, b));
            const img = document.createElement('img');
            img.src = path; img.alt = @js(__('Thumbnail')); img.className = 'w-full h-full object-cover';
            b.append(img);
            thumbs.append(b);
        });
    }
    swatches.forEach((s) => s.addEventListener('click', () => chooseVariant(s.dataset.variantId, s.dataset.adjustment)));
    if (variantSelect) {
        variantSelect.addEventListener('change', () => {
            const o = variantSelect.options[variantSelect.selectedIndex];
            if (o.value) chooseVariant(o.value, o.dataset.adjustment);
            else if (swatches[0]) chooseVariant(swatches[0].dataset.variantId, swatches[0].dataset.adjustment);
        });
    }
    if (variantInput) {
        const start = swatches.find((s) => s.dataset.variantId === variantInput.value) || (variantSelect && variantSelect.options[variantSelect.selectedIndex]);
        currentAdjustment = parseFloat(start?.dataset.adjustment) || 0;
        calculatePrice();
        showStock(variantInput.value);
    }

    function calculatePrice() {
        if (!variantInput) return;
        const adjustment = currentAdjustment;
        const total = basePrice + adjustment;
        
        finalPriceElement.textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const barPrice = document.querySelector('[data-bar-price]');
        if (barPrice) barPrice.textContent = finalPriceElement.textContent;
        @if($product->hasDiscount())
        // The option changes the old price by as much as the new one.
const oldTotal = {{ \App\Support\Currency::convert($product->compare_at_price) }} + adjustment;
        document.getElementById('compare-price').textContent = oldTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('discount-percent').textContent = `-${Math.round((oldTotal - total) / oldTotal * 100)}%`;
        @endif
        if (adjustment !== 0) {
            adjustmentLabel.classList.remove('hidden');
        } else {
            adjustmentLabel.classList.add('hidden');
        }
    }

    function setMainImage(path, btn) {
        document.getElementById('main-product-image').src = path;
        
        // Remove ring highlights on thumbnails
        const parent = btn.parentElement;
        const buttons = parent.querySelectorAll('button');
        buttons.forEach(b => {
            b.classList.remove('ring-2', 'ring-indigo-600', 'border-transparent');
            b.classList.add('opacity-70');
        });
        
        // Highlight active one
        btn.classList.add('ring-2', 'ring-indigo-600', 'border-transparent');
        btn.classList.remove('opacity-70');
    }
</script>
@endsection
