{{-- Other currencies to show prices in. $currentCurrency: the store's own. --}}
@php
    $others = array_diff_key(\App\Support\Currency::CURRENCIES, [$currentCurrency => true]);
    $extra = \App\Support\Currency::extras();
@endphp
<div id="currencies" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
    <div>
        <h3 class="text-base font-bold text-ink">Other currencies</h3>
        <p class="text-xs text-muted">
            Show your prices in other currencies too, at a rate you set yourself. Shoppers switch at the bottom of your store. Where your site runs behind Cloudflare, they start with the currency of their country.
            Orders are still placed and paid in {{ $currentCurrency }}: checkout says so, with the amount in the shopper's currency next to it. To be paid in another currency, add a <a href="{{ route('client.settings.index', 'markets') }}" class="font-semibold text-accent-text hover:text-ink">market</a>.
        </p>
    </div>
    @if($isOwner)
        <form action="{{ route('client.settings.currencies') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @if($errors->hasAny('currencies', 'currencies.*'))
                @include('client.partials.form-errors')
            @endif
            <div class="border border-line rounded-xl divide-y divide-line">
                @foreach($others as $code => $info)
                    <div class="px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-ink">
                        <label class="flex items-center gap-3 flex-1 min-w-48 font-semibold">
                            <input type="checkbox" name="currencies[{{ $code }}][on]" value="1" @checked(old('_token') ? old("currencies.{$code}.on") : isset($extra[$code])) class="h-4 w-4 accent-ink">
                            {{ $code }} · {{ $info['name'] }}
                        </label>
                        <label class="flex items-center gap-2 text-xs text-muted">1 {{ $currentCurrency }} =
                            <input type="number" name="currencies[{{ $code }}][rate]" min="0.000001" max="1000000" step="any" value="{{ old("currencies.{$code}.rate", $extra[$code]['rate'] ?? '') }}" aria-label="{{ $code }} for 1 {{ $currentCurrency }}" class="w-28 px-2 py-1.5 border border-field rounded-lg text-sm text-ink">
                            {{ $code }}
                        </label>
                        <select name="currencies[{{ $code }}][round]" aria-label="Rounding of {{ $code }} prices" class="px-2 py-1.5 border border-field rounded-lg text-xs bg-white">
                            @foreach(\App\Support\Currency::ROUNDING as $step => $name)
                                <option value="{{ $step }}" @selected((float) old("currencies.{$code}.round", $extra[$code]['round'] ?? 0.01) === (float) $step)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save currencies</button>
        </form>
    @else
        <p class="text-sm text-ink">{{ $extra ? implode(', ', array_keys($extra)) : 'None' }} · only the store owner can change them.</p>
    @endif
</div>
