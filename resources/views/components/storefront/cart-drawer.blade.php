{{-- Slide-in mini-cart drawer. Content is rendered/updated entirely by
     cart-drawer.js from the JSON the cart routes return; this markup is
     just the shell (backdrop, panel, empty/loading states) plus the
     line-item row template used by the script. --}}
<div id="cart-drawer-backdrop" class="hidden fixed inset-0 bg-slate-950/50 z-[60] transition-opacity duration-300" onclick="closeCartDrawer()"></div>

<aside id="cart-drawer" class="hidden fixed top-0 right-0 h-full w-full max-w-md bg-white z-[60] shadow-2xl transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col" aria-hidden="true">
    <div class="flex items-center justify-between p-5 border-b border-slate-100 shrink-0">
        <h3 class="font-extrabold text-slate-900 text-base">{{ __('Your Cart') }}</h3>
        <button type="button" onclick="closeCartDrawer()" class="p-1.5 text-slate-400 hover:text-slate-700 transition-colors" aria-label="{{ __('Close cart') }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>

    {{-- Stock/quantity messages from the cart routes (JSON "notice") --}}
    <div id="cart-drawer-notice" role="alert" class="hidden mx-5 mt-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold rounded-lg"></div>

    <div id="cart-drawer-body" class="flex-1 overflow-y-auto p-5 space-y-4">
        <!-- Populated by cart-drawer.js -->
        <div class="py-16 text-center text-slate-400 text-sm">{{ __('Loading your cart...') }}</div>
    </div>

    <div id="cart-drawer-footer" class="border-t border-slate-100 p-5 space-y-3 shrink-0 hidden">
        <div class="flex items-center justify-between text-sm font-semibold text-slate-600">
            <span>{{ __('Subtotal') }}</span>
            <span id="cart-drawer-subtotal" class="text-slate-950 font-black text-base">@price(0)</span>
        </div>
        <a href="{{ route('storefront.checkout.index') }}" class="w-full py-3 px-4 bg-brand-button text-brand-button-text text-sm font-bold rounded-xl shadow-md transition-all flex items-center justify-center gap-1.5 hover:opacity-90" style="background-color: var(--brand-button); color: var(--brand-button-text);">
            {{ __('Checkout') }}
        </a>
        <a href="{{ route('storefront.cart.index') }}" class="block w-full py-2.5 px-4 text-center text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
            {{ __('View Full Cart') }}
        </a>
    </div>
</aside>

{{-- Row template used by JS to build each line item (never rendered directly) --}}
<template id="cart-drawer-row-template">
    <div class="cart-drawer-row flex items-center gap-3 pb-4 border-b border-slate-50 last:border-0">
        <img class="cart-row-image w-16 h-16 object-cover rounded-xl border border-slate-100 shrink-0" src="" alt="">
        <div class="flex-1 min-w-0">
            <span class="cart-row-name block font-bold text-slate-900 text-sm truncate"></span>
            <span class="cart-row-variant hidden text-[10px] font-semibold text-indigo-600 uppercase tracking-wide"></span>
            <div class="flex items-center gap-2 mt-1.5">
                <button type="button" class="cart-row-decrement w-6 h-6 flex items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 text-xs font-bold">&minus;</button>
                <span class="cart-row-qty text-xs font-bold text-slate-700 w-4 text-center"></span>
                <button type="button" class="cart-row-increment w-6 h-6 flex items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 text-xs font-bold">+</button>
                <button type="button" class="cart-row-remove ms-auto text-[11px] font-semibold text-rose-500 hover:text-rose-700">{{ __('Remove') }}</button>
            </div>
        </div>
        <span class="cart-row-total font-black text-slate-950 text-sm shrink-0"></span>
    </div>
</template>
