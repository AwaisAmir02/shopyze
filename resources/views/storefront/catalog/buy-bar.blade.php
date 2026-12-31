{{-- At the bottom of the screen while the product's own button is not on it. The button sends that same form: the chosen option and quantity. --}}
<div id="buy-bar" hidden role="region" aria-label="{{ $product->name }}" class="fixed inset-x-0 bottom-0 z-30 bg-white border-t border-slate-200 shadow-[0_-4px_16px_rgb(0_0_0/0.08)] print:hidden" style="padding-bottom:env(safe-area-inset-bottom)">
    @php
        $canChoose = ! $product->isService() && $product->variants->isNotEmpty();
        $hasSteps = ! $product->isService();
        $step = 'w-9 h-10 shrink-0 text-lg font-bold text-slate-700 hover:bg-slate-50 disabled:text-slate-300 disabled:cursor-not-allowed';
    @endphp
    {{-- Phones: what to buy and how many, then the price and the button. Wider: all on one line. --}}
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center gap-x-3 gap-y-1 {{ $hasSteps ? 'flex-wrap md:flex-nowrap' : '' }}">
        @if($image)<img data-bar-image src="{{ $image }}" alt="" class="w-11 h-11 shrink-0 rounded-lg object-cover border border-slate-100 {{ $hasSteps ? 'hidden md:block' : '' }}">@endif
        <div class="{{ $hasSteps ? 'contents md:block md:flex-1' : 'flex-1' }}">
            <div class="flex-1 {{ $canChoose ? 'hidden md:block' : '' }}"><p class="w-0 min-w-full truncate text-sm font-bold text-slate-900">{{ $product->name }}</p></div>
            <p class="{{ $hasSteps ? 'order-2 md:order-none' : '' }} whitespace-nowrap text-sm font-black text-slate-950">{{ \App\Support\Currency::prefix(\App\Support\Currency::shown()) }}<span data-bar-price>{{ number_format(\App\Support\Currency::convert($product->price), 2) }}</span></p>
        </div>
        @if($canChoose)
            <div class="flex-1 min-w-0 md:flex-none md:max-w-72 flex items-center gap-2.5 overflow-x-auto p-1 -m-1">
                @foreach($colorGroups->flatten(1) as $v)
                    <button type="button" data-variant-swatch data-variant-id="{{ $v->id }}" data-adjustment="{{ $shift($v) }}"
                        title="{{ $v->value . $adjust($v) }}" aria-label="{{ $v->name }} {{ $v->value . $adjust($v) }}" aria-pressed="{{ $v->is($startVariant) ? 'true' : 'false' }}"
                        class="w-8 h-8 shrink-0 rounded-full border border-slate-300 shadow-sm {{ $v->is($startVariant) ? 'ring-2 ring-offset-2 ring-indigo-600' : '' }}"
                        style="background-color: {{ $v->value }}"></button>
                @endforeach
                @if($textVariants->isNotEmpty())
                    <select data-variant-select aria-label="{{ __('Choose Options') }}" class="h-10 flex-1 min-w-28 px-3 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500">
                        @include('storefront.catalog.variant-options')
                    </select>
                @endif
            </div>
        @endif
        @if($hasSteps)
            <div role="group" aria-label="{{ __('Quantity') }}" class="shrink-0 flex items-center border border-slate-200 rounded-xl overflow-hidden" dir="ltr">
                <button type="button" data-bar-step="-1" aria-label="{{ __('One less') }}" class="{{ $step }}">−</button>
                <input type="number" data-bar-qty form="buy-form" min="1" value="1" required aria-label="{{ __('Quantity') }}" class="w-10 h-10 text-sm text-center font-bold focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                <button type="button" data-bar-step="1" aria-label="{{ __('One more') }}" class="{{ $step }}">+</button>
            </div>
            <span class="order-1 basis-full h-0 md:hidden" aria-hidden="true"></span>
            <button type="submit" form="buy-form" data-buy class="order-2 md:order-none flex-1 md:flex-none px-4 lg:px-8 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed text-white text-sm font-bold rounded-xl"><span data-buy-text>{{ __('Add to Shopping Bag') }}</span></button>
        @else
            <a href="#booking" class="shrink-0 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl">{{ __('Book Now') }}</a>
        @endif
    </div>
</div>
<script>
    (function () {
        const bar = document.getElementById('buy-bar');
        new IntersectionObserver((entries) => {
            const isGone = !entries[entries.length - 1].isIntersecting;
            bar.hidden = !isGone;
            document.documentElement.toggleAttribute('data-buy-bar', isGone);
        }).observe(document.getElementById('add-to-bag') || document.getElementById('booking'));
        // What must stay above the bar needs its height (app.css).
        new ResizeObserver(() => bar.offsetHeight && document.documentElement.style.setProperty('--buy-bar', bar.offsetHeight + 'px')).observe(bar);

        // The same quantity here and in the form, which is the one that is sent.
        const qty = document.getElementById('qty');
        const own = bar.querySelector('[data-bar-qty]');
        if (!own) return;
        const steps = [...bar.querySelectorAll('[data-bar-step]')];
        const show = () => {
            own.max = qty.max;
            if (own !== document.activeElement || own.value !== '') own.value = qty.value;
            steps.forEach((b) => { b.disabled = Number(b.dataset.barStep) < 0 ? Number(qty.value) <= 1 : Number(qty.value) >= Number(qty.max); });
        };
        const set = (value) => {
            qty.value = Math.min(Number(qty.max), Math.max(1, Math.round(value) || 1));
            show();
        };
        steps.forEach((b) => b.addEventListener('click', () => set(Number(qty.value) + Number(b.dataset.barStep))));
        own.addEventListener('input', () => own.value && set(Number(own.value)));
        own.addEventListener('change', () => { if (!own.value) { own.value = '1'; set(1); } });
        ['input', 'change', 'shopyze:stock'].forEach((name) => qty.addEventListener(name, show));
        show();
    })();
</script>
