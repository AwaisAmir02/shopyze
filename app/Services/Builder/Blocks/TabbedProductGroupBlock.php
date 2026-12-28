<?php

namespace App\Services\Builder\Blocks;

use App\Models\Category;
use App\Models\Product;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Services\Builder\Blocks\Concerns\HasRows;
use App\Support\TenantRule;
use Illuminate\Http\Request;

class TabbedProductGroupBlock extends Block
{
    use HasRows;

    public function type(): string
    {
        return 'tabbed_product_group';
    }

    public function label(): string
    {
        return 'Tabbed product group';
    }

    public function icon(): string
    {
        return 'M3 9h18v11H3zM3 9V4h6v5M9 4h6v5';
    }

    public function view(): string
    {
        return 'components.storefront.tabbed-product-group';
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return [BlockStyle::BACKGROUND, BlockStyle::TEXT, BlockStyle::PADDING];
    }

    public function defaults(): array
    {
        return ['tabs' => []];
    }

    public function fields(): array
    {
        return [
            ['name' => 'tabs', 'label' => 'Tabs', 'type' => 'repeater', 'item' => 'Tab', 'fields' => [
                ['name' => 'tab_label', 'label' => 'Tab label', 'type' => 'text'],
                ['name' => 'category_id', 'label' => 'Category', 'type' => 'category'],
                ['name' => 'limit', 'label' => 'How many products', 'type' => 'number', 'min' => 1, 'max' => 24, 'default' => 8],
            ]],
        ];
    }

    public function rules(): array
    {
        return [
            'tabs' => ['nullable', 'array', 'max:12'],
            'tabs.*.tab_label' => ['nullable', 'string', 'max:255'],
            'tabs.*.category_id' => ['nullable', 'integer', TenantRule::exists('categories')],
            'tabs.*.limit' => ['nullable', 'integer', 'min:1', 'max:24'],
        ];
    }

    public function normalize(array $config): array
    {
        return ['tabs' => $this->cleanRows($config['tabs'] ?? [], ['tab_label', 'category_id', 'limit'], ['tab_label', 'category_id'], ['category_id', 'limit'])];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $tabs = [];

        foreach ($section->config['tabs'] ?? [] as $tab) {
            if (empty($tab['category_id'])) {
                continue;
            }

            $products = Product::where('status', 'active')
                ->where('category_id', $tab['category_id'])
                ->with(['images', 'category', 'variants'])
                ->orderBy('created_at', 'desc')
                ->take((int) ($tab['limit'] ?? 8))
                ->get();

            $tabs[] = [
                'label' => ($tab['tab_label'] ?? null) ?: 'Tab',
                'category_id' => $tab['category_id'],
                // "See more": the category's page, or all products if it was deleted.
                'url' => Category::find($tab['category_id'])?->url() ?? route('storefront.catalog.index'),
                'products' => $products,
            ];
        }

        return ['tabs' => $tabs];
    }

    public function props(array $resolved, array $context): array
    {
        return parent::props($resolved, $context) + ['wishlistProductIds' => $context['wishlistProductIds']];
    }

    public function configFromForm(Request $request): array
    {
        return ['tabs' => $this->rowsFromForm($request, [
            'tab_label' => 'tab_label',
            'tab_category_id' => 'category_id',
            'tab_limit' => 'limit',
        ], ['category_id', 'limit'])];
    }
}
