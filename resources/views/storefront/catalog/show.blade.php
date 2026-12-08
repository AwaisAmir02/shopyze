@extends('layouts.storefront')

@section('title', $product->name)

@section('content')
<div class="max-w-6xl mx-auto space-y-12">
    <!-- Breadcrumbs -->
    <nav class="flex text-xs font-semibold text-slate-400 gap-2 items-center">
        <a href="{{ route('storefront.catalog.index') }}" class="hover:text-slate-600 transition-colors">Home</a>
        <span>/</span>
        @if($product->category)
            @if($product->category->parent)
                <a href="{{ route('storefront.catalog.index', ['category' => $product->category->parent_id]) }}" class="hover:text-slate-600 transition-colors">{{ $product->category->parent->name }}</a>
                <span>/</span>
            @endif
            <a href="{{ route('storefront.catalog.index', ['category' => $product->category_id]) }}" class="hover:text-slate-600 transition-colors">{{ $product->category->name }}</a>
            <span>/</span>
        @endif
        <span class="text-slate-600 truncate">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-12 bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-sm">
        <!-- Image Gallery -->
        <div class="space-y-4">
            <div class="overflow-hidden rounded-2xl border border-slate-100 aspect-w-4 aspect-h-3 bg-slate-50 relative">
                @if($product->images->first())
                    <img id="main-product-image" src="{{ $product->images->first()->path }}" alt="{{ $product->name }}" class="w-full h-[400px] object-cover object-center transition-all duration-300">
                @else
                    <div class="w-full h-[400px] flex items-center justify-center text-slate-400">No Image Available</div>
                @endif
            </div>

            <!-- Thumbnail List -->
            @if($product->images->count() > 1)
                <div class="flex gap-2.5 overflow-x-auto pb-2">
                    @foreach($product->images as $idx => $img)
                        <button type="button" onclick="setMainImage('{{ $img->path }}', this)" class="w-16 h-16 rounded-xl border border-slate-200 overflow-hidden shrink-0 transition-all {{ $idx == 0 ? 'ring-2 ring-indigo-600 border-transparent' : 'opacity-70 hover:opacity-100' }}">
                            <img src="{{ $img->path }}" alt="Thumbnail" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Details & Actions -->
        <div class="flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-xs font-bold rounded-full border border-indigo-100 uppercase tracking-wider">
                    {{ $product->category->name ?? 'General' }}
                </span>
                
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">{{ $product->name }}</h1>
                <p class="text-xs text-slate-400 font-mono">SKU: {{ $product->sku ?? 'N/A' }}</p>

                <!-- Stock Badges -->
                <div class="flex items-center gap-2 py-1">
                    @if($product->stock_qty > 10)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-250">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> In Stock ({{ $product->stock_qty }} available)
                        </span>
                    @elseif($product->stock_qty > 0)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 text-amber-700 text-xs font-bold rounded-full border border-amber-250">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Low Stock (Only {{ $product->stock_qty }} left!)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 text-xs font-bold rounded-full border border-rose-250">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Out of Stock
                        </span>
                    @endif
                </div>

                <!-- Price and dynamic calculator -->
                <div class="pt-2 border-t border-slate-100 flex items-baseline gap-2">
                    <span class="text-3xl font-black text-slate-950">{{ \App\Support\Currency::prefix() }}<span id="final-price">{{ number_format($product->price, 2) }}</span></span>
                    <span id="adjustment-label" class="text-xs font-medium text-slate-400 hidden">Adjusted Price</span>
                </div>

                <p class="text-sm text-slate-500 leading-relaxed pt-2">{{ $product->description }}</p>
            </div>

            <!-- Form -->
            <form action="{{ route('storefront.cart.add') }}" method="POST" class="add-to-cart-form pt-6 border-t border-slate-100 space-y-6">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">

                <!-- Variants Dropdown -->
                @if($product->variants->count() > 0)
                    <div class="space-y-2">
                        <label for="variant_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Choose Options</label>
                        <select name="variant_id" id="variant_id" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-shadow">
                            @foreach($product->variants as $v)
                                <option value="{{ $v->id }}" data-adjustment="{{ $v->price_adjustment }}">
                                    {{ $v->name }}: {{ $v->value }} 
                                    @if($v->price_adjustment != 0)
                                        ({{ ($v->price_adjustment > 0 ? '+' : '-') . \App\Support\Currency::format(abs($v->price_adjustment)) }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <!-- Quantity & Add to Cart -->
                <div class="grid grid-cols-3 gap-4 items-end">
                    <div class="col-span-1">
                        <label for="qty" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Quantity</label>
                        <input type="number" name="qty" id="qty" min="1" value="1" max="{{ $product->stock_qty }}" required class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-sm text-center focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="col-span-2">
                        @if($product->stock_qty > 0)
                            <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-100 hover:shadow-indigo-200 transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                Add to Shopping Bag
                            </button>
                        @else
                            <button type="button" disabled class="w-full py-2.5 bg-slate-100 text-slate-400 text-sm font-bold rounded-xl border border-slate-200 cursor-not-allowed">
                                Out of Stock
                            </button>
                        @endif
                    </div>
                </div>
            </form>

            <form action="{{ route($inWishlist ? 'storefront.wishlist.remove' : 'storefront.wishlist.add') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <button type="submit" class="w-full py-2.5 border text-sm font-bold rounded-xl transition-all flex items-center justify-center gap-2 {{ $inWishlist ? 'border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100' : 'border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="{{ $inWishlist ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    {{ $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Related Products -->
    @php
        $relatedProducts = \App\Models\Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->take(4)
            ->get();
    @endphp

    @if($relatedProducts->count() > 0)
        <div class="space-y-6 pt-8 border-t border-slate-100">
            <h3 class="text-xl font-bold text-slate-900">You May Also Like</h3>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                @foreach($relatedProducts as $rel)
                    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between group">
                        <a href="{{ route('storefront.catalog.show', $rel->slug) }}" class="block relative overflow-hidden aspect-w-4 aspect-h-3 bg-slate-100">
                            @if($rel->images->first())
                                <img src="{{ $rel->images->first()->path }}" alt="{{ $rel->name }}" class="w-full h-40 object-cover object-center group-hover:scale-105 transition-transform duration-300">
                            @else
                                <span class="w-full h-40 flex items-center justify-center text-slate-400 text-xs">No Image</span>
                            @endif
                        </a>
                        <div class="p-4 space-y-2">
                            <span class="text-[9px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-full uppercase tracking-wider">{{ $rel->category->name ?? 'General' }}</span>
                            <a href="{{ route('storefront.catalog.show', $rel->slug) }}" class="block font-bold text-slate-900 text-sm hover:text-indigo-600 transition-colors line-clamp-1">
                                {{ $rel->name }}
                            </a>
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-sm font-black text-slate-950">@money($rel->price)</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<!-- Price updates & Gallery Scripts -->
<script>
    const basePrice = {{ $product->price }};
    const finalPriceElement = document.getElementById('final-price');
    const adjustmentLabel = document.getElementById('adjustment-label');
    const variantSelect = document.getElementById('variant_id');

    if(variantSelect) {
        variantSelect.addEventListener('change', calculatePrice);
        // Run initial load
        calculatePrice();
    }

    function calculatePrice() {
        if(!variantSelect) return;
        const selectedOption = variantSelect.options[variantSelect.selectedIndex];
        const adjustment = parseFloat(selectedOption.getAttribute('data-adjustment')) || 0;
        const total = basePrice + adjustment;
        
        finalPriceElement.textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        
        if (adjustment !== 0) {
            adjustmentLabel.classList.remove('hidden');
        } else {
            adjustmentLabel.classList.add('hidden');
        }
    }

    function setMainImage(path, btn) {
        document.getElementById('main-product-image').src = path;
        
        // Remove ring highlights on thumbnails
        const parent = btn.parentElement;
        const buttons = parent.querySelectorAll('button');
        buttons.forEach(b => {
            b.classList.remove('ring-2', 'ring-indigo-600', 'border-transparent');
            b.classList.add('opacity-70');
        });
        
        // Highlight active one
        btn.classList.add('ring-2', 'ring-indigo-600', 'border-transparent');
        btn.classList.remove('opacity-70');
    }
</script>
@endsection
