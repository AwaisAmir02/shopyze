@php($rows = is_array(old('rows')) ? old('rows') : $taxSettings->map->only('country_code', 'rate_percentage')->all())
<form action="{{ route('client.settings.tax') }}" method="POST" data-rows class="bg-white border border-line rounded-2xl p-6 sm:p-8 space-y-4">
    @csrf
    @method('PUT')
    <div class="flex items-center justify-between gap-4 border-b border-line pb-4">
        <div>
            <h2 class="text-base font-bold text-ink">Regional Sales Tax Rates</h2>
            <p class="text-xs text-muted">Added at checkout to orders delivered to that country. Shoppers can choose these countries, your own ({{ \App\Support\Countries::name(\App\Support\Currency::country()) }}) and those of your markets. To sell to a country without tax, add it with 0%. With no rates and no markets, they can choose any country.</p>
        </div>
        <button type="button" data-rows-add class="shrink-0 px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Add Rate</button>
    </div>
    @include('client.partials.form-errors')
    <div data-rows-list class="space-y-3">
        @foreach($rows as $i => $row)
            @include('client.settings.sections.tax-row')
        @endforeach
    </div>
    <p data-rows-empty class="py-6 text-center text-muted text-sm {{ $rows ? 'hidden' : '' }}">No tax rates: nothing is added at checkout.</p>
    <template>@include('client.settings.sections.tax-row', ['i' => '__i__', 'row' => []])</template>
    <div class="flex justify-end">
        <button type="submit" class="px-6 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save Tax</button>
    </div>
</form>
