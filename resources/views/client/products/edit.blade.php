@extends('layouts.client')

@section('title', 'Edit Product')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <a href="{{ route('client.products.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition-colors flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Products
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Edit Product: {{ $product->name }}</h1>
        <p class="text-sm text-slate-500">Modify product pricing, stock availability, category mapping, and variant configurations.</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
        <form action="{{ route('client.products.update', $product) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm rounded-r-md">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Name -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Product Name</label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $product->name) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Category -->
                <div>
                    <label for="category_id" class="block text-sm font-semibold text-slate-700">Category</label>
                    <select name="category_id" id="category_id" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-700">Visibility Status</label>
                    <select name="status" id="status" required
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                        <option value="active" {{ old('status', $product->status) === 'active' ? 'selected' : '' }}>Active (Visible on storefront)</option>
                        <option value="inactive" {{ old('status', $product->status) === 'inactive' ? 'selected' : '' }}>Inactive (Hidden)</option>
                    </select>
                </div>

                <!-- Price -->
                <div>
                    <label for="price" class="block text-sm font-semibold text-slate-700">Base Price ({{ \App\Support\Currency::current() }})</label>
                    <input type="number" step="0.01" name="price" id="price" required value="{{ old('price', $product->price) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- SKU -->
                <div>
                    <label for="sku" class="block text-sm font-semibold text-slate-700">SKU Code</label>
                    <input type="text" name="sku" id="sku" required value="{{ old('sku', $product->sku) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                <!-- Stock Qty -->
                <div>
                    <label for="stock_qty" class="block text-sm font-semibold text-slate-700">Stock Quantity</label>
                    <input type="number" name="stock_qty" id="stock_qty" required value="{{ old('stock_qty', $product->stock_qty) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                </div>

                @php
                    $imageUrl = $product->images->first() ? $product->images->first()->path : '';
                @endphp

                <!-- Image URL -->
                <div>
                    <label for="image_url" class="block text-sm font-semibold text-slate-700">Product Image</label>
                    @include('client.partials.media-field', ['name' => 'image_url', 'id' => 'image_url', 'value' => old('image_url', $imageUrl), 'placeholder' => 'Choose from the library or paste https://…', 'class' => 'mt-1', 'inputClass' => 'px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm'])
                </div>

                <!-- Description -->
                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-semibold text-slate-700">Product Description</label>
                    <textarea name="description" id="description" rows="4"
                        class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">{{ old('description', $product->description) }}</textarea>
                </div>
            </div>

            <!-- Product Variants -->
            <div class="pt-6 border-t border-slate-100 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Product Variants</h3>
                    <p class="text-xs text-slate-500">Configure options like size or color with pricing adjustments.</p>
                </div>

                <div id="variants-container" class="space-y-3">
                    @foreach($product->variants as $var)
                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Option (e.g. Size)</label>
                                <input type="text" name="variant_names[]" required value="{{ $var->name }}"
                                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Value (e.g. Small)</label>
                                <input type="text" name="variant_values[]" required value="{{ $var->value }}"
                                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Price Adjust</label>
                                <input type="number" step="0.01" name="variant_prices[]" required value="{{ $var->price_adjustment }}"
                                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Stock Qty</label>
                                <input type="number" name="variant_stocks[]" required value="{{ $var->stock_qty }}"
                                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div class="flex justify-end sm:pb-1">
                                <button type="button" onclick="this.parentElement.parentElement.remove()" class="px-3 py-2 bg-slate-200 hover:bg-rose-100 text-slate-500 hover:text-rose-600 rounded-lg transition-colors text-xs font-semibold flex items-center gap-1">
                                    Remove
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" onclick="addVariantRow()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add Variant
                </button>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('client.products.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function addVariantRow() {
        const container = document.getElementById('variants-container');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 sm:grid-cols-5 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative';
        row.innerHTML = `
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Option (e.g. Size)</label>
                <input type="text" name="variant_names[]" required placeholder="Size"
                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Value (e.g. Small)</label>
                <input type="text" name="variant_values[]" required placeholder="Small"
                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Price Adjust (e.g. +5.00)</label>
                <input type="number" step="0.01" name="variant_prices[]" value="0.00" required
                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Stock Qty</label>
                <input type="number" name="variant_stocks[]" value="10" required
                    class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="flex justify-end sm:pb-1">
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="px-3 py-2 bg-slate-200 hover:bg-rose-100 text-slate-500 hover:text-rose-600 rounded-lg transition-colors text-xs font-semibold flex items-center gap-1">
                    Remove
                </button>
            </div>
        `;
        container.appendChild(row);
    }
</script>
@endsection
