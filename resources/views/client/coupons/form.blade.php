@extends('layouts.client')

@section('title', $coupon->exists ? 'Edit Coupon' : 'Create Coupon')

@php
    $input = 'mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm bg-white placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm';
    $symbol = \App\Support\Currency::symbol(\App\Support\Currency::current());
    $type = old('discount_type', $coupon->discount_type);
    $appliesTo = old('applies_to', $coupon->category_ids !== null ? 'categories' : ($coupon->product_ids !== null ? 'products' : 'all'));
    $names = $categories->pluck('name', 'id');
    $ids = fn ($key) => array_map('intval', array_filter((array) old($key, $coupon->$key ?? []), 'is_numeric'));
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('client.coupons.index') }}" class="text-xs font-semibold text-muted hover:text-ink transition-colors inline-flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Coupons
        </a>
        <h1 class="text-2xl font-bold text-ink">{{ $coupon->exists ? "Edit Coupon: {$coupon->code}" : 'Create Promo Coupon' }}</h1>
        <p class="text-sm text-muted">A code that shoppers type in at checkout.</p>
    </div>

    <form action="{{ $coupon->exists ? route('client.coupons.update', $coupon) : route('client.coupons.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-6">
        @csrf
        @if($coupon->exists) @method('PUT') @endif
        @include('client.partials.form-errors')

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="code" class="block text-sm font-semibold text-ink">Coupon Code</label>
                <input type="text" name="code" id="code" required maxlength="50" value="{{ old('code', $coupon->code) }}" placeholder="e.g. SUMMER50" class="{{ $input }} uppercase">
            </div>

            <div class="sm:col-span-2">
                <label for="discount_type" class="block text-sm font-semibold text-ink">Discount Type</label>
                <select name="discount_type" id="discount_type" required class="{{ $input }}">
                    @foreach(\App\Models\Coupon::TYPES as $key => $name)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $name }}{{ $key === 'fixed' ? " ({$symbol})" : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div data-show-when="discount_type=percentage" @if($type !== 'percentage') hidden @endif>
                <label for="value_percentage" class="block text-sm font-semibold text-ink">Percentage off</label>
                <input type="number" step="0.01" min="0" max="100" name="value" id="value_percentage" required @disabled($type !== 'percentage') value="{{ old('value', $coupon->value) }}" placeholder="e.g. 15" class="{{ $input }}">
            </div>
            <div data-show-when="discount_type=fixed" @if($type !== 'fixed') hidden @endif>
                <label for="value_fixed" class="block text-sm font-semibold text-ink">Amount off ({{ $symbol }})</label>
                <input type="number" step="0.01" min="0" name="value" id="value_fixed" required @disabled($type !== 'fixed') value="{{ old('value', $coupon->value) }}" placeholder="e.g. 15.00" class="{{ $input }}">
            </div>
            <p data-show-when="discount_type=free_shipping" @if($type !== 'free_shipping') hidden @endif class="self-center text-sm text-muted">The order is delivered for free, whichever delivery option the shopper chooses.</p>
            <div data-show-when="discount_type=buy_x_get_y" @if($type !== 'buy_x_get_y') hidden @endif class="sm:col-span-2">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    @foreach([['buy_qty', 'They buy', $coupon->buy_qty ?? 2, 1000], ['get_qty', 'They get', $coupon->get_qty ?? 1, 1000], ['value', 'At this % off', $coupon->discount_type === 'buy_x_get_y' ? $coupon->value : 100, 100]] as [$field, $label, $value, $max])
                        <div>
                            <label for="{{ $field }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
                            <input type="number" step="{{ $field === 'value' ? '0.01' : '1' }}" min="{{ $field === 'value' ? 0 : 1 }}" max="{{ $max }}" name="{{ $field }}" id="{{ $field }}" required @disabled($type !== 'buy_x_get_y') value="{{ old($field, $value) }}" class="{{ $input }}">
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-muted">100% off is free. All of them have to be in the bag; the cheapest get the discount. It repeats: with buy 2, get 1, six in the bag give two.</p>
            </div>

            <div>
                <label for="min_purchase_amount" class="block text-sm font-semibold text-ink">Minimum order ({{ $symbol }}) <span class="font-normal text-muted">(optional)</span></label>
                <input type="number" step="0.01" min="0" name="min_purchase_amount" id="min_purchase_amount" value="{{ old('min_purchase_amount', $coupon->min_purchase_amount) }}" class="{{ $input }}">
                <p class="mt-1 text-xs text-muted">What the whole bag costs, before delivery and tax.</p>
            </div>
            <div>
                <label for="usage_limit" class="block text-sm font-semibold text-ink">Uses in total <span class="font-normal text-muted">(optional)</span></label>
                <input type="number" step="1" min="1" name="usage_limit" id="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}" class="{{ $input }}">
                <p class="mt-1 text-xs text-muted">By all shoppers together. Empty: no limit.{{ $coupon->used_count ? " Used {$coupon->used_count} times so far." : '' }}</p>
            </div>

            <div>
                <label for="starts_at" class="block text-sm font-semibold text-ink">First day</label>
                <input type="date" name="starts_at" id="starts_at" required value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d')) }}" class="{{ $input }}">
            </div>
            <div>
                <label for="ends_at" class="block text-sm font-semibold text-ink">Last day</label>
                <input type="date" name="ends_at" id="ends_at" required value="{{ old('ends_at', $coupon->ends_at?->format('Y-m-d')) }}" class="{{ $input }}">
            </div>
        </div>

        <fieldset class="space-y-3">
            <legend class="text-sm font-semibold text-ink">Applies to</legend>
            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink">
                @foreach(['all' => 'The whole store', 'categories' => 'Some categories', 'products' => 'Some products'] as $key => $name)
                    <label class="inline-flex items-center gap-2"><input type="radio" name="applies_to" value="{{ $key }}" @checked($appliesTo === $key) class="h-4 w-4 accent-ink"> {{ $name }}</label>
                @endforeach
            </div>
            <div data-show-when="applies_to=categories" @if($appliesTo !== 'categories') hidden @endif class="space-y-2">
                @include('client.partials.check-list', ['name' => 'category_ids', 'label' => 'Categories', 'ticked' => $ids('category_ids'),
                    'rows' => $categories->mapWithKeys(fn ($c) => [$c->id => ($names[$c->parent_id] ?? null) ? "{$names[$c->parent_id]} › {$c->name}" : $c->name])->sort()])
                <p class="text-xs text-muted">Sub-categories are included.</p>
            </div>
            <div data-show-when="applies_to=products" @if($appliesTo !== 'products') hidden @endif>
                @include('client.partials.check-list', ['name' => 'product_ids', 'label' => 'Products', 'ticked' => $ids('product_ids'),
                    'rows' => $products->mapWithKeys(fn ($p) => [$p->id => $p->name . ($p->sku ? " ({$p->sku})" : '')])])
            </div>
        </fieldset>

        <div class="pt-6 border-t border-line flex items-center justify-end gap-3">
            <a href="{{ route('client.coupons.index') }}" class="px-4 py-2 border border-line text-ink text-sm font-semibold rounded-lg hover:bg-surface transition-colors">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">{{ $coupon->exists ? 'Save Changes' : 'Create Coupon' }}</button>
        </div>
    </form>
</div>
@endsection
