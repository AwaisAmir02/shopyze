{{-- Every field of the product form. $product is null for a new product. --}}
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Name -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-ink">Product Name</label>
                    <input type="text" name="name" id="name" required placeholder="e.g. Vintage Leather Jacket" value="{{ old('name', $product?->name) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                </div>

                <!-- Address -->
                <div class="sm:col-span-2">
                    <label for="slug" class="block text-sm font-semibold text-ink">URL</label>
                    <div class="mt-1 flex rounded-lg shadow-sm">
                        <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-line bg-surface text-muted text-sm font-mono">/product/</span>
                        <input type="text" name="slug" id="slug" maxlength="255" value="{{ old('slug', $product?->slug) }}" placeholder="generated from the name"
                            class="flex-1 min-w-0 block w-full px-3.5 py-2 border border-field rounded-r-lg focus:outline-none focus:ring-2 focus:ring-accent-deep text-sm font-mono">
                    </div>
                    <p class="mt-1 text-xs text-muted">Lowercase letters, numbers and hyphens. @if($product) Renaming the product keeps this URL. @include('client.partials.address-change-note') @else Leave blank to make one from the name. @endif</p>
                </div>

                <!-- Type -->
                <div class="sm:col-span-2">
                    <label for="product_type" class="block text-sm font-semibold text-ink">Type</label>
                    <select name="product_type" id="product_type"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        @foreach(\App\Models\Product::TYPES as $type => $label)<option value="{{ $type }}" @selected(old('product_type', $product?->product_type) === $type)>{{ $label }}</option>@endforeach
                    </select>
                </div>

                <!-- Service: how long, and who -->
                <div data-show-when="product_type=service" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-6 p-4 bg-surface border border-line rounded-xl [&[hidden]]:hidden">
                    <div>
                        <label for="duration_minutes" class="block text-sm font-semibold text-ink">Duration (minutes)</label>
                        <input type="number" min="5" max="720" name="duration_minutes" id="duration_minutes" required value="{{ old('duration_minutes', $product->duration_minutes ?? 60) }}" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg text-sm bg-white">
                        <p class="mt-1 text-xs text-muted">Shoppers choose a free time of this length on the product's page, and pay at the appointment.</p>
                    </div>
                    <fieldset>
                        <legend class="text-sm font-semibold text-ink">Who does it</legend>
                        <div class="mt-1 space-y-1.5 max-h-48 overflow-y-auto">
                            @foreach(\App\Models\ClientUser::select('id', 'name')->withExists('hours')->orderBy('name')->get() as $person)
                                <label class="flex items-center gap-2.5 text-sm text-ink"><input type="checkbox" name="staff_ids[]" value="{{ $person->id }}" @checked(in_array($person->id, array_map(intval(...), (array) old('staff_ids', $product?->staff->modelKeys())))) class="h-4 w-4 accent-ink"> {{ $person->name }}{{ $person->hours_exists ? '' : ' (no opening hours yet)' }}</label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-muted">Shoppers see these names. They can book once a person has @if(auth('client')->user()->isOwner())<a href="{{ route('client.availability.edit') }}" class="font-semibold text-accent-text hover:text-ink">opening hours</a>@else opening hours, which the owner sets @endif.</p>
                    </fieldset>
                </div>

                <!-- Bundle: what is in it -->
                <div data-show-when="product_type=bundle" class="sm:col-span-2 space-y-3 p-4 bg-surface border border-line rounded-xl [&[hidden]]:hidden">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">What is in the bundle</h3>
                        <p class="text-xs text-muted">Shoppers buy it as one item, at the price below. Each sale takes these products out of stock, and it is out of stock as soon as one of them is.</p>
                    </div>
                    @if($product?->isBundle() && $product->bundleItems->contains(fn ($item) => ! $item->isThere()))
                        <p class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-sm text-rose-800">Something in this bundle was deleted or changed since: {{ $product->bundleItems->reject->isThere()->map->label()->join(', ') }}. It can't be sold until you choose again and save.</p>
                    @endif
                    @include('client.partials.goods-list', ['name' => 'bundle_items', 'except' => $product?->id, 'lines' => old('_token') ? \App\Services\Inventory\GoodsList::typed(old('bundle_items'))
                        : ($product?->bundleItems->filter->isThere()->values()->map(fn ($item) => $item->only('product_id', 'variant_id', 'qty') + ['label' => $item->label()]) ?? [])])
                </div>

                <!-- Category -->
                <div>
                    <label for="category_id" class="block text-sm font-semibold text-ink">Category</label>
                    <select name="category_id" id="category_id" required
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        @unless($product)<option value="">Choose Category</option>@endunless
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product?->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-semibold text-ink">Visibility Status</label>
                    <select name="status" id="status" required
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        <option value="active" {{ old('status', $product?->status) === 'active' ? 'selected' : '' }}>Active (Visible on storefront)</option>
                        <option value="inactive" {{ old('status', $product?->status) === 'inactive' ? 'selected' : '' }}>Inactive (Hidden)</option>
                    </select>
                </div>

                <!-- Price -->
                <div>
                    <label for="price" class="block text-sm font-semibold text-ink">Price ({{ \App\Support\Currency::current() }})</label>
                    <input type="number" step="0.01" min="0" name="price" id="price" required value="{{ old('price', $product?->price) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                </div>

                <!-- Price before the sale -->
                <div>
                    <label for="compare_at_price" class="block text-sm font-semibold text-ink">Compare-at price ({{ \App\Support\Currency::current() }}) <span class="font-normal text-muted">(optional)</span></label>
                    <input type="number" step="0.01" min="0" name="compare_at_price" id="compare_at_price" value="{{ old('compare_at_price', $product?->compare_at_price) }}" placeholder="Leave empty when not on sale" aria-describedby="compare-help"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                    <p id="compare-help" class="mt-1 text-xs text-muted">For a sale: the old, higher price. Shoppers see it crossed out next to the price.</p>
                </div>

                <!-- SKU -->
                <div>
                    <label for="sku" class="block text-sm font-semibold text-ink">SKU Code</label>
                    <input type="text" name="sku" id="sku" required value="{{ old('sku', $product?->sku) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                </div>

                <!-- Stock Qty -->
                <div data-show-when="product_type=physical">
                    <label for="stock_qty" class="block text-sm font-semibold text-ink">Stock Quantity</label>
                    <input type="number" name="stock_qty" id="stock_qty" required value="{{ old('stock_qty', $product->stock_qty ?? 10) }}"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                    @if($product)<p class="mt-1 text-xs text-muted">What shoppers can buy. <a href="{{ route('client.products.stock', $product) }}" class="font-semibold text-accent-text hover:text-ink">Stock at every location</a></p>@endif
                </div>

                <!-- Subscription -->
                <div data-show-when="product_type=physical,bundle">
                    <label for="repeat_months" class="block text-sm font-semibold text-ink">Sell as a subscription</label>
                    <select name="repeat_months" id="repeat_months" aria-describedby="repeat-help" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm bg-white">
                        <option value="">No</option>
                        @foreach(\App\Models\Product::REPEATS as $months => $label)
                            <option value="{{ $months }}" @selected((int) old('repeat_months', $product?->repeat_months) === $months)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p id="repeat-help" class="mt-1 text-xs text-muted">Whoever buys it gets an email with a link to order it again when the time is up. Nothing is charged by itself.</p>
                    <label data-show-when="repeat_months={{ implode(',', array_keys(\App\Models\Product::REPEATS)) }}" class="mt-2 flex items-start gap-2.5 text-sm text-ink">
                        <input type="checkbox" name="repeat_is_flexible" value="1" @checked(old('repeat_months') !== null ? old('repeat_is_flexible') : $product?->repeat_is_flexible) class="mt-0.5 h-4 w-4">
                        <span>Customers can choose another rhythm in their account</span>
                    </label>
                </div>

                <!-- Featured -->
                <div class="sm:self-end sm:pb-2">
                    <input type="hidden" name="is_featured" value="0">
                    <label class="flex items-start gap-2.5 text-sm font-semibold text-ink">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product?->is_featured)) class="mt-0.5 h-4 w-4">
                        <span>Featured product <span class="block text-xs font-normal text-muted">Shown in product grids set to “Featured”.</span></span>
                    </label>
                </div>

                <!-- Tags -->
                <div class="sm:col-span-2">
                    <label for="tags" class="block text-sm font-semibold text-ink">Tags <span class="font-normal text-muted">(optional)</span></label>
                    <input type="text" name="tags" id="tags" value="{{ old('tags', $product?->tags) }}" placeholder="summer, cotton, gift" aria-describedby="tags-help"
                        class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-accent-deep focus:border-transparent text-sm">
                    <p id="tags-help" class="mt-1 text-xs text-muted">Separate them with commas. You can filter your products by tag, and your store's search finds products by them.</p>
                </div>

                <!-- Images -->
                @include('client.products._images', ['images' => $product?->images->pluck('path')->all() ?? []])

                <!-- Video -->
                @include('client.products._video')

                <!-- Descriptions -->
                <div class="sm:col-span-2">
                    <p class="mb-1 text-sm font-semibold text-ink">Short description <span class="font-normal text-muted">(optional)</span></p>
                    @include('client.partials.rich-text-editor', ['name' => 'short_description', 'value' => old('short_description', $product?->short_description), 'label' => 'Short description', 'describedBy' => 'short-description-help', 'maxText' => \App\Models\Product::MAX_SHORT_DESCRIPTION, 'isShort' => true])
                    <p id="short-description-help" class="mt-1 text-xs text-muted">One or two sentences, up to {{ \App\Models\Product::MAX_SHORT_DESCRIPTION }} characters. Shown next to the images, on product cards and in search results.</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="mb-1 text-sm font-semibold text-ink">Long description</p>
                    @include('client.partials.rich-text-editor', ['name' => 'description', 'value' => old('description', $product?->description), 'label' => 'Long description', 'describedBy' => 'description-help', 'maxText' => null, 'isShort' => false])
                    <p id="description-help" class="mt-1 text-xs text-muted">Everything a shopper may want to know, further down on the product's page. Cards and search results use it when there is no short one.</p>
                </div>

                <!-- Specifications -->
                @php($specifications = array_filter((array) old('specifications', $product?->specifications), 'is_array'))
                <div class="sm:col-span-2" data-rows>
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm font-semibold text-ink">Specifications <span class="font-normal text-muted">(optional)</span></p>
                        <button type="button" data-rows-add class="shrink-0 px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Add specification</button>
                    </div>
                    <input type="hidden" name="specifications" value="">
                    <div data-rows-list class="mt-2 space-y-2">
                        @foreach($specifications as $i => $row)
                            @include('client.products._specification-row')
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-muted">Facts such as “Voltage: 12 V”. They have a tab of their own on the product's page.</p>
                    <template>@include('client.products._specification-row', ['i' => '__i__', 'row' => []])</template>
                </div>
            </div>

            <!-- Product Variants -->
            <div data-show-when="product_type=physical" class="pt-6 border-t border-line space-y-4 [&[hidden]]:hidden">
                <div>
                    <h3 class="text-base font-bold text-ink">Product Variants (optional)</h3>
                    <p class="text-xs text-muted">Configure options like size or color with pricing adjustments.</p>
                </div>

                @include('client.products._variants', ['variants' => $product->variants ?? []])
            </div>
