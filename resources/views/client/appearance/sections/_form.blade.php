@php
    $config = $section->config ?? [];
    $selectedType = old('section_type', $section->section_type ?? (($page ?? null) ? 'text_block' : 'hero_slider'));
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
            <label for="section_type" class="block text-sm font-semibold text-slate-700">Section Type</label>
            <select name="section_type" id="section_type" onchange="showConfigBlock(this.value)"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm bg-white">
                @foreach($types as $type)
                    <option value="{{ $type }}" {{ $selectedType === $type ? 'selected' : '' }}>{{ \App\Models\StorefrontSection::TYPE_LABELS[$type] ?? str_replace('_', ' ', ucfirst($type)) }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2.5 mt-7 cursor-pointer">
            <input type="hidden" name="is_enabled" value="0">
            <input type="checkbox" name="is_enabled" value="1" {{ old('is_enabled', $section->is_enabled ?? true) ? 'checked' : '' }}
                class="h-4 w-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
            <span class="text-sm font-medium text-slate-700">Enabled on storefront</span>
        </label>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
            <label for="title" class="block text-sm font-semibold text-slate-700">Title</label>
            <input type="text" name="title" id="title" value="{{ old('title', $section->title ?? '') }}" placeholder="e.g. New Arrivals"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
        </div>
        <div>
            <label for="subtitle" class="block text-sm font-semibold text-slate-700">Subtitle (Optional)</label>
            <input type="text" name="subtitle" id="subtitle" value="{{ old('subtitle', $section->subtitle ?? '') }}"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
        </div>
    </div>

    <!-- HERO SLIDER -->
    <div id="config-hero_slider" class="config-block space-y-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div class="flex items-center justify-between">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Slides</label>
            <button type="button" onclick="addRow('hero-rows', heroRowHtml())" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Slide</button>
        </div>
        <div id="hero-rows" class="space-y-3">
            @foreach($config['slides'] ?? [['image_url' => '', 'heading' => '', 'subheading' => '', 'cta_text' => '', 'cta_link' => '']] as $slide)
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 bg-white border border-slate-200 rounded-lg relative">
                    @include('client.partials.media-field', ['name' => 'slide_image_url[]', 'value' => $slide['image_url'] ?? '', 'class' => 'sm:col-span-2'])
                    <input type="text" name="slide_heading[]" value="{{ $slide['heading'] ?? '' }}" placeholder="Heading" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <input type="text" name="slide_subheading[]" value="{{ $slide['subheading'] ?? '' }}" placeholder="Subheading" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <div class="flex gap-1">
                        <input type="text" name="slide_cta_text[]" value="{{ $slide['cta_text'] ?? '' }}" placeholder="CTA text" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                        <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700">&times;</button>
                    </div>
                    <input type="text" name="slide_cta_link[]" value="{{ $slide['cta_link'] ?? '' }}" placeholder="CTA link (e.g. /catalog)" class="sm:col-span-5 px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                </div>
            @endforeach
        </div>
    </div>

    <!-- PRODUCT CAROUSEL -->
    <div id="config-product_carousel" class="config-block space-y-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Source</label>
                <select name="carousel_source" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs bg-white">
                    @foreach(['new_arrivals' => 'New Arrivals', 'featured' => 'Featured', 'best_seller' => 'Best Sellers', 'category' => 'Specific Category'] as $val => $label)
                        <option value="{{ $val }}" {{ ($config['source'] ?? 'new_arrivals') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Category (if source = Specific Category)</label>
                <select name="carousel_category_id" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs bg-white">
                    <option value="">—</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ ($config['category_id'] ?? null) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Product Limit</label>
                <input type="number" name="carousel_limit" min="1" max="24" value="{{ $config['limit'] ?? 8 }}" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
            </div>
        </div>
    </div>

    <!-- CATEGORY SHOWCASE -->
    <div id="config-category_showcase" class="config-block space-y-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div class="flex items-center justify-between">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Categories</label>
            <button type="button" onclick="addRow('showcase-rows', showcaseRowHtml())" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Category</button>
        </div>
        <div id="showcase-rows" class="space-y-3">
            @forelse($config['items'] ?? [] as $item)
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
                    <select name="showcase_category_id[]" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                        <option value="">Select category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ ($item['category_id'] ?? null) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="showcase_override_label[]" value="{{ $item['override_label'] ?? '' }}" placeholder="Override label (optional)" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    @include('client.partials.media-field', ['name' => 'showcase_override_image_url[]', 'value' => $item['override_image_url'] ?? '', 'placeholder' => 'Override image (optional)'])
                    <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700 text-left">&times; Remove</button>
                </div>
            @empty
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
                    <select name="showcase_category_id[]" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                        <option value="">Select category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="showcase_override_label[]" placeholder="Override label (optional)" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    @include('client.partials.media-field', ['name' => 'showcase_override_image_url[]', 'value' => '', 'placeholder' => 'Override image (optional)'])
                    <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700 text-left">&times; Remove</button>
                </div>
            @endforelse
        </div>
    </div>

    <!-- TABBED PRODUCT GROUP -->
    <div id="config-tabbed_product_group" class="config-block space-y-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div class="flex items-center justify-between">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Tabs</label>
            <button type="button" onclick="addRow('tab-rows', tabRowHtml())" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Tab</button>
        </div>
        <div id="tab-rows" class="space-y-3">
            @forelse($config['tabs'] ?? [] as $tab)
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
                    <input type="text" name="tab_label[]" value="{{ $tab['tab_label'] ?? '' }}" placeholder="Tab label" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <select name="tab_category_id[]" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                        <option value="">Select category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ ($tab['category_id'] ?? null) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="tab_limit[]" min="1" max="24" value="{{ $tab['limit'] ?? 8 }}" placeholder="Limit" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700 text-left">&times; Remove</button>
                </div>
            @empty
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
                    <input type="text" name="tab_label[]" placeholder="Tab label" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <select name="tab_category_id[]" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                        <option value="">Select category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="tab_limit[]" min="1" max="24" value="8" placeholder="Limit" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                    <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700 text-left">&times; Remove</button>
                </div>
            @endforelse
        </div>
    </div>

    <!-- TESTIMONIALS -->
    <div id="config-testimonials" class="config-block p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">How many testimonials to show</label>
        <input type="number" name="testimonials_limit" min="1" max="20" value="{{ $config['limit'] ?? 6 }}" class="w-full sm:w-48 px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
        <p class="text-xs text-slate-400 mt-2">Pulls from your Testimonials list, most recent first.</p>
    </div>

    <!-- IMAGE GALLERY -->
    <div id="config-image_gallery" class="config-block space-y-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div class="flex items-center justify-between">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Images</label>
            <button type="button" onclick="addRow('gallery-rows', galleryRowHtml())" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Image</button>
        </div>
        <div id="gallery-rows" class="space-y-3">
            @forelse($config['images'] ?? [] as $img)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
                    @include('client.partials.media-field', ['name' => 'gallery_image_url[]', 'value' => $img['image_url'] ?? '', 'class' => 'sm:col-span-2'])
                    <div class="flex gap-1">
                        <input type="text" name="gallery_caption[]" value="{{ $img['caption'] ?? '' }}" placeholder="Caption (optional)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                        <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700">&times;</button>
                    </div>
                </div>
            @empty
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
                    @include('client.partials.media-field', ['name' => 'gallery_image_url[]', 'value' => '', 'class' => 'sm:col-span-2'])
                    <div class="flex gap-1">
                        <input type="text" name="gallery_caption[]" placeholder="Caption (optional)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                        <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700">&times;</button>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- TEXT BLOCK (rich text, sanitized server-side by App\Support\RichText) -->
    <div id="config-text_block" class="config-block space-y-2 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <label for="text_block_html" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Content</label>
        @include('client.partials.rich-text-editor', [
            'name' => 'text_block_html',
            'value' => old('text_block_html', ($section->section_type ?? null) === 'text_block' ? ($config['html'] ?? '') : ''),
        ])
    </div>

    <!-- IMAGE WITH TEXT (heading = the section title above) -->
    <div id="config-image_text" class="config-block space-y-4 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <p class="text-xs text-slate-500">The section <strong>Title</strong> above is shown as the heading next to the image.</p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <label for="image_text_image" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Image</label>
                @include('client.partials.media-field', ['name' => 'image_text_image', 'id' => 'image_text_image', 'value' => old('image_text_image', $config['image_url'] ?? ''), 'inputClass' => 'w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs'])
            </div>
            <div>
                <label for="image_text_position" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Image position</label>
                <select name="image_text_position" id="image_text_position" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs bg-white">
                    @foreach(['left' => 'Image on the left', 'right' => 'Image on the right'] as $val => $label)
                        <option value="{{ $val }}" {{ old('image_text_position', $config['image_position'] ?? 'left') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="image_text_alt" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Image description (alt text)</label>
            <input type="text" name="image_text_alt" id="image_text_alt" maxlength="255" value="{{ old('image_text_alt', $config['alt'] ?? '') }}" placeholder="What the image shows, for screen readers" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
        </div>
        <div>
            <label for="image_text_html" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Text</label>
            @include('client.partials.rich-text-editor', ['name' => 'image_text_html', 'value' => old('image_text_html', ($section->section_type ?? null) === 'image_text' ? ($config['html'] ?? '') : '')])
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="image_text_button_label" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Button label (optional)</label>
                <input type="text" name="image_text_button_label" id="image_text_button_label" maxlength="60" value="{{ old('image_text_button_label', $config['button_label'] ?? '') }}" placeholder="e.g. Shop the collection" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
            </div>
            <div>
                <label for="image_text_button_url" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Button link</label>
                <input type="text" name="image_text_button_url" id="image_text_button_url" value="{{ old('image_text_button_url', $config['button_url'] ?? '') }}" placeholder="/pages/about or https://…" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
            </div>
        </div>
    </div>

    <!-- VIDEO -->
    <div id="config-video" class="config-block space-y-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div>
            <label for="video_url" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">YouTube or Vimeo link</label>
            <input type="text" inputmode="url" name="video_url" id="video_url" value="{{ old('video_url', $config['url'] ?? '') }}" placeholder="https://www.youtube.com/watch?v=… or https://vimeo.com/123456" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
            <p class="text-xs text-slate-400 mt-1">Paste the video's page or share link. Only YouTube and Vimeo are supported; embed code is not accepted.</p>
        </div>
        <div>
            <label for="video_caption" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Caption (optional)</label>
            <input type="text" name="video_caption" id="video_caption" maxlength="255" value="{{ old('video_caption', $config['caption'] ?? '') }}" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs">
        </div>
    </div>

    <!-- DIVIDER / SPACER -->
    <div id="config-divider" class="config-block grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 bg-slate-50 border border-slate-100 rounded-xl">
        <div>
            <label for="divider_style" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Style</label>
            <select name="divider_style" id="divider_style" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs bg-white">
                @foreach(['line' => 'Line', 'space' => 'Blank space'] as $val => $label)
                    <option value="{{ $val }}" {{ old('divider_style', $config['style'] ?? 'line') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="divider_size" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Spacing</label>
            <select name="divider_size" id="divider_size" class="w-full px-2.5 py-2 border border-slate-200 rounded-lg text-xs bg-white">
                @foreach(['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large'] as $val => $label)
                    <option value="{{ $val }}" {{ old('divider_size', $config['size'] ?? 'md') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- SEO BLOCK -->
    <div id="config-seo_block" class="config-block p-4 bg-slate-50 border border-slate-100 rounded-xl text-xs text-slate-500">
        This section renders your store's SEO Content block, configured under Appearance &rarr; SEO Content.
    </div>
</div>

<script>
    function showConfigBlock(type) {
        document.querySelectorAll('.config-block').forEach(el => el.classList.add('hidden'));
        const active = document.getElementById('config-' + type);
        if (active) active.classList.remove('hidden');
    }
    showConfigBlock(document.getElementById('section_type').value);

    // Same markup as client.partials.media-field, for rows added in the browser.
    function mediaFieldHtml(name, placeholder, extraClass = '') {
        return `<div data-media-field class="flex items-center gap-1.5 ${extraClass}">
            <img data-media-preview alt="" class="hidden w-8 h-8 shrink-0 rounded object-cover bg-slate-100 border border-slate-200" onerror="this.classList.add('hidden')">
            <input type="text" data-media-input name="${name}" placeholder="${placeholder}" class="min-w-0 flex-1 px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
            <button type="button" data-media-pick class="shrink-0 px-2.5 py-1.5 border border-indigo-200 text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg text-xs font-semibold">Choose…</button>
        </div>`;
    }

    function addRow(containerId, html) {
        document.getElementById(containerId).insertAdjacentHTML('beforeend', html);
    }

    function heroRowHtml() {
        return `<div class="grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 bg-white border border-slate-200 rounded-lg relative">
            ${mediaFieldHtml('slide_image_url[]', 'Image URL', 'sm:col-span-2')}
            <input type="text" name="slide_heading[]" placeholder="Heading" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
            <input type="text" name="slide_subheading[]" placeholder="Subheading" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
            <div class="flex gap-1">
                <input type="text" name="slide_cta_text[]" placeholder="CTA text" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700">&times;</button>
            </div>
            <input type="text" name="slide_cta_link[]" placeholder="CTA link (e.g. /catalog)" class="sm:col-span-5 px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
        </div>`;
    }

    function showcaseRowHtml() {
        const options = {!! json_encode($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name])) !!};
        const opts = options.map(o => `<option value="${o.id}">${o.name}</option>`).join('');
        return `<div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
            <select name="showcase_category_id[]" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white"><option value="">Select category</option>${opts}</select>
            <input type="text" name="showcase_override_label[]" placeholder="Override label (optional)" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
            ${mediaFieldHtml('showcase_override_image_url[]', 'Override image (optional)')}
            <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700 text-left">&times; Remove</button>
        </div>`;
    }

    function tabRowHtml() {
        const options = {!! json_encode($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name])) !!};
        const opts = options.map(o => `<option value="${o.id}">${o.name}</option>`).join('');
        return `<div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
            <input type="text" name="tab_label[]" placeholder="Tab label" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
            <select name="tab_category_id[]" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white"><option value="">Select category</option>${opts}</select>
            <input type="number" name="tab_limit[]" min="1" max="24" value="8" placeholder="Limit" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
            <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700 text-left">&times; Remove</button>
        </div>`;
    }

    function galleryRowHtml() {
        return `<div class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-3 bg-white border border-slate-200 rounded-lg">
            ${mediaFieldHtml('gallery_image_url[]', 'Image URL', 'sm:col-span-2')}
            <div class="flex gap-1">
                <input type="text" name="gallery_caption[]" placeholder="Caption (optional)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs">
                <button type="button" onclick="this.closest('.grid').remove()" class="px-2 text-rose-500 hover:text-rose-700">&times;</button>
            </div>
        </div>`;
    }
</script>
