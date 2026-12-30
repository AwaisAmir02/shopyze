<?php

namespace App\Services\Builder\Blocks;

use App\Models\Category;
use App\Models\Product;
use App\Models\StorefrontSection;
use App\Services\Builder\BlockStyle;
use App\Support\TenantRule;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/** The store's categories by themselves: a new category shows without editing the block. For chosen ones there is CategoryShowcaseBlock. */
class CategoryGridBlock extends Block
{
    public const SOURCES = ['top' => 'Main categories', 'all' => 'All categories', 'inside' => 'Those inside one category'];

    public function type(): string
    {
        return 'category_grid';
    }

    public function label(): string
    {
        return 'Category list (automatic)';
    }

    public function icon(): string
    {
        return 'M4 4h7v5H4zM13 4h7v5h-7zM4 12h7M13 12h7M4 15h7v5H4zM13 15h7v5h-7z';
    }

    public function view(): string
    {
        return 'components.storefront.category-grid';
    }

    public function hasForm(): bool
    {
        return false;
    }

    /** Its layout has a fixed alignment. */
    public function styles(): array
    {
        return BlockStyle::without(BlockStyle::ALIGN);
    }

    public function defaults(): array
    {
        return ['source' => 'top', 'category_id' => null, 'limit' => 8, 'count' => 'show'];
    }

    public function fields(): array
    {
        return [
            ['name' => 'source', 'label' => 'Categories to show', 'type' => 'select', 'options' => self::SOURCES],
            ['name' => 'category_id', 'label' => 'Category', 'type' => 'category', 'help' => 'Used when showing the ones inside a category.'],
            ['name' => 'limit', 'label' => 'How many at most', 'type' => 'number', 'min' => 1, 'max' => 24],
            ['name' => 'count', 'label' => 'Number of products', 'type' => 'select', 'options' => ['show' => 'Show', 'hide' => 'Hide']],
        ];
    }

    public function rules(): array
    {
        return [
            'source' => ['required', Rule::in(array_keys(self::SOURCES))],
            'category_id' => ['nullable', 'required_if:source,inside', 'integer', TenantRule::exists('categories')],
            'limit' => ['required', 'integer', 'min:1', 'max:24'],
            'count' => ['required', 'in:show,hide'],
        ];
    }

    public function messages(): array
    {
        return ['category_id.required_if' => 'Choose the category to look in.'];
    }

    public function normalize(array $config): array
    {
        return [
            'source' => isset(self::SOURCES[$config['source'] ?? '']) ? $config['source'] : 'top',
            'category_id' => filled($config['category_id'] ?? null) ? (int) $config['category_id'] : null,
            'limit' => min(24, max(1, (int) ($config['limit'] ?? 8))),
            'count' => ($config['count'] ?? 'show') === 'hide' ? 'hide' : 'show',
        ];
    }

    public function resolve(StorefrontSection $section): ?array
    {
        $config = $this->normalize($section->config ?? []);
        $all = Category::orderBy('name')->get();
        $categories = match ($config['source']) {
            'all' => $all,
            'inside' => $all->where('parent_id', $config['category_id'] ?? 0),
            default => $all->whereNull('parent_id'),
        };
        if ($categories->isEmpty()) {
            return null;
        }

        $children = $all->groupBy('parent_id');
        $counts = $config['count'] === 'show'
            ? Product::where('status', 'active')->whereNotNull('category_id')->selectRaw('category_id, count(*) as products')->groupBy('category_id')->pluck('products', 'category_id') : null;

        return ['items' => $categories->take($config['limit'])->map(fn (Category $category) => [
            'category' => $category,
            'count' => $counts ? $this->total($category->id, $children, $counts) : null,
        ])->values()->all()];
    }

    /** With those in the categories under it, as its page shows them. $seen: a category can't be counted twice. */
    private function total(int $id, Collection $children, Collection $counts, array &$seen = []): int
    {
        if (isset($seen[$id])) {
            return 0;
        }
        $seen[$id] = true;
        $total = (int) ($counts[$id] ?? 0);
        foreach ($children[$id] ?? [] as $child) {
            $total += $this->total($child->id, $children, $counts, $seen);
        }

        return $total;
    }
}
