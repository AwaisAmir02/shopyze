<?php

namespace App\Services\Builder\Blocks;

use App\Models\Category;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Services\Builder\Blocks\Concerns\HasRows;
use App\Services\Media\MediaLibrary;
use App\Support\TenantRule;
use Illuminate\Http\Request;

class CategoryShowcaseBlock extends Block
{
    use HasRows;

    public function type(): string
    {
        return 'category_showcase';
    }

    public function label(): string
    {
        return 'Category showcase';
    }

    public function icon(): string
    {
        return 'M4 6h16M4 12h16M4 18h7';
    }

    public function view(): string
    {
        return 'components.storefront.category-showcase';
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return [BlockStyle::BACKGROUND, BlockStyle::TEXT, BlockStyle::PADDING];
    }

    public function defaults(): array
    {
        return ['items' => []];
    }

    public function fields(): array
    {
        return [
            ['name' => 'items', 'label' => 'Categories', 'type' => 'repeater', 'item' => 'Category', 'fields' => [
                ['name' => 'category_id', 'label' => 'Category', 'type' => 'category'],
                ['name' => 'override_label', 'label' => 'Label (optional)', 'type' => 'text'],
                ['name' => 'override_image_url', 'label' => 'Image (optional)', 'type' => 'image'],
            ]],
        ];
    }

    public function rules(): array
    {
        return [
            'items' => ['nullable', 'array', 'max:48'],
            'items.*.category_id' => ['nullable', 'integer', TenantRule::exists('categories')],
            'items.*.override_label' => ['nullable', 'string', 'max:255'],
            'items.*.override_image_url' => MediaLibrary::urlRules(),
        ];
    }

    public function normalize(array $config): array
    {
        return ['items' => $this->cleanRows($config['items'] ?? [], ['category_id', 'override_label', 'override_image_url'], ['category_id'], ['category_id'])];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $items = [];

        foreach ($section->config['items'] ?? [] as $item) {
            $category = ! empty($item['category_id']) ? Category::find($item['category_id']) : null;
            if ($category) {
                $items[] = [
                    'category' => $category,
                    'label' => $item['override_label'] ?? null,
                    'image' => $item['override_image_url'] ?? null,
                ];
            }
        }

        return ['items' => $items];
    }

    public function configFromForm(Request $request): array
    {
        return ['items' => $this->rowsFromForm($request, [
            'showcase_category_id' => 'category_id',
            'showcase_override_label' => 'override_label',
            'showcase_override_image_url' => 'override_image_url',
        ], ['category_id'])];
    }
}
