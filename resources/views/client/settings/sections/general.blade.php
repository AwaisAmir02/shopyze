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
        $whatsApp = \App\Support\WhatsApp::number(app('tenant')->whatsapp_url);
    @endphp
    <form id="whatsapp" action="{{ route('client.settings.whatsapp') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
        @csrf
        @method('PUT')
        <div>
            <h3 class="text-base font-bold text-ink">WhatsApp</h3>
            <p class="text-xs text-muted">With a number here, every page of your storefront has a button that opens a WhatsApp chat with you.</p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-56 max-w-sm">
                <label for="whatsapp_number" class="block text-xs font-semibold text-muted mb-1">Number with country code</label>
                <input type="text" inputmode="tel" name="whatsapp" id="whatsapp_number" maxlength="255" value="{{ old('whatsapp', $whatsApp ? "+{$whatsApp}" : app('tenant')->whatsapp_url) }}" placeholder="+92 300 1234567" class="w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
            </div>
            <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save WhatsApp</button>
        </div>
        @error('whatsapp')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        @if(app('tenant')->whatsapp_url && ! $whatsApp)<p class="text-xs text-muted">This link shows as an icon in your footer. Enter a number to get the chat button.</p>@endif
    </form>

    <form id="languages" action="{{ route('client.settings.languages') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
        @csrf
        @method('PUT')
        <div>
            <h3 class="text-base font-bold text-ink">Storefront Languages</h3>
            <p class="text-xs text-muted">With two languages, shoppers get a link to switch, and search engines are told about both. The buttons, forms and messages of your store are translated. Your own texts, such as product names and pages, stay as you wrote them, and emails and this dashboard stay in English.</p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="language" class="block text-xs font-semibold text-muted mb-1">First language</label>
                <select name="language" id="language" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    @foreach(\App\Support\StoreLanguage::ALL as $code => [, , $name])
                        <option value="{{ $code }}" @selected(old('language', app('tenant')->language ?: 'en') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="second_language" class="block text-xs font-semibold text-muted mb-1">Second language</label>
                <select name="second_language" id="second_language" class="px-3 py-2 border border-field rounded-lg text-sm bg-white">
                    <option value="">None</option>
                    @foreach(\App\Support\StoreLanguage::ALL as $code => [, , $name])
                        <option value="{{ $code }}" @selected(old('second_language', app('tenant')->second_language) === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Languages</button>
        </div>
        @error('language')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        @error('second_language')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        @if(\App\Support\StoreLanguage::of(app('tenant'))[1] ?? null)<p class="text-xs text-muted">The second language is at the same addresses, after <span class="font-mono">/{{ app('tenant')->second_language }}</span>.</p>@endif
    </form>

    <form id="checkout-reminder" action="{{ route('client.settings.checkout-reminder') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
        @csrf
        @method('PUT')
        <div>
            <h3 class="text-base font-bold text-ink">Abandoned Checkouts</h3>
            <p class="text-xs text-muted">Some shoppers give their email at checkout and leave without ordering. One reminder can go to them by itself, an hour later. You can send more yourself under Orders → Abandoned.</p>
        </div>
        <label class="flex items-start gap-2.5 cursor-pointer">
            <input type="checkbox" name="auto_checkout_reminder" value="1" @checked(app('tenant')->auto_checkout_reminder) class="mt-0.5 h-4 w-4 text-accent-text border-field rounded focus:ring-accent-deep">
            <span class="text-sm font-medium text-ink">Send the first reminder automatically</span>
        </label>
        <button type="submit" class="px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Reminder</button>
    </form>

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
