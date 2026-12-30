{{-- Products with a number each (resources/js/goods-list.js). $name of the field, $lines [{product_id, variant_id, label, qty, cost?}], $costs: with what one costs, $except: a product that can't be chosen. --}}
<div data-goods-list="{{ $name }}" class="space-y-3">
    <div data-lookup="{{ route('client.products.goods', array_filter(['except' => $except ?? null]), false) }}" class="relative">
        <input type="search" autocomplete="off" aria-label="Find a product to add" placeholder="Find a product by name or SKU…" class="block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-accent-deep">
        <div data-found hidden class="absolute z-30 left-0 right-0 mt-1 max-h-80 overflow-y-auto bg-white border border-line rounded-xl shadow-xl divide-y divide-line text-sm text-ink"></div>
    </div>
    <p data-goods-none class="py-4 text-center text-sm text-muted">No products yet.</p>
    <div data-goods="{{ json_encode($lines) }}" class="divide-y divide-line"></div>
    @if($costs ?? false)<p class="pt-3 border-t border-line text-right text-sm font-bold text-ink">Total: {{ \App\Support\Currency::current() }} <span data-goods-total>0.00</span></p>@endif
    <template>
        <div data-row class="py-3 flex flex-wrap items-center gap-3">
            <input type="hidden" data-field="product_id">
            <input type="hidden" data-field="variant_id">
            <span data-label class="flex-1 min-w-36 text-sm font-semibold text-ink break-words"></span>
            <input type="number" min="1" max="100000" step="1" required data-field="qty" data-of="How many of" class="w-20 px-2 py-1.5 border border-field rounded-lg text-sm bg-white">
            @if($costs ?? false)
                <span class="text-sm text-muted" aria-hidden="true">×</span>
                <input type="number" min="0" max="9999999" step="0.01" required placeholder="Cost" data-field="cost" data-of="Cost of one" class="w-28 px-2 py-1.5 border border-field rounded-lg text-sm bg-white">
            @endif
            <button type="button" data-remove data-of="Remove" class="p-1.5 text-muted hover:text-rose-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </template>
</div>
