@props(['title' => null, 'subtitle' => null, 'tabs' => [], 'wishlistProductIds' => []])

@php $uid = 'tabgroup-' . uniqid(); @endphp

@if(count($tabs) > 0)
<div class="space-y-6" id="{{ $uid }}">
    @if($title || $subtitle)
        <div class="space-y-1">
            @if($title)<h3 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $title }}</h3>@endif
            @if($subtitle)<p class="text-xs text-slate-400">{{ $subtitle }}</p>@endif
        </div>
    @endif

    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar border-b border-slate-100">
        @foreach($tabs as $idx => $tab)
            <button type="button"
                onclick="document.querySelectorAll('#{{ $uid }} .tab-btn').forEach(b => b.classList.remove('text-accent','border-accent')); document.querySelectorAll('#{{ $uid }} .tab-btn').forEach(b => b.classList.add('border-transparent','text-slate-500')); this.classList.add('text-accent','border-accent'); this.classList.remove('border-transparent','text-slate-500'); document.querySelectorAll('#{{ $uid }} .tab-panel').forEach(p => p.classList.add('hidden')); document.getElementById('{{ $uid }}-panel-{{ $idx }}').classList.remove('hidden');"
                class="tab-btn shrink-0 px-4 py-3 text-xs font-bold border-b-2 transition-colors whitespace-nowrap {{ $idx === 0 ? 'text-accent border-accent' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                {{ $tab['label'] }}
            </button>
        @endforeach
    </div>

    @foreach($tabs as $idx => $tab)
        <div id="{{ $uid }}-panel-{{ $idx }}" class="tab-panel {{ $idx === 0 ? '' : 'hidden' }}">
            @if(($tab['products'] ?? collect())->isNotEmpty())
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
                    @foreach($tab['products'] as $product)
                        <x-product-card :product="$product" :in-wishlist="in_array($product->id, $wishlistProductIds)" />
                    @endforeach
                </div>
                <div class="pt-4 text-right">
                    <a href="{{ route('storefront.catalog.index', ['category' => $tab['category_id'] ?? null]) }}" class="text-xs font-bold text-accent hover:underline">See more</a>
                </div>
            @else
                <p class="text-xs text-slate-400 py-8 text-center">No products in this category yet.</p>
            @endif
        </div>
    @endforeach
</div>
@endif
