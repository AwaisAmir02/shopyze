{{-- The products of an order that the store writes (resources/js/order-form.js). $lines: DraftOrderController::formLine() of each. --}}
<div class="bg-white border border-line rounded-2xl p-6 space-y-4">
    <h2 class="font-bold text-ink">Products</h2>
    <div data-find-product data-lookup="{{ route('client.orders.products', [], false) }}" class="relative">
        <input type="search" autocomplete="off" aria-label="Find a product to add" placeholder="Find a product by name or SKU…" class="block w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
        <div data-found hidden class="absolute z-30 left-0 right-0 mt-1 max-h-80 overflow-y-auto bg-white border border-line rounded-xl shadow-xl divide-y divide-line text-sm text-ink"></div>
    </div>
    <p data-no-lines class="py-6 text-center text-sm text-muted">No products yet.</p>
    <div data-lines="{{ json_encode($lines) }}" class="divide-y divide-line"></div>
    <template data-line-template>
        <div data-line class="py-3 flex flex-wrap items-center gap-3">
            <input type="hidden" data-field="product_id">
            <input type="hidden" data-field="variant_id">
            <img alt="" class="w-10 h-10 object-cover rounded-lg border border-line">
            <span data-label class="flex-1 min-w-36 text-sm font-semibold text-ink break-words"></span>
            <input type="number" min="1" max="100000" step="1" required data-field="qty" data-of="How many of" class="w-20 px-2 py-1.5 border border-field rounded-lg text-sm">
            <span class="text-sm text-muted" aria-hidden="true">×</span>
            <input type="number" min="0" max="9999999" step="0.01" required data-field="price" data-of="Price of" class="w-28 px-2 py-1.5 border border-field rounded-lg text-sm">
            <span data-line-total class="w-24 text-right text-sm font-bold text-ink"></span>
            <button type="button" data-remove data-of="Remove" class="p-1.5 text-muted hover:text-rose-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </template>
</div>
