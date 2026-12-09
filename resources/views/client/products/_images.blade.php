{{--
    Product images, shared by create and edit: one image_urls[] row per image,
    the first being the main image. "Upload images" sends any number of files
    to the media library and adds a row for each. Param: $images (saved paths).
--}}
@php
    $rows = array_values(array_filter((array) old('image_urls', $images)));
    $field = [
        'name' => 'image_urls[]',
        'placeholder' => 'Choose from the library or paste https://…',
        'class' => 'min-w-0 flex-1',
        'inputClass' => 'px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm',
    ];
@endphp
<div class="sm:col-span-2" data-product-images data-upload-url="{{ route('client.media.store') }}">
    <span class="block text-sm font-semibold text-slate-700">Product Images</span>
    <p class="mt-1 text-xs text-slate-400">Add as many as you need (up to {{ \App\Http\Controllers\Client\ProductController::MAX_IMAGES }}). The first one is the main image.</p>

    {{-- Always sent, so removing every row is saved as "no images". --}}
    <input type="hidden" name="image_urls[]" value="">

    <div data-image-rows class="mt-2 space-y-2">
        @foreach($rows ?: [''] as $path)
            @include('client.products._image-row', ['field' => $field + ['value' => $path]])
        @endforeach
    </div>
    <template data-image-template>
        @include('client.products._image-row', ['field' => $field + ['value' => '']])
    </template>

    <div class="mt-2 flex flex-wrap items-center gap-3">
        <label class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm cursor-pointer">
            Upload images
            <input type="file" data-image-upload multiple accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only">
        </label>
        <button type="button" data-image-add class="text-sm font-semibold text-indigo-600 hover:underline">+ Add another image</button>
        <span data-image-status role="status" class="text-xs text-slate-500"></span>
    </div>
</div>

<script>
    (function () {
        const root = document.querySelector('[data-product-images]');
        const rows = root.querySelector('[data-image-rows]');
        const status = root.querySelector('[data-image-status]');
        const upload = root.querySelector('[data-image-upload]');

        function addRow(url) {
            // Fill an empty row before adding a new one.
            let input = url && [...rows.querySelectorAll('[data-media-input]')].find((i) => !i.value.trim());
            if (!input) {
                rows.append(root.querySelector('[data-image-template]').content.cloneNode(true));
                input = rows.lastElementChild.querySelector('[data-media-input]');
            }
            if (url) {
                input.value = url;
                input.dispatchEvent(new Event('input', { bubbles: true })); // refreshes the preview
            }
        }

        root.querySelector('[data-image-add]').addEventListener('click', () => addRow());

        rows.addEventListener('click', (e) => {
            const row = e.target.closest('[data-image-row]');
            if (e.target.closest('[data-image-remove]')) row.remove();
            if (e.target.closest('[data-image-main]')) rows.prepend(row);
        });

        upload.addEventListener('change', async () => {
            const body = new FormData();
            [...upload.files].forEach((file) => body.append('files[]', file));
            const count = upload.files.length;
            upload.value = '';
            if (!count) return;

            // Saving mid-upload would lose the images still on their way.
            const submit = root.closest('form').querySelector('button[type="submit"]');
            submit.disabled = upload.disabled = true;
            status.textContent = `Uploading ${count} image${count > 1 ? 's' : ''}…`;
            try {
                const response = await fetch(root.dataset.uploadUrl, {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': root.closest('form').querySelector('[name="_token"]').value },
                });
                const json = await response.json().catch(() => ({}));
                const added = json.data ?? [];
                const errors = Object.values(json.errors ?? {}).flat();
                added.forEach((asset) => addRow(asset.url));
                if (!response.ok && !errors.length) errors.push(json.message || `Upload failed (HTTP ${response.status}).`);
                status.textContent = [added.length ? `Added ${added.length} image${added.length > 1 ? 's' : ''}.` : '', ...errors].join(' ').trim();
            } catch (e) {
                status.textContent = 'Upload failed. ' + e.message;
            } finally {
                submit.disabled = upload.disabled = false;
            }
        });
    })();
</script>
