{{--
    Add / edit a menu item. Expects $item (MenuItem, possibly new), $pages,
    $categories, $products, $posts, $parents (see NavigationController::parentChoices).
    One target field is shown per type.
--}}
@php($type = old('type', $item->type ?? 'page'))
<div class="space-y-5" data-menu-item-form>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="type" class="block text-sm font-semibold text-ink">Link to</label>
            <select name="type" id="type" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white" data-type-select>
                @foreach(\App\Models\MenuItem::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="parent_id" class="block text-sm font-semibold text-ink">Position</label>
            <select name="parent_id" id="parent_id" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
                <option value="">Top level</option>
                @foreach($parents as $p)
                    <option value="{{ $p['id'] }}" @selected((string) old('parent_id', $item->parent_id) === (string) $p['id'])>Under “{{ $p['label'] }}”</option>
                @endforeach
            </select>
        </div>
    </div>

    <div data-target="page" class="{{ $type === 'page' ? '' : 'hidden' }}">
        <label for="page_id" class="block text-sm font-semibold text-ink">Page</label>
        <select name="page_id" id="page_id" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">Choose a page…</option>
            @foreach($pages as $p)
                <option value="{{ $p->id }}" @selected((string) old('page_id', $item->page_id) === (string) $p->id)>{{ $p->title }} (/pages/{{ $p->slug }}){{ $p->isPublished() ? '' : ' — draft, hidden until published' }}</option>
            @endforeach
        </select>
    </div>

    <div data-target="category" class="{{ $type === 'category' ? '' : 'hidden' }}">
        <label for="category_id" class="block text-sm font-semibold text-ink">Category</label>
        <select name="category_id" id="category_id" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">Choose a category…</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected((string) old('category_id', $item->category_id) === (string) $c->id)>{{ $c->parent ? $c->parent->name . ' › ' : '' }}{{ $c->name }}</option>
            @endforeach
        </select>
        <label class="mt-3 flex items-start gap-2 text-sm text-ink">
            <input type="hidden" name="show_subcategories" value="0">
            <input type="checkbox" name="show_subcategories" value="1" @checked(old('show_subcategories', $item->show_subcategories)) class="mt-0.5 h-4 w-4 rounded border-field">
            <span><strong class="font-semibold">Show its subcategories</strong><span class="block text-xs text-muted">The categories that have this one as their parent appear under it in the menu by themselves, new ones too.</span></span>
        </label>
    </div>

    <div data-target="product" class="{{ $type === 'product' ? '' : 'hidden' }}">
        <label for="product_search" class="block text-sm font-semibold text-ink">Product</label>
        <input type="search" id="product_search" placeholder="Type to filter products…" autocomplete="off"
            class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm" data-product-filter>
        <select name="product_id" id="product_id" size="6" class="mt-2 block w-full px-2 py-1 border border-field rounded-lg text-sm bg-white">
            @foreach($products as $p)
                <option value="{{ $p->id }}" @selected((string) old('product_id', $item->product_id) === (string) $p->id)>{{ $p->name }}{{ $p->sku ? ' · ' . $p->sku : '' }}{{ $p->status === 'active' ? '' : ' — inactive, hidden' }}</option>
            @endforeach
        </select>
    </div>

    <div data-target="blog_post" class="{{ $type === 'blog_post' ? '' : 'hidden' }}">
        <label for="post_id" class="block text-sm font-semibold text-ink">Blog post</label>
        <select name="post_id" id="post_id" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm bg-white">
            <option value="">Choose a post…</option>
            @foreach($posts as $p)
                <option value="{{ $p->id }}" @selected((string) old('post_id', $item->post_id) === (string) $p->id)>{{ $p->title }} (/blog/{{ $p->slug }}){{ $p->isPublished() ? '' : ' — draft, hidden until published' }}</option>
            @endforeach
        </select>
        <p class="text-xs text-muted mt-1">To link the whole blog, choose “Custom link” and enter <span class="font-mono">/blog</span>.</p>
    </div>

    <div data-target="url" class="{{ $type === 'url' ? '' : 'hidden' }}">
        <label for="url" class="block text-sm font-semibold text-ink">Link</label>
        <input type="text" name="url" id="url" maxlength="2048" value="{{ old('url', $item->url) }}" placeholder="https://… or /blog"
            class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm font-mono">
        <p class="text-xs text-muted mt-1">A full web address, or a path on your store starting with “/”.</p>
    </div>

    <p data-target="heading" class="text-xs text-muted {{ $type === 'heading' ? '' : 'hidden' }}">A title without a link, for the items you put under it. It shows once it has one.</p>

    <div>
        <label for="label" class="block text-sm font-semibold text-ink">Label <span class="font-normal text-muted" data-label-hint>{{ in_array($type, \App\Models\MenuItem::WITHOUT_TARGET, true) ? '(required)' : '(optional: defaults to the page/category/product/post name)' }}</span></label>
        <input type="text" name="label" id="label" maxlength="100" value="{{ old('label', $item->label) }}"
            class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm">
    </div>
</div>

@once
<script>
    document.querySelectorAll('[data-menu-item-form]').forEach((form) => {
        const typeSelect = form.querySelector('[data-type-select]');
        const hint = form.querySelector('[data-label-hint]');
        const show = () => {
            form.querySelectorAll('[data-target]').forEach((el) => el.classList.toggle('hidden', el.dataset.target !== typeSelect.value));
            hint.textContent = @js(\App\Models\MenuItem::WITHOUT_TARGET).includes(typeSelect.value) ? '(required)' : '(optional: defaults to the page/category/product/post name)';
        };
        typeSelect.addEventListener('change', show);
        show();

        const filter = form.querySelector('[data-product-filter]');
        filter?.addEventListener('input', () => {
            const term = filter.value.trim().toLowerCase();
            form.querySelectorAll('#product_id option').forEach((opt) => { opt.hidden = term !== '' && !opt.textContent.toLowerCase().includes(term); });
        });
    });
</script>
@endonce
