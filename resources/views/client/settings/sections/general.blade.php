    <!-- General Info card -->
    <div class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8 space-y-4">
        <h3 class="text-base font-bold text-ink">General Information</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-semibold text-muted">Store Name</label>
                <input type="text" disabled value="{{ app('tenant')->name }}" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg bg-surface text-muted text-sm">
            </div>
            <div>
                <label class="block text-sm font-semibold text-muted">Store Domain</label>
                <input type="text" disabled value="{{ \App\Support\TenantUrl::primaryHost(app('tenant')) }}" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg bg-surface text-muted text-sm font-mono">
            </div>
        </div>
    </div>

    @php
        $currentCurrency = \App\Support\Currency::current();
    @endphp
    <div id="currency" class="bg-white border border-line rounded-2xl overflow-hidden p-6 sm:p-8 space-y-4">
        <div>
            <h3 class="text-base font-bold text-ink">Currency</h3>
            <p class="text-xs text-muted">
                Prices on your storefront, in your admin and in order emails are shown in this currency, e.g. {{ \App\Support\Currency::format(1500) }}.
                Changing it does not convert prices: enter your prices in the new currency. Past orders keep the currency they were placed in.
            </p>
        </div>
        @if($isOwner)
            <form action="{{ route('client.settings.currency') }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                @method('PUT')
                <div>
                    <label for="currency_code" class="block text-xs font-semibold text-muted mb-1">Store currency</label>
                    <select name="currency_code" id="currency_code" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
                        @foreach(\App\Support\Currency::CURRENCIES as $code => $info)
                            <option value="{{ $code }}" @selected(old('currency_code', $currentCurrency) === $code)>{{ $code }} ({{ $info['symbol'] }}) · {{ $info['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Currency</button>
                @error('currency_code')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
            </form>
        @else
            <p class="text-sm text-ink" data-currency-readonly>{{ $currentCurrency }} ({{ \App\Support\Currency::symbol($currentCurrency) }}) · only the store owner can change it.</p>
        @endif
    </div>

    @include('client.settings.sections.currencies')
