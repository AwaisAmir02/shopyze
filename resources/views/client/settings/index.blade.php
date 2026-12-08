@extends('layouts.client')

@section('title', 'Store Settings')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Store Settings</h1>
        <p class="text-sm text-slate-500">Configure global parameters, regional taxes, and delivery shipping methods.</p>
    </div>

    <!-- Currency (own form: owner only) -->
    @php($currentCurrency = \App\Support\Currency::current())
    <div id="currency" class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8 space-y-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Currency</h3>
            <p class="text-xs text-slate-500">
                Prices on your storefront, in your admin and in order emails are shown in this currency, e.g. {{ \App\Support\Currency::format(1500) }}.
                Changing it does not convert prices: enter your prices in the new currency. Past orders keep the currency they were placed in.
            </p>
        </div>
        @if($isOwner)
            <form action="{{ route('client.settings.currency') }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                @method('PUT')
                <div>
                    <label for="currency_code" class="block text-xs font-semibold text-slate-600 mb-1">Store currency</label>
                    <select name="currency_code" id="currency_code" class="px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                        @foreach(\App\Support\Currency::CURRENCIES as $code => $info)
                            <option value="{{ $code }}" @selected(old('currency_code', $currentCurrency) === $code)>{{ $code }} ({{ $info['symbol'] }}) · {{ $info['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm">Save Currency</button>
                @error('currency_code')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
            </form>
        @else
            <p class="text-sm text-slate-700" data-currency-readonly>{{ $currentCurrency }} ({{ \App\Support\Currency::symbol($currentCurrency) }}) · only the store owner can change it.</p>
        @endif
    </div>

    <!-- Domains card (outside the settings form: it has its own buttons) -->
    <div id="domains" class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8 space-y-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Domains</h3>
            <p class="text-xs text-slate-500">
                Addresses your store answers on. A custom domain goes live only after you prove you control its DNS
                with the TXT record shown below. To add, change or remove a custom domain, contact platform support.
            </p>
        </div>
        <ul class="divide-y divide-slate-100 border border-slate-100 rounded-xl">
            @foreach($domains as $d)
                <li class="p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            @if($d->isVerified())
                                <a href="{{ \App\Support\TenantUrl::toHost($d->domain) }}" target="_blank" class="font-semibold font-mono text-sm text-indigo-600 hover:underline break-all">{{ $d->domain }}</a>
                            @else
                                <span class="font-semibold font-mono text-sm text-slate-800 break-all">{{ $d->domain }}</span>
                            @endif
                            <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 rounded">{{ $d->isCustom() ? 'CUSTOM' : 'STORE SUBDOMAIN' }}</span>
                            @include('partials.domains.status-badge', ['domain' => $d])
                        </div>
                        @if($isOwner && $d->isCustom() && ! $d->isVerified())
                            <form action="{{ route('client.settings.domains.verify', $d) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                                    {{ $d->last_checked_at ? 'Re-check verification' : 'Verify Domain' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @if($d->isCustom() && ! $d->isVerified())
                        @if($isOwner)
                            @include('partials.domains.txt-instructions', ['domain' => $d])
                        @else
                            <p class="mt-2 text-xs text-slate-500">Waiting for the store owner to verify this domain.</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    <form action="{{ route('client.settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- General Info card -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8 space-y-4">
            <h3 class="text-base font-bold text-slate-900">General Information</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-slate-400">Store Name</label>
                    <input type="text" disabled value="{{ app('tenant')->name }}" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg bg-slate-50 text-slate-400 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-400">Store Domain</label>
                    <input type="text" disabled value="{{ \App\Support\TenantUrl::primaryHost(app('tenant')) }}" class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg bg-slate-50 text-slate-400 text-sm font-mono">
                </div>
            </div>
        </div>

        <!-- Shipping Methods Card -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Shipping Delivery Methods</h3>
                    <p class="text-xs text-slate-500">Add shipping rates available to checkout shoppers.</p>
                </div>
                <button type="button" onclick="addShippingRow()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                    Add Option
                </button>
            </div>

            <div id="shipping-container" class="space-y-3">
                @forelse($shippingMethods as $sm)
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Method Name</label>
                            <input type="text" name="shipping_names[]" required value="{{ $sm->name }}" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Cost ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }})</label>
                            <input type="number" step="0.01" name="shipping_costs[]" required value="{{ $sm->cost }}" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Estimate (e.g. 2-3 Days)</label>
                            <div class="flex gap-2">
                                <input type="text" name="shipping_days[]" required value="{{ $sm->estimated_days }}" class="flex-1 px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
                                <button type="button" onclick="this.parentElement.parentElement.parentElement.remove()" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 text-slate-400 text-xs">No shipping methods configured. Please configure at least one standard rate.</div>
                @endforelse
            </div>
        </div>

        <!-- Tax Settings Card -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Regional Sales Tax Rates</h3>
                    <p class="text-xs text-slate-500">Configure country-specific percentage sales tax rates.</p>
                </div>
                <button type="button" onclick="addTaxRow()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                    Add Rate
                </button>
            </div>

            <div id="tax-container" class="space-y-3">
                @forelse($taxSettings as $tx)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Country ISO Code (2 letters)</label>
                            <input type="text" name="tax_countries[]" required value="{{ $tx->country_code }}" placeholder="e.g. US" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Rate Percentage (%)</label>
                            <div class="flex gap-2">
                                <input type="number" step="0.01" name="tax_rates[]" required value="{{ $tx->rate_percentage }}" placeholder="e.g. 5.00" class="flex-1 px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
                                <button type="button" onclick="this.parentElement.parentElement.parentElement.remove()" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 text-slate-400 text-xs">No active tax rates configured. Defaults to 0.00%.</div>
                @endforelse
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end">
            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                Save Configurations
            </button>
        </div>
    </form>
</div>

<script>
    function addShippingRow() {
        const container = document.getElementById('shipping-container');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 sm:grid-cols-4 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative';
        row.innerHTML = `
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Method Name</label>
                <input type="text" name="shipping_names[]" required placeholder="Standard Delivery" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cost ({{ \App\Support\Currency::symbol(\App\Support\Currency::current()) }})</label>
                <input type="number" step="0.01" name="shipping_costs[]" required placeholder="5.99" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Estimate (e.g. 2-3 Days)</label>
                <div class="flex gap-2">
                    <input type="text" name="shipping_days[]" required placeholder="3-5 days" class="flex-1 px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <button type="button" onclick="this.parentElement.parentElement.parentElement.remove()" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(row);
    }

    function addTaxRow() {
        const container = document.getElementById('tax-container');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative';
        row.innerHTML = `
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Country ISO Code (2 letters)</label>
                <input type="text" name="tax_countries[]" required placeholder="e.g. US" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Rate Percentage (%)</label>
                <div class="flex gap-2">
                    <input type="number" step="0.01" name="tax_rates[]" required placeholder="e.g. 5.00" class="flex-1 px-3 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <button type="button" onclick="this.parentElement.parentElement.parentElement.remove()" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(row);
    }
</script>
@endsection
