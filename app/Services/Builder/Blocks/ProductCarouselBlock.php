<?php

namespace App\Services\Builder\Blocks;

use App\Models\Product;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Support\TenantRule;
use Illuminate\Http\Request;

class ProductCarouselBlock extends Block
{
    public const SOURCES = [
        'new_arrivals' => 'New arrivals',
        'featured' => 'Featured',
        'best_seller' => 'Best sellers',
        'category' => 'Specific category',
    ];

    public function type(): string
    {
        return 'product_carousel';
    }

    public function label(): string
    {
        return 'Product grid';
    }

    public function icon(): string
    {
        return 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z';
    }

    public function view(): string
    {
        return 'components.storefront.product-carousel';
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return [BlockStyle::BACKGROUND, BlockStyle::TEXT, BlockStyle::PADDING];
    }

    public function defaults(): array
    {
        return ['source' => 'new_arrivals', 'category_id' => null, 'limit' => 8];
    }

    public function fields(): array
    {
        return [
            ['name' => 'source', 'label' => 'Products to show', 'type' => 'select', 'options' => self::SOURCES],
            ['name' => 'category_id', 'label' => 'Category', 'type' => 'category', 'help' => 'Used when showing a specific category.'],
            ['name' => 'limit', 'label' => 'How many products', 'type' => 'number', 'min' => 1, 'max' => 24],
        ];
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'in:' . implode(',', array_keys(self::SOURCES))],
            'category_id' => ['nullable', 'required_if:source,category', 'integer', TenantRule::exists('categories')],
            'limit' => ['required', 'integer', 'min:1', 'max:24'],
        ];
    }

    public function messages(): array
    {
        return ['category_id.required_if' => 'Choose which category to show.'];
    }

    public function normalize(array $config): array
    {
        return [
            'source' => $config['source'] ?? 'new_arrivals',
            'category_id' => filled($config['category_id'] ?? null) ? (int) $config['category_id'] : null,
            'limit' => (int) ($config['limit'] ?? 8),
        ];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $section->config ?? [];
        $source = $config['source'] ?? 'new_arrivals';

        $query = Product::where('status', 'active')->with(['images', 'category', 'variants']);

        match ($source) {
            'featured' => $query->where('is_featured', true),
            'best_seller' => $query->withSum('orderItems as total_sold', 'qty')->orderByDesc('total_sold'),
            'category' => ($config['category_id'] ?? null) ? $query->where('category_id', $config['category_id']) : null,
            default => null,
        };

        if ($source !== 'best_seller') {
            $query->orderBy('created_at', 'desc');
        }

        return ['products' => $query->take((int) ($config['limit'] ?? 8))->get()];
    }

    public function props(array $resolved, array $context): array
    {
        return parent::props($resolved, $context) + ['wishlistProductIds' => $context['wishlistProductIds']];
    }

    public function configFromForm(Request $request): array
    {
        return [
            'source' => $request->input('carousel_source', 'new_arrivals'),
            'category_id' => $request->filled('carousel_category_id') ? (int) $request->input('carousel_category_id') : null,
            'limit' => (int) $request->input('carousel_limit', 8),
        ];
    }
}
