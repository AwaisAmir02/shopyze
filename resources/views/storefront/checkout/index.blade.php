@extends('layouts.storefront')

@section('title', __('Checkout'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="border-b border-slate-100 pb-4">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('Checkout') }}</h1>
        <p class="mt-1 text-sm text-slate-500 font-medium">{{ __('Tell us where to deliver.') }} {{ match (implode(' ', array_keys($payments))) { 'cash online' => __('Pay online now, or in cash when your order arrives.'), 'cash' => __('You pay in cash when your order arrives.'), 'terms' => __('You pay the invoice later.'), default => __('Pay online now, or by invoice later.') } }}</p>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-s-4 border-rose-500 text-rose-800 text-xs rounded-e-xl">
            <ul class="list-disc ps-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Form Details -->
        <div class="lg:col-span-2 space-y-6">
            <form action="{{ route('storefront.checkout.place') }}" method="POST" id="checkout-form" class="space-y-6">
                @csrf
                
                <!-- Contact info -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">{{ __('1. Contact Details') }}</h3>
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Email Address') }}</label>
                        <input type="email" name="email" id="email" required placeholder="buyer@domain.com" value="{{ old('email', auth('customer')->check() ? auth('customer')->user()->email : session(\App\Services\Checkout\AbandonedCheckouts::EMAIL)) }}"
                            class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        @guest('customer')
                            <p class="text-[10px] text-slate-400 mt-1">{{ __('Already have an account?') }} <a href="{{ route('storefront.login') }}" class="text-indigo-600 font-semibold hover:underline">{{ __('Sign in') }}</a> {{ __('to keep this order in your history.') }}</p>
                            <p class="text-[10px] text-slate-400 mt-1">{{ __('If you leave before ordering, we may email you a reminder of your bag.') }}</p>
                        @endguest
                    </div>

                    @guest('customer')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <p class="sm:col-span-2 text-xs font-semibold text-slate-600">{{ __('Create an account') }} <span class="font-normal text-slate-400">{{ __('(optional): set a password to track this order and check out faster next time.') }}</span></p>
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Password') }}</label>
                                <input type="password" name="password" id="password" minlength="8" autocomplete="new-password" placeholder="{{ __('At least 8 characters') }}"
                                    class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Confirm Password') }}</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" minlength="8" autocomplete="new-password"
                                    class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>
                    @endguest
                </div>

                <!-- Shipping Destination -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">{{ __('2. Shipping Address') }}</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Full Name') }}</label>
                            <input type="text" name="name" id="name" required placeholder="{{ __('e.g. John Doe') }}" value="{{ old('name', auth('customer')->check() ? auth('customer')->user()->name : '') }}"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="phone" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Phone Number') }}</label>
                            <input type="tel" name="phone" id="phone" required maxlength="30" autocomplete="tel" value="{{ old('phone') }}"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            <span class="text-[10px] text-slate-400 mt-1 block">{{ __('So the courier can reach you about your delivery.') }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Street Address') }}</label>
                            <input type="text" name="address" id="address" required placeholder="{{ __('123 Shop Lane, Apt 4B') }}" value="{{ old('address') }}"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="country_code" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Country') }}</label>
                            <select name="country_code" id="country_code" required autocomplete="country"
                                class="w-full px-3.5 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                @foreach($countries as $code => $name)
                                    <option value="{{ $code }}" @selected($code === $country)>{{ $name }}</option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Tax depends on the country.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Shipping Options -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">{{ __('3. Shipping Service') }}</h3>
                    <div class="space-y-3">
                        @foreach($delivery as $group => $methods)
                        @if($markets->isNotEmpty())
                        {{-- The options of the country's market, or the store's own; the others are off. --}}
                        <div data-delivery="{{ $group }}" class="space-y-3" @if($group !== (string) $market?->id) hidden @endif>
                        @endif
                        @forelse($methods as $value => $method)
                            <label class="flex items-center gap-3 p-4 bg-slate-50 border border-slate-200 rounded-2xl cursor-pointer hover:border-indigo-500 transition-colors">
                                <input type="radio" name="shipping_method_id" value="{{ $value }}" required @checked($group === (string) $market?->id && ($loop->first || old('shipping_method_id') == $value)) @disabled($group !== (string) $market?->id)
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-slate-350">
                                <div class="flex-1 flex items-center justify-between text-xs">
                                    <div>
                                        <span class="font-bold text-slate-800 block">{{ $method->name }}</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">{{ __('Est. Delivery: :days', ['days' => $method->estimated_days]) }}</span>
                                    </div>
                                    <span class="font-black text-slate-950 text-sm">{{ \App\Support\Currency::format($method->cost, $markets->firstWhere('id', $group)?->currency_code) }}</span>
                                </div>
                            </label>
                        @empty
                            <p class="text-xs text-slate-400 py-4 text-center">{{ __('No shipping configurations registered. Please setup shipping options first.') }}</p>
                        @endforelse
                        @if($markets->isNotEmpty())
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>

                <!-- Payment & Submit -->
                <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-50 pb-2">{{ __('4. Payment') }}</h3>

                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs">
                        @if(count($payments) > 1)
                            <div class="space-y-3">
                                @foreach($payments as $way => [$label, $text])
                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="radio" name="payment" value="{{ $way }}" @checked(old('payment', array_key_first($payments)) === $way) class="mt-0.5 h-4 w-4 text-indigo-600">
                                        <span><span class="font-bold text-slate-800 block">{{ $label }}</span> <span class="text-slate-500 block mt-0.5">{{ $text }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                        @php [$label, $text] = reset($payments); @endphp
                        <span class="font-bold text-slate-800 block">{{ $label }}</span>
                        <p class="text-slate-500 mt-1">{{ $text }}</p>
                        @endif
                        @if(auth('customer')->user()?->company?->paysByInvoice())
                            <label for="po_number" class="block font-semibold text-slate-600 border-t border-slate-200 mt-3 pt-3">{{ __('PO number') }} <span class="font-normal text-slate-500">{{ __('(optional): it is printed on the invoice') }}</span></label>
                            <input type="text" name="po_number" id="po_number" maxlength="50" autocomplete="off" value="{{ old('po_number') }}"
                                class="mt-1 w-full sm:max-w-60 px-3.5 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        @endif
                        {{-- Also here: on phones the order summary comes after the button. --}}
                        <div class="flex justify-between text-sm font-black text-slate-900 border-t border-slate-200 mt-3 pt-3">
                            <span>{{ __('Total to Pay:') }}</span>
                            <span data-total="{{ $giftCard ? 'due' : 'total' }}">{{ $texts['due'] ?? ($totals['due'] === null ? '-' : \App\Support\Currency::format($totals['due'])) }}</span>
                        </div>
                        @if($texts)
                            <p class="text-slate-500 mt-1"><span data-total="pay-note">{{ $texts['pay-note'] }}</span> <span data-total="card-note">{{ $texts['card-note'] }}</span></p>
                        @elseif(\App\Support\Currency::isConverted())
                            <p class="text-slate-500 mt-1">{{ __('You pay in :currency.', ['currency' => \App\Support\Currency::current()]) }} {{ __('That is about') }} <span data-total="about">{{ $totals['due'] === null ? '-' : \App\Support\Currency::price($totals['due']) }}</span>.</p>
                        @endif
                        <p data-total-note class="text-slate-500 mt-1" @if($totals['total'] !== null) hidden @endif>{{ __('Choose a delivery option and enter your 2-letter country code to see the total.') }}</p>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all text-sm flex items-center justify-center gap-1.5 transform hover:-translate-y-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            {{ __('Place Order') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Checkout Summary & Promo -->
        <div class="space-y-6">
            <!-- Promo Coupon Input -->
            <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6 space-y-4">
                <h3 class="font-bold text-slate-900 text-sm">{{ __('Have a Promo Coupon?') }}</h3>
                
                @if($couponProblem)
                    <p class="text-xs text-rose-600 font-semibold">{{ $couponProblem }} {{ __('It was removed.') }}</p>
                @endif
                @if($coupon)
                    <div class="p-3 bg-emerald-50 border border-emerald-150 rounded-xl flex items-center justify-between text-xs font-bold text-emerald-800">
                        <span><span class="uppercase tracking-wider block">{{ __('Applied: :code', ['code' => $coupon->code]) }}</span><span class="font-medium">{{ $coupon->summary() }}</span></span>
                        <form action="{{ route('storefront.checkout.coupon.remove') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-rose-600 hover:underline">{{ __('Remove') }}</button>
                        </form>
                    </div>
                @else
                    <form action="{{ route('storefront.checkout.coupon') }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="coupon_code" placeholder="{{ __('e.g. WELCOME10') }}" required
                            class="flex-1 px-3 py-2 border border-slate-200 rounded-lg text-xs uppercase focus:outline-none font-mono">
                        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs transition-colors">
                            {{ __('Apply') }}
                        </button>
                    </form>
                @endif
            </div>

            @if($giftCard || $giftCardProblem || \App\Models\GiftCard::where('is_active', true)->exists())
                <!-- Gift card -->
                <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6 space-y-4">
                    <h3 class="font-bold text-slate-900 text-sm">{{ __('Have a Gift Card?') }}</h3>
                    @if($giftCardProblem)
                        <p class="text-xs text-rose-600 font-semibold">{{ $giftCardProblem }} {{ __('It was removed.') }}</p>
                    @endif
                    @if($giftCard)
                        <div class="p-3 bg-emerald-50 border border-emerald-150 rounded-xl flex items-center justify-between text-xs font-bold text-emerald-800">
                            <span>{{ __('Gift card :number', ['number' => $giftCard->ending()]) }}<span class="block font-medium">{{ __(':amount credit', ['amount' => $giftCard->money($giftCard->remaining_balance)]) }}</span></span>
                            <form action="{{ route('storefront.checkout.gift-card.remove') }}" method="POST">
                                @csrf
                                <button type="submit" class="text-rose-600 hover:underline">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    @else
                        <form action="{{ route('storefront.checkout.gift-card') }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="text" name="gift_card_code" aria-label="{{ __('Gift card code') }}" placeholder="{{ __('Gift card code') }}" required maxlength="100" autocomplete="off"
                                class="flex-1 min-w-0 px-3 py-2 border border-slate-200 rounded-lg text-xs uppercase focus:outline-none font-mono">
                            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs transition-colors">
                                {{ __('Apply') }}
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            <!-- Items & calculations -->
            <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6 space-y-4">
                <h3 class="font-bold text-slate-900 text-sm pb-2 border-b border-slate-100">{{ __('Order Items') }}</h3>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto pe-1">
                    @foreach($cart as $item)
                        <div class="py-3 flex items-center gap-3 text-xs">
                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-10 h-10 object-cover rounded-lg border border-slate-100 shrink-0">
                            <div class="flex-1 min-w-0">
                                <span class="font-bold text-slate-800 block truncate">{{ $item['name'] }}</span>
                                @if($item['variant_name'])
                                    <span class="text-indigo-600 font-semibold block text-[10px] uppercase tracking-wider mt-0.5">{{ $item['variant_name'] }}</span>
                                @endif
                                <span class="text-slate-400 block mt-0.5">{{ __('Qty: :count', ['count' => $item['qty']]) }}</span>
                            </div>
                            <span class="font-black text-slate-950"{!! $texts ? " data-total='line-{$loop->index}'" : '' !!}>{{ $texts['line-' . $loop->index] ?? \App\Support\Currency::format($item['price'] * $item['qty']) }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- Totals -->
                <div class="border-t border-slate-150 pt-4 space-y-2.5 text-xs text-slate-650">
                    <div class="flex justify-between">
                        <span>{{ __('Subtotal:') }}</span>
                        <span class="font-bold text-slate-950"><span data-total="subtotal">{{ $texts['subtotal'] ?? ($totals['subtotal'] === null ? '-' : \App\Support\Currency::format($totals['subtotal'])) }}</span></span>
                    </div>
                    @if($totals['discount'] > 0)
                        <div class="flex justify-between text-emerald-600 font-bold">
                            <span>{{ __('Coupon Discount:') }}</span>
                            <span>-<span data-total="discount">{{ $texts['discount'] ?? ($totals['discount'] === null ? '-' : \App\Support\Currency::format($totals['discount'])) }}</span></span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span>{{ __('Delivery:') }}</span>
                        <span class="font-bold text-slate-950" data-total="shipping">{{ $texts['shipping'] ?? ($totals['shipping'] === null ? '-' : \App\Support\Currency::format($totals['shipping'])) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('Tax:') }}</span>
                        <span class="font-bold text-slate-950" data-total="tax">{{ $texts['tax'] ?? ($totals['tax'] === null ? '-' : \App\Support\Currency::format($totals['tax'])) }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-black text-slate-900 border-t border-slate-100 pt-3">
                        <span>{{ __('Total:') }}</span>
                        <span class="text-indigo-650" data-total="total" aria-live="polite">{{ $texts['total'] ?? ($totals['total'] === null ? '-' : \App\Support\Currency::format($totals['total'])) }}</span>
                    </div>
                    @if($giftCard)
                        <div class="flex justify-between text-emerald-600 font-bold">
                            <span>{{ __('Gift Card:') }}</span>
                            <span>-<span data-total="gift_card">{{ $texts['gift_card'] ?? ($totals['gift_card'] === null ? '' : \App\Support\Currency::format($totals['gift_card'])) }}</span></span>
                        </div>
                        <div class="flex justify-between text-sm font-black text-slate-900">
                            <span>{{ __('Left to Pay:') }}</span>
                            <span data-total="due">{{ $texts['due'] ?? ($totals['due'] === null ? '-' : \App\Support\Currency::format($totals['due'])) }}</span>
                        </div>
                    @endif
                    <p data-total-note class="text-[10px] text-slate-500" @if($totals['total'] !== null) hidden @endif>{{ __('Choose a delivery option and enter your 2-letter country code to see the total.') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // The total for the chosen delivery option and country, as the server will charge it.
    (function() {
        var form = document.getElementById('checkout-form');
        var notes = document.querySelectorAll('[data-total-note]');
        var url = @json(\App\Support\StoreLanguage::prefix() . route('storefront.checkout.total', [], false));
        var hint = notes[0].textContent;
        var latest = 0, timer;

        function put(key, text) {
            document.querySelectorAll('[data-total="' + key + '"]').forEach(function(el) { el.textContent = text; });
        }

        function show(totals, message) {
            ['shipping', 'tax', 'total', 'gift_card', 'due'{!! \App\Support\Currency::isConverted() ? ", 'about'" : '' !!}].forEach(function(key) { put(key, totals ? totals[key] : '-'); });
            notes.forEach(function(note) {
                note.textContent = message || '';
                note.hidden = !message;
            });
        }

        @if($markets->isNotEmpty())
        // Each market has its own delivery options.
        var markets = @json($markets->flatMap(fn ($market) => array_fill_keys($market->countries, (string) $market->id)));
        function showDelivery(country) {
            form.querySelectorAll('[data-delivery]').forEach(function(group) {
                group.hidden = group.dataset.delivery !== (markets[country] || '');
                group.querySelectorAll('input').forEach(function(input) { input.disabled = group.hidden; });
            });
            var on = form.querySelectorAll('[name="shipping_method_id"]:not(:disabled)');
            if (on.length && !form.querySelector('[name="shipping_method_id"]:checked:not(:disabled)')) on[0].checked = true;
        }
        @endif
        function update() {
            @if($markets->isNotEmpty())
            showDelivery(form.country_code.value);
            @endif
            var request = ++latest; // an older answer must not replace a newer one
            var method = form.querySelector('[name="shipping_method_id"]:checked');
            var country = form.country_code.value;
            clearTimeout(timer);
            if (!method || !country) return show(null, hint);

            show(null, @js(__('Calculating the total...')));
            timer = setTimeout(function() {
                var query = new URLSearchParams({ shipping_method_id: method.value, country_code: country });
                fetch(url + '?' + query, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function(response) { return response.ok ? response.json() : Promise.reject(); })
                    .then(function(totals) {
                        if (request !== latest) return;
                        show(totals);
                        @if($markets->isNotEmpty())
                        Object.keys(totals).forEach(function(key) { put(key, totals[key]); });
                        @endif
                        put('subtotal', totals.subtotal);
                        put('discount', totals.discount);
                    })
                    .catch(function() {
                        if (request === latest) show(null, @js(__('The total could not be loaded. Reload the page to see it before you order.')));
                    });
            }, 150);
        }

        form.addEventListener('change', function(e) { if (e.target.name === 'shipping_method_id') update(); });
        // With an email, the store can bring the shopper back to this bag.
        form.email.addEventListener('change', function() {
            if (form.email.checkValidity()) {
                fetch(@json(\App\Support\StoreLanguage::prefix() . route('storefront.checkout.contact', [], false)), { method: 'POST', keepalive: true, headers: { 'Accept': 'application/json' },
                    body: new URLSearchParams({ _token: form._token.value, email: form.email.value }) }).catch(function() {});
            }
        });
        form.country_code.addEventListener('change', update);
        // After Back or a reload the browser may put back an earlier choice.
        window.addEventListener('pageshow', function(e) {
            var method = form.querySelector('[name="shipping_method_id"]:checked');
            if (e.persisted || (method && !method.defaultChecked) || form.country_code.value !== @json($country)) update();
        });
    })();
</script>
@endsection
