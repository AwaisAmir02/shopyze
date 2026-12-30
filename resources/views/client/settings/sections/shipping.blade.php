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
