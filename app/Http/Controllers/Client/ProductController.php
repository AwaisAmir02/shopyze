<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Support\RichText;
use App\Support\TenantRule;
use App\Models\Product;
use App\Models\BundleItem;
use App\Models\OrderItem;
use App\Models\Category;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\ActivityLog;
use App\Services\Catalog\ProductCsv;
use App\Services\Catalog\ProductVideo;
use App\Services\Inventory\GoodsList;
use App\Services\Media\MediaLibrary;
use App\Services\Orders\OrderForm;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    use ListsRecords;

    /** Columns the list can be sorted by: name in the address => column. */
    private const SORTS = ['name' => 'name', 'price' => 'price', 'added' => 'created_at'];

    public const MAX_IMAGES = 20;

    private const MAX_IN_BUNDLE = 20;
    public const MAX_VARIANT_IMAGES = 10;

    /**
     * Display a listing of store products.
     */
    public function index(Request $request)
    {
        $tags = Product::usedTags();

        return view('client.products.index', [
            'products' => $this->applySort($this->filtered($request)->with(['category', 'images']), $request, self::SORTS + ['stock' => StockLevel::ofEachProduct()], '-added')->paginate(15)->withQueryString(),
            'categories' => Category::with('parent:id,name')->orderBy('name')->get(['id', 'name', 'parent_id']),
            'tags' => $tags,
            'filters' => array_filter($request->only(['search', 'status', 'category', 'tag']), fn ($v) => is_string($v) && $v !== ''),
        ]);
    }

    private function filtered(Request $request)
    {
        $search = $this->filterText($request, 'search');
        $status = $this->filterText($request, 'status');
        $category = (int) $this->filterText($request, 'category');
        $tag = $this->filterText($request, 'tag');

        return Product::query()
            ->when($search !== '', fn ($q) => $q->search($search))
            ->when($tag !== '', fn ($q) => $q->withTag($tag))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $status))
            // A category with those below it.
            ->when($category, fn ($q) => $q->whereIn('category_id', Category::where('id', $category)->orWhere('parent_id', $category)->pluck('id')));
    }

    /** The filtered products as a CSV file that import() takes back. */
    public function export(Request $request, ProductCsv $csv)
    {
        $products = $this->filtered($request)->with(['category.parent', 'images', 'variants'])->lazyById(200);

        return Csv::download('products-' . now()->format('Y-m-d') . '.csv', array_values(ProductCsv::COLUMNS), $csv->rows($products));
    }

    public function importForm()
    {
        return view('client.products.import');
    }

    public function importExample()
    {
        return Csv::download('products-example.csv', array_values(ProductCsv::COLUMNS), [
            ['TEE-01', 'Cotton T-shirt', 'cotton-t-shirt', 'Clothing', 'inactive', '25.00', '30.00', '0', 'no', 'summer, cotton', 'A soft T-shirt for every day.', 'Made of 100% cotton. Wash at 30 degrees.', '', 'Size', 'Small', '0', '10'],
            ['TEE-01', '', '', '', '', '', '', '', '', '', '', '', '', 'Size', 'Large', '2.00', '5'],
            ['MUG-01', 'Stone mug', '', 'Kitchen', 'inactive', '12.50', '', '40', 'no', '', '', '', '', '', '', '', ''],
        ]);
    }

    public function import(Request $request, ProductCsv $csv)
    {
        $request->validate(['file' => 'required|file|max:5120|extensions:csv,txt'], ['file.extensions' => 'The file must be a CSV file (.csv).']);

        $done = $csv->import($request->file('file')->getRealPath(), $request->boolean('create_categories'), app('tenant')->plan->max_products);
        ActivityLog::log('product.imported', "Imported products from a file: {$done['added']} added, {$done['updated']} updated");

        return redirect()->route('client.products.index')->with('success', "Import finished: {$done['added']} added, {$done['updated']} updated.");
    }

    /** A hidden copy to change and publish. */
    public function duplicate(Product $product)
    {
        if ($full = $this->planIsFull()) {
            return $full;
        }

        $copy = DB::transaction(function () use ($product) {
            $name = Str::limit($product->name, 240, '') . ' (copy)';
            $copy = $product->replicate(['rating_avg', 'rating_count'])->fill(['name' => $name, 'slug' => Product::uniqueSlug($name), 'sku' => $this->copySku($product), 'status' => 'inactive', 'stock_qty' => $product->stock_qty]);
            $copy->save();
            $copy->staff()->sync($product->staff->modelKeys());
            $copy->bundleItems()->createMany($product->bundleItems->map->only('product_id', 'variant_id', 'qty')->all());
            foreach ($product->images as $image) {
                $copy->images()->create($image->only(['path', 'sort_order']));
            }
            foreach ($product->variants()->with('images')->orderBy('id')->get() as $variant) {
                $new = $copy->variants()->create(['sku' => null] + $variant->only($variant->getFillable()));
                foreach ($variant->images as $image) {
                    $new->images()->create($image->only(['path', 'sort_order']));
                }
            }

            return $copy;
        });
        ActivityLog::log('product.created', "Created product \"{$copy->name}\" as a copy", $copy);

        return redirect()->route('client.products.edit', $copy)->with('success', 'This is the copy. It is hidden from your store until you set it to Active.');
    }

    private function copySku(Product $product): string
    {
        $base = Str::limit((string) ($product->sku ?: 'product'), 240, '') . '-copy';
        for ($sku = $base, $n = 2; Product::where('sku', $sku)->exists(); $n++) {
            $sku = "{$base}-{$n}";
        }

        return $sku;
    }

    /** Back to the list with a message when the plan has no room for another product. */
    private function planIsFull(): ?RedirectResponse
    {
        $plan = app('tenant')->plan;

        return Product::count() < $plan->max_products ? null : redirect()->route('client.products.index')
            ->with('error', "Your current subscription plan ({$plan->name}) limits you to a maximum of {$plan->max_products} products. Please contact Super Admin to upgrade.");
    }

    /** Products to put in a bundle or a purchase order: those with a stock, every variant a line of its own. */
    public function goods(Request $request)
    {
        $offers = OrderForm::offers(Product::with('images', 'variants')->where('product_type', Product::PHYSICAL)
            ->whereKeyNot($request->integer('except'))->search($this->filterText($request, 'q'))->orderBy('name')->limit(10)->get());
        $costs = PurchaseOrderController::lastCosts(array_column($offers, 'product_id'));

        return response()->json(array_map(fn ($offer) => $offer + ['cost' => $costs["{$offer['product_id']}_{$offer['variant_id']}"] ?? ''], $offers));
    }

    /** One action for the products ticked in the list. */
    public function bulk(Request $request)
    {
        $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'ids' => 'required|array|max:100',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Tick at least one product.']);
        $products = Product::whereIn('id', $request->input('ids'))->get();
        $count = fn (int $n) => $n . ' ' . Str::plural('product', $n);

        if ($request->input('action') !== 'delete') {
            $status = $request->input('action') === 'activate' ? 'active' : 'inactive';
            $changed = $products->where('status', '!=', $status)->each(fn ($product) => $product->update(['status' => $status]))->count();
            if ($changed) {
                ActivityLog::log('product.updated', "Set {$count($changed)} to {$status}");
            }

            return back()->with('success', "{$count($products->count())} set to {$status}.");
        }

        $products->each(fn ($product) => $this->authorizeClient('delete', $product));
        $ordered = OrderItem::whereIn('product_id', $products->modelKeys())->distinct()->pluck('product_id')
            ->merge(BundleItem::whereIn('product_id', $products->modelKeys())->pluck('product_id'))->all();
        [$kept, $free] = $products->partition(fn ($product) => in_array($product->id, $ordered));
        foreach ($free as $product) {
            $product->delete();
            ActivityLog::log('product.deleted', "Deleted product \"{$product->name}\"");
        }

        $back = $free->isEmpty() ? back() : back()->with('success', "{$count($free->count())} removed from catalog.");

        return $kept->isEmpty() ? $back : $back->with('error', $count($kept->count())
            . " can't be deleted because of past orders or bundles: " . $kept->pluck('name')->take(5)->join(', ') . ($kept->count() > 5 ? '…' : '')
            . '. Set them to Inactive to hide them from your storefront instead.');
    }

    /**
     * Show the form for creating a new product.
     */
    public function create()
    {
        $categories = Category::all();
        return view('client.products.create', compact('categories'));
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        // 1. Check Product Limits based on Subscription Plan
        if ($full = $this->planIsFull()) {
            return $full;
        }

        $this->validateForm($request);

        $product = DB::transaction(function() use ($request) {
            // 2. Create Product
            $product = Product::create(['slug' => $request->input('slug') ?? Product::uniqueSlug($request->name)] + $this->attributes($request));

            // 3. Create Product Images (a placeholder if none were given)
            $this->saveImages($product, $this->imagePaths($request) ?: [
                'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60',
            ]);

            // 4. Create Product Variants, or who does the service
            $this->saveVariants($product, $request);
            $this->saveStaff($product, $request);
            $this->saveBundle($product, $request);

            return $product;
        });
        ProductVideo::save($product, $request);

        ActivityLog::log('product.created', "Created product \"{$product->name}\"", $product);

        return redirect()->route('client.products.index')->with('success', 'Product listed successfully.');
    }

    /**
     * Show the form for editing a product.
     */
    public function edit(Product $product)
    {
        $categories = Category::all();
        $product->load(['images', 'variants.images']);
        return view('client.products.edit', compact('product', 'categories'));
    }

    /**
     * Update the product.
     */
    public function update(Request $request, Product $product)
    {
        $this->validateForm($request, $product);

        DB::transaction(function() use ($request, $product) {
            // The slug is the product's public address: it changes only when a
            // new one was typed, never because the name changed.
            $product->update($this->attributes($request) + ($request->filled('slug') ? ['slug' => $request->input('slug')] : []));

            // Replace the images with the submitted list (untouched if not sent)
            if ($request->has('image_urls')) {
                $product->images()->delete();
                $this->saveImages($product, $this->imagePaths($request));
            }

            // Variants are updated in place (orders and carts point at their ids)
            $this->saveVariants($product, $request);
            $this->saveStaff($product, $request);
            $this->saveBundle($product, $request);
        });
        ProductVideo::save($product, $request);

        ActivityLog::log('product.updated', "Updated product \"{$product->name}\"", $product);

        return redirect()->route('client.products.index')->with('success', 'Product details updated.');
    }

    /**
     * Delete the product.
     */
    public function destroy(Product $product)
    {
        $this->authorizeClient('delete', $product);

        // order_items.product_id is ON DELETE RESTRICT (order history must keep
        // its products), so deleting an ordered product used to 500. Refuse
        // with a clear message and point the merchant at deactivation instead.
        $orderCount = OrderItem::where('product_id', $product->id)->distinct('order_id')->count('order_id');
        if ($orderCount > 0) {
            return back(fallback: route('client.products.index'))->with('error',
                "\"{$product->name}\" can't be deleted because it appears in {$orderCount} "
                . \Illuminate\Support\Str::plural('order', $orderCount)
                . '. Set its status to Inactive to hide it from your storefront instead.');
        }

        if ($bundles = $product->inBundles()->pluck('name')->all()) {
            return back(fallback: route('client.products.index'))->with('error', "\"{$product->name}\" can't be deleted because it is in " . (count($bundles) > 1 ? 'the bundles ' : 'the bundle ') . implode(', ', $bundles) . '. Take it out there first.');
        }

        $productName = $product->name;
        $product->delete(); // Automatically cascades to variants and images in migration

        ActivityLog::log('product.deleted', "Deleted product \"{$productName}\"");

        return back(fallback: route('client.products.index'))->with('success', 'Product removed from catalog.');
    }

    /** Checks the product form. $product is the one being edited. */
    private function validateForm(Request $request, ?Product $product = null): void
    {
        if (is_string($request->input('slug'))) {
            $request->merge(['slug' => strtolower(trim($request->input('slug'))) ?: null]);
        }

        foreach (['short_description', 'description'] as $field) {
            if (is_string($request->input($field)) && strlen($request->input($field)) <= RichText::MAX_LENGTH) {
                $html = RichText::sanitize($request->input($field));
                $request->merge([$field => RichText::isBlank($html) ? null : $html]);
            }
        }

        // Rows left empty don't count.
        if (is_array($request->input('specifications'))) {
            $request->merge(['specifications' => array_values(array_filter($request->input('specifications'), fn ($row) => ! is_array($row) || array_filter($row, filled(...)))) ?: null]);
        }

        $request->mergeIfMissing(['product_type' => $product?->product_type ?? Product::PHYSICAL]);

        $request->validate([
            'product_type' => ['required', Rule::in(array_keys(Product::TYPES)), function ($attribute, $value, $fail) use ($product) {
                if ($value === Product::PHYSICAL || ! $product?->isPhysical() || ! array_key_exists($value, Product::TYPES)) {
                    return;
                }
                if ($product->variants()->exists()) {
                    $fail("A {$value} has no variants. Remove the variants first, or add the {$value} as a new product.");
                }
                if ($product->inBundles()->exists()) {
                    $fail("This product is in a bundle, so it can't be a {$value}. Take it out of the bundle first.");
                }
            }],
            'repeat_months' => ['nullable', Rule::in(array_keys(Product::REPEATS))],
            'duration_minutes' => 'exclude_unless:product_type,service|required|integer|min:5|max:720',
            'staff_ids' => 'exclude_unless:product_type,service|required|array',
            'staff_ids.*' => ['integer', TenantRule::exists('client_users')],
            ...array_map(fn ($rule) => "exclude_unless:product_type,bundle|{$rule}", GoodsList::rules('bundle_items', self::MAX_IN_BUNDLE)),
            'name' => 'required|string|max:255',
            // An address that stays as it was is not checked again.
            'slug' => $product && $request->input('slug') === $product->slug ? [] : ['nullable', 'string', 'max:255',
                'regex:/^' . Product::SLUG_PATTERN . '$/', TenantRule::unique('products', 'slug')->ignore($product?->id)],
            'tags' => Product::tagRules(),
            'short_description' => ['bail', 'nullable', 'string', 'max:20000', Product::shortDescriptionRule()],
            'description' => 'nullable|string|max:' . RichText::MAX_LENGTH,
            'specifications' => 'nullable|array|max:' . Product::MAX_SPECIFICATIONS,
            'specifications.*' => 'array:name,value',
            'specifications.*.name' => 'required|string|max:100',
            'specifications.*.value' => 'required|string|max:500',
            ...ProductVideo::rules($product),
            'price' => 'required|numeric|min:0|max:99999999.99',
            // The price before a sale; the storefront shows it crossed out.
            'compare_at_price' => 'nullable|numeric|gt:price|max:99999999.99',
            'is_featured' => 'nullable|boolean',
            // Unique within this store only (DB index is (tenant_id, sku)).
            'sku' => ['required', 'string', 'max:255', TenantRule::unique('products', 'sku')->ignore($product?->id)],
            'stock_qty' => 'exclude_unless:product_type,physical|required|integer|min:0',
            'category_id' => ['required', TenantRule::exists('categories')],
            'status' => 'required|in:active,inactive',
            // One per image, plus the form's always-sent blank entry.
            'image_urls' => 'nullable|array|max:' . (self::MAX_IMAGES + 1),
            'image_urls.*' => MediaLibrary::urlRules(),
            // Variants
            'variant_names' => 'nullable|array',
            'variant_values' => 'nullable|array',
            'variant_prices' => 'nullable|array',
            'variant_stocks' => 'nullable|array',
            'variant_ids' => 'nullable|array',
            'variant_types' => 'nullable|array',
            'variant_skus' => 'nullable|array',
            'variant_skus.*' => ['nullable', 'string', 'max:255', 'distinct:ignore_case', function ($attribute, $value, $fail) use ($product) {
                $isTaken = Product::where('sku', $value)->when($product, fn ($q) => $q->whereKeyNot($product->id))->exists()
                    || ProductVariant::where('sku', $value)->whereHas('product', fn ($q) => $q->when($product, fn ($q) => $q->whereKeyNot($product->id)))->exists();
                if ($isTaken) {
                    $fail("Another product already uses the SKU {$value}.");
                }
            }],
            'variant_types.*' => ['nullable', Rule::in(ProductVariant::TYPES)],
            // Each row's images: one field, one path per line (rows are positional arrays).
            'variant_images' => 'nullable|array',
            'variant_images.*' => ['nullable', 'string', function ($attribute, $value, $fail) {
                $paths = $this->linesOf($value);
                if (count($paths) > self::MAX_VARIANT_IMAGES) {
                    $fail('A variant can have at most ' . self::MAX_VARIANT_IMAGES . ' images.');
                }
                foreach ($paths as $path) {
                    if (strlen($path) > 2048 || ! MediaLibrary::isAcceptableImageUrl($path)) {
                        $fail('Variant images must be chosen from the media library or be full https:// addresses.');

                        return;
                    }
                }
            }],
            'variant_values.*' => [function ($attribute, $value, $fail) use ($request) {
                $index = (int) substr($attribute, strlen('variant_values.'));
                if ($request->input("variant_types.$index") === ProductVariant::TYPE_COLOR
                    && ! preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) $value))) {
                    $fail('A color option needs a color like #ff0000.');
                }
            }],
        ], [
            'compare_at_price.gt' => 'The compare-at price is the price before the sale, so it must be higher than the price.',
            'slug.regex' => 'The URL may only contain lowercase letters, numbers and single hyphens (e.g. wool-scarf).',
            'specifications.*.required' => 'Give every specification a name and a value, or remove its row.',
            'bundle_items.required' => 'Choose what is in the bundle.',
            'staff_ids.required' => 'Choose who does this service.',
            'variant_skus.*.distinct' => 'Two variants have the same SKU.',
            'slug.unique' => 'Another product already uses this URL.',
            ...ProductVideo::messages(),
        ]);
    }

    /** The product's own columns from the form (not its address, images or variants). */
    private function attributes(Request $request): array
    {
        $type = $request->input('product_type');

        return $request->only(['product_type', 'category_id', 'name', 'short_description', 'description', 'specifications', 'price', 'compare_at_price', 'sku', $type === Product::SERVICE ? 'duration_minutes' : 'stock_qty', 'status'])
            + ($type === Product::SERVICE ? ['stock_qty' => 0, 'repeat_months' => null] : [])
            + ($request->has('repeat_months') ? ['repeat_months' => $request->input('repeat_months'), 'repeat_is_flexible' => $request->filled('repeat_months') && $request->boolean('repeat_is_flexible')] : [])
            + ($request->has('tags') ? ['tags' => Product::cleanTags($request->input('tags'))] : [])
            + ($request->has('is_featured') ? ['is_featured' => $request->boolean('is_featured')] : []);
    }

    private function saveBundle(Product $product, Request $request): void
    {
        $product->bundleItems()->delete();
        if (! $product->isBundle()) {
            return;
        }
        $goods = GoodsList::read($request->input('bundle_items'), 'bundle_items', $product);
        if (array_sum(array_column($goods, 'qty')) < 2) {
            throw ValidationException::withMessages(['bundle_items' => 'A bundle has at least two pieces in it.']);
        }
        foreach ($goods as $good) {
            $product->bundleItems()->create(['product_id' => $good['product']->id, 'variant_id' => $good['variant']?->id, 'qty' => $good['qty']]);
        }
    }

    private function saveStaff(Product $product, Request $request): void
    {
        $product->staff()->sync($product->isService() ? $request->input('staff_ids') : []);
    }

    /**
     * Save the submitted variant rows. A row with the id of one of this
     * product's variants updates it; a row without one creates a variant; a
     * saved variant left out of the form is deleted. Variants used to be
     * deleted and re-created on every save, which detached them from past
     * orders (order_items.variant_id is set null) and from shoppers' carts.
     */
    private function saveVariants(Product $product, Request $request): void
    {
        $existing = $product->variants()->get()->keyBy('id');
        $keep = [];

        foreach ((! $product->isPhysical() ? [] : (array) $request->input('variant_names', [])) as $index => $name) {
            $value = trim((string) $request->input("variant_values.$index"));
            if (blank($name) || $value === '') {
                continue;
            }
            $type = $request->input("variant_types.$index") === ProductVariant::TYPE_COLOR
                ? ProductVariant::TYPE_COLOR : ProductVariant::TYPE_TEXT;
            $data = [
                'name' => trim($name),
                'value' => $type === ProductVariant::TYPE_COLOR ? strtolower($value) : $value,
                'option_type' => $type,
                'price_adjustment' => $request->input("variant_prices.$index") ?? 0.00,
                'stock_qty' => $request->input("variant_stocks.$index") ?? 0,
            ] + ($request->has('variant_skus') ? ['sku' => trim((string) $request->input("variant_skus.$index")) ?: null] : []);

            $variant = $existing->get((int) $request->input("variant_ids.$index"));
            if ($variant && ! in_array($variant->id, $keep, true)) {
                $variant->update($data);
            } else {
                $variant = $product->variants()->create($data);
            }
            $keep[] = $variant->id;

            // Images belong to the variant (its id never changes here), so
            // they are simply replaced; a row that sent no field keeps its own.
            if ($request->has("variant_images.$index")) {
                $variant->images()->delete();
                foreach ($this->linesOf($request->input("variant_images.$index")) as $i => $path) {
                    $variant->images()->create(['path' => $path, 'sort_order' => $i + 1]);
                }
            }
        }

        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    /** Non-blank, unique lines of a multi-line field (one image path per line). */
    private function linesOf(?string $value): array
    {
        return collect(preg_split('/\R/', (string) $value))
            ->map(fn ($line) => trim($line))->filter()->unique()->values()->all();
    }

    /** Submitted image paths in order, without blanks or repeats. */
    private function imagePaths(Request $request): array
    {
        return collect($request->input('image_urls', []))
            ->map(fn ($path) => trim((string) $path))
            ->filter()->unique()->values()->all();
    }

    /** The first path is the main image (lowest sort_order). */
    private function saveImages(Product $product, array $paths): void
    {
        foreach ($paths as $index => $path) {
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
