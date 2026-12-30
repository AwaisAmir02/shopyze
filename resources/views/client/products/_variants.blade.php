{{--
    Variant rows + "Add Variant", shared by create and edit. Param: $variants
    (the product's saved variants). After a failed save the submitted rows are
    shown again. Saved rows keep their id, so orders keep their variant.
--}}
@php
    if (is_array(old('variant_names'))) {
        $rows = collect(old('variant_names'))->map(fn ($name, $i) => [
            'id' => old("variant_ids.$i"), 'name' => $name, 'type' => old("variant_types.$i", 'text'),
            'value' => old("variant_values.$i"), 'price' => old("variant_prices.$i"), 'stock' => old("variant_stocks.$i"), 'sku' => old("variant_skus.$i"),
            'images' => preg_split('/\R/', (string) old("variant_images.$i")),
        ])->all();
    } else {
        $rows = collect($variants)->map(fn ($var) => [
            'id' => $var->id, 'name' => $var->name, 'type' => $var->option_type ?? 'text',
            'value' => $var->value, 'price' => $var->price_adjustment, 'stock' => $var->stock_qty, 'sku' => $var->sku,
            'images' => $var->images->pluck('path')->all(),
        ])->all();
    }
@endphp
<div id="variants-container" class="space-y-3" data-upload-url="{{ route('client.media.store') }}">
    @foreach($rows as $v)
        @include('client.products._variant-row', ['v' => $v])
    @endforeach
</div>
<template id="variant-row-template">
    @include('client.products._variant-row', ['v' => []])
</template>

<button type="button" onclick="addVariantRow()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
    Add Variant
</button>

<script>
    function addVariantRow() {
        const container = document.getElementById('variants-container');
        container.append(document.getElementById('variant-row-template').content.cloneNode(true));
        container.lastElementChild.querySelector('[data-variant-name]').focus();
    }

    (function () {
        const container = document.getElementById('variants-container');

        function setType(row, type) {
            const isColor = type === 'color';
            const swatch = row.querySelector('[data-variant-swatch]');
            const value = row.querySelector('[data-variant-value]');
            row.querySelector('[data-variant-type]').value = type;
            swatch.classList.toggle('hidden', !isColor);
            value.classList.toggle('font-mono', isColor);
            value.placeholder = isColor ? '#rrggbb' : 'Small';
            row.querySelector('[data-variant-hint]').textContent = isColor ? '(color)' : '(e.g. Small)';
            if (isColor && !/^#[0-9a-f]{6}$/i.test(value.value)) value.value = swatch.value;
        }

        // Variant images: thumbnails <-> the row's hidden one-path-per-line field.
        function syncImages(row) {
            row.querySelector('[data-variant-images-input]').value =
                [...row.querySelectorAll('[data-variant-thumb]')].map((t) => t.dataset.path).join('\n');
        }
        function addImage(row, url) {
            if ([...row.querySelectorAll('[data-variant-thumb]')].some((t) => t.dataset.path === url)) return;
            const thumb = document.createElement('div');
            thumb.dataset.variantThumb = '';
            thumb.dataset.path = url;
            thumb.className = 'relative w-12 h-12 rounded-lg overflow-hidden border border-line bg-white';
            const img = document.createElement('img');
            img.src = url; img.alt = ''; img.className = 'w-full h-full object-cover';
            const remove = document.createElement('button');
            remove.type = 'button'; remove.dataset.variantThumbRemove = ''; remove.title = 'Remove image'; remove.innerHTML = '&times;';
            remove.className = 'absolute top-0 right-0 w-5 h-5 bg-white/90 text-rose-600 text-xs font-bold leading-none rounded-bl';
            thumb.append(img, remove);
            row.querySelector('[data-variant-thumbs]').append(thumb);
            syncImages(row);
        }

        container.addEventListener('click', (e) => {
            const row = e.target.closest('[data-variant-row]');
            if (e.target.closest('[data-variant-remove]')) row.remove();
            if (e.target.closest('[data-variant-thumb-remove]')) { e.target.closest('[data-variant-thumb]').remove(); syncImages(row); }
            if (e.target.closest('[data-variant-image-pick]') && window.ShopyzeMedia) window.ShopyzeMedia.open((asset) => addImage(row, asset.url));
        });

        // Upload any number of files to the media library, add each to the row.
        container.addEventListener('change', async (e) => {
            if (!e.target.matches('[data-variant-image-upload]')) return;
            const input = e.target, row = input.closest('[data-variant-row]'), form = container.closest('form');
            const status = row.querySelector('[data-variant-image-status]');
            const body = new FormData();
            [...input.files].forEach((file) => body.append('files[]', file));
            const count = input.files.length;
            input.value = '';
            if (!count) return;
            const submit = form.querySelector('button[type="submit"]');
            submit.disabled = input.disabled = true; // saving mid-upload would drop these images
            status.textContent = `Uploading ${count} image${count > 1 ? 's' : ''}…`;
            try {
                const response = await fetch(container.dataset.uploadUrl, {
                    method: 'POST', body, credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                });
                const json = await response.json().catch(() => ({}));
                const added = json.data ?? [];
                const errors = Object.values(json.errors ?? {}).flat();
                added.forEach((asset) => addImage(row, asset.url));
                if (!response.ok && !errors.length) errors.push(json.message || `Upload failed (HTTP ${response.status}).`);
                status.textContent = [added.length ? `Added ${added.length} image${added.length > 1 ? 's' : ''}.` : '', ...errors].join(' ').trim();
            } catch (err) {
                status.textContent = 'Upload failed. ' + err.message;
            } finally {
                submit.disabled = input.disabled = false;
            }
        });
        container.addEventListener('change', (e) => {
            const row = e.target.closest('[data-variant-row]');
            if (e.target.matches('[data-variant-type]')) setType(row, e.target.value);
        });
        container.addEventListener('input', (e) => {
            const row = e.target.closest('[data-variant-row]');
            if (!row) return;
            if (e.target.matches('[data-variant-swatch]')) row.querySelector('[data-variant-value]').value = e.target.value;
            if (e.target.matches('[data-variant-value]') && /^#[0-9a-f]{6}$/i.test(e.target.value)) row.querySelector('[data-variant-swatch]').value = e.target.value.toLowerCase();
            // A new row named "Color"/"Colour" switches to a swatch; saved text rows are never changed.
            if (e.target.matches('[data-variant-name]') && !row.querySelector('[name="variant_ids[]"]').value
                && /^colou?r$/i.test(e.target.value.trim()) && !row.querySelector('[data-variant-value]').value) setType(row, 'color');
        });
    })();
</script>
