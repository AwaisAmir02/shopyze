@extends('layouts.admin')

@section('title', 'Sales')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Sales</h1>
        <p class="text-sm text-slate-500">What stores bought. Refunded purchases don't count as sales or revenue. Our terms promise a full refund within 7 days of buying a theme or a plugin.</p>
    </div>
    <nav class="flex gap-6 border-b border-slate-200 text-sm font-semibold" aria-label="Sales">
        @foreach(['' => 'All', 'theme' => 'Themes', 'plugin' => 'Plugins'] as $tab => $label)
            <a href="{{ route('admin.sales.index', $tab ? ['type' => $tab] : []) }}" @if($tab === ($type->value ?? '')) aria-current="page" @endif
                class="-mb-px pb-3 border-b-2 {{ $tab === ($type->value ?? '') ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if($problems->isNotEmpty())
        <section class="p-6 bg-amber-50 border border-amber-200 rounded-2xl space-y-2 text-sm text-amber-900">
            <h2 class="font-bold">Payments of the wrong amount</h2>
            <p>Money came in, but the store did not get what it bought. Look the payment up in the gateway's dashboard, and give the money back there.</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($problems as $purchase)
                    <li>{{ $purchase->tenant_slug }}, {{ $sales[$purchase->product_type->value]->name($purchase->product_key) }}, {{ $purchase->created_at->format('M d, Y') }}: {{ $purchase->problem }} <span class="font-mono text-xs break-all">{{ $purchase->gateway_reference }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    <!-- Totals per product -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 whitespace-nowrap">
                <thead class="bg-slate-50">
                    <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Product</th>
                        <th class="px-6 py-4">Sales</th>
                        <th class="px-6 py-4">Revenue</th>
                        <th class="px-6 py-4">Refunded</th>
                        <th class="px-6 py-4">Given free</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                    @foreach($types as $kind)
                        @foreach($sales[$kind->value]->totals() as $key => $total)
                            <tr data-total="{{ $kind->value }}:{{ $key }}">
                                <td class="px-6 py-4 font-semibold text-slate-900">
                                    {{ $sales[$kind->value]->name($key) }}
                                    <span class="block text-xs font-normal text-slate-500 mt-0.5">{{ ucfirst($kind->value) }}</span>
                                </td>
                                <td class="px-6 py-4">{{ $total['sales'] }}</td>
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    @forelse($total['revenue'] as $currency => $amount)
                                        <span class="block">{{ \App\Support\Currency::format($amount, $currency) }}</span>
                                    @empty
                                        <span class="font-normal text-slate-500">None</span>
                                    @endforelse
                                </td>
                                <td class="px-6 py-4">{{ $total['refunded'] }}</td>
                                <td class="px-6 py-4">{{ $total['free'] }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Give something for free -->
    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-6 space-y-4">
        <div>
            <h2 class="font-bold text-slate-900">Give for free</h2>
            <p class="text-sm text-slate-500 mt-1">The store can use the theme or plugin from then on. Nothing changes on the store until its owner chooses the theme or turns the plugin on.</p>
        </div>
        @if($grantable)
            <form action="{{ route('admin.sales.grant') }}" method="POST" class="flex flex-wrap items-end gap-4">
                @csrf
                <label class="text-sm font-semibold text-slate-700">Store address
                    <input type="text" name="store" list="stores" required autocomplete="off" value="{{ old('store') }}" placeholder="store-slug"
                        class="mt-1 block w-64 max-w-full px-3 py-2 border {{ $errors->has('store') ? 'border-rose-400' : 'border-slate-200' }} rounded-lg text-sm font-normal focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </label>
                <datalist id="stores">
                    @foreach($stores as $store)
                        <option value="{{ $store->slug }}">{{ $store->name }}</option>
                    @endforeach
                </datalist>
                <label class="text-sm font-semibold text-slate-700">Theme or plugin
                    <select name="product" required class="mt-1 block px-3 py-2 border border-slate-200 rounded-lg text-sm font-normal bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach($grantable as $kind => $products)
                            <optgroup label="{{ ucfirst($kind) }}s">
                                @foreach($products as $key => $name)
                                    <option value="{{ $kind }}:{{ $key }}" @selected(old('product') === "{$kind}:{$key}")>{{ $name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition-colors">Give for free</button>
            </form>
            @foreach($errors->all() as $error)
                <p class="text-xs font-medium text-rose-600">{{ $error }}</p>
            @endforeach
        @else
            <p class="text-sm text-slate-500">Nothing here costs anything now, so every store can already use all of it.</p>
        @endif
    </section>

    <!-- Purchases -->
    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <h2 class="font-bold text-slate-900 px-6 py-4">Purchases</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 whitespace-nowrap">
                <thead class="bg-slate-50">
                    <tr class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4">Store</th>
                        <th class="px-6 py-4">Product</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                    @forelse($purchases as $purchase)
                        <tr data-purchase="{{ $purchase->id }}">
                            <td class="px-6 py-4 font-semibold text-slate-900">
                                {{ $purchase->tenant?->name ?? $purchase->tenant_slug }}
                                <span class="block text-xs font-normal text-slate-500 mt-0.5">{{ $purchase->tenant ? $purchase->tenant_slug : 'Store deleted' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                {{ $sales[$purchase->product_type->value]->name($purchase->product_key) }}
                                <span class="block text-xs text-slate-500 mt-0.5">{{ ucfirst($purchase->product_type->value) }}</span>
                            </td>
                            <td class="px-6 py-4">{{ $purchase->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 font-bold text-slate-900">
                                {{ $purchase->isFree() ? 'Free' : $purchase->formattedPrice() }}
                                @unless($purchase->isFree())
                                    <span class="block text-xs font-normal text-slate-500 mt-0.5">{{ ucfirst($purchase->gateway) }}</span>
                                @endunless
                            </td>
                            <td class="px-6 py-4">
                                @include('partials.purchase-status')
                                @if($purchase->isRefundable() && in_array([$purchase->tenant_id, $purchase->product_key], $paidTwice[$purchase->product_type->value], true))
                                    <span class="block text-xs font-semibold text-amber-800 mt-1">Paid more than once</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($purchase->isRefundable() || $purchase->isFree())
                                    @php
                                        $loses = match ($purchase->product_type) {
                                            \App\Services\Sales\ProductType::Theme => 'The store loses the theme, and goes back to Classic if it is using it.',
                                            \App\Services\Sales\ProductType::Plugin => 'The store loses the plugin, and it is turned off. Its settings are kept.',
                                        };
                                    @endphp
                                    <form action="{{ route($purchase->isFree() ? 'admin.sales.revoke' : 'admin.sales.refund', $purchase) }}" method="POST" class="inline"
                                        onsubmit="return confirm(@js(($purchase->isFree() ? "Take this back from {$purchase->tenant_slug}?" : "Refund {$purchase->formattedPrice()} to {$purchase->tenant_slug}?") . " {$loses}"))">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-lg transition-colors">{{ $purchase->isFree() ? 'Take back' : 'Refund' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">Nothing has been bought yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($purchases->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">{{ $purchases->links() }}</div>
        @endif
    </section>
</div>
@endsection
