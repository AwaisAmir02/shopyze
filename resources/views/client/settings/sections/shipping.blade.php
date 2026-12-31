<div class="space-y-6">
@php($rows = is_array(old('rows')) ? old('rows') : $shippingMethods->map->only('name', 'cost', 'estimated_days')->all())
<form action="{{ route('client.settings.shipping') }}" method="POST" data-rows class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
    @csrf
    @method('PUT')
    <div class="flex items-center justify-between gap-4 border-b border-line pb-4">
        <div>
            <h2 class="text-base font-bold text-ink">Shipping Delivery Methods</h2>
            <p class="text-xs text-muted">What shoppers choose from at checkout. Without any, nobody can order. Countries in one of your <a href="{{ route('client.settings.index', 'markets') }}" class="font-semibold text-accent-text hover:text-ink">markets</a> have their own.</p>
        </div>
        <button type="button" data-rows-add class="shrink-0 px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Add Option</button>
    </div>
    @include('client.partials.form-errors')
    <div data-rows-list class="space-y-3">
        @foreach($rows as $i => $row)
            @include('client.settings.sections.shipping-row')
        @endforeach
    </div>
    <p data-rows-empty class="py-6 text-center text-muted text-sm {{ $rows ? 'hidden' : '' }}">No shipping methods yet. Add at least one.</p>
    <template>@include('client.settings.sections.shipping-row', ['i' => '__i__', 'row' => []])</template>
    <div class="flex justify-end">
        <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Shipping</button>
    </div>
</form>

<form id="returns" action="{{ route('client.settings.returns') }}" method="POST" class="scroll-mt-24 bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
    @csrf
    @method('PUT')
    <div class="border-b border-line pb-4">
        <h2 class="text-base font-bold text-ink">Returns</h2>
        <p class="text-xs text-muted">Shown on every product page next to the delivery, such as “7-day returns”. Leave it empty to say nothing.</p>
    </div>
    <div>
        <label for="return_days" class="block text-sm font-semibold text-ink">Days to return a product</label>
        <input type="number" name="return_days" id="return_days" min="1" max="365" value="{{ old('return_days', app('tenant')->return_days) }}" aria-describedby="return-days-help" @error('return_days', 'returns') aria-invalid="true" @enderror
            class="mt-1 w-32 px-3.5 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
        @error('return_days', 'returns')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
        <p id="return-days-help" class="mt-1 text-xs text-muted">Make sure your Returns page says the same. This doesn't stop customers from asking for a return later: you decide on each one.</p>
    </div>
    <div class="flex justify-end">
        <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Returns</button>
    </div>
</form>

<form id="shipping-info" action="{{ route('client.settings.shipping-info') }}" method="POST" class="scroll-mt-24 bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
    @csrf
    @method('PUT')
    <div class="border-b border-line pb-4">
        <h2 class="text-base font-bold text-ink">Shipping &amp; Returns tab</h2>
        <p id="shipping-info-help" class="text-xs text-muted">Write once how you deliver and take products back. Every product page shows it in a tab of its own, except services. Leave it empty for no tab.</p>
    </div>
    <div>
        @include('client.partials.rich-text-editor', ['name' => 'shipping_info', 'value' => old('shipping_info', app('tenant')->shipping_info), 'label' => 'Shipping & Returns', 'describedBy' => 'shipping-info-help'])
        @error('shipping_info', 'shipping_info')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
    </div>
    <div class="flex justify-end">
        <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Text</button>
    </div>
</form>
</div>
