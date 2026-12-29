<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Category;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ActivityLog;
use App\Services\Media\MediaLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    use ListsRecords;

    /** Columns the list can be sorted by: name in the address => column. */
    private const SORTS = ['name' => 'name', 'price' => 'price', 'stock' => 'stock_qty', 'added' => 'created_at'];

    public const MAX_IMAGES = 20;
    public const MAX_VARIANT_IMAGES = 10;

    /**
     * Display a listing of store products.
     */
    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');
        $status = $this->filterText($request, 'status');
        $category = (int) $this->filterText($request, 'category');

        $query = Product::with(['category', 'images'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $this->contains($search))->orWhere('sku', 'like', $this->contains($search))))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $status))
            // A category with those below it.
            ->when($category, fn ($q) => $q->whereIn('category_id', Category::where('id', $category)->orWhere('parent_id', $category)->pluck('id')));

        return view('client.products.index', [
            'products' => $this->applySort($query, $request, self::SORTS, '-added')->paginate(15)->withQueryString(),
            'categories' => Category::with('parent:id,name')->orderBy('name')->get(['id', 'name', 'parent_id']),
            'filtered' => $search !== '' || $status !== '' || $category > 0,
        ]);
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
        $ordered = OrderItem::whereIn('product_id', $products->modelKeys())->distinct()->pluck('product_id')->all();
        [$kept, $free] = $products->partition(fn ($product) => in_array($product->id, $ordered));
        foreach ($free as $product) {
            $product->delete();
            ActivityLog::log('product.deleted', "Deleted product \"{$product->name}\"");
        }

        $back = $free->isEmpty() ? back() : back()->with('success', "{$count($free->count())} removed from catalog.");

        return $kept->isEmpty() ? $back : $back->with('error', $count($kept->count())
            . " can't be deleted because of past orders: " . $kept->pluck('name')->take(5)->join(', ') . ($kept->count() > 5 ? '…' : '')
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
        $plan = app('tenant')->plan;
        $currentCount = Product::count();
        if ($currentCount >= $plan->max_products) {
            return redirect()->route('client.products.index')
                ->with('error', "Your current subscription plan ({$plan->name}) limits you to a maximum of {$plan->max_products} products. Please contact Super Admin to upgrade.");
        }

        $this->validateForm($request);

        $product = DB::transaction(function() use ($request) {
            // 2. Create Product
            $product = Product::create(['slug' => $this->uniqueSlug($request->name)] + $this->attributes($request));

            // 3. Create Product Images (a placeholder if none were given)
            $this->saveImages($product, $this->imagePaths($request) ?: [
                'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=60',
            ]);

            // 4. Create Product Variants
            $this->saveVariants($product, $request);

            return $product;
        });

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
            // The slug stays as it was: it is the product's public address, and
            // changing it would break every link and search result pointing there.
            $product->update($this->attributes($request));

            // Replace the images with the submitted list (untouched if not sent)
            if ($request->has('image_urls')) {
                $product->images()->delete();
                $this->saveImages($product, $this->imagePaths($request));
            }

            // Variants are updated in place (orders and carts point at their ids)
            $this->saveVariants($product, $request);
        });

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

        $productName = $product->name;
        $product->delete(); // Automatically cascades to variants and images in migration

        ActivityLog::log('product.deleted', "Deleted product \"{$productName}\"");

        return back(fallback: route('client.products.index'))->with('success', 'Product removed from catalog.');
    }

    /** Checks the product form. $product is the one being edited. */
    private function validateForm(Request $request, ?Product $product = null): void
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:99999999.99',
            // The price before a sale; the storefront shows it crossed out.
            'compare_at_price' => 'nullable|numeric|gt:price|max:99999999.99',
            'is_featured' => 'nullable|boolean',
            // Unique within this store only (DB index is (tenant_id, sku)).
            'sku' => ['required', 'string', 'max:255', TenantRule::unique('products', 'sku')->ignore($product?->id)],
            'stock_qty' => 'required|integer|min:0',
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
        ], ['compare_at_price.gt' => 'The compare-at price is the price before the sale, so it must be higher than the price.']);
    }

    /** The product's own columns from the form (not its address, images or variants). */
    private function attributes(Request $request): array
    {
        return $request->only(['category_id', 'name', 'description', 'price', 'compare_at_price', 'sku', 'stock_qty', 'status'])
            + ($request->has('is_featured') ? ['is_featured' => $request->boolean('is_featured')] : []);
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

        foreach ((array) $request->input('variant_names', []) as $index => $name) {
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
            ];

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

    /**
     * A slug unique within the current store ("tee", "tee-2", ...). The
     * storefront looks products up by slug, so two same-named products used
     * to share one URL and the second could never be opened.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $n = 2;

        // Product queries are tenant-scoped by BelongsToTenant.
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
