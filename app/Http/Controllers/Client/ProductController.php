<?php

namespace App\Http\Controllers\Client;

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
    public const MAX_IMAGES = 20;
    public const MAX_VARIANT_IMAGES = 10;

    /**
     * Display a listing of store products.
     */
    public function index()
    {
        $products = Product::with(['category', 'images'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('client.products.index', compact('products'));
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

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            // Unique within this store only (DB index is (tenant_id, sku)).
            'sku' => ['required', 'string', 'max:255', TenantRule::unique('products', 'sku')],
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
        ]);

        $product = DB::transaction(function() use ($request) {
            // 2. Create Product
            $product = Product::create([
                'category_id' => $request->category_id,
                'name' => $request->name,
                'slug' => $this->uniqueSlug($request->name),
                'description' => $request->description,
                'price' => $request->price,
                'sku' => $request->sku,
                'stock_qty' => $request->stock_qty,
                'status' => $request->status,
            ]);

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
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sku' => ['required', 'string', 'max:255', TenantRule::unique('products', 'sku')->ignore($product->id)],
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
        ]);

        DB::transaction(function() use ($request, $product) {
            $product->update([
                'category_id' => $request->category_id,
                'name' => $request->name,
                'slug' => $this->uniqueSlug($request->name, $product->id),
                'description' => $request->description,
                'price' => $request->price,
                'sku' => $request->sku,
                'stock_qty' => $request->stock_qty,
                'status' => $request->status,
            ]);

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
            return redirect()->route('client.products.index')->with('error',
                "\"{$product->name}\" can't be deleted because it appears in {$orderCount} "
                . \Illuminate\Support\Str::plural('order', $orderCount)
                . '. Set its status to Inactive to hide it from your storefront instead.');
        }

        $productName = $product->name;
        $product->delete(); // Automatically cascades to variants and images in migration

        ActivityLog::log('product.deleted', "Deleted product \"{$productName}\"");

        return redirect()->route('client.products.index')->with('success', 'Product removed from catalog.');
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
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $n = 2;

        // Product queries are tenant-scoped by BelongsToTenant.
        while (Product::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
