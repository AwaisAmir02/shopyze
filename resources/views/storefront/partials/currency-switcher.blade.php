{{-- For stores that show prices in more than one currency: the shopper picks theirs. --}}
@if($currencies = \App\Support\Currency::choices())
        <form action="{{ route('storefront.currency') }}" method="POST" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-center md:justify-end gap-2 text-xs text-slate-600">
            @csrf
            <label for="shop-currency">{{ __('Show prices in') }}</label>
            <select name="currency" id="shop-currency" onchange="this.form.submit()" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-slate-900">
                @foreach($currencies as $code)
                    <option value="{{ $code }}" @selected($code === \App\Support\Currency::shown())>{{ $code }} · {{ \App\Support\Currency::CURRENCIES[$code]['name'] ?? $code }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="px-3 py-1.5 border border-slate-200 rounded-lg">{{ __('Show') }}</button></noscript>
        </form>
@endif
