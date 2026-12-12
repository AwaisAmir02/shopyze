{{--
    One variant row. Param: $v = [id, name, type, value, price, stock].
    A "color" row stores a hex value (#rrggbb), picked with the swatch.
--}}
@php($isColor = ($v['type'] ?? 'text') === 'color')
@php($variantImages = array_values(array_filter($v['images'] ?? [])))
<div data-variant-row class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end p-4 bg-slate-50 border border-slate-100 rounded-xl relative">
    <input type="hidden" name="variant_ids[]" value="{{ $v['id'] ?? '' }}">
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Option (e.g. Size)</label>
        <input type="text" name="variant_names[]" required value="{{ $v['name'] ?? '' }}" placeholder="Size" data-variant-name
            class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Type</label>
        <select name="variant_types[]" data-variant-type class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="text" @selected(! $isColor)>Text</option>
            <option value="color" @selected($isColor)>Color swatch</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Value <span data-variant-hint>{{ $isColor ? '(color)' : '(e.g. Small)' }}</span></label>
        <div class="flex items-center gap-1.5">
            <input type="color" data-variant-swatch value="{{ $isColor && preg_match('/^#[0-9a-f]{6}$/i', $v['value'] ?? '') ? $v['value'] : '#000000' }}" title="Pick a color"
                class="w-9 h-8 shrink-0 p-0.5 border border-slate-200 rounded-lg bg-white cursor-pointer {{ $isColor ? '' : 'hidden' }}">
            <input type="text" name="variant_values[]" required value="{{ $v['value'] ?? '' }}" placeholder="{{ $isColor ? '#rrggbb' : 'Small' }}" data-variant-value
                class="min-w-0 w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $isColor ? 'font-mono' : '' }}">
        </div>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Price Adjust</label>
        <input type="number" step="0.01" name="variant_prices[]" required value="{{ $v['price'] ?? '0.00' }}"
            class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Stock Qty</label>
        <input type="number" name="variant_stocks[]" required value="{{ $v['stock'] ?? '10' }}"
            class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <div class="flex justify-end sm:pb-1">
        <button type="button" data-variant-remove class="px-3 py-2 bg-slate-200 hover:bg-rose-100 text-slate-500 hover:text-rose-600 rounded-lg transition-colors text-xs font-semibold flex items-center gap-1">
            Remove
        </button>
    </div>
    <div class="sm:col-span-6 flex flex-wrap items-center gap-2" data-variant-images>
        <textarea name="variant_images[]" data-variant-images-input class="hidden" aria-hidden="true" tabindex="-1">{{ implode("\n", $variantImages) }}</textarea>
        <span class="text-xs font-semibold text-slate-600">Images <span class="font-normal text-slate-400">(optional, shown when this option is chosen)</span></span>
        <div data-variant-thumbs class="flex flex-wrap gap-2">
            @foreach($variantImages as $path)
                <div data-variant-thumb data-path="{{ $path }}" class="relative w-12 h-12 rounded-lg overflow-hidden border border-slate-200 bg-white">
                    <img src="{{ $path }}" alt="" class="w-full h-full object-cover">
                    <button type="button" data-variant-thumb-remove title="Remove image" class="absolute top-0 right-0 w-5 h-5 bg-white/90 text-rose-600 text-xs font-bold leading-none rounded-bl">&times;</button>
                </div>
            @endforeach
        </div>
        <button type="button" data-variant-image-pick class="px-2.5 py-1.5 border border-indigo-200 text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg text-xs font-semibold">Add from library…</button>
        <label class="px-2.5 py-1.5 border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 rounded-lg text-xs font-semibold cursor-pointer">
            Upload images
            <input type="file" data-variant-image-upload multiple accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only">
        </label>
        <span data-variant-image-status role="status" class="text-xs text-slate-500"></span>
    </div>
</div>
